<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Auth;
use App\Util;

if (Auth::check()) {
    Util::redirect(base_url('dashboard.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        Util::flashSet('err', 'All fields are required.');
        Util::redirect(base_url('register.php'));
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Util::flashSet('err', 'Invalid email address.');
        Util::redirect(base_url('register.php'));
    }

    if (strlen($password) < 8) {
        Util::flashSet('err', 'Password must be at least 8 characters.');
        Util::redirect(base_url('register.php'));
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        Util::flashSet('err', 'Email already exists.');
        Util::redirect(base_url('register.php'));
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare("INSERT INTO users (name, email, role, password_hash) VALUES (?, ?, 'participant', ?)");
    $ins->execute([$name, $email, $hash]);

    Util::flashSet('ok', 'Account created. Please login.');
    Util::redirect(base_url('login.php'));
}

$title = 'Register';
require __DIR__ . '/partials/header.php';
?>

<div class="grid">
  <div class="card">
    <h2>Participant Registration</h2>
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
      <button class="btn primary" type="submit">Create account</button>
    </form>
    <p class="muted small">Already have an account? <a href="<?= base_url('login.php') ?>">Login</a>.</p>
  </div>

  <div class="card">
    <h3>Note</h3>
    <p class="muted small">Organizer accounts are created by the Admin.</p>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>


