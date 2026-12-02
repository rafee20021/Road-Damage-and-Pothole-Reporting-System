<?php
// FEATURE 1: citizen registration. New accounts always get the "citizen" role.
require 'includes/init.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$full_name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($full_name === '' || mb_strlen($full_name) > 100) {
        $errors[] = 'Enter your full name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    if (mb_strlen($phone) > 20) {
        $errors[] = 'Phone number is too long.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $full_name,
                $email,
                $phone === '' ? null : $phone,
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            flash('Account created. You can now log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') { // 23000 = UNIQUE constraint failed
                throw $ex;
            }
            $errors[] = 'An account with this email already exists.';
        }
    }
}

$page_title = 'Register';
require 'includes/header.php';
?>
<div class="card narrow">
  <h1>Create an account</h1>
  <?php foreach ($errors as $error): ?>
    <p class="alert error"><?= e($error) ?></p>
  <?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Full name <input type="text" name="full_name" value="<?= e($full_name) ?>" maxlength="100" required></label>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" maxlength="150" required></label>
    <label>Phone (optional) <input type="tel" name="phone" value="<?= e($phone) ?>" maxlength="20"></label>
    <label>Password (8+ characters) <input type="password" name="password" minlength="8" required></label>
    <button class="button" type="submit">Register</button>
  </form>
  <p class="muted">Already registered? <a href="login.php">Log in</a></p>
</div>
<?php require 'includes/footer.php'; ?>
