<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$active = 'cart';
$userId = $_SESSION['user_id'];

// Load current cart contents for review (not locked yet — locking happens at commit time)
$stmt = $pdo->prepare(
    'SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, p.stock, p.image, p.category
     FROM cart c JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?'
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

if (!$items) {
    header('Location: cart.php');
    exit;
}

$subtotal = 0;
foreach ($items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
// $shipping = ($subtotal > 0 && $subtotal < 75) ? 12 : 0;
$shipping = 150;
// $tax      = round($subtotal * 0.0825, 2);
$tax      = 0;
$total    = round($subtotal + $shipping + $tax, 2);

$error = '';

// ---- PROCESS ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentMethod = $_POST['payment_method'] ?? '';

    $receiverName = trim($_POST['receiver_name'] ?? '');
$receiverPhone = trim($_POST['receiver_phone'] ?? '');
$city = trim($_POST['city'] ?? '');
$deliveryAddress = trim($_POST['delivery_address'] ?? '');
$postalCode = trim($_POST['postal_code'] ?? '');

    if (!in_array($paymentMethod, ['cod', 'esewa', 'khalti'], true)) {
        $error = 'Please choose a payment method.';

    } elseif ($paymentMethod === 'esewa' || $paymentMethod === 'khalti') {
        // Snapshot everything needed and hand off to the payment handler
        $_SESSION['pending_items']=$items;

        $_SESSION['pending_total']=$total;

        $_SESSION['pending_user_id']=$userId;

        $_SESSION['delivery']=[

            'receiver_name'=>$receiverName,

            'receiver_phone'=>$receiverPhone,

            'city'=>$city,

            'delivery_address'=>$deliveryAddress,

            'postal_code'=>$postalCode

        ];

        header('Location: ' . ($paymentMethod === 'esewa' ? '../payment/payment_esewa.php' : '../payment/payment_khalti.php'));
        exit;

    } else {
        // ---- COD flow — process immediately ----
        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare(
                'SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, p.stock
                 FROM cart c JOIN products p ON p.id = c.product_id
                 WHERE c.user_id = ? FOR UPDATE'
            );
            $lockStmt->execute([$userId]);
            $lockedItems = $lockStmt->fetchAll();

            if (!$lockedItems) {
                $pdo->rollBack();
                header('Location: cart.php');
                exit;
            }

            foreach ($lockedItems as $item) {
                if ($item['quantity'] > $item['stock']) {
                    throw new Exception("Not enough stock for {$item['name']}.");
                }
            }

            $codTotal = 0;
            foreach ($lockedItems as $item) {
                $codTotal += $item['price'] * $item['quantity'];
            }
            $codShipping = ($codTotal > 0 && $codTotal < 75) ? 12 : 0;
            $codTax      = round($codTotal * 0.0825, 2);
            $codGrand    = round($codTotal + $codShipping + $codTax, 2);

            $stmt = $pdo->prepare(
                'INSERT INTO orders (
                    user_id, receiver_name, receiver_phone, city, delivery_address, postal_code,
                    total_amount, status, payment_method, payment_status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, "processing", "cod", "unpaid"
                )'
            );

            $stmt->execute([
                $userId,
                $receiverName,
                $receiverPhone,
                $city,
                $deliveryAddress,
                $postalCode,
                $codGrand
            ]);

            $orderId = (int) $pdo->lastInsertId();




            $itemStmt  = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)'
            );
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

            foreach ($lockedItems as $item) {
                $itemStmt->execute([$orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity']]);
                $stockStmt->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$userId]);

            $pdo->commit();

            set_flash('success', "Order #$orderId placed! Pay Rs. " . number_format($codGrand, 2) . " on delivery.");
            header('Location: orders.php');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Checkout failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>
<div class="dash">
  <?php include '../includes/user_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Checkout</h1>
        <p>Review your order and choose how to pay</p>
      </div>
    </div>

    <?php if ($error): ?>
      <div class="flash flash-error"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="checkout-layout">

    <div class="panel checkout-address-panel">

    <div class="panel-head">
        <h2>Delivery Information</h2>
    </div>

    <div class="form-grid">

        <div class="form-group">
            <label>Receiver Name</label>
            <input type="text"
                   name="receiver_name"
                   form="checkout-form"
                   required
                   value="<?= h($_POST['receiver_name'] ?? $_SESSION['full_name']) ?>">
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text"
                   name="receiver_phone"
                   form="checkout-form"
                   required
                   placeholder="98XXXXXXXX"
                   value="<?= h($_POST['receiver_phone'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label>City</label>
            <input type="text"
                   name="city"
                   form="checkout-form"
                   required
                   value="<?= h($_POST['city'] ?? '') ?>">
        </div>

<div class="form-group full">
    
<label>Delivery Address</label>

            <textarea
                name="delivery_address"
                form="checkout-form"
                required
                rows="4"
                placeholder="House No, Street, Municipality, Landmark"><?= h($_POST['delivery_address'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label>Postal Code (Optional)</label>

            <input
                type="text"
                name="postal_code"
                form="checkout-form"
                value="<?= h($_POST['postal_code'] ?? '') ?>">
        </div>

    </div>

    <!-- Payment Method (Left) -->
<div class="panel checkout-payment-panel" style="margin-top:24px;">        <div class="panel-head"><h2>Payment method</h2></div>

        <form method="post" id="checkout-form">
            <input type="hidden" name="payment_method" id="payment_method_input" value="">

            <div class="payment-options">

                <label class="payment-card" id="label-cod">
                    <input type="radio" name="pm_radio" value="cod" onchange="selectPayment('cod')">
                    <div class="payment-card-inner">
                        <span class="payment-icon">💵</span>
                        <div class="payment-copy">
                            <div class="payment-name">Cash on Delivery</div>
                            <div class="payment-sub">Pay when your order arrives</div>
                        </div>
                        <span class="payment-check"></span>
                    </div>
                </label>

                <label class="payment-card" id="label-esewa">
                    <input type="radio" name="pm_radio" value="esewa" onchange="selectPayment('esewa')">
                    <div class="payment-card-inner">
                        <span class="payment-icon">
                            <img src="../assets/images/esewa.png" alt="eSewa">
                        </span>
                        <div class="payment-copy">
                            <div class="payment-name">eSewa</div>
                            <div class="payment-sub">Pay online instantly</div>
                        </div>
                        <span class="payment-check"></span>
                    </div>
                </label>

                <label class="payment-card" id="label-khalti">
                    <input type="radio" name="pm_radio" value="khalti" onchange="selectPayment('khalti')">
                    <div class="payment-card-inner">
                        <span class="payment-icon">
                            <img src="../assets/images/khalti.png" alt="Khalti">
                        </span>
                        <div class="payment-copy">
                            <div class="payment-name">Khalti</div>
                            <div class="payment-sub">Pay online instantly</div>
                        </div>
                        <span class="payment-check"></span>
                    </div>
                </label>

            </div>

            <button type="submit"
                    class="btn btn-accent btn-block btn-lg"
                    id="place-order-btn"
                    disabled>
                Select a payment method
            </button>
        </form>
    </div>

    

</div>

    <!-- Order Summary (Right) -->
    <div class="panel checkout-panel">

        <div class="panel-head">
            <h2>Order summary</h2>
        </div>

        <table class="data-table checkout-table">
            <thead>
            <tr>
                <th>Item</th>
                <th>Price</th>
                <th>Qty</th>
                <th>Line total</th>
            </tr>
            </thead>

            <tbody>

            <?php foreach ($items as $item): ?>

                <tr>

                    <td>
                        <div class="cell-name">

                            <div class="table-thumb" data-cat="<?= h($item['category']) ?>">

                                <?php if (!empty($item['image']) && is_file('../uploads/products/' . $item['image'])): ?>

                                    <img src="../uploads/products/<?= h($item['image']) ?>"
                                         class="table-thumb-img"
                                         alt="<?= h($item['name']) ?>">

                                <?php else: ?>

                                    <?= icon($item['category']) ?>

                                <?php endif; ?>

                            </div>

                            <div>
                                <b><?= h($item['name']) ?></b>
                                <span><?= h(ucfirst($item['category'])) ?></span>
                            </div>

                        </div>
                    </td>

                    <td><?= money($item['price']) ?></td>

                    <td><?= (int)$item['quantity'] ?></td>

                    <td><?= money($item['price'] * $item['quantity']) ?></td>

                </tr>

            <?php endforeach; ?>

            </tbody>
        </table>

        <div class="cart-summary checkout-totals">

            <div class="row">
                <span>Subtotal</span>
                <span><?= money($subtotal) ?></span>
            </div>

            <div class="row">
                <span>Shipping</span>
                <span><?= $shipping == 0 ? 'Free' : money($shipping) ?></span>
            </div>

            <div class="row">
                <span>Tax</span>
                <span><?= money($tax) ?></span>
            </div>

            <div class="row total">
                <span>Total</span>
                <span><?= money($total) ?></span>
            </div>

        </div>

    </div>

</div>
  </main>
</div>

<script>
function selectPayment(method) {
    document.querySelectorAll('.payment-card').forEach(c => c.classList.remove('selected'));
    document.getElementById('label-' + method).classList.add('selected');
    document.getElementById('payment_method_input').value = method;

    const btn = document.getElementById('place-order-btn');
    btn.disabled = false;
    btn.textContent = method === 'cod' ? 'Place order (COD) →'
                     : method === 'esewa' ? 'Pay with eSewa →'
                     : 'Pay with Khalti →';
}
</script>
</body>
</html>