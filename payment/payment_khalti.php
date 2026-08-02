<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role('user', '../');

$userId = $_SESSION['user_id'];
$khalti_secret_key = 'c1baae33db524a35a67d4641c84f9077'; // sandbox key — replace with your own

$repayOrderId = $_SESSION['repay_order_id'] ?? null;

// ==================================================================
// STEP 2: Callback from Khalti (?pidx present)
// ==================================================================
if (isset($_GET['pidx'])) {

    $pidx = $_GET['pidx'];

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://dev.khalti.com/api/v2/epayment/lookup/',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode(['pidx' => $pidx]),
        CURLOPT_HTTPHEADER => [
            "Authorization: key $khalti_secret_key",
            'Content-Type: application/json'
        ],
    ]);
    $response = curl_exec($curl);
    curl_close($curl);

    $data   = json_decode($response, true);
    $status = $data['status'] ?? '';
    $ref_id = $data['transaction_id'] ?? '';

    $items = $_SESSION['pending_items'] ?? [];
    $total = $_SESSION['pending_total'] ?? 0;

    if ($status !== 'Completed') {
        set_flash('error', 'Khalti payment was not completed. Please try again.');
        header('Location: ' . ($repayOrderId ? '../user/orders.php' : '../user/cart.php'));
        exit;
    }

    try {
        $pdo->beginTransaction();

        if ($repayOrderId) {
            $stmt = $pdo->prepare(
                'UPDATE orders SET payment_status = "paid", payment_method = "khalti", ref_id = ?, transaction_uuid = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$ref_id, $pidx, $repayOrderId, $userId]);

            $pdo->commit();
            unset($_SESSION['repay_order_id'], $_SESSION['pending_total'], $_SESSION['pending_user_id']);

            set_flash('success', "Payment successful! Order #$repayOrderId is now paid.");
            header('Location: ../user/orders.php');
            exit;
        }

        // ---- Original flow: brand-new order from cart ----
        if (empty($items)) {
            throw new Exception('No items found to complete this order.');
        }

        foreach ($items as $item) {
            $stockRow = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
            $stockRow->execute([$item['product_id']]);
            $stock = $stockRow->fetchColumn();
            if ($item['quantity'] > $stock) {
                throw new Exception("Not enough stock for {$item['name']}.");
            }
            $delivery = $_SESSION['delivery'] ?? null;

            if (!$delivery) {
                throw new Exception('Delivery information not found.');
            }
        }

        $stmt = $pdo->prepare(
    'INSERT INTO orders (
        user_id, receiver_name, receiver_phone, city, delivery_address, postal_code,
        total_amount, status, payment_method, payment_status, ref_id, transaction_uuid
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, "processing", "khalti", "paid", ?, ?
    )'
);

        $stmt->execute([
            $userId,
            $delivery['receiver_name'],
            $delivery['receiver_phone'],
            $delivery['city'],
            $delivery['delivery_address'],
            $delivery['postal_code'],
            $total,
            $ref_id,
            $pidx
        ]);        $orderId = (int) $pdo->lastInsertId();

        $itemStmt  = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)'
        );
        $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

        foreach ($items as $item) {
            $itemStmt->execute([$orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity']]);
            $stockStmt->execute([$item['quantity'], $item['product_id']]);
        }

        $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$userId]);

        $pdo->commit();
        unset(
            $_SESSION['pending_items'],
            $_SESSION['pending_total'],
            $_SESSION['pending_user_id'],
            $_SESSION['delivery']
        );
        set_flash('success', "Payment successful! Order #$orderId confirmed via Khalti.");
        header('Location: ../user/orders.php');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('error', 'Checkout failed: ' . $e->getMessage());
        header('Location: ' . ($repayOrderId ? '../user/orders.php' : '../user/cart.php'));
        exit;
    }
}

// ==================================================================
// STEP 1: Initiate
// ==================================================================
$items = $_SESSION['pending_items'] ?? [];
$total = $_SESSION['pending_total'] ?? 0;

if (!$repayOrderId && (empty($items) || !$total)) {
    header('Location: ../user/cart.php');
    exit;
}
if ($repayOrderId && !$total) {
    header('Location: ../user/orders.php');
    exit;
}

$stmt = $pdo->prepare('SELECT full_name, email FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

$amount_paisa = (int) round($total * 100);
$return_url   = 'http://localhost/Electronics/payment/payment_khalti.php'; // update to your actual host

$init_curl = curl_init();
curl_setopt_array($init_curl, [
    CURLOPT_URL => 'https://dev.khalti.com/api/v2/epayment/initiate/',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode([
        'return_url'          => $return_url,
        'website_url'         => 'http://localhost/Electronics',
        'amount'              => $amount_paisa,
        'purchase_order_id'   => "TN_{$userId}_" . time(),
        'purchase_order_name' => 'TechNova Order',
        'customer_info' => [
            'name'  => $user['full_name'] ?? '',
            'email' => $user['email'] ?? '',
        ]
    ]),
    CURLOPT_HTTPHEADER => [
        "Authorization: key $khalti_secret_key",
        'Content-Type: application/json'
    ],
]);
$init_response = curl_exec($init_curl);
curl_close($init_curl);

$init_data = json_decode($init_response, true);

if (isset($init_data['payment_url'])) {
    header('Location: ' . $init_data['payment_url']);
    exit;
} else {
    set_flash('error', 'Khalti initiate failed. Please try again.');
    header('Location: ' . ($repayOrderId ? '../user/orders.php' : '../user/cart.php'));
    exit;
}