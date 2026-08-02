<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$active = 'cart';
$userId = $_SESSION['user_id'];

// ---- Update quantity ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    $cartId = (int) $_POST['cart_id'];
    $qty = max(1, (int) $_POST['quantity']);

    $stmt = $pdo->prepare('SELECT c.id, p.stock FROM cart c JOIN products p ON p.id = c.product_id WHERE c.id = ? AND c.user_id = ?');
    $stmt->execute([$cartId, $userId]);
    $row = $stmt->fetch();
    if ($row) {
        $qty = min($qty, max(1, (int)$row['stock']));
        $pdo->prepare('UPDATE cart SET quantity = ? WHERE id = ?')->execute([$qty, $cartId]);
        set_flash('success', 'Cart updated.');
    }
    header('Location: cart.php');
    exit;
}

// ---- Remove item ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $cartId = (int) $_POST['cart_id'];
    $pdo->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?')->execute([$cartId, $userId]);
    set_flash('success', 'Item removed from cart.');
    header('Location: cart.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT c.id AS cart_id, c.quantity, p.* FROM cart c
     JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ? ORDER BY c.added_at DESC'
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

$subtotal = 0;
foreach ($items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
// $shipping = ($subtotal > 0 && $subtotal < 75) ? 12 : 0;
$shipping = 150;
$tax = 0;
$total = $subtotal + $shipping + $tax;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your cart — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/user_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Your cart</h1>
        <p><?= count($items) ?> item(s) ready for checkout</p>
      </div>
    </div>

    <?php render_flash(); ?>

    <?php if (!$items): ?>
      <div class="empty-state">
        <?= icon('cart') ?>
        <p>Your cart is empty. <a href="dashboard.php" style="color:var(--green);font-weight:600;">Browse the catalog &rarr;</a></p>
      </div>
    <?php else: ?>
      <div class="panel">
        <?php foreach ($items as $item): ?>
          <div class="cart-row">
            <?php if (!empty($item['image']) && is_file('../uploads/products/' . $item['image'])): ?>
              <img src="../uploads/products/<?= h($item['image']) ?>" alt="<?= h($item['name']) ?>" class="table-thumb" style="object-fit:cover;">
              <?php else: ?>
                <div class="table-thumb" style="background:<?= $item['category']==='laptop' ? '#E4F0EA' : '#E1F2F3' ?>;color:<?= $item['category']==='laptop' ? '#2E7D5B' : '#2FA8B3' ?>"><?= icon($item['category']) ?></div>
              <?php endif; ?>
            <div class="grow">
              <b><?= h($item['name']) ?></b>
              <div class="product-spec"><?= h($item['specs']) ?></div>
            </div>
            <form method="post" class="qty-form">
              <input type="hidden" name="cart_id" value="<?= (int)$item['cart_id'] ?>">
              <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['stock'] ?>">
              <button type="submit" name="update_qty" class="btn btn-outline btn-sm">Update</button>
            </form>
            <span class="price" style="min-width:90px;text-align:right;"><?= money($item['price'] * $item['quantity']) ?></span>
            <form method="post" data-confirm="Remove this item from your cart?">
              <input type="hidden" name="cart_id" value="<?= (int)$item['cart_id'] ?>">
              <button type="submit" name="remove_item" class="btn btn-danger btn-sm"><?= icon('trash') ?></button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="cart-summary" style="max-width:380px;margin-left:auto;">
        <div class="row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
        <div class="row"><span>Shipping</span><span><?= $shipping == 0 ? 'Free' : money($shipping) ?></span></div>
        <div class="row"><span>Estimated tax</span><span><?= money($tax) ?></span></div>
        <div class="row total"><span>Total</span><span><?= money($total) ?></span></div>
        <a href="checkout.php" class="btn btn-accent btn-block" style="margin-top:16px;">Checkout</a>
        <!-- <form method="post" action="checkout.php" style="margin-top:16px;">
          <button type="submit" class="btn btn-accent btn-block">Checkout</button>
        </form> -->
      </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
