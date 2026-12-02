<?php
// FEATURE 3: a citizen sees all of their own reports and each current status.
require 'includes/init.php';
require_login();

$stmt = $pdo->prepare(
    'SELECT r.report_id, r.road_name, r.severity, r.status, r.created_at, a.area_name, d.type_name
     FROM reports r
     JOIN areas a ON a.area_id = r.area_id
     JOIN damage_types d ON d.type_id = r.type_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC, r.report_id DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$reports = $stmt->fetchAll();

$page_title = 'My reports';
require 'includes/header.php';
?>
<div class="page-head">
  <h1>My reports</h1>
  <a class="button" href="report_new.php">New report</a>
</div>

<?php if (!$reports): ?>
  <p class="card">You have not submitted any reports yet.</p>
<?php else: ?>
  <div class="table-scroll">
    <table>
      <thead>
        <tr><th>ID</th><th>Road</th><th>Area</th><th>Type</th><th>Severity</th><th>Status</th><th>Submitted</th></tr>
      </thead>
      <tbody>
        <?php foreach ($reports as $report): ?>
          <tr>
            <td><a href="report_view.php?id=<?= e($report['report_id']) ?>">#<?= e($report['report_id']) ?></a></td>
            <td><?= e($report['road_name']) ?></td>
            <td><?= e($report['area_name']) ?></td>
            <td><?= e($report['type_name']) ?></td>
            <td><?= severity_badge($report['severity']) ?></td>
            <td><?= status_badge($report['status']) ?></td>
            <td><?= e($report['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
