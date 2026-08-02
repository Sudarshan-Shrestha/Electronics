<?php
// Expects $active to be set by the including page (e.g. 'dashboard', 'products', 'users')
?>
<aside class="sidebar">
  <a href="../index.php" class="logo">
    <span class="logo-mark"><?= icon('bolt') ?></span>
    <span>TechNova</span>
  </a>
  <div class="sidebar-section">Admin</div>
  <nav>
    <a href="dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>"><?= icon('grid') ?> Dashboard</a>
    <a href="products.php" class="<?= $active === 'products' ? 'active' : '' ?>"><?= icon('box') ?> Products</a>
    <a href="users.php" class="<?= $active === 'users' ? 'active' : '' ?>"><?= icon('users') ?> Users</a>
  </nav>
  <div class="sidebar-user">
    <div class="av"><?= h(strtoupper(substr($_SESSION['full_name'], 0, 1))) ?></div>
    <div>
      <b><?= h($_SESSION['full_name']) ?></b>
      <span>Administrator</span>
    </div>
  </div>
  <nav style="margin-top:8px;">
    <a href="../logout.php"><?= icon('logout') ?> Log out</a>
  </nav>
</aside>
