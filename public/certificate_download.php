<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Auth;
use App\Util;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

Auth::requireLogin();
$actor = Auth::user();

function fail(string $msg, string $to): void {
    \App\Util::flashSet('err', $msg);
    \App\Util::redirect($to);
}

$eventId = (int)($_GET['event_id'] ?? 0);
if ($eventId <= 0) {
    fail('Invalid event.', base_url('dashboard.php'));
}

$eventStmt = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
$eventStmt->execute([$eventId]);
$event = $eventStmt->fetch();
if (!$event) {
    fail('Event not found.', base_url('dashboard.php'));
}

$targetUserId = (int)($_GET['user_id'] ?? 0);
if ($targetUserId <= 0) {
    $targetUserId = (int)$actor['id'];
}

// Load target user
$uStmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1");
$uStmt->execute([$targetUserId]);
$target = $uStmt->fetch();
if (!$target) {
    fail('User not found.', base_url('dashboard.php'));
}

$category = 'Participation';

if ($target['role'] === 'participant') {
    // Participant certificate: requires approved + present
    if ($actor['role'] === 'participant' && (int)$actor['id'] !== (int)$target['id']) {
        fail('Forbidden.', base_url('participant/events.php'));
    }

    if (in_array($actor['role'], ['organizer', 'admin'], true) === false && (int)$actor['id'] !== (int)$target['id']) {
        fail('Forbidden.', base_url('dashboard.php'));
    }

    if ($actor['role'] === 'organizer') {
        $chk = $pdo->prepare("SELECT 1 FROM event_organizers WHERE event_id = ? AND organizer_id = ? LIMIT 1");
        $chk->execute([$eventId, $actor['id']]);
        if (!$chk->fetch()) {
            fail('Forbidden.', base_url('organizer/events.php'));
        }
    }

    $elig = $pdo->prepare("
        SELECT r.status, COALESCE(a.present, 0) AS present, res.category
        FROM registrations r
        LEFT JOIN attendance a ON a.event_id = r.event_id AND a.participant_id = r.participant_id
        LEFT JOIN results res ON res.event_id = r.event_id AND res.participant_id = r.participant_id
        WHERE r.event_id = ? AND r.participant_id = ?
        LIMIT 1
    ");
    $elig->execute([$eventId, $targetUserId]);
    $row = $elig->fetch();
    if (!$row || $row['status'] !== 'approved') {
        fail('Certificate not available: registration not approved.', base_url($actor['role'] === 'organizer' ? 'organizer/event.php?event_id='.$eventId : 'participant/events.php'));
    }
    if ((int)$row['present'] !== 1) {
        fail('Certificate not available: attendance not marked present.', base_url($actor['role'] === 'organizer' ? 'organizer/event.php?event_id='.$eventId : 'participant/events.php'));
    }
    $category = (string)($row['category'] ?? 'Participation');
    if (!in_array($category, ['Winner','Runner','Participation'], true)) {
        $category = 'Participation';
    }
} else {
    // Organizer certificate (self only) if assigned
    if ($target['role'] !== 'organizer' || (int)$target['id'] !== (int)$actor['id']) {
        fail('Organizer certificate can only be downloaded by the organizer.', base_url('dashboard.php'));
    }
    $chk = $pdo->prepare("SELECT 1 FROM event_organizers WHERE event_id = ? AND organizer_id = ? LIMIT 1");
    $chk->execute([$eventId, $actor['id']]);
    if (!$chk->fetch()) {
        fail('You are not assigned to this event.', base_url('organizer/events.php'));
    }
    $category = 'Organizer';
}

// Determine issuer and who is allowed to generate
$issuedBy = (int)$actor['id'];
if ($actor['role'] === 'participant') {
    // prefer an organizer if assigned, else event creator
    $org = $pdo->prepare("SELECT organizer_id FROM event_organizers WHERE event_id = ? ORDER BY organizer_id ASC LIMIT 1");
    $org->execute([$eventId]);
    $orgId = $org->fetch()['organizer_id'] ?? null;
    $issuedBy = $orgId ? (int)$orgId : (int)$event['created_by'];
}

$canGenerate = ($actor['role'] === 'admin');

// Find existing certificate record
$certStmt = $pdo->prepare("SELECT * FROM certificates WHERE event_id = ? AND user_id = ? AND category = ? LIMIT 1");
$certStmt->execute([$eventId, $targetUserId, $category]);
$cert = $certStmt->fetch();

if (!$cert) {
    if (!$canGenerate) {
        // Participants (and organizers) can only download after admin has generated
        $back = $actor['role'] === 'participant' ? 'participant/events.php' : 'dashboard.php';
        fail('Certificate not issued yet. Please contact admin.', base_url($back));
    }

    $uid = Util::certUid($eventId, $targetUserId);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $verifyUrl = $scheme . '://' . $host . base_url('verify.php?cert=' . urlencode($uid));

    $pdo->prepare("INSERT INTO certificates (cert_uid, event_id, user_id, category, issued_by, qr_payload) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([$uid, $eventId, $targetUserId, $category, $issuedBy, $verifyUrl]);

    $certStmt->execute([$eventId, $targetUserId, $category]);
    $cert = $certStmt->fetch();
}

if (!class_exists('FPDF')) {
    fail('PDF library not installed. Run: composer install', base_url('dashboard.php'));
}

$certId = (string)$cert['cert_uid'];
$qrEnabled = (bool)($config['app']['cert_qr_enabled'] ?? true);
$qrTemp = null;

// Generate QR only if the library AND GD extension are available
if ($qrEnabled && class_exists(QRCode::class) && extension_loaded('gd')) {
    try {
        $opts = new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'scale' => 5,
        ]);
        $png = (new QRCode($opts))->render((string)($cert['qr_payload'] ?? ''));
        $qrTemp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'qr_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $certId) . '.png';
        file_put_contents($qrTemp, $png);
    } catch (\Throwable $e) {
        // If QR generation fails (e.g. GD missing), continue without QR
        $qrTemp = null;
    }
}

