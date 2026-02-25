<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('organizer');
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $prefDate = (string)($_POST['preferred_date'] ?? '');
    $prefStart = (string)($_POST['preferred_start_time'] ?? '');
    $prefEnd = (string)($_POST['preferred_end_time'] ?? '');
    $prefVenue = trim((string)($_POST['preferred_venue'] ?? ''));

    if ($title === '') {
        Util::flashSet('err', 'Title is required.');
        Util::redirect(base_url('organizer/event_request_new.php'));
    }

    $stmt = $pdo->prepare("
        INSERT INTO event_requests (organizer_id, title, description, preferred_date, preferred_start_time, preferred_end_time, preferred_venue)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $user['id'],
        $title,
        $description !== '' ? $description : null,
        $prefDate !== '' ? $prefDate : null,
        $prefStart !== '' ? $prefStart : null,
        $prefEnd !== '' ? $prefEnd : null,
        $prefVenue !== '' ? $prefVenue : null,
    ]);

    Util::flashSet('ok', 'Event request submitted to admin.');
    Util::redirect(base_url('organizer/event_requests.php'));
}

$title = 'Organizer · Request Event';
require __DIR__ . '/../partials/header.php';
?>

<div class="card">
  <h2>Request a new event</h2>
  <p class="muted small">Submit your proposed event to Admin. Admin will confirm the final date, time, and venue.</p>

  <form method="post" action="">
    <div>
      <label>Event title</label>
      <input name="title" required>
    </div>
    <div>
      <label>Description / agenda</label>
      <textarea name="description"></textarea>
    </div>
    <div class="split">
      <div style="flex:1">
        <label>Preferred date</label>
        <input type="date" name="preferred_date">
      </div>
      <div style="flex:1">
        <label>Preferred venue</label>
        <input name="preferred_venue">
      </div>
    </div>
    <div class="split">
      <div style="flex:1">
        <label>Preferred start time</label>
        <input type="time" name="preferred_start_time">
      </div>
      <div style="flex:1">
        <label>Preferred end time</label>
        <input type="time" name="preferred_end_time">
      </div>
    </div>
    <button class="btn primary" type="submit">Submit request</button>
  </form>
  <p class="muted small" style="margin-top:10px;">You can track the status of your requests in <a href="<?= base_url('organizer/event_requests.php') ?>">My event requests</a>.</p>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


