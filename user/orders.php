<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$active = 'orders';
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My orders — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/user_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>My orders</h1>
        <p><?= count($orders) ?> order(s) placed</p>
      </div>
    </div>

    <?php if (!$orders): ?>
      <div class="empty-state">
        <?= icon('orders') ?>
        <p>No orders yet. <a href="dashboard.php" style="color:var(--green);font-weight:600;">Start shopping &rarr;</a></p>
      </div>
    <?php else: ?>
      <?php foreach ($orders as $order): ?>
        <?php
          $itemStmt->execute([$order['id']]);
          $lines = $itemStmt->fetchAll();
        ?>
        <div class="panel">
          <div class="panel-head">
            <h2>Order #<?= (int)$order['id'] ?> <span class="pill" style="margin-left:8px;"><?= h($order['status']) ?></span></h2>
            <span class="mono" style="color:var(--ink-soft);font-size:12.5px;"><?= h(date('M j, Y g:ia', strtotime($order['created_at']))) ?></span>
          </div>
          <table class="data-table">
            <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Line total</th></tr></thead>
            <tbody>
              <?php foreach ($lines as $line): ?>
                <tr>
                  <td><?= h($line['product_name']) ?></td>
                  <td><?= money($line['price']) ?></td>
                  <td><?= (int)$line['quantity'] ?></td>
                  <td><?= money($line['price'] * $line['quantity']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div style="text-align:right;margin-top:12px;font-weight:700;" class="mono">Total: <?= money($order['total_amount']) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
