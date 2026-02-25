<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('organizer');
$user = Auth::user();

$eventId = (int)($_GET['event_id'] ?? 0);
if ($eventId <= 0) {
    Util::flashSet('err', 'Invalid event.');
    Util::redirect(base_url('organizer/events.php'));
}

// Ensure organizer is assigned
$chk = $pdo->prepare("SELECT 1 FROM event_organizers WHERE event_id = ? AND organizer_id = ? LIMIT 1");
$chk->execute([$eventId, $user['id']]);
if (!$chk->fetch()) {
    http_response_code(403);
    echo "Forbidden";
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) {
    Util::flashSet('err', 'Event not found.');
    Util::redirect(base_url('organizer/events.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'reply_question') {
        $qid = (int)($_POST['question_id'] ?? 0);
        $answer = trim((string)($_POST['answer'] ?? ''));

        if ($qid <= 0) {
            Util::flashSet('err', 'Invalid question.');
            Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
        }
        if ($answer === '') {
            Util::flashSet('err', 'Reply cannot be empty.');
            Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
        }

        $pdo->prepare("
            UPDATE event_questions
            SET answer = ?, answered_at = NOW(), answered_by = ?
            WHERE id = ? AND event_id = ?
        ")->execute([$answer, $user['id'], $qid, $eventId]);

        Util::flashSet('ok', 'Reply saved.');
        Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
    }

    if ($action === 'approve_reg' || $action === 'reject_reg') {
        $regId = (int)($_POST['reg_id'] ?? 0);
        $newStatus = $action === 'approve_reg' ? 'approved' : 'rejected';
        $up = $pdo->prepare("UPDATE registrations SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND event_id = ?");
        $up->execute([$newStatus, $user['id'], $regId, $eventId]);
        Util::flashSet('ok', 'Registration updated.');
        Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
    }

    if ($action === 'mark_attendance') {
        $pid = (int)($_POST['participant_id'] ?? 0);
        $present = (int)($_POST['present'] ?? 0) ? 1 : 0;
        $pdo->prepare("
            INSERT INTO attendance (event_id, participant_id, present, marked_by)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE present = VALUES(present), marked_by = VALUES(marked_by), marked_at = NOW()
        ")->execute([$eventId, $pid, $present, $user['id']]);

        Util::flashSet('ok', 'Attendance saved.');
        Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
    }

    if ($action === 'set_result') {
        $pid = (int)($_POST['participant_id'] ?? 0);
        $category = (string)($_POST['category'] ?? 'Participation');
        $position = trim((string)($_POST['position'] ?? ''));
        if (!in_array($category, ['Winner','Runner','Participation'], true)) {
            Util::flashSet('err', 'Invalid category.');
            Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
        }

        $posVal = $position === '' ? null : (int)$position;
        $pdo->prepare("
            INSERT INTO results (event_id, participant_id, category, position, declared_by)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE category = VALUES(category), position = VALUES(position), declared_by = VALUES(declared_by), declared_at = NOW()
        ")->execute([$eventId, $pid, $category, $posVal, $user['id']]);

        Util::flashSet('ok', 'Result saved.');
        Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
    }

    if ($action === 'bulk_participation') {
        // Create Participation results for those present, approved, and missing results
        $pdo->prepare("
            INSERT INTO results (event_id, participant_id, category, position, declared_by)
            SELECT r.event_id, r.participant_id, 'Participation', NULL, ?
            FROM registrations r
            JOIN attendance a ON a.event_id = r.event_id AND a.participant_id = r.participant_id
            LEFT JOIN results res ON res.event_id = r.event_id AND res.participant_id = r.participant_id
            WHERE r.event_id = ? AND r.status = 'approved' AND a.present = 1 AND res.id IS NULL
        ")->execute([$user['id'], $eventId]);

        Util::flashSet('ok', 'Participation results created for eligible attendees.');
        Util::redirect(base_url('organizer/event.php?event_id=' . $eventId));
    }
}

$pending = $pdo->prepare("
    SELECT r.id AS reg_id, u.id AS participant_id, u.name, u.email, r.status, r.registered_at
    FROM registrations r
    JOIN users u ON u.id = r.participant_id
    WHERE r.event_id = ? AND r.status = 'pending'
    ORDER BY r.id DESC
");
$pending->execute([$eventId]);
$pendingRows = $pending->fetchAll();

$approved = $pdo->prepare("
    SELECT u.id AS participant_id, u.name, u.email,
           COALESCE(a.present, 0) AS present,
           res.category, res.position
    FROM registrations r
    JOIN users u ON u.id = r.participant_id
    LEFT JOIN attendance a ON a.event_id = r.event_id AND a.participant_id = r.participant_id
    LEFT JOIN results res ON res.event_id = r.event_id AND res.participant_id = r.participant_id
    WHERE r.event_id = ? AND r.status = 'approved'
    ORDER BY u.name ASC
");
$approved->execute([$eventId]);
$approvedRows = $approved->fetchAll();

$qStmt = $pdo->prepare("
    SELECT q.id, q.question, q.answer, q.asked_at, q.answered_at,
           u.name AS participant_name, u.email AS participant_email
    FROM event_questions q
    JOIN users u ON u.id = q.participant_id
    WHERE q.event_id = ?
    ORDER BY q.asked_at DESC
");
$qStmt->execute([$eventId]);
$questions = $qStmt->fetchAll();

$title = 'Organizer · Manage Event';
require __DIR__ . '/../partials/header.php';
?>

<div class="card">
  <h2>Manage Event #<?= (int)$event['id'] ?> — <?= Util::h($event['title']) ?></h2>
  <p class="muted small"><?= Util::h($event['start_date']) ?> → <?= Util::h($event['end_date']) ?> · <?= Util::h((string)$event['venue']) ?></p>
  <div class="split">
    <a class="btn" href="<?= base_url('organizer/events.php') ?>">← My events</a>
    <form method="post" action="" style="margin:0">
      <input type="hidden" name="action" value="bulk_participation">
      <button class="btn" type="submit" onclick="return confirmAction('Create Participation results for all present attendees without results?');">Auto Participation</button>
    </form>
  </div>
</div>

<div class="grid">
  <div class="card">
    <h3>Pending registrations (<?= count($pendingRows) ?>)</h3>
    <table>
      <thead><tr><th>Participant</th><th>Requested</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($pendingRows as $r): ?>
        <tr>
          <td>
            <?= Util::h($r['name']) ?><br>
            <span class="muted small"><?= Util::h($r['email']) ?></span>
          </td>
          <td class="muted small"><?= Util::h($r['registered_at']) ?></td>
          <td>
            <div class="split">
              <form method="post" action="" style="margin:0">
                <input type="hidden" name="action" value="approve_reg">
                <input type="hidden" name="reg_id" value="<?= (int)$r['reg_id'] ?>">
                <button class="btn primary" type="submit">Approve</button>
              </form>
              <form method="post" action="" style="margin:0">
                <input type="hidden" name="action" value="reject_reg">
                <input type="hidden" name="reg_id" value="<?= (int)$r['reg_id'] ?>">
                <button class="btn danger" type="submit" onclick="return confirmAction('Reject this registration?');">Reject</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3>Approved participants (<?= count($approvedRows) ?>)</h3>
    <table>
      <thead>
        <tr><th>Participant</th><th>Attendance</th><th>Result</th><th>Certificate</th></tr>
      </thead>
      <tbody>
      <?php foreach ($approvedRows as $r): ?>
        <?php
          $cat = (string)($r['category'] ?? 'Participation');
          $hasResult = $r['category'] !== null;
          $isPresent = (int)$r['present'] === 1;
          $canGenerate = $isPresent && $hasResult;
        ?>
        <tr>
          <td>
            <?= Util::h($r['name']) ?><br>
            <span class="muted small"><?= Util::h($r['email']) ?></span>
          </td>
          <td>
            <form method="post" action="" style="margin:0">
              <input type="hidden" name="action" value="mark_attendance">
              <input type="hidden" name="participant_id" value="<?= (int)$r['participant_id'] ?>">
              <select name="present" onchange="this.form.submit()" style="min-width:140px">
                <option value="0" <?= ((int)$r['present'] === 0) ? 'selected' : '' ?>>Absent</option>
                <option value="1" <?= ((int)$r['present'] === 1) ? 'selected' : '' ?>>Present</option>
              </select>
              <div class="muted small">Auto-save</div>
            </form>
          </td>
          <td>
            <form method="post" action="" style="margin:0">
              <input type="hidden" name="action" value="set_result">
              <input type="hidden" name="participant_id" value="<?= (int)$r['participant_id'] ?>">
              <select name="category" style="min-width:170px">
                <option value="Participation" <?= $cat === 'Participation' ? 'selected' : '' ?>>Participation</option>
                <option value="Runner" <?= $cat === 'Runner' ? 'selected' : '' ?>>Runner</option>
                <option value="Winner" <?= $cat === 'Winner' ? 'selected' : '' ?>>Winner</option>
              </select>
              <input name="position" placeholder="Position (optional)" style="min-width:170px" value="<?= Util::h((string)($r['position'] ?? '')) ?>">
              <button class="btn" type="submit">Save</button>
            </form>
          </td>
          <td>
            <span class="muted small">Admin will generate certificates after results.</span>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3>Participant queries (<?= count($questions) ?>)</h3>
    <p class="muted small">Reply to participant questions for this event.</p>
    <?php if (!$questions): ?>
      <p class="muted small">No queries yet.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>Participant</th><th>Question</th><th>Asked</th><th>Reply</th></tr>
        </thead>
        <tbody>
        <?php foreach ($questions as $q): ?>
          <tr>
            <td>
              <?= Util::h($q['participant_name']) ?><br>
              <span class="muted small"><?= Util::h($q['participant_email']) ?></span>
            </td>
            <td><?= Util::h($q['question']) ?></td>
            <td class="muted small"><?= Util::h($q['asked_at']) ?></td>
            <td>
              <form method="post" action="" style="margin:0; display:grid; gap:8px;">
                <input type="hidden" name="action" value="reply_question">
                <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                <textarea name="answer" placeholder="Type reply..." required><?= Util::h((string)($q['answer'] ?? '')) ?></textarea>
                <button class="btn primary" type="submit">Save reply</button>
                <?php if ($q['answered_at']): ?>
                  <div class="muted small">Last replied: <?= Util::h($q['answered_at']) ?></div>
                <?php endif; ?>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


