<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('admin', '../');

$active = 'products';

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
<title>Manage products — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/admin_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Products</h1>
        <p><?= count($products) ?> item(s) in the catalog</p>
      </div>
      <a href="product_form.php" class="btn btn-accent"><?= icon('plus') ?> Add product</a>
    </div>

    <?php render_flash(); ?>

    <div class="toolbar">
      <div class="tabs">
        <a href="products.php" class="tab-link <?= $category==='all'?'active':'' ?>">All</a>
        <a href="products.php?category=laptop" class="tab-link <?= $category==='laptop'?'active':'' ?>">Laptops</a>
        <a href="products.php?category=mobile" class="tab-link <?= $category==='mobile'?'active':'' ?>">Smartphones</a>
      </div>
      <form method="get" style="margin-left:auto;display:flex;gap:8px;">
        <?php if ($category !== 'all'): ?><input type="hidden" name="category" value="<?= h($category) ?>"><?php endif; ?>
        <input type="text" name="q" placeholder="Search by name or brand…" value="<?= h($search) ?>">
        <button class="btn btn-outline btn-sm" type="submit"><?= icon('search') ?></button>
      </form>
    </div>

    <div class="panel">
      <?php if (!$products): ?>
        <div class="empty-state"><?= icon('box') ?><p>No products found.</p></div>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Added</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <div class="cell-name">
                    <?php if (!empty($p['image']) && is_file(__DIR__ . '/../uploads/products/' . $p['image'])): ?>
                      <img src="../uploads/products/<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>" class="table-thumb" style="object-fit:cover;">
                    <?php else: ?>
                      <div class="table-thumb" style="background:<?= $p['category']==='laptop' ? '#E4F0EA' : '#E1F2F3' ?>;color:<?= $p['category']==='laptop' ? '#2E7D5B' : '#2FA8B3' ?>"><?= icon($p['category']) ?></div>
                    <?php endif; ?>
                    <div>
                      <b><?= h($p['name']) ?></b>
                      <span><?= h($p['brand']) ?></span>
                    </div>
                  </div>
                </td>
                <td><?= h(ucfirst($p['category'])) ?></td>
                <td class="mono"><?= money($p['price']) ?></td>
                <td><span class="pill <?= $p['stock']==0 ? 'red' : ($p['stock']<=5 ? 'amber' : '') ?>"><?= (int)$p['stock'] ?></span></td>
                <td class="mono" style="font-size:12px;"><?= h(date('M j, Y', strtotime($p['created_at']))) ?></td>
                <td>
                  <div class="row-actions">
                    <a href="product_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm"><?= icon('edit') ?></a>
                    <form method="post" action="product_delete.php" data-confirm="Delete '<?= h($p['name']) ?>'? This cannot be undone.">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash') ?></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>