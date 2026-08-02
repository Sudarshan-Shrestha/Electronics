<?php
// Expects $active to be set by the including page (e.g. 'shop', 'cart', 'orders')
$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$cartCount = (int) $stmt->fetchColumn();
?>
<aside class="sidebar">
  <a href="../index.php" class="logo">
    <span class="logo-mark"><?= icon('bolt') ?></span>
    <span>TechNova</span>
  </a>
  <div class="sidebar-section">Shop</div>
  <nav>
    <a href="dashboard.php" class="<?= $active === 'shop' ? 'active' : '' ?>"><?= icon('grid') ?> Browse devices</a>
    <a href="cart.php" class="<?= $active === 'cart' ? 'active' : '' ?>"><?= icon('cart') ?> My cart <?= $cartCount ? '('.$cartCount.')' : '' ?></a>
    <a href="orders.php" class="<?= $active === 'orders' ? 'active' : '' ?>"><?= icon('orders') ?> My orders</a>
  </nav>
  <div class="sidebar-user">
    <div class="av"><?= h(strtoupper(substr($_SESSION['full_name'], 0, 1))) ?></div>
    <div>
      <b><?= h($_SESSION['full_name']) ?></b>
      <span>Customer</span>
    </div>
  </div>
  <nav style="margin-top:8px;">
    <a href="../logout.php"><?= icon('logout') ?> Log out</a>
  </nav>
</aside>
