<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('admin');

$eventId = (int)($_GET['event_id'] ?? 0);
if ($eventId <= 0) {
    Util::flashSet('err', 'Invalid event.');
    Util::redirect(base_url('admin/events.php'));
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) {
    Util::flashSet('err', 'Event not found.');
    Util::redirect(base_url('admin/events.php'));
}

$regs = $pdo->prepare("
    SELECT r.*, u.name, u.email,
           a.present,
           res.category AS result_category,
           c.cert_uid
    FROM registrations r
    JOIN users u ON u.id = r.participant_id
    LEFT JOIN attendance a ON a.event_id = r.event_id AND a.participant_id = r.participant_id
    LEFT JOIN results res ON res.event_id = r.event_id AND res.participant_id = r.participant_id
    LEFT JOIN certificates c ON c.event_id = r.event_id AND c.user_id = r.participant_id AND c.category = COALESCE(res.category, 'Participation')
    WHERE r.event_id = ?
    ORDER BY r.id DESC
");
$regs->execute([$eventId]);
$rows = $regs->fetchAll();

$title = 'Admin · Event View';
require __DIR__ . '/../partials/header.php';
?>

<div class="card">
  <h2>Event #<?= (int)$event['id'] ?> — <?= Util::h($event['title']) ?></h2>
  <p class="muted"><?= Util::h((string)$event['description']) ?></p>
  <p class="muted small"><?= Util::h($event['start_date']) ?> → <?= Util::h($event['end_date']) ?> · <?= Util::h((string)$event['venue']) ?></p>
  <p class="muted small"><a href="<?= base_url('admin/events.php') ?>">← Back</a></p>
</div>

<div class="card" style="margin-top:16px">
  <h3>Registrations</h3>
  <table>
    <thead>
      <tr>
        <th>Participant</th><th>Status</th><th>Attendance</th><th>Result</th><th>Certificate</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>
          <?= Util::h($r['name']) ?><br>
          <span class="muted small"><?= Util::h($r['email']) ?></span>
        </td>
        <td><span class="pill <?= $r['status'] === 'approved' ? 'ok' : ($r['status'] === 'pending' ? 'warn' : 'bad') ?>"><?= Util::h($r['status']) ?></span></td>
        <td><?= ($r['present'] ?? 0) ? '<span class="pill ok">Present</span>' : '<span class="pill">—</span>' ?></td>
        <td><?= Util::h((string)($r['result_category'] ?? '—')) ?></td>
        <td>
          <?php
            $isApproved = $r['status'] === 'approved';
            $isPresent = (int)($r['present'] ?? 0) === 1;
            $hasResult = !empty($r['result_category']);
          ?>
          <?php if (!empty($r['cert_uid'])): ?>
            <a class="btn" href="<?= base_url('certificate_download.php?event_id=' . (int)$eventId . '&user_id=' . (int)$r['participant_id']) ?>">Download</a>
            <a class="btn" href="<?= base_url('verify.php?cert=' . urlencode($r['cert_uid'])) ?>" target="_blank" rel="noreferrer">Verify</a>
          <?php elseif ($isApproved && $isPresent && $hasResult): ?>
            <a class="btn primary" href="<?= base_url('certificate_download.php?event_id=' . (int)$eventId . '&user_id=' . (int)$r['participant_id']) ?>">Generate</a>
          <?php else: ?>
            <span class="muted small">Waiting for attendance / result</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


