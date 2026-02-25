<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Auth;
use App\Util;

if (Auth::check()) {
    Util::redirect(base_url('dashboard.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        Util::flashSet('err', 'Email and password are required.');
        Util::redirect(base_url('login.php'));
    }

    if (!Auth::login($pdo, $email, $password)) {
        Util::flashSet('err', 'Invalid credentials.');
        Util::redirect(base_url('login.php'));
    }

    Util::redirect(base_url('dashboard.php'));
}

$title = 'Login';
require __DIR__ . '/partials/header.php';
?>

<div class="grid">
  <div class="card">
    <h2>Login</h2>
    <form method="post" action="">
      <div>
        <label>Email</label>
        <input type="email" name="email" required>
      </div>
      <div>
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button class="btn primary" type="submit">Login</button>
    </form>
    <p class="muted small">Don’t have an account? <a href="<?= base_url('register.php') ?>">Register as participant</a>.</p>
  </div>

  
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>