$pdf = new \FPDF('L', 'mm', 'A4');
$pdf->AddPage();

// Border
$pdf->SetDrawColor(78, 161, 255);
$pdf->SetLineWidth(1.2);
$pdf->Rect(10, 10, 277, 190);

$pdf->SetDrawColor(255, 255, 255);
$pdf->SetLineWidth(0.3);
$pdf->Rect(14, 14, 269, 182);

$pdf->SetTextColor(20, 30, 60);
$pdf->SetFont('Arial', 'B', 28);
$pdf->Cell(0, 20, 'CERTIFICATE', 0, 1, 'C');

$pdf->SetFont('Arial', '', 14);
$pdf->Cell(0, 8, 'This is to certify that', 0, 1, 'C');

$pdf->SetFont('Arial', 'B', 24);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 14, $target['name'], 0, 1, 'C');

$pdf->SetFont('Arial', '', 13);
$pdf->SetTextColor(20, 30, 60);
$pdf->Cell(0, 8, 'has successfully participated in', 0, 1, 'C');

$pdf->SetFont('Arial', 'B', 18);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 10, $event['title'], 0, 1, 'C');

$pdf->SetFont('Arial', '', 12);
$pdf->SetTextColor(20, 30, 60);
$dates = $event['start_date'] . ' to ' . $event['end_date'];
$venue = (string)($event['venue'] ?? '');
$pdf->Cell(0, 7, "Date: {$dates}" . ($venue !== '' ? "   |   Venue: {$venue}" : ''), 0, 1, 'C');

$pdf->Ln(2);
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 10, "Category: {$category}", 0, 1, 'C');

$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(20, 30, 60);
$pdf->SetY(190);
$pdf->SetX(14);
$pdf->Cell(0, 6, "Certificate ID: {$certId}", 0, 0, 'L');

if ($qrTemp && is_file($qrTemp)) {
    $pdf->Image($qrTemp, 252, 150, 30, 30, 'PNG');
}

// Output
$safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', $target['name']);
$filename = "certificate_{$safeName}_{$certId}.pdf";
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
$pdf->Output('I', $filename);

if ($qrTemp && is_file($qrTemp)) {
    @unlink($qrTemp);
}


