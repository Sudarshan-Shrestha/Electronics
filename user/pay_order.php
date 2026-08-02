<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$userId  = $_SESSION['user_id'];
$orderId = (int) ($_GET['order_id'] ?? $_POST['order_id'] ?? 0);

if (!$orderId) {
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    header('Location: orders.php');
    exit;
}

if ($order['payment_status'] === 'paid') {
    set_flash('success', 'This order is already paid.');
    header('Location: orders.php');
    exit;
}

// Pull line items with product image/category for display
$itemStmt = $pdo->prepare(
    'SELECT oi.*, p.image AS product_image, p.category AS product_category
     FROM order_items oi
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?'
);
$itemStmt->execute([$orderId]);
$lines = $itemStmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentMethod = $_POST['payment_method'] ?? '';

    if (!in_array($paymentMethod, ['esewa', 'khalti'], true)) {
        $error = 'Please choose a payment method.';
    } else {
        // Repay mode — no cart items, just settling this one order
        $_SESSION['repay_order_id'] = $orderId;
        $_SESSION['pending_total']  = $order['total_amount'];
        $_SESSION['pending_user_id'] = $userId;

        header('Location: ' . ($paymentMethod === 'esewa' ? '../payment/payment_esewa.php' : '../payment/payment_khalti.php'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pay for Order #<?= (int)$orderId ?> — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
    .pay-wrap {
        max-width: 560px;
    }

    .pay-order-summary {
        border: 1px solid var(--border, #e6e6e6);
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 22px;
        background: #fff;
    }
    .pay-order-summary-head {
        padding: 16px 20px;
        border-bottom: 1px solid var(--border, #e6e6e6);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .pay-order-summary-head h3 {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
    }
    .pay-order-summary-head span {
        font-size: 12.5px;
        color: var(--ink-soft);
    }

    .pay-line {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 20px;
        border-bottom: 1px solid #f2f2f2;
    }
    .pay-line:last-child { border-bottom: none; }
    .pay-line-thumb {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .pay-line-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .pay-line-info { flex: 1; min-width: 0; }
    .pay-line-name {
        font-weight: 600;
        font-size: 14px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pay-line-sub {
        font-size: 12.5px;
        color: var(--ink-soft);
        margin-top: 2px;
    }
    .pay-line-total {
        font-weight: 700;
        font-size: 14px;
        white-space: nowrap;
    }

    .pay-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        background: var(--light-gray, #f8f8f8);
    }
    .pay-total-row span { font-size: 13.5px; color: var(--ink-soft); }
    .pay-total-row b { font-size: 19px; color: #1c1c1c; }

    .payment-options { display: flex; flex-direction: column; gap: 10px; margin: 4px 0 20px; }
    .payment-card {
        border: 2px solid var(--border, #ddd);
        border-radius: 12px;
        cursor: pointer;
        overflow: hidden;
        transition: border-color .15s, background .15s, transform .1s;
    }
    .payment-card:hover { transform: translateY(-1px); }
    .payment-card input { display: none; }
    .payment-card-inner { display: flex; align-items: center; gap: 14px; padding: 14px 16px; }
    .payment-name { font-weight: 600; font-size: .95rem; }
    .payment-sub { font-size: .8rem; color: var(--ink-soft); margin-top: 2px; }
    .payment-check {
        margin-left: auto; width: 22px; height: 22px; border-radius: 50%;
        border: 2px solid var(--border, #ddd); display: flex; align-items: center; justify-content: center;
        font-size: .7rem; color: transparent; flex-shrink: 0; transition: all .15s;
    }
    .payment-card.selected { border-color: var(--green, #2E7D5B); background: rgba(46,125,91,0.06); }
    .payment-card.selected .payment-check { background: var(--green, #2E7D5B); border-color: var(--green, #2E7D5B); color: #fff; }

    .pay-form-panel {
        border: 1px solid var(--border, #e6e6e6);
        border-radius: 14px;
        padding: 22px;
        background: #fff;
    }
    .pay-form-panel h3 {
        margin: 0 0 4px;
        font-size: 14px;
        font-weight: 700;
    }
    .pay-form-panel > p {
        margin: 0 0 16px;
        font-size: 12.5px;
        color: var(--ink-soft);
    }
</style>
</head>
<body>
<div class="dash">
  <?php include '../includes/user_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Complete your payment</h1>
        <p>Order #<?= (int)$orderId ?> is waiting to be paid</p>
      </div>
    </div>

    <?php if ($error): ?>
      <div class="flash flash-error"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="pay-wrap">

      <div class="pay-order-summary">
        <div class="pay-order-summary-head">
          <h3>Order #<?= (int)$orderId ?></h3>
          <span><?= count($lines) ?> item(s)</span>
        </div>

        <?php foreach ($lines as $line): ?>
          <?php
            $img = $line['product_image'] ?? null;
            $hasImg = $img && is_file(__DIR__ . '/../uploads/products/' . $img);
            $cat = $line['product_category'] ?? null;
          ?>
          <div class="pay-line">
            <div class="pay-line-thumb" style="background:<?= $cat==='laptop' ? '#E4F0EA' : '#E1F2F3' ?>;color:<?= $cat==='laptop' ? '#2E7D5B' : '#2FA8B3' ?>">
              <?php if ($hasImg): ?>
                <img src="../uploads/products/<?= h($img) ?>" alt="<?= h($line['product_name']) ?>">
              <?php elseif ($cat): ?>
                <?= icon($cat) ?>
              <?php else: ?>
                📦
              <?php endif; ?>
            </div>
            <div class="pay-line-info">
              <div class="pay-line-name"><?= h($line['product_name']) ?></div>
              <div class="pay-line-sub"><?= money($line['price']) ?> × <?= (int)$line['quantity'] ?></div>
            </div>
            <div class="pay-line-total"><?= money($line['price'] * $line['quantity']) ?></div>
          </div>
        <?php endforeach; ?>

        <div class="pay-total-row">
          <span>Amount due</span>
          <b class="mono"><?= money($order['total_amount']) ?></b>
        </div>
      </div>

      <div class="pay-form-panel">
        <h3>Choose a payment method</h3>
        <p>You'll be redirected securely to complete the payment.</p>

        <form method="post" id="pay-form">
          <input type="hidden" name="order_id" value="<?= (int)$orderId ?>">
          <input type="hidden" name="payment_method" id="payment_method_input" value="">

          <div class="payment-options">
            <label class="payment-card" id="label-esewa">
              <input type="radio" name="pm_radio" value="esewa" onchange="selectPayment('esewa')">
              <div class="payment-card-inner">
                <img src="../assets/images/esewa.png" alt="eSewa" style="height:28px;object-fit:contain;">
                <div>
                  <div class="payment-name">eSewa</div>
                  <div class="payment-sub">Pay online instantly</div>
                </div>
                <span class="payment-check">✓</span>
              </div>
            </label>

            <label class="payment-card" id="label-khalti">
              <input type="radio" name="pm_radio" value="khalti" onchange="selectPayment('khalti')">
              <div class="payment-card-inner">
                <img src="../assets/images/khalti.png" alt="Khalti" style="height:28px;object-fit:contain;">
                <div>
                  <div class="payment-name">Khalti</div>
                  <div class="payment-sub">Pay online instantly</div>
                </div>
                <span class="payment-check">✓</span>
              </div>
            </label>
          </div>

          <button type="submit" class="btn btn-accent btn-block" id="pay-btn" disabled>Select a payment method</button>
        </form>

        <a href="orders.php" style="display:block;text-align:center;margin-top:14px;color:var(--ink-soft);font-size:13px;">← Back to My Orders</a>
      </div>

    </div>
  </main>
</div>

<script>
function selectPayment(method) {
    document.querySelectorAll('.payment-card').forEach(c => c.classList.remove('selected'));
    document.getElementById('label-' + method).classList.add('selected');
    document.getElementById('payment_method_input').value = method;

    const btn = document.getElementById('pay-btn');
    btn.disabled = false;
    btn.textContent = method === 'esewa' ? 'Pay with eSewa →' : 'Pay with Khalti →';
}
</script>
</body>
</html>