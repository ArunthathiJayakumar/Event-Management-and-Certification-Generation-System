<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('admin');
$admin = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $reqId = (int)($_POST['request_id'] ?? 0);

    if ($reqId <= 0) {
        Util::flashSet('err', 'Invalid request.');
        Util::redirect(base_url('admin/event_requests.php'));
    }

    $stmt = $pdo->prepare("SELECT * FROM event_requests WHERE id = ? LIMIT 1");
    $stmt->execute([$reqId]);
    $req = $stmt->fetch();

    if (!$req) {
        Util::flashSet('err', 'Request not found.');
        Util::redirect(base_url('admin/event_requests.php'));
    }

    if ($action === 'approve' && $req['status'] === 'pending') {
        $startDate = (string)($_POST['start_date'] ?? '');
        $endDate = (string)($_POST['end_date'] ?? '');
        $startTime = (string)($_POST['start_time'] ?? '');
        $endTime = (string)($_POST['end_time'] ?? '');
        $venue = trim((string)($_POST['venue'] ?? ''));
        $comment = trim((string)($_POST['admin_comment'] ?? ''));

        if ($startDate === '' || $endDate === '') {
            Util::flashSet('err', 'Start and end date are required to approve.');
            Util::redirect(base_url('admin/event_requests.php'));
        }

        $pdo->beginTransaction();
        try {
            // Create official event
            $ins = $pdo->prepare("
                INSERT INTO events (title, description, start_date, end_date, start_time, end_time, venue, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'published', ?)
            ");
            $ins->execute([
                $req['title'],
                $req['description'],
                $startDate,
                $endDate,
                $startTime !== '' ? $startTime : null,
                $endTime !== '' ? $endTime : null,
                $venue !== '' ? $venue : $req['preferred_venue'],
                $admin['id'],
            ]);
            $eventId = (int)$pdo->lastInsertId();

            // Assign organizer to this event
            $pdo->prepare("INSERT INTO event_organizers (event_id, organizer_id) VALUES (?, ?)")
                ->execute([$eventId, $req['organizer_id']]);

            // Update request
            $up = $pdo->prepare("
                UPDATE event_requests
                SET status = 'approved',
                    admin_comment = ?,
                    created_event_id = ?,
                    reviewed_by = ?,
                    reviewed_at = NOW()
                WHERE id = ?
            ");
            $up->execute([
                $comment !== '' ? $comment : 'Approved & scheduled',
                $eventId,
                $admin['id'],
                $reqId,
            ]);

            $pdo->commit();
            Util::flashSet('ok', 'Request approved and event created.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            Util::flashSet('err', 'Failed to approve request: ' . $e->getMessage());
        }

        Util::redirect(base_url('admin/event_requests.php'));
    }

    if ($action === 'reject' && $req['status'] === 'pending') {
        $comment = trim((string)($_POST['admin_comment'] ?? ''));
        $up = $pdo->prepare("
            UPDATE event_requests
            SET status = 'rejected',
                admin_comment = ?,
                reviewed_by = ?,
                reviewed_at = NOW()
            WHERE id = ?
        ");
        $up->execute([
            $comment !== '' ? $comment : 'Rejected',
            $admin['id'],
            $reqId,
        ]);

        Util::flashSet('ok', 'Request rejected.');
        Util::redirect(base_url('admin/event_requests.php'));
    }

    Util::redirect(base_url('admin/event_requests.php'));
}

// Load requests
$pending = $pdo->query("
    SELECT er.*, u.name AS organizer_name, u.email AS organizer_email
    FROM event_requests er
    JOIN users u ON u.id = er.organizer_id
    WHERE er.status = 'pending'
    ORDER BY er.created_at ASC
")->fetchAll();

$all = $pdo->query("
    SELECT er.*, u.name AS organizer_name, u.email AS organizer_email, e.start_date, e.end_date, e.start_time, e.end_time, e.venue
    FROM event_requests er
    JOIN users u ON u.id = er.organizer_id
    LEFT JOIN events e ON e.id = er.created_event_id
    ORDER BY er.created_at DESC
")->fetchAll();

$title = 'Admin · Event requests';
require __DIR__ . '/../partials/header.php';
?>

<div class="grid">
  <div class="card">
    <h2>Pending event requests (<?= count($pending) ?>)</h2>
    <p class="muted small">Review organizer proposals and confirm the final schedule.</p>

    <table>
      <thead>
        <tr>
          <th>Organizer</th>
          <th>Request</th>
          <th>Preferred schedule</th>
          <th>Approve / Reject</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($pending as $r): ?>
        <tr>
          <td>
            <?= Util::h($r['organizer_name']) ?><br>
            <span class="muted small"><?= Util::h($r['organizer_email']) ?></span>
          </td>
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
            <form method="post" action="" class="small" style="margin:0; display:grid; gap:6px;">
              <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
              <div class="split">
                <div style="flex:1">
                  <label>Start date</label>
                  <input type="date" name="start_date" required>
                </div>
                <div style="flex:1">
                  <label>End date</label>
                  <input type="date" name="end_date" required>
                </div>
              </div>
              <div class="split">
                <div style="flex:1">
                  <label>Start time</label>
                  <input type="time" name="start_time">
                </div>
                <div style="flex:1">
                  <label>End time</label>
                  <input type="time" name="end_time">
                </div>
              </div>
              <div>
                <label>Venue</label>
                <input name="venue" value="<?= Util::h((string)$r['preferred_venue']) ?>">
              </div>
              <div>
                <label>Admin comment</label>
                <input name="admin_comment" placeholder="Optional note to organizer">
              </div>
              <div class="split">
                <button class="btn primary" type="submit" name="action" value="approve">Approve &amp; create event</button>
                <button class="btn danger" type="submit" name="action" value="reject" onclick="return confirmAction('Reject this request?');">Reject</button>
              </div>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>All requests</h2>
    <table>
      <thead>
        <tr>
          <th>Title</th>
          <th>Organizer</th>
          <th>Status</th>
          <th>Admin notes</th>
          <th>Event</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($all as $r): ?>
        <tr>
          <td>
            <b><?= Util::h($r['title']) ?></b><br>
            <span class="muted small"><?= Util::h((string)$r['description']) ?></span>
          </td>
          <td class="muted small">
            <?= Util::h($r['organizer_name']) ?><br>
            <?= Util::h($r['organizer_email']) ?>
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
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


