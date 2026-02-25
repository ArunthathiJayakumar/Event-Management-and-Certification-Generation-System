<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('organizer');
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_event') {
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $start = (string)($_POST['start_date'] ?? '');
        $end = (string)($_POST['end_date'] ?? '');
        $startTime = (string)($_POST['start_time'] ?? '');
        $endTime = (string)($_POST['end_time'] ?? '');
        $venue = trim((string)($_POST['venue'] ?? ''));

        if ($title === '' || $start === '') {
            Util::flashSet('err', 'Title and at least a start date are required.');
            Util::redirect(base_url('organizer/events.php'));
        }

        if ($end === '') {
            $end = $start;
        }

        $stmt = $pdo->prepare("
            INSERT INTO events (title, description, start_date, end_date, start_time, end_time, venue, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'published', ?)
        ");
        $stmt->execute([
            $title,
            $description !== '' ? $description : null,
            $start,
            $end,
            $startTime !== '' ? $startTime : null,
            $endTime !== '' ? $endTime : null,
            $venue !== '' ? $venue : null,
            $user['id']
        ]);

        $eventId = (int)$pdo->lastInsertId();

        // automatically assign this organizer to the new event
        $pdo->prepare("INSERT INTO event_organizers (event_id, organizer_id) VALUES (?, ?)")
            ->execute([$eventId, $user['id']]);

        // optional checklist items (one per line)
        $rawChecklist = trim((string)($_POST['checklist_items'] ?? ''));
        if ($rawChecklist !== '') {
            $lines = preg_split('/\r\n|\r|\n/', $rawChecklist);
            $ins = $pdo->prepare("
                INSERT INTO event_checklist_items (event_id, title, status, created_by)
                VALUES (?, ?, 'pending', ?)
            ");
            foreach ($lines as $line) {
                $title = trim($line);
                if ($title === '') {
                    continue;
                }
                $ins->execute([$eventId, $title, $user['id']]);
            }
        }

        Util::flashSet('ok', 'Event created and assigned to you.');
        Util::redirect(base_url('organizer/events.php'));
    }
}

$stmt = $pdo->prepare("
    SELECT e.*,
      (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'pending') AS pending_count
    FROM event_organizers eo
    JOIN events e ON e.id = eo.event_id
    WHERE eo.organizer_id = ?
    ORDER BY e.id DESC
");
$stmt->execute([$user['id']]);
$events = $stmt->fetchAll();

$title = 'Organizer · My Events';
require __DIR__ . '/../partials/header.php';
?>

<div class="grid">
  <div class="card">
    <h2>My events</h2>
    <p class="muted small">
      Events that you created or are assigned to. From here you can approve registrations, mark attendance,
      and declare results.
    </p>

    <table>
      <thead>
        <tr><th>ID</th><th>Title</th><th>Dates</th><th>Pending</th><th>Action</th></tr>
      </thead>
      <tbody>
      <?php foreach ($events as $e): ?>
        <tr>
          <td><?= (int)$e['id'] ?></td>
          <td><?= Util::h($e['title']) ?></td>
          <td class="muted small">
            <?= Util::h($e['start_date']) ?> → <?= Util::h($e['end_date']) ?>
          </td>
          <td><?= (int)$e['pending_count'] ?></td>
          <td><a class="btn primary" href="<?= base_url('organizer/event.php?event_id=' . (int)$e['id']) ?>">Manage</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>Create new event</h2>
    <p class="muted small">Create a new event with your preferred schedule. Participants can then register for it.</p>
    <form method="post" action="">
      <input type="hidden" name="action" value="create_event">
      <div>
        <label>Title</label>
        <input name="title" required>
      </div>
      <div>
        <label>Description</label>
        <textarea name="description"></textarea>
      </div>
      <div class="split">
        <div style="flex:1">
          <label>Start date</label>
          <input type="date" name="start_date" required>
        </div>
        <div style="flex:1">
          <label>End date (optional)</label>
          <input type="date" name="end_date">
        </div>
      </div>
      <div class="split">
        <div style="flex:1">
          <label>Start time (optional)</label>
          <input type="time" name="start_time">
        </div>
        <div style="flex:1">
          <label>End time (optional)</label>
          <input type="time" name="end_time">
        </div>
      </div>
      <div>
        <label>Venue</label>
        <input name="venue">
      </div>
      <div>
        <label>Checklist items (one per line)</label>
        <textarea name="checklist_items" placeholder="e.g. Book venue&#10;Confirm speakers&#10;Prepare question paper"></textarea>
      </div>
      <button class="btn primary" type="submit">Create event</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


