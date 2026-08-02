<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';

$existingAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

$errors = [];
$done = false;
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($full_name === '') $errors[] = 'Full name is required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'That email is already registered.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, "admin")'
        );
        $stmt->execute([$full_name, $email, $hash]);
        $done = true;
        $existingAdmins++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create admin — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <a href="../index.php" class="logo">
      <span class="logo-mark"><?= icon('shield') ?></span>
      <span>TechNova</span>
    </a>
    <h1 class="auth-title">Create an admin account</h1>
    <p class="auth-sub">Run this once during setup. Delete or restrict this folder afterward.</p>

    <?php if ($existingAdmins > 0 && !$done): ?>
      <div class="flash" style="background:var(--amber-soft);color:#a85a1a;">
        <?= $existingAdmins ?> admin account(s) already exist. You can still create another, or
        <a href="../login.php">log in</a> with an existing one.
      </div>
    <?php endif; ?>

    <?php if ($done): ?>
      <div class="flash flash-success">Admin account created. <a href="../login.php">Log in now &rarr;</a></div>
    <?php else: ?>
      <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= h($err) ?></div>
      <?php endforeach; ?>
      <form method="post" novalidate>
        <div class="field">
          <label for="full_name">Full name</label>
          <input type="text" id="full_name" name="full_name" value="<?= h($full_name) ?>" required>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= h($email) ?>" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" minlength="6" required>
        </div>
        <button type="submit" class="btn btn-accent btn-block">Create admin</button>
      </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
