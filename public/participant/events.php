<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('participant');
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eventId = (int)($_POST['event_id'] ?? 0);
    if ($eventId <= 0) {
        Util::flashSet('err', 'Invalid event.');
        Util::redirect(base_url('participant/events.php'));
    }

    try {
        $pdo->prepare("INSERT INTO registrations (event_id, participant_id) VALUES (?, ?)")
            ->execute([$eventId, $user['id']]);
        Util::flashSet('ok', 'Registration submitted.');
    } catch (Throwable $e) {
        Util::flashSet('err', 'You may already be registered for this event.');
    }
    Util::redirect(base_url('participant/events.php'));
}

$events = $pdo->query("SELECT * FROM events WHERE status = 'published' ORDER BY id DESC")->fetchAll();

$mine = $pdo->prepare("
    SELECT e.id AS event_id, e.title, e.start_date, e.end_date, e.venue,
           r.status AS reg_status,
           COALESCE(a.present, 0) AS present,
           res.category AS result_category,
           c.cert_uid
    FROM events e
    LEFT JOIN registrations r ON r.event_id = e.id AND r.participant_id = ?
    LEFT JOIN attendance a ON a.event_id = e.id AND a.participant_id = ?
    LEFT JOIN results res ON res.event_id = e.id AND res.participant_id = ?
    LEFT JOIN certificates c ON c.event_id = e.id AND c.user_id = ? AND c.category = COALESCE(res.category, 'Participation')
    WHERE e.status = 'published'
    ORDER BY e.id DESC
");
$mine->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
$rows = $mine->fetchAll();

$title = 'Participant · Events';
require __DIR__ . '/../partials/header.php';
?>

<div class="card">
  <h2>Available Events</h2>
  <p class="muted small">Register, then wait for organizer approval. Certificates are available after attendance + results.</p>
  <table>
    <thead>
      <tr><th>Event</th><th>Status</th><th>Attendance</th><th>Result</th><th>Certificate</th><th>Checklist</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>
          <b><?= Util::h($r['title']) ?></b><br>
          <span class="muted small"><?= Util::h($r['start_date']) ?> → <?= Util::h($r['end_date']) ?> · <?= Util::h((string)$r['venue']) ?></span>
        </td>
        <td>
          <?php if ($r['reg_status'] === null): ?>
            <form method="post" action="" style="margin:0">
              <input type="hidden" name="event_id" value="<?= (int)$r['event_id'] ?>">
              <button class="btn primary" type="submit">Register</button>
            </form>
          <?php else: ?>
            <?php
              $st = (string)$r['reg_status'];
              $cls = $st === 'approved' ? 'ok' : ($st === 'pending' ? 'warn' : 'bad');
            ?>
            <span class="pill <?= $cls ?>"><?= Util::h($st) ?></span>
          <?php endif; ?>
        </td>
        <td><?= ((int)$r['present'] === 1) ? '<span class="pill ok">Present</span>' : '<span class="pill">—</span>' ?></td>
        <td><?= Util::h((string)($r['result_category'] ?? '—')) ?></td>
        <td>
          <?php if (!empty($r['cert_uid'])): ?>
            <a class="btn" href="<?= base_url('certificate_download.php?event_id=' . (int)$r['event_id']) ?>">Download PDF</a>
            <a class="btn" href="<?= base_url('verify.php?cert=' . urlencode($r['cert_uid'])) ?>" target="_blank" rel="noreferrer">Verify</a>
          <?php else: ?>
            <span class="muted small">Waiting for admin to issue</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($r['reg_status'] !== null): ?>
            <a class="btn" href="<?= base_url('participant/event.php?event_id=' . (int)$r['event_id']) ?>">View checklist</a>
          <?php else: ?>
            <span class="muted small">Register to access</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


