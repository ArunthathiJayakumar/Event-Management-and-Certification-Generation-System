<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Util;

// Setup helper to create / reset demo users + a sample event.
// You can run this again if demo passwords stop working.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();
    try {
        // Upsert demo users (reset passwords if they already exist)
        $ins = $pdo->prepare("
            INSERT INTO users (name, email, role, password_hash)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
              name = VALUES(name),
              role = VALUES(role),
              password_hash = VALUES(password_hash)
        ");

        $ins->execute(['Admin User', 'admin@example.com', 'admin', password_hash('Admin@12345', PASSWORD_DEFAULT)]);
        $ins->execute(['Default Organizer', 'org@example.com', 'organizer', password_hash('Org@12345', PASSWORD_DEFAULT)]);
        $ins->execute(['Participant One', 'p1@example.com', 'participant', password_hash('User@12345', PASSWORD_DEFAULT)]);

        // Fetch IDs after upsert
        $adminId = (int)$pdo->query("SELECT id FROM users WHERE email = 'admin@example.com' LIMIT 1")->fetch()['id'];
        $orgId = (int)$pdo->query("SELECT id FROM users WHERE email = 'org@example.com' LIMIT 1")->fetch()['id'];
        $p1Id = (int)$pdo->query("SELECT id FROM users WHERE email = 'p1@example.com' LIMIT 1")->fetch()['id'];

        // Create or reuse sample event
        $existingEvent = $pdo->prepare("SELECT id FROM events WHERE title = ? AND created_by = ? LIMIT 1");
        $existingEvent->execute(['Sample Workshop', $adminId]);
        $eventIdRow = $existingEvent->fetch();

        if ($eventIdRow) {
            $eventId = (int)$eventIdRow['id'];
        } else {
            $ev = $pdo->prepare("INSERT INTO events (title, description, start_date, end_date, venue, status, created_by) VALUES (?, ?, CURDATE(), CURDATE(), ?, 'published', ?)");
            $ev->execute(['Sample Workshop', 'Demo event for testing the system.', 'Main Auditorium', $adminId]);
            $eventId = (int)$pdo->lastInsertId();
        }

        // Ensure organizer assigned
        $pdo->prepare("INSERT IGNORE INTO event_organizers (event_id, organizer_id) VALUES (?, ?)")->execute([$eventId, $orgId]);

        // Pre-create an approved registration + attendance + result so certificates can be tested immediately
        $pdo->prepare("
            INSERT INTO registrations (event_id, participant_id, status, approved_by, approved_at)
            VALUES (?, ?, 'approved', ?, NOW())
            ON DUPLICATE KEY UPDATE status = VALUES(status), approved_by = VALUES(approved_by), approved_at = VALUES(approved_at)
        ")->execute([$eventId, $p1Id, $orgId]);

        $pdo->prepare("
            INSERT INTO attendance (event_id, participant_id, present, marked_by)
            VALUES (?, ?, 1, ?)
            ON DUPLICATE KEY UPDATE present = VALUES(present), marked_by = VALUES(marked_by), marked_at = NOW()
        ")->execute([$eventId, $p1Id, $orgId]);

        $pdo->prepare("
            INSERT INTO results (event_id, participant_id, category, position, declared_by)
            VALUES (?, ?, 'Participation', NULL, ?)
            ON DUPLICATE KEY UPDATE category = VALUES(category), declared_by = VALUES(declared_by), declared_at = NOW()
        ")->execute([$eventId, $p1Id, $orgId]);

        $pdo->commit();
        Util::flashSet('ok', 'Setup complete. Demo users reset. You can now login with the demo credentials.');
        Util::redirect(base_url('login.php'));
    } catch (Throwable $e) {
        $pdo->rollBack();
        Util::flashSet('err', 'Setup failed: ' . $e->getMessage());
        Util::redirect(base_url('setup.php'));
    }
}

$title = 'Setup';
require __DIR__ . '/partials/header.php';
?>

<div class="card">
  <h2>One-time setup</h2>
  <p class="muted">This will (re)create demo users + a sample event. You can run this again if the demo passwords stop working.</p>
  <form method="post" action="">
    <button class="btn primary" type="submit" onclick="return confirmAction('Create demo data now?');">Run setup</button>
  </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>


