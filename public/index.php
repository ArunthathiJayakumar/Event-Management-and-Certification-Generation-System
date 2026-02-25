<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Auth;
use App\Util;

if (Auth::check()) {
    Util::redirect(base_url('dashboard.php'));
}

$title = 'Welcome';
require __DIR__ . '/partials/header.php';
?>

<div class="hero">
  <div>
    <div class="hero-sub">
      <span class="pill ok">Digital events</span>
      <span class="pill warn">Automated certificates</span>
      <span class="pill">QR verification</span>
    </div>
    <h1>Event Management &amp; Smart Certificate Platform</h1>
    <p class="muted">Streamline registrations, attendance, results, and tamper‑proof PDF certificates for hackathons, workshops, fests, and competitions.</p>
  </div>
  <div class="split">
    <a class="btn primary" href="<?= base_url('register.php') ?>">Get started as participant</a>
    <a class="btn" href="<?= base_url('login.php') ?>">Login</a>
    <a class="btn" href="<?= base_url('verify.php') ?>">Verify certificate</a>
  </div>
</div>

<div class="grid">
  <div class="card">
    <h2>Role‑based access</h2>
    <ul class="muted">
      <li><b>Admin</b>: create events, onboard organizers, monitor certificates</li>
      <li><b>Organizer</b>: approve registrations, capture attendance, declare results</li>
      <li><b>Participant</b>: self‑register, track status, download certificates</li>
    </ul>
  </div>
  <div class="card">
    <h2>Secure digital certificates</h2>
    <p class="muted">PDF certificates are generated on demand with unique IDs and optional QR codes that open a public verification page, helping prevent duplication and forgery.</p>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

