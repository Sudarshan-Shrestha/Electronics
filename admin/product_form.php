<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('admin', '../');

$active = 'products';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$isEdit = $id !== null;

$product = [
    'name' => '', 'category' => 'laptop', 'brand' => '', 'price' => '',
    'stock' => '', 'specs' => '', 'description' => '',
];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        set_flash('error', 'Product not found.');
        header('Location: products.php');
        exit;
    }
    $product = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product['name']        = trim($_POST['name'] ?? '');
    $product['category']    = $_POST['category'] ?? 'laptop';
    $product['brand']       = trim($_POST['brand'] ?? '');
    $product['price']       = $_POST['price'] ?? '';
    $product['stock']       = $_POST['stock'] ?? '';
    $product['specs']       = trim($_POST['specs'] ?? '');
    $product['description'] = trim($_POST['description'] ?? '');

    if ($product['name'] === '') $errors[] = 'Product name is required.';
    if (!in_array($product['category'], ['mobile', 'laptop'], true)) $errors[] = 'Choose a valid category.';
    if ($product['brand'] === '') $errors[] = 'Brand is required.';
    if (!is_numeric($product['price']) || $product['price'] < 0) $errors[] = 'Enter a valid price.';
    if (!is_numeric($product['stock']) || $product['stock'] < 0) $errors[] = 'Enter a valid stock quantity.';

    if (!$errors) {
        if ($isEdit) {
            $stmt = $pdo->prepare(
                'UPDATE products SET name=?, category=?, brand=?, price=?, stock=?, specs=?, description=? WHERE id=?'
            );
            $stmt->execute([
                $product['name'], $product['category'], $product['brand'],
                $product['price'], $product['stock'], $product['specs'],
                $product['description'], $id,
            ]);
            set_flash('success', 'Product updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, category, brand, price, stock, specs, description) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $product['name'], $product['category'], $product['brand'],
                $product['price'], $product['stock'], $product['specs'],
                $product['description'],
            ]);
            set_flash('success', 'Product created.');
        }
        header('Location: products.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $isEdit ? 'Edit product' : 'Add product' ?> — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/admin_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1><?= $isEdit ? 'Edit product' : 'Add product' ?></h1>
        <p><?= $isEdit ? 'Update the listing below.' : 'Create a new mobile or laptop listing.' ?></p>
      </div>
      <a href="products.php" class="btn btn-outline">Back to products</a>
    </div>

    <?php foreach ($errors as $err): ?>
      <div class="flash flash-error"><?= h($err) ?></div>
    <?php endforeach; ?>

    <div class="panel" style="max-width:640px;">
      <form method="post">
        <div class="field">
          <label for="name">Product name</label>
          <input type="text" id="name" name="name" value="<?= h($product['name']) ?>" required>
        </div>
        <div class="field">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="laptop" <?= $product['category']==='laptop'?'selected':'' ?>>Laptop</option>
            <option value="mobile" <?= $product['category']==='mobile'?'selected':'' ?>>Smartphone</option>
          </select>
        </div>
        <div class="field">
          <label for="brand">Brand</label>
          <input type="text" id="brand" name="brand" value="<?= h($product['brand']) ?>" required>
        </div>
        <div class="field">
          <label for="price">Price (USD)</label>
          <input type="number" id="price" name="price" step="0.01" min="0" value="<?= h((string)$product['price']) ?>" required>
        </div>
        <div class="field">
          <label for="stock">Stock quantity</label>
          <input type="number" id="stock" name="stock" min="0" value="<?= h((string)$product['stock']) ?>" required>
        </div>
        <div class="field">
          <label for="specs">Short spec line</label>
          <input type="text" id="specs" name="specs" placeholder='e.g. 6.7" OLED · 256GB · Triple camera' value="<?= h($product['specs']) ?>">
        </div>
        <div class="field">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="4"><?= h($product['description']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-accent"><?= $isEdit ? 'Save changes' : 'Create product' ?></button>
      </form>
    </div>
  </main>
</div>
</body>
</html>
