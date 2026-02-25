<?php
declare(strict_types=1);

use App\Auth;
use App\Util;

$user = Auth::user();
$flash = Util::flashGet();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($title) ? Util::h($title) : 'Event & Certificate System' ?></title>
  <link rel="stylesheet" href="<?= base_url('assets/styles.css') ?>">
  <script defer src="<?= base_url('assets/app.js') ?>"></script>
</head>
<body>
  <div class="container">
    <div class="nav">
      <div class="brand"><a href="<?= base_url('index.php') ?>">EventCart</a></div>
      <div class="links">
        <?php if ($user): ?>
          <span class="pill"><?= Util::h($user['role']) ?></span>
          <span class="muted small"><?= Util::h($user['name']) ?></span>
          <a class="btn" href="<?= base_url('dashboard.php') ?>">Dashboard</a>
          <a class="btn danger" href="<?= base_url('logout.php') ?>">Logout</a>
        <?php else: ?>
          <a class="btn" href="<?= base_url('login.php') ?>">Login</a>
          <a class="btn primary" href="<?= base_url('register.php') ?>">Register</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="flash <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>">
        <?= Util::h($flash['msg']) ?>
      </div>
    <?php endif; ?>


