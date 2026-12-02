<?php
// FEATURE 4: admin dashboard with a count per status and filters for all reports.
require 'includes/init.php';
require_admin();

// Count of reports for each status.
$counts = array_fill_keys(STATUSES, 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM reports GROUP BY status') as $row) {
    $counts[$row['status']] = $row['total'];
}

$areas = $pdo->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll();

// Build the WHERE clause from whichever filters were chosen.
$filter_status   = $_GET['status'] ?? '';
$filter_severity = $_GET['severity'] ?? '';
$filter_area     = $_GET['area_id'] ?? '';

$where = [];
$params = [];
if ($filter_status !== '') {
    $where[] = 'r.status = ?';
    $params[] = $filter_status;
}
if ($filter_severity !== '') {
    $where[] = 'r.severity = ?';
    $params[] = $filter_severity;
}
if ($filter_area !== '') {
    $where[] = 'r.area_id = ?';
    $params[] = (int) $filter_area;
}

$sql = 'SELECT r.report_id, r.road_name, r.severity, r.status, r.created_at,
               a.area_name, d.type_name, u.full_name AS reporter
        FROM reports r
        JOIN areas a ON a.area_id = r.area_id
        JOIN damage_types d ON d.type_id = r.type_id
        JOIN users u ON u.user_id = r.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY r.created_at DESC, r.report_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$page_title = 'Admin dashboard';
require 'includes/header.php';
?>
<h1>Admin dashboard</h1>

<section class="stats five">
  <?php foreach ($counts as $status => $count): ?>
    <div class="stat"><strong><?= e($count) ?></strong><span><?= e($status) ?></span></div>
  <?php endforeach; ?>
</section>

<form class="filters card" method="get">
  <label>Status
    <select name="status">
      <option value="">All</option>
      <?php foreach (STATUSES as $status): ?>
        <option <?= $filter_status === $status ? 'selected' : '' ?>><?= e($status) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Severity
    <select name="severity">
      <option value="">All</option>
      <?php foreach (SEVERITIES as $severity): ?>
        <option <?= $filter_severity === $severity ? 'selected' : '' ?>><?= e($severity) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Area
    <select name="area_id">
      <option value="">All</option>
      <?php foreach ($areas as $area): ?>
        <option value="<?= e($area['area_id']) ?>" <?= $filter_area === (string) $area['area_id'] ? 'selected' : '' ?>><?= e($area['area_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="button" type="submit">Filter</button>
  <a class="button secondary" href="admin.php">Clear</a>
</form>

<?php if (!$reports): ?>
  <p class="card">No reports match these filters.</p>
<?php else: ?>
  <div class="table-scroll">
    <table>
      <thead>
        <tr><th>ID</th><th>Road</th><th>Area</th><th>Type</th><th>Severity</th><th>Status</th><th>Reported by</th><th>Submitted</th></tr>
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
            <td><?= e($report['reporter']) ?></td>
            <td><?= e($report['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
