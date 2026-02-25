<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Util;

$cert = trim((string)($_GET['cert'] ?? ''));
$row = null;

if ($cert !== '') {
    $stmt = $pdo->prepare("
        SELECT c.cert_uid, c.category, c.issued_at,
               e.title AS event_title, e.start_date, e.end_date, e.venue,
               u.name AS user_name, u.email AS user_email
        FROM certificates c
        JOIN events e ON e.id = c.event_id
        JOIN users u ON u.id = c.user_id
        WHERE c.cert_uid = ?
        LIMIT 1
    ");
    $stmt->execute([$cert]);
    $row = $stmt->fetch() ?: null;
}

$title = 'Verify Certificate';
require __DIR__ . '/partials/header.php';
?>

<div class="grid">
  <div class="card">
    <h2>Verify Certificate</h2>
    <form method="get" action="">
      <div>
        <label>Certificate ID</label>
        <input name="cert" value="<?= Util::h($cert) ?>" placeholder="CERT-..." required>
      </div>
      <button class="btn primary" type="submit">Verify</button>
    </form>
  </div>

  <div class="card">
    <h3>Result</h3>
    <?php if ($cert === ''): ?>
      <p class="muted">Enter a certificate ID to verify.</p>
    <?php elseif (!$row): ?>
      <p class="pill bad">Not found</p>
      <p class="muted small">No certificate matched that ID.</p>
    <?php else: ?>
      <p class="pill ok">Valid</p>
      <table>
        <tr><th>Certificate ID</th><td><?= Util::h($row['cert_uid']) ?></td></tr>
        <tr><th>Name</th><td><?= Util::h($row['user_name']) ?></td></tr>
        <tr><th>Email</th><td><?= Util::h($row['user_email']) ?></td></tr>
        <tr><th>Event</th><td><?= Util::h($row['event_title']) ?></td></tr>
        <tr><th>Venue</th><td><?= Util::h((string)$row['venue']) ?></td></tr>
        <tr><th>Dates</th><td><?= Util::h($row['start_date']) ?> to <?= Util::h($row['end_date']) ?></td></tr>
        <tr><th>Category</th><td><?= Util::h($row['category']) ?></td></tr>
        <tr><th>Issued at</th><td><?= Util::h($row['issued_at']) ?></td></tr>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>


