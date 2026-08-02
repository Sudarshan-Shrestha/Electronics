<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/icons.php';

// Pull a handful of featured products for the landing page preview
$featured = $pdo->query(
    "SELECT * FROM products ORDER BY created_at DESC LIMIT 8"
)->fetchAll();

$catCounts = $pdo->query(
    "SELECT category, COUNT(*) AS c
     FROM products
     GROUP BY category"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$categoryImages = [];

$stmt = $pdo->query("
    SELECT category, image
    FROM products
    WHERE image IS NOT NULL
      AND image <> ''
    ORDER BY created_at DESC
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (!isset($categoryImages[$row['category']])) {
        $categoryImages[$row['category']] = $row['image'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TechNova Electronics — Mobiles &amp; Laptops</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include 'includes/public_header.php'; ?>

<section class="section container" id="categories">
    <span class="eyebrow"><span class="dot"></span> Browse</span>
    <h2 class="section-title">Shop by category</h2>
    <p class="section-sub">
        We keep the catalog focused on two categories, curated well rather than spread thin.
    </p>

    <div class="cat-grid">

        <!-- Laptop -->

        <a href="index.php#products" class="cat-card">

            <div class="ci">

                <div class="cat-float">

                    <?php if (!empty($categoryImages['laptop']) && file_exists('uploads/products/'.$categoryImages['laptop'])): ?>

                        <img
                            src="uploads/products/<?= h($categoryImages['laptop']) ?>"
                            alt="Laptop">

                    <?php else: ?>

                        <?= icon('laptop') ?>

                    <?php endif; ?>

                </div>

            </div>

            <div>
                <h3>Laptops</h3>
                <p><?= (int)($catCounts['laptop'] ?? 0) ?> models available</p>
            </div>

        </a>


        <!-- Mobile -->

        <a href="index.php#products" class="cat-card">

            <div class="ci">

                <div class="cat-float">

                    <?php if (!empty($categoryImages['mobile']) && file_exists('uploads/products/'.$categoryImages['mobile'])): ?>

                        <img
                            src="uploads/products/<?= h($categoryImages['mobile']) ?>"
                            alt="Mobile">

                    <?php else: ?>

                        <?= icon('mobile') ?>

                    <?php endif; ?>

                </div>

            </div>

            <div>
                <h3>Smartphones</h3>
                <p><?= (int)($catCounts['mobile'] ?? 0) ?> models available</p>
            </div>

        </a>

    </div>
</section>

<section class="section container" id="categories">
  <span class="eyebrow"><span class="dot"></span> Browse</span>
  <h2 class="section-title">Shop by category</h2>
  <p class="section-sub">We keep the catalog focused on two categories, curated well rather than spread thin.</p>
  <div class="cat-grid">
    <a href="index.php#products" class="cat-card">
      <div class="ci"><?= icon('laptop') ?></div>
      <div><h3>Laptops</h3><p><?= (int)($catCounts['laptop'] ?? 0) ?> models available</p></div>
    </a>
    <a href="index.php#products" class="cat-card">
      <div class="ci"><?= icon('mobile') ?></div>
      <div><h3>Smartphones</h3><p><?= (int)($catCounts['mobile'] ?? 0) ?> models available</p></div>
    </a>
  </div>
</section>

<section class="section container" id="products">
  <span class="eyebrow"><span class="dot"></span> Catalog preview</span>
  <h2 class="section-title">Recently added</h2>
  <p class="section-sub"><?= is_logged_in() ? 'Head to your panel to add these to your cart.' : 'Sign up or log in to purchase — it only takes a minute.' ?></p>
  <div class="product-grid">
    <?php foreach ($featured as $p): ?>
      <div class="product-card">
                <div class="product-media" style="background:<?= $p['category']==='laptop' ? '#E4F0EA' : '#E1F2F3' ?>;color:<?= $p['category']==='laptop' ? '#2E7D5B' : '#2FA8B3' ?>">

              <?php if (!empty($p['image']) && is_file('uploads/products/' . $p['image'])): ?>

                  <img
                      src="uploads/products/<?= h($p['image']) ?>"
                      alt="<?= h($p['name']) ?>"
                      style="width:100%;height:100%;object-fit:cover;display:block;">

              <?php else: ?>

                  <?= icon($p['category']) ?>

              <?php endif; ?>

          </div>
        <div class="product-body">
          <span class="product-cat"><?= h(ucfirst($p['category'])) ?> · <?= h($p['brand']) ?></span>
          <h3 class="product-name"><?= h($p['name']) ?></h3>
          <span class="product-spec"><?= h($p['specs']) ?></span>
          <div class="product-footer">
            <span class="price"><?= money($p['price']) ?></span>
            <a href="<?= is_logged_in() ? 'user/dashboard.php' : 'login.php' ?>" class="btn btn-outline btn-sm">View</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section container" id="why-us">
  <span class="eyebrow"><span class="dot"></span> Why TechNova</span>
  <h2 class="section-title">Built for people who read the spec sheet</h2>
  <div class="features-grid">
    <div class="feature-card">
      <div class="fi"><?= icon('shield') ?></div>
      <h4>Verified authentic</h4>
      <p>Every unit ships sealed from an authorized distributor — no grey-market imports.</p>
    </div>
    <div class="feature-card">
      <div class="fi"><?= icon('truck') ?></div>
      <h4>24-hour dispatch</h4>
      <p>Order before 3pm and it leaves the warehouse the same day.</p>
    </div>
    <div class="feature-card">
      <div class="fi"><?= icon('lock') ?></div>
      <h4>Secure accounts</h4>
      <p>Passwords are hashed, sessions are protected, and your orders stay private to you.</p>
    </div>
  </div>
</section>

<?php include 'includes/public_footer.php'; ?>
</body>
</html>
