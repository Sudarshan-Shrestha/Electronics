<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';

require_role('admin', '../');

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all';

$sql = "SELECT o.*, u.full_name, u.email
        FROM orders o
        JOIN users u ON u.id = o.user_id";

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(u.full_name LIKE ? OR u.email LIKE ? OR CAST(o.id AS CHAR) LIKE ? OR o.status LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($filter === 'paid') {
    $conditions[] = "o.payment_status = 'paid'";
} elseif ($filter === 'unpaid') {
    $conditions[] = "o.payment_status = 'unpaid'";
} elseif (in_array($filter, ['processing', 'packing', 'shipping', 'delivered'], true)) {
    $conditions[] = "o.status = ?";
    $params[] = $filter;
}

if ($conditions) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$recentOrders) {
    echo '<tr><td colspan="6" style="text-align:center;padding:20px;color:#6b7280;">No matching orders found.</td></tr>';
    exit;
}

include 'orders_table_rows.php';