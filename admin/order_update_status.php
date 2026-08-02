<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role('admin', '../');

header('Content-Type: application/json');

$orderId   = (int) ($_POST['order_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

$allowedStatuses = ['processing', 'packing', 'shipping', 'delivered', 'cancelled'];

if (!$orderId || !in_array($newStatus, $allowedStatuses, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit;
}

if ($order['status'] === 'cancelled') {
    echo json_encode(['success' => false, 'message' => 'Cancelled orders cannot be updated.']);
    exit;
}

if ($order['status'] === $newStatus) {
    echo json_encode(['success' => true]);
    exit;
}

try {
    if ($newStatus === 'delivered' && $order['payment_method'] === 'cod' && $order['payment_status'] === 'unpaid') {
        // Cash collected at the door when marked delivered
        $pdo->prepare("UPDATE orders SET status = ?, payment_status = 'paid' WHERE id = ?")
            ->execute([$newStatus, $orderId]);
    } else {
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")
            ->execute([$newStatus, $orderId]);
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Update failed: ' . $e->getMessage()]);
}