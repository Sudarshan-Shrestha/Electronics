<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role('admin', '../');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int) $_POST['id'];
    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    set_flash('success', 'Product deleted.');
}

header('Location: products.php');
exit;
