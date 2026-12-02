<?php
require 'includes/init.php';

$total    = $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
$resolved = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Resolved'")->fetchColumn();
$active   = $pdo->query("SELECT COUNT(*) FROM reports WHERE status IN ('Reported', 'Verified', 'In Progress')")->fetchColumn();

$page_title = 'Road Damage Reporting';
require 'includes/header.php';
?>
<section class="hero">
  <h1>Report road damage. Track the repair.</h1>
  <p>Tell the road authority about potholes and damaged roads, then follow each report until it is fixed.</p>
  <?php if (is_admin()): ?>
    <a class="button" href="admin.php">Open dashboard</a>
  <?php elseif (is_logged_in()): ?>
    <a class="button" href="report_new.php">Report road damage</a>
  <?php else: ?>
    <a class="button" href="register.php">Create an account</a>
    <a class="button secondary" href="login.php">Log in</a>
  <?php endif; ?>
</section>

<section class="stats">
  <div class="stat"><strong><?= e($total) ?></strong><span>Total reports</span></div>
  <div class="stat"><strong><?= e($active) ?></strong><span>Open</span></div>
  <div class="stat"><strong><?= e($resolved) ?></strong><span>Resolved</span></div>
</section>
<?php require 'includes/footer.php'; ?>
