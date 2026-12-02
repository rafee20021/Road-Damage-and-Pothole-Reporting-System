<?php
// FEATURE 3: report details and status history (visible to the owner and admins).
// FEATURE 4: admins can change the status here; each change is saved in the history.
require 'includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT r.*, a.area_name, a.city, d.type_name, u.full_name AS reporter
     FROM reports r
     JOIN areas a ON a.area_id = r.area_id
     JOIN damage_types d ON d.type_id = r.type_id
     JOIN users u ON u.user_id = r.user_id
     WHERE r.report_id = ?'
);
$stmt->execute([$id]);
$report = $stmt->fetch();

if (!$report) {
    http_response_code(404);
    exit('Report not found.');
}
if (!is_admin() && (int) $report['user_id'] !== $_SESSION['user_id']) {
    http_response_code(403);
    exit('Access denied: you can only view your own reports.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    verify_csrf();

    $new_status = $_POST['status'] ?? '';
    $remark     = trim($_POST['remark'] ?? '');

    if (!in_array($new_status, STATUSES, true)) {
        $error = 'Select a valid status.';
    } elseif ($new_status === $report['status']) {
        $error = 'The report already has this status.';
    } elseif (mb_strlen($remark) > 255) {
        $error = 'Remark is too long (up to 255 characters).';
    } else {
        // Both writes succeed together or not at all.
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare('UPDATE reports SET status = ? WHERE report_id = ? AND status = ?');
            $update->execute([$new_status, $id, $report['status']]);

            if ($update->rowCount() === 1) {
                $history = $pdo->prepare(
                    'INSERT INTO status_updates (report_id, changed_by, old_status, new_status, remark)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $history->execute([$id, $_SESSION['user_id'], $report['status'], $new_status, $remark === '' ? null : $remark]);
                flash('Status updated.');
            } else {
                flash('Another admin changed this report first. Please check the latest status.');
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        redirect('report_view.php?id=' . $id);
    }
}

$stmt = $pdo->prepare(
    'SELECT s.old_status, s.new_status, s.remark, s.updated_at, u.full_name AS admin_name
     FROM status_updates s
     JOIN users u ON u.user_id = s.changed_by
     WHERE s.report_id = ?
     ORDER BY s.updated_at DESC, s.update_id DESC'
);
$stmt->execute([$id]);
$history = $stmt->fetchAll();

$page_title = 'Report #' . $id;
require 'includes/header.php';
?>
<div class="page-head">
  <h1>Report #<?= e($id) ?></h1>
  <?= status_badge($report['status']) ?>
</div>

<div class="grid-two">
  <section class="card">
    <h2><?= e($report['road_name']) ?></h2>
    <dl class="details">
      <dt>Area</dt><dd><?= e($report['area_name'] . ', ' . $report['city']) ?></dd>
      <?php if ($report['landmark']): ?>
        <dt>Landmark</dt><dd><?= e($report['landmark']) ?></dd>
      <?php endif; ?>
      <dt>Damage type</dt><dd><?= e($report['type_name']) ?></dd>
      <dt>Severity</dt><dd><?= severity_badge($report['severity']) ?></dd>
      <dt>Reported by</dt><dd><?= e($report['reporter']) ?></dd>
      <dt>Submitted</dt><dd><?= e($report['created_at']) ?></dd>
      <dt>Description</dt><dd><?= nl2br(e($report['description'])) ?></dd>
    </dl>
    <?php if ($report['photo_path']): ?>
      <img class="report-photo" src="<?= e($report['photo_path']) ?>" alt="Photo of the road damage">
    <?php endif; ?>
  </section>

  <div>
    <?php if (is_admin()): ?>
      <section class="card">
        <h2>Update status</h2>
        <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <label>New status
            <select name="status" required>
              <?php foreach (STATUSES as $status): ?>
                <option <?= $status === $report['status'] ? 'selected' : '' ?>><?= e($status) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Remark (optional) <input type="text" name="remark" maxlength="255"></label>
          <button class="button" type="submit">Save</button>
        </form>
      </section>
    <?php endif; ?>

    <section class="card">
      <h2>Status history</h2>
      <?php if (!$history): ?>
        <p class="muted">No updates yet. The report is waiting for review.</p>
      <?php else: ?>
        <ul class="timeline">
          <?php foreach ($history as $item): ?>
            <li>
              <strong><?= e($item['old_status']) ?> → <?= e($item['new_status']) ?></strong>
              <?php if ($item['remark']): ?><p><?= e($item['remark']) ?></p><?php endif; ?>
              <small><?= e($item['updated_at']) ?> by <?= e($item['admin_name']) ?></small>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
