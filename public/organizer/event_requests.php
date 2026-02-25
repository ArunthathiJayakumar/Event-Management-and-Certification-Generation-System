<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('organizer');
$user = Auth::user();

$stmt = $pdo->prepare("
    SELECT er.*, e.title AS approved_title, e.start_date, e.end_date, e.start_time, e.end_time, e.venue
    FROM event_requests er
    LEFT JOIN events e ON e.id = er.created_event_id
    WHERE er.organizer_id = ?
    ORDER BY er.created_at DESC
");
$stmt->execute([$user['id']]);
$requests = $stmt->fetchAll();

$title = 'Organizer · Event Requests';
require __DIR__ . '/../partials/header.php';
?>

<div class="card">
  <h2>My event requests</h2>
  <p class="muted small">
    You can submit event ideas with preferred date, time, and venue. Admin will review and create the official event schedule.
  </p>
  <p>
    <a class="btn primary" href="<?= base_url('organizer/event_request_new.php') ?>">Request new event</a>
    <a class="btn" href="<?= base_url('organizer/events.php') ?>">My assigned events</a>
  </p>

  <table>
    <thead>
      <tr>
        <th>Title</th>
        <th>Preferred schedule</th>
        <th>Status</th>
        <th>Admin notes</th>
        <th>Approved event</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($requests as $r): ?>
      <tr>
        <td>
          <b><?= Util::h($r['title']) ?></b><br>
          <span class="muted small"><?= Util::h((string)$r['description']) ?></span>
        </td>
        <td class="muted small">
          <?php if ($r['preferred_date']): ?>
            <?= Util::h($r['preferred_date']) ?>
            <?php if ($r['preferred_start_time'] || $r['preferred_end_time']): ?>
              · <?= Util::h((string)$r['preferred_start_time']) ?> – <?= Util::h((string)$r['preferred_end_time']) ?>
            <?php endif; ?>
            <?php if ($r['preferred_venue']): ?>
              <br><?= Util::h((string)$r['preferred_venue']) ?>
            <?php endif; ?>
          <?php else: ?>
            —
          <?php endif; ?>
        </td>
        <td>
          <?php
            $st = (string)$r['status'];
            $cls = $st === 'approved' ? 'ok' : ($st === 'pending' ? 'warn' : 'bad');
          ?>
          <span class="pill <?= $cls ?>"><?= Util::h($st) ?></span>
          <div class="muted small"><?= Util::h($r['created_at']) ?></div>
        </td>
        <td class="muted small"><?= Util::h((string)$r['admin_comment']) ?></td>
        <td class="muted small">
          <?php if ($r['created_event_id']): ?>
            <b><?= Util::h((string)$r['approved_title']) ?></b><br>
            <?= Util::h((string)$r['start_date']) ?> <?= Util::h((string)$r['start_time']) ?> –
            <?= Util::h((string)$r['end_date']) ?> <?= Util::h((string)$r['end_time']) ?><br>
            <?= Util::h((string)$r['venue']) ?>
          <?php else: ?>
            —
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


