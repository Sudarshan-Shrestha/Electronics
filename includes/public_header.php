<header class="site-header">
  <div class="header-inner">
    <a href="index.php" class="logo">
      <span class="logo-mark"><?= icon('bolt') ?></span>
      <span>TechNova<small>Electronics</small></span>
    </a>
    <nav class="main-nav">
      <a href="index.php#categories">Categories</a>
      <a href="index.php#products">Shop</a>
      <a href="index.php#why-us">Why Us</a>
    </nav>
    <div class="header-actions">
      <?php if (is_logged_in()): ?>
        <a href="<?= current_role() === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php' ?>" class="btn btn-outline btn-sm">My panel</a>
        <a href="logout.php" class="btn btn-primary btn-sm">Log out</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-outline btn-sm">Log in</a>
        <a href="register.php" class="btn btn-primary btn-sm">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</header>
