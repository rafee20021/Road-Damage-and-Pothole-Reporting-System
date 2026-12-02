<?php
// FEATURE 1: login for citizens and admins.
require 'includes/init.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin.php' : 'my_reports.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = (int) $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        redirect($user['role'] === 'admin' ? 'admin.php' : 'my_reports.php');
    }
    $error = 'Incorrect email or password.';
}

$page_title = 'Log in';
require 'includes/header.php';
?>
<div class="card narrow">
  <h1>Log in</h1>
  <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="button" type="submit">Log in</button>
  </form>
  <p class="muted">New here? <a href="register.php">Create an account</a></p>
</div>
<?php require 'includes/footer.php'; ?>
