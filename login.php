<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/icons.php';

if (is_logged_in()) {
    header('Location: ' . (current_role() === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Enter your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Incorrect email or password.';
        } elseif ($user['status'] === 'blocked') {
            $errors[] = 'This account has been blocked. Contact support.';
        } else {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];

            header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log in — TechNova Electronics</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <a href="index.php" class="logo">
      <span class="logo-mark"><?= icon('bolt') ?></span>
      <span>TechNova</span>
    </a>
    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-sub">Log in to reach your user or admin panel.</p>

    <?php render_flash(); ?>
    <?php foreach ($errors as $err): ?>
      <div class="flash flash-error"><?= h($err) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= h($email) ?>" required autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-accent btn-block">Log in</button>
    </form>
    <p class="auth-foot">New here? <a href="register.php">Create an account</a></p>
    <p class="auth-foot" style="margin-top:6px;">Setting up the store? <a href="install/create_admin.php">Create the first admin</a></p>
  </div>
</div>
</body>
</html>
