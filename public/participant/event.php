<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('participant');
$user = Auth::user();

$eventId = (int)($_GET['event_id'] ?? 0);
if ($eventId <= 0) {
    Util::flashSet('err', 'Invalid event.');
    Util::redirect(base_url('participant/events.php'));
}

// Ensure event exists
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'published' LIMIT 1");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) {
    Util::flashSet('err', 'Event not found.');
    Util::redirect(base_url('participant/events.php'));
}

// Ensure participant is at least registered (any status)
$reg = $pdo->prepare("SELECT status FROM registrations WHERE event_id = ? AND participant_id = ? LIMIT 1");
$reg->execute([$eventId, $user['id']]);
$regRow = $reg->fetch();
if (!$regRow) {
    Util::flashSet('err', 'Please register for this event first.');
    Util::redirect(base_url('participant/events.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'toggle_check') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $checked = isset($_POST['checked']) && (int)$_POST['checked'] === 1 ? 1 : 0;

        $ins = $pdo->prepare("
            INSERT INTO participant_checklist_items (event_id, checklist_item_id, participant_id, checked, checked_at)
            VALUES (?, ?, ?, ?, CASE WHEN ? = 1 THEN NOW() ELSE NULL END)
            ON DUPLICATE KEY UPDATE
              checked = VALUES(checked),
              checked_at = CASE WHEN VALUES(checked) = 1 THEN NOW() ELSE NULL END
        ");
        $ins->execute([$eventId, $itemId, $user['id'], $checked, $checked]);

        Util::redirect(base_url('participant/event.php?event_id=' . $eventId));
    }

    if ($action === 'ask_question') {
        $q = trim((string)($_POST['question'] ?? ''));
        if ($q === '') {
            Util::flashSet('err', 'Please type your question.');
            Util::redirect(base_url('participant/event.php?event_id=' . $eventId));
        }

        $pdo->prepare("INSERT INTO event_questions (event_id, participant_id, question) VALUES (?, ?, ?)")
            ->execute([$eventId, $user['id'], $q]);

        Util::flashSet('ok', 'Question sent to organizer.');
        Util::redirect(base_url('participant/event.php?event_id=' . $eventId));
    }
}

$itemsStmt = $pdo->prepare("
    SELECT i.id, i.title,
           COALESCE(p.checked, 0) AS checked,
           p.checked_at
    FROM event_checklist_items i
    LEFT JOIN participant_checklist_items p
      ON p.event_id = i.event_id
     AND p.checklist_item_id = i.id
     AND p.participant_id = ?
    WHERE i.event_id = ?
    ORDER BY i.id ASC
");
$itemsStmt->execute([$user['id'], $eventId]);
$items = $itemsStmt->fetchAll();

$qStmt = $pdo->prepare("
    SELECT question, answer, asked_at, answered_at
    FROM event_questions
    WHERE event_id = ? AND participant_id = ?
    ORDER BY asked_at DESC
");
$qStmt->execute([$eventId, $user['id']]);
$questions = $qStmt->fetchAll();

$title = 'Participant · Event checklist';
require __DIR__ . '/../partials/header.php';
?>

<div class="card">
  <h2><?= Util::h($event['title']) ?></h2>
  <p class="muted small">
    <?= Util::h($event['start_date']) ?> → <?= Util::h($event['end_date']) ?> · <?= Util::h((string)$event['venue']) ?><br>
    Your personal checklist for this event.
  </p>
  <p class="muted small"><a href="<?= base_url('participant/events.php') ?>">← Back to events</a></p>
</div>

<div class="card" style="margin-top:16px">
  <h3>Checklist for you</h3>
  <?php if (!$items): ?>
    <p class="muted small">No checklist items have been defined for this event yet.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Done</th>
          <th>Item</th>
          <th>Completed at</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td style="width:80px;">
            <form method="post" action="" style="margin:0; display:flex; justify-content:center;">
              <input type="hidden" name="action" value="toggle_check">
              <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
              <input type="hidden" name="checked" value="<?= $item['checked'] ? '0' : '1' ?>">
              <button class="btn" type="submit" style="padding:6px 10px; min-width:0;">
                <?= $item['checked'] ? '✓' : '○' ?>
              </button>
            </form>
          </td>
          <td><?= Util::h($item['title']) ?></td>
          <td class="muted small"><?= $item['checked'] ? Util::h((string)$item['checked_at']) : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card" style="margin-top:16px">
  <h3>Ask a question</h3>
  <p class="muted small">Send a query to the organizer of this event. You can see replies below.</p>
  <form method="post" action="">
    <input type="hidden" name="action" value="ask_question">
    <div>
      <label>Your question</label>
      <textarea name="question" placeholder="Type your query..." required></textarea>
    </div>
    <button class="btn primary" type="submit">Send</button>
  </form>

  <hr style="border:0;border-top:1px solid var(--border);margin:14px 0">

  <h3>Your questions & replies</h3>
  <?php if (!$questions): ?>
    <p class="muted small">No questions yet.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr><th>Question</th><th>Asked</th><th>Reply</th><th>Replied</th></tr>
      </thead>
      <tbody>
      <?php foreach ($questions as $q): ?>
        <tr>
          <td><?= Util::h($q['question']) ?></td>
          <td class="muted small"><?= Util::h($q['asked_at']) ?></td>
          <td><?= $q['answer'] ? Util::h($q['answer']) : '<span class="muted small">No reply yet</span>' ?></td>
          <td class="muted small"><?= $q['answered_at'] ? Util::h($q['answered_at']) : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


