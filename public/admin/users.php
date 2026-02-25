<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role = (string)($_POST['role'] ?? 'organizer');

    if ($name === '' || $email === '' || $password === '') {
        Util::flashSet('err', 'All fields are required.');
        Util::redirect(base_url('admin/users.php'));
    }
    if (!in_array($role, ['organizer'], true)) {
        Util::flashSet('err', 'Only organizer accounts can be created here.');
        Util::redirect(base_url('admin/users.php'));
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        Util::flashSet('err', 'Email already exists.');
        Util::redirect(base_url('admin/users.php'));
    }

    $pdo->prepare("INSERT INTO users (name, email, role, password_hash) VALUES (?, ?, ?, ?)")
        ->execute([$name, $email, $role, password_hash($password, PASSWORD_DEFAULT)]);

    Util::flashSet('ok', 'User created.');
    Util::redirect(base_url('admin/users.php'));
}

$users = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC")->fetchAll();

$title = 'Admin · Users';
require __DIR__ . '/../partials/header.php';
?>

<div class="grid">
  <div class="card">
    <h2>Users</h2>
    <table>
      <thead>
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><?= Util::h($u['name']) ?></td>
          <td class="muted small"><?= Util::h($u['email']) ?></td>
          <td><span class="pill"><?= Util::h($u['role']) ?></span></td>
          <td class="muted small"><?= Util::h($u['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p class="muted small"><a href="<?= base_url('admin/events.php') ?>">← Back to Events</a></p>
  </div>

  <div class="card">
    <h3>Create Organizer</h3>
    <form method="post" action="">
      <div>
        <label>Full name</label>
        <input name="name" required>
      </div>
      <div>
        <label>Email</label>
        <input type="email" name="email" required>
      </div>
      <div>
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <input type="hidden" name="role" value="organizer">
      <button class="btn primary" type="submit">Create</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>


