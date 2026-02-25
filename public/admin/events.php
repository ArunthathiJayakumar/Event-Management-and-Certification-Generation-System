<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('admin');
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'assign_organizer') {
        $eventId = (int)($_POST['event_id'] ?? 0);
        $orgId = (int)($_POST['organizer_id'] ?? 0);
        if ($eventId <= 0 || $orgId <= 0) {
            Util::flashSet('err', 'Invalid event/organizer.');
            Util::redirect(base_url('admin/events.php'));
        }

        $stmt = $pdo->prepare("INSERT IGNORE INTO event_organizers (event_id, organizer_id) VALUES (?, ?)");
        $stmt->execute([$eventId, $orgId]);
        Util::flashSet('ok', 'Organizer assigned.');
        Util::redirect(base_url('admin/events.php'));
    }
}

$organizers = $pdo->query("SELECT id, name, email FROM users WHERE role = 'organizer' ORDER BY id DESC")->fetchAll();
$events = $pdo->query("
    SELECT e.*,
      (SELECT GROUP_CONCAT(u.name SEPARATOR ', ')
       FROM event_organizers eo JOIN users u ON u.id = eo.organizer_id
       WHERE eo.event_id = e.id) AS organizer_names
    FROM events e
    ORDER BY e.id DESC
")->fetchAll();

$title = 'Admin · Events';
require __DIR__ . '/../partials/header.php';
?>

<div class="grid">
  <div class="card">
    <h2>Events</h2>
    <p class="muted small">
      Official events that have been scheduled (usually after an organizer request is approved).
      Use Admin → Event requests to turn organizer proposals into scheduled events.
    </p>

    <table>
      <thead>
        <tr>
          <th>ID</th><th>Title</th><th>Dates</th><th>Venue</th><th>Organizers</th><th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($events as $e): ?>
        <tr>
          <td><?= (int)$e['id'] ?></td>
          <td><?= Util::h($e['title']) ?></td>
          <td class="muted small">
            <?= Util::h($e['start_date']) ?> → <?= Util::h($e['end_date']) ?>
            <?php if (!empty($e['start_time']) || !empty($e['end_time'])): ?>
              <br><span class="small"><?= Util::h((string)$e['start_time']) ?> – <?= Util::h((string)$e['end_time']) ?></span>
            <?php endif; ?>
          </td>
          <td class="muted small"><?= Util::h((string)$e['venue']) ?></td>
          <td class="muted small"><?= Util::h((string)$e['organizer_names']) ?></td>
          <td>
            <a class="btn" href="<?= base_url('admin/event_view.php?event_id=' . (int)$e['id']) ?>">View</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3>Assign Organizer</h3>
    <form method="post" action="">
      <input type="hidden" name="action" value="assign_organizer">
      <div>
        <label>Event</label>
        <select name="event_id" required>
          <option value="">Select event</option>
          <?php foreach ($events as $e): ?>
            <option value="<?= (int)$e['id'] ?>">#<?= (int)$e['id'] ?> — <?= Util::h($e['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Organizer</label>
        <select name="organizer_id" required>
          <option value="">Select organizer</option>
          <?php foreach ($organizers as $o): ?>
            <option value="<?= (int)$o['id'] ?>"><?= Util::h($o['name']) ?> (<?= Util::h($o['email']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn" type="submit">Assign</button>
    </form>

    <p class="muted small">Need organizer accounts? Create them in <a href="<?= base_url('admin/users.php') ?>">Admin → Users</a>.</p>
    <p class="muted small" style="margin-top:8px;">Review incoming event requests from organizers in <a href="<?= base_url('admin/event_requests.php') ?>">Admin → Event requests</a>.</p>
  </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


