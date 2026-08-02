<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('admin', '../');

$active = 'dashboard';

$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalUsers    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalOrders   = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue  = (float) $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status = 'completed'")->fetchColumn();

$lowStock = $pdo->query('SELECT * FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5')->fetchAll();
$recentOrders = $pdo->query(
    'SELECT o.*, u.full_name, u.email FROM orders o
     JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC LIMIT 6'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin dashboard — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/admin_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Dashboard</h1>
        <p>A quick look at the store's health.</p>
      </div>
      <a href="products.php" class="btn btn-primary"><?= icon('plus') ?> Manage products</a>
    </div>

    <div class="stat-grid">
      <div class="stat-card"><span>Total products</span><b><?= $totalProducts ?></b></div>
      <div class="stat-card"><span>Registered users</span><b><?= $totalUsers ?></b></div>
      <div class="stat-card"><span>Orders placed</span><b><?= $totalOrders ?></b></div>
      <div class="stat-card"><span>Revenue</span><b><?= money($totalRevenue) ?></b></div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Recent orders</h2>
        <a href="users.php" class="btn btn-outline btn-sm">Manage users</a>
      </div>
      <?php if (!$recentOrders): ?>
        <p style="color:var(--ink-soft);font-size:13.5px;">No orders yet.</p>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Placed</th></tr></thead>
          <tbody>
            <?php foreach ($recentOrders as $o): ?>
              <tr>
                <td class="mono">#<?= (int)$o['id'] ?></td>
                <td><?= h($o['full_name']) ?><br><span class="mono" style="color:var(--ink-soft);font-size:11.5px;"><?= h($o['email']) ?></span></td>
                <td class="mono"><?= money($o['total_amount']) ?></td>
                <td><span class="pill"><?= h($o['status']) ?></span></td>
                <td class="mono" style="font-size:12px;"><?= h(date('M j, Y', strtotime($o['created_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Low stock alerts</h2>
      </div>
      <?php if (!$lowStock): ?>
        <p style="color:var(--ink-soft);font-size:13.5px;">Everything is well stocked.</p>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Product</th><th>Category</th><th>Stock</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($lowStock as $p): ?>
              <tr>
                <td><?= h($p['name']) ?></td>
                <td><?= h(ucfirst($p['category'])) ?></td>
                <td><span class="pill <?= $p['stock']==0 ? 'red' : 'amber' ?>"><?= (int)$p['stock'] ?> left</span></td>
                <td><a href="product_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Restock</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>
