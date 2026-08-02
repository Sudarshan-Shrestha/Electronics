<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$active = 'cart';
$userId = $_SESSION['user_id'];
$orderPlaced = false;
$orderId = null;
$orderTotal = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare(
        'SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, p.stock
         FROM cart c JOIN products p ON p.id = c.product_id
         WHERE c.user_id = ? FOR UPDATE'
    );

    try {
        $pdo->beginTransaction();
        $stmt->execute([$userId]);
        $items = $stmt->fetchAll();

        if (!$items) {
            $pdo->rollBack();
            header('Location: cart.php');
            exit;
        }

        // Verify stock is still available for every line before committing.
        foreach ($items as $item) {
            if ($item['quantity'] > $item['stock']) {
                throw new Exception("Not enough stock for {$item['name']}.");
            }
        }

        $total = 0;
        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        $pdo->prepare('INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, "completed")')
            ->execute([$userId, $total]);
        $orderId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)'
        );
        $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

        foreach ($items as $item) {
            $itemStmt->execute([$orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity']]);
            $stockStmt->execute([$item['quantity'], $item['product_id']]);
        }

        $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$userId]);

        $pdo->commit();
        $orderPlaced = true;
        $orderTotal = $total;
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('error', 'Checkout failed: ' . $e->getMessage());
        header('Location: cart.php');
        exit;
    }
} else {
    header('Location: cart.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order confirmed — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/user_sidebar.php'; ?>
  <main class="dash-main">
    <div class="panel" style="max-width:460px;margin:40px auto;text-align:center;padding:44px;">
      <div style="width:60px;height:60px;border-radius:50%;background:var(--green-soft);color:var(--green);display:flex;align-items:center;justify-content:center;margin:0 auto 18px;">
        <?= icon('check') ?>
      </div>
      <h2 style="font-size:22px;margin-bottom:8px;">Order #<?= (int)$orderId ?> confirmed</h2>
      <p style="color:var(--ink-soft);font-size:14px;margin-bottom:22px;">
        Total charged: <b class="mono"><?= money($orderTotal) ?></b>. This is a demo store — no real payment was processed.
      </p>
      <a href="orders.php" class="btn btn-primary btn-block" style="margin-bottom:10px;">View my orders</a>
      <a href="dashboard.php" class="btn btn-outline btn-block">Continue shopping</a>
    </div>
  </main>
</div>
</body>
</html>
