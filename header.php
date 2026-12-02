<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'Road Damage Reporting') ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
  <div class="wrap nav">
    <a class="brand" href="index.php">RoadReport</a>
    <nav>
      <?php if (is_logged_in()): ?>
        <?php if (is_admin()): ?>
          <a href="admin.php">Dashboard</a>
        <?php else: ?>
          <a href="report_new.php">New report</a>
          <a href="my_reports.php">My reports</a>
        <?php endif; ?>
        <form class="inline" method="post" action="logout.php">
          <?= csrf_field() ?>
          <button class="link-button" type="submit">Log out (<?= e($_SESSION['full_name']) ?>)</button>
        </form>
      <?php else: ?>
        <a href="login.php">Log in</a>
        <a href="register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap">
<?php if (!empty($_SESSION['flash'])): ?>
  <p class="alert success"><?= e($_SESSION['flash']) ?></p>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
