<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$active = 'shop';

// ---- Add to cart ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    $productId = (int) $_POST['product_id'];
    $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    $ok = false;
    $message = '';
    $stockRemaining = $product['stock'] ?? null;

    if ($product && $product['stock'] > 0) {
        $stmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$_SESSION['user_id'], $productId]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['quantity'] < $product['stock']) {
                $pdo->prepare('UPDATE cart SET quantity = quantity + 1 WHERE id = ?')->execute([$existing['id']]);
                $ok = true;
                $message = 'Added another one to your cart.';
                $stockRemaining = $product['stock'] - ($existing['quantity'] + 1);
            } else {
                $message = 'You already have all available stock of that item in your cart.';
                $stockRemaining = $product['stock'] - $existing['quantity'];
            }
        } else {
            $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)')
                ->execute([$_SESSION['user_id'], $productId]);
            $ok = true;
            $message = 'Added to cart.';
            $stockRemaining = $product['stock'] - 1;
        }
    } else {
        $message = 'That item is out of stock.';
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => $ok,
            'message' => $message,
            'product_id' => $productId,
            'stock_remaining' => $stockRemaining,
        ]);
        exit;
    }

    set_flash($ok ? 'success' : 'error', $message);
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

    <div class="cart-banner" id="cartBanner" hidden>
      <span class="cart-banner-text" id="cartBannerText">Your item was added to your cart successfully.</span>
      <a href="checkout.php" class="cart-banner-link">View now</a>
      <button type="button" class="cart-banner-close" id="cartBannerClose" aria-label="Dismiss">
        <svg viewBox="0 0 16 16" fill="none" width="12" height="12"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
      </button>
    </div>

    <div class="toolbar">
      <div class="tabs">
        <a href="dashboard.php" class="tab-link <?= $category==='all'?'active':'' ?>">All</a>
        <a href="dashboard.php?category=laptop" class="tab-link <?= $category==='laptop'?'active':'' ?>">Laptops</a>
        <a href="dashboard.php?category=mobile" class="tab-link <?= $category==='mobile'?'active':'' ?>">Smartphones</a>
      </div>
      <form method="get" class="toolbar-search">
        <?php if ($category !== 'all'): ?><input type="hidden" name="category" value="<?= h($category) ?>"><?php endif; ?>
        <input type="text" name="q" placeholder="Search by name or brand…" value="<?= h($search) ?>">
        <button class="btn btn-outline btn-sm" type="submit"><?= icon('search') ?><span>Search</span></button>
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
          <div class="product-card" data-product-id="<?= (int)$p['id'] ?>">
            <div class="product-media" data-cat="<?= h($p['category']) ?>">
              <?php if (!empty($p['image']) && is_file('../uploads/products/' . $p['image'])): ?>
                <img src="../uploads/products/<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>" class="product-media-img">
              <?php else: ?>
                <?= icon($p['category']) ?>
              <?php endif; ?>
            </div>
            <div class="product-body">
              <span class="product-cat"><?= h(ucfirst($p['category'])) ?> · <?= h($p['brand']) ?></span>
              <h3 class="product-name"><?= h($p['name']) ?></h3>
              <span class="product-spec"><?= h($p['specs']) ?></span>
              <span class="stock-tag <?= $p['stock']==0 ? 'out' : ($p['stock']<=5 ? 'low' : '') ?>" data-stock-tag>
                <?= $p['stock']==0 ? 'Out of stock' : $p['stock'].' in stock' ?>
              </span>
              <div class="product-footer">
                <span class="price"><?= money($p['price']) ?></span>
                <form method="post" class="add-to-cart-form">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm" data-add-btn <?= $p['stock']==0 ? 'disabled' : '' ?>>
                    <span data-btn-label>Add to cart</span>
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

<div class="toast-stack" id="toastStack" aria-live="polite"></div>

<script>
(function () {
  const stack = document.getElementById('toastStack');
  const banner = document.getElementById('cartBanner');
  const bannerText = document.getElementById('cartBannerText');
  const bannerClose = document.getElementById('cartBannerClose');
  let bannerTimer = null;

  function showBanner(message) {
    bannerText.textContent = message;
    banner.hidden = false;
    requestAnimationFrame(() => banner.classList.add('show'));
    clearTimeout(bannerTimer);
    bannerTimer = setTimeout(hideBanner, 5000);
  }

  function hideBanner() {
    banner.classList.remove('show');
    clearTimeout(bannerTimer);
    banner.addEventListener('transitionend', () => { banner.hidden = true; }, { once: true });
  }

  bannerClose.addEventListener('click', hideBanner);

  function showToast(type, message, showCartLink) {
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.innerHTML =
      '<span class="toast-msg">' + message + '</span>' +
      (showCartLink ? '<a href="checkout.php" class="toast-action">View now</a>' : '');
    stack.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => {
      toast.classList.remove('show');
      toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    }, 4000);
  }

  document.querySelectorAll('.add-to-cart-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const card = form.closest('.product-card');
      const button = form.querySelector('[data-add-btn]');
      const label = button.querySelector('[data-btn-label]');
      const stockTag = card ? card.querySelector('[data-stock-tag]') : null;

      if (button.disabled) return;
      const originalLabel = label.textContent;
      button.disabled = true;
      button.classList.add('btn-loading');

      try {
        const formData = new FormData(form);
        formData.append('add_to_cart', '1');
        const res = await fetch(window.location.pathname + window.location.search, {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
          },
          body: formData,
        });
        if (!res.ok) throw new Error('Request failed: ' + res.status);
        const data = await res.json();

        if (data.ok) {
          showBanner('Your item was added to your cart successfully.');
        } else {
          showToast('error', data.message, false);
        }

        if (data.ok) {
          label.textContent = 'Added ✓';
          if (stockTag && typeof data.stock_remaining === 'number') {
            const remaining = data.stock_remaining;
            stockTag.classList.remove('out', 'low');
            if (remaining <= 0) {
              stockTag.textContent = 'Out of stock';
              stockTag.classList.add('out');
              button.disabled = true;
            } else {
              stockTag.textContent = remaining + ' in stock';
              if (remaining <= 5) stockTag.classList.add('low');
            }
          }
          setTimeout(() => {
            label.textContent = originalLabel;
            button.classList.remove('btn-loading');
            if (!stockTag || !stockTag.classList.contains('out')) button.disabled = false;
          }, 1200);
        } else {
          label.textContent = originalLabel;
          button.classList.remove('btn-loading');
          button.disabled = false;
        }
      } catch (err) {
        console.error('Add to cart failed:', err);
        showToast('error', 'Something went wrong. Please try again.', false);
        label.textContent = originalLabel;
        button.classList.remove('btn-loading');
        button.disabled = false;
      }
    });
  });
})();
</script>
</body>
</html>