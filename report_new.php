<?php
// FEATURE 2: a logged-in citizen submits a road damage report with an optional photo.
require 'includes/init.php';
require_login();

$areas = $pdo->query('SELECT area_id, area_name, city FROM areas ORDER BY area_name')->fetchAll();
$types = $pdo->query('SELECT type_id, type_name FROM damage_types ORDER BY type_id')->fetchAll();

$errors = [];
$form = ['area_id' => '', 'type_id' => '', 'road_name' => '', 'landmark' => '', 'description' => '', 'severity' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($form as $field => $unused) {
        $form[$field] = trim($_POST[$field] ?? '');
    }

    if (!in_array($form['area_id'], array_map('strval', array_column($areas, 'area_id')), true)) {
        $errors[] = 'Select an area.';
    }
    if (!in_array($form['type_id'], array_map('strval', array_column($types, 'type_id')), true)) {
        $errors[] = 'Select a damage type.';
    }
    if ($form['road_name'] === '' || mb_strlen($form['road_name']) > 150) {
        $errors[] = 'Enter the road name (up to 150 characters).';
    }
    if (mb_strlen($form['landmark']) > 150) {
        $errors[] = 'Landmark is too long (up to 150 characters).';
    }
    if ($form['description'] === '') {
        $errors[] = 'Describe the damage.';
    }
    if (!in_array($form['severity'], SEVERITIES, true)) {
        $errors[] = 'Select a severity.';
    }

    // Photo upload is optional. The real file content is checked with
    // getimagesize(), and the saved name is random so it cannot be guessed or abused.
    $photo_path = null;
    $photo = $_FILES['photo'] ?? null;
    if ($photo && $photo['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $info = $photo['error'] === UPLOAD_ERR_OK ? @getimagesize($photo['tmp_name']) : false;

        if ($photo['error'] === UPLOAD_ERR_INI_SIZE || $photo['error'] === UPLOAD_ERR_FORM_SIZE
            || $photo['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Photo must be 5 MB or smaller.';
        } elseif (!$info || !isset($allowed[$info[2]])) {
            $errors[] = 'Photo must be a JPG, PNG or WEBP image.';
        } elseif (!$errors) {
            $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$info[2]];
            if (move_uploaded_file($photo['tmp_name'], __DIR__ . '/uploads/' . $filename)) {
                $photo_path = 'uploads/' . $filename;
            } else {
                $errors[] = 'Could not save the photo. Check that the uploads folder is writable.';
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO reports (user_id, area_id, type_id, road_name, landmark, description, severity, photo_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'],
            $form['area_id'],
            $form['type_id'],
            $form['road_name'],
            $form['landmark'] === '' ? null : $form['landmark'],
            $form['description'],
            $form['severity'],
            $photo_path,
        ]);
        flash('Your report was submitted. Thank you!');
        redirect('report_view.php?id=' . $pdo->lastInsertId());
    }
}

$page_title = 'New report';
require 'includes/header.php';
?>
<div class="card narrow">
  <h1>Report road damage</h1>
  <?php foreach ($errors as $error): ?>
    <p class="alert error"><?= e($error) ?></p>
  <?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Area
      <select name="area_id" required>
        <option value="">Select an area</option>
        <?php foreach ($areas as $area): ?>
          <option value="<?= e($area['area_id']) ?>" <?= $form['area_id'] === (string) $area['area_id'] ? 'selected' : '' ?>>
            <?= e($area['area_name'] . ', ' . $area['city']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Road name <input type="text" name="road_name" value="<?= e($form['road_name']) ?>" maxlength="150" required></label>
    <label>Nearby landmark (optional) <input type="text" name="landmark" value="<?= e($form['landmark']) ?>" maxlength="150"></label>
    <label>Damage type
      <select name="type_id" required>
        <option value="">Select a type</option>
        <?php foreach ($types as $type): ?>
          <option value="<?= e($type['type_id']) ?>" <?= $form['type_id'] === (string) $type['type_id'] ? 'selected' : '' ?>>
            <?= e($type['type_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Severity
      <select name="severity" required>
        <option value="">Select severity</option>
        <?php foreach (SEVERITIES as $severity): ?>
          <option <?= $form['severity'] === $severity ? 'selected' : '' ?>><?= e($severity) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Description <textarea name="description" rows="4" required><?= e($form['description']) ?></textarea></label>
    <label>Photo (optional, up to 5 MB) <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <button class="button" type="submit">Submit report</button>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
