<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$active = 'shop';

// ---- Add to cart ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = (int) $_POST['product_id'];
    $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if ($product && $product['stock'] > 0) {
        $stmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$_SESSION['user_id'], $productId]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['quantity'] < $product['stock']) {
                $pdo->prepare('UPDATE cart SET quantity = quantity + 1 WHERE id = ?')->execute([$existing['id']]);
                set_flash('success', 'Added another one to your cart.');
            } else {
                set_flash('error', 'You already have all available stock of that item in your cart.');
            }
        } else {
            $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)')
                ->execute([$_SESSION['user_id'], $productId]);
            set_flash('success', 'Added to cart.');
        }
    } else {
        set_flash('error', 'That item is out of stock.');
    }
    header('Location: dashboard.php' . (isset($_GET['category']) ? '?category=' . urlencode($_GET['category']) : ''));
    exit;
}

// ---- Filters ----
$category = $_GET['category'] ?? 'all';
$search   = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM products WHERE 1=1';
$params = [];
if (in_array($category, ['mobile', 'laptop'], true)) {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR brand LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/user_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Browse devices</h1>
        <p>Mobiles and laptops only — every listing here is purchasable.</p>
      </div>
    </div>

    <?php render_flash(); ?>

    <div class="toolbar">
      <div class="tabs">
        <a href="dashboard.php" class="tab-link <?= $category==='all'?'active':'' ?>">All</a>
        <a href="dashboard.php?category=laptop" class="tab-link <?= $category==='laptop'?'active':'' ?>">Laptops</a>
        <a href="dashboard.php?category=mobile" class="tab-link <?= $category==='mobile'?'active':'' ?>">Smartphones</a>
      </div>
      <form method="get" style="margin-left:auto;display:flex;gap:8px;">
        <?php if ($category !== 'all'): ?><input type="hidden" name="category" value="<?= h($category) ?>"><?php endif; ?>
        <input type="text" name="q" placeholder="Search by name or brand…" value="<?= h($search) ?>">
        <button class="btn btn-outline btn-sm" type="submit"><?= icon('search') ?></button>
      </form>
    </div>

    <?php if (!$products): ?>
      <div class="empty-state">
        <?= icon('search') ?>
        <p>No devices match your filters.</p>
      </div>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($products as $p): ?>
          <div class="product-card">
            <div class="product-media" style="background:<?= $p['category']==='laptop' ? '#E4F0EA' : '#E1F2F3' ?>;color:<?= $p['category']==='laptop' ? '#2E7D5B' : '#2FA8B3' ?>">
              <?= icon($p['category']) ?>
            </div>
            <div class="product-body">
              <span class="product-cat"><?= h(ucfirst($p['category'])) ?> · <?= h($p['brand']) ?></span>
              <h3 class="product-name"><?= h($p['name']) ?></h3>
              <span class="product-spec"><?= h($p['specs']) ?></span>
              <span class="stock-tag <?= $p['stock']==0 ? 'out' : ($p['stock']<=5 ? 'low' : '') ?>">
                <?= $p['stock']==0 ? 'Out of stock' : $p['stock'].' in stock' ?>
              </span>
              <div class="product-footer">
                <span class="price"><?= money($p['price']) ?></span>
                <form method="post">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm" <?= $p['stock']==0 ? 'disabled' : '' ?>>
                    Add to cart
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
