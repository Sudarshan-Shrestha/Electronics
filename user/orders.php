<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('user', '../');

$active = 'orders';
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

// Join order_items back to products so we can show the current image/category.
// LEFT JOIN because a product may have been deleted since the order was placed
// (order_items.product_id is ON DELETE SET NULL in the schema).
$itemStmt = $pdo->prepare(
    'SELECT oi.*, p.image AS product_image, p.category AS product_category
     FROM order_items oi
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My orders — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .delivery-card{
    margin-top:18px;
    background:linear-gradient(135deg,#EEF7FF,#F8FCFF);
    border:1px solid #B7DBFF;
    border-left:5px solid #2196F3;
    border-radius:12px;
    padding:16px 18px;
  }
  .delivery-card.is-delivered {
    background:linear-gradient(135deg,#EAF6FF,#F6FBFF);
    border-color:#93C5FD;
    border-left-color:#1D4ED8;
  }

  .delivery-title{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
    font-size:14px;
    font-weight:700;
    color:#1565C0;
    margin-bottom:14px;
    flex-wrap:wrap;
  }

  .delivery-status-chip {
    display:inline-flex;
    align-items:center;
    gap:5px;
    padding:4px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
  }
  .delivery-status-chip.cancelled {
    background:#FEE2E2;
    color:#991B1B;
  }

  /* Progress tracker: processing -> packing -> shipping -> delivered */
  .status-tracker {
    display: flex;
    align-items: flex-start;
    gap: 4px;
    margin-bottom: 8px;
  }
  .tracker-step {
    flex: 1;
    text-align: center;
    position: relative;
  }
  .tracker-step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 8px;
    left: 55%;
    width: 90%;
    height: 2px;
    background: #E5E7EB;
    z-index: 0;
  }
  .tracker-step.done:not(:last-child)::after { background: #2196F3; }
  .tracker-dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #E5E7EB;
    margin: 0 auto 6px;
    position: relative;
    z-index: 1;
    transition: background .2s;
  }
  .tracker-step.done .tracker-dot { background: #2196F3; }
  .tracker-step.active .tracker-dot {
    background: #1D4ED8;
    box-shadow: 0 0 0 4px rgba(29,78,216,0.15);
  }
  .tracker-label { font-size: 11px; font-weight: 600; color: #9CA3AF; }
  .tracker-step.done .tracker-label,
  .tracker-step.active .tracker-label { color: #1D4ED8; }

  .delivery-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:12px;
  }

  .delivery-item{
    display:flex;
    flex-direction:column;
  }

  .delivery-label{
    font-size:11px;
    font-weight:700;
    color:#6B7280;
    text-transform:uppercase;
    letter-spacing:.5px;
    margin-bottom:3px;
  }

  .delivery-value{
    font-size:14px;
    font-weight:600;
    color:#1F2937;
    word-break:break-word;
  }

  .delivery-address{
    grid-column:1/-1;
  }

  .order-card {
    position: relative;
    border: 1px solid var(--border, #e6e6e6);
    border-radius: 14px;
    padding: 20px 22px;
    margin-bottom: 18px;
    background: #fff;
    transition: border-color .2s;
    overflow: hidden;
  }
  .order-card.is-paid {
    border-color: rgba(46,125,91,0.35);
  }

  /* Large centered top tick badge for paid orders */
  .big-tick-badge {
    position: absolute;
    top: 28px;
    left: 50%;
    transform: translateX(-50%);
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: radial-gradient(circle at 30% 30%, #eafaf1, #d4f2e2);
    box-shadow: 0 4px 14px rgba(46,125,91,0.22);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    animation: bigTickPop 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both;
  }
  .big-tick-badge svg { width: 42px; height: 42px; }
  .big-tick-badge circle {
    stroke: #2E7D5B;
    stroke-width: 2.2;
    fill: none;
    stroke-dasharray: 76;
    stroke-dashoffset: 76;
    animation: tickCircle 0.5s ease forwards 0.15s;
  }
  .big-tick-badge path {
    stroke: #2E7D5B;
    stroke-width: 3;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 24;
    stroke-dashoffset: 24;
    animation: tickCheck 0.35s ease forwards 0.55s;
  }
  @keyframes bigTickPop {
    from { opacity: 0; transform: translateX(-50%) scale(0.4); }
    to   { opacity: 1; transform: translateX(-50%) scale(1); }
  }
  @keyframes tickCircle { to { stroke-dashoffset: 0; } }
  @keyframes tickCheck  { to { stroke-dashoffset: 0; } }

  .order-card.is-paid { padding-top: 118px; }

  .order-card-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 4px;
  }
  .order-card-head h2 {
    font-size: 16px;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .order-meta {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin: 10px 0 16px;
    padding-bottom: 14px;
    border-bottom: 1px dashed var(--border, #e6e6e6);
  }
  .status-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px 4px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
  }
  .status-chip.pending { background: rgba(230,168,0,0.14); color: #a17400; }
  .status-chip.paid    { background: rgba(46,125,91,0.12); color: #2E7D5B; }

  .payment-via { font-size: 12.5px; color: var(--ink-soft); }
  .pay-now-btn { margin-left: auto; display: inline-flex; align-items: center; gap: 6px; }

  .order-line {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 10px 0;
    border-bottom: 1px solid #f1f1f1;
  }
  .order-line:last-child { border-bottom: none; }
  .order-line-thumb {
    width: 46px;
    height: 46px;
    border-radius: 10px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }
  .order-line-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .order-line-info { flex: 1; min-width: 0; }
  .order-line-name {
    font-weight: 600;
    font-size: 14px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .order-line-sub { font-size: 12.5px; color: var(--ink-soft); margin-top: 2px; }
  .order-line-total { font-weight: 700; font-size: 14px; white-space: nowrap; }

  .order-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid var(--border, #e6e6e6);
    font-size: 15px;
  }
  .order-total-row b { font-size: 17px; }
</style>
</head>
<body>
<div class="dash">
  <?php include '../includes/user_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>My orders</h1>
        <p><?= count($orders) ?> order(s) placed</p>
      </div>
    </div>

    <?php render_flash(); ?>

    <?php if (!$orders): ?>
      <div class="empty-state">
        <?= icon('orders') ?>
        <p>No orders yet. <a href="dashboard.php" style="color:var(--green);font-weight:600;">Start shopping &rarr;</a></p>
      </div>
    <?php else: ?>
      <?php
        $trackerSteps = [
            'processing' => '⏳ Processing',
            'packing'    => '📦 Packing',
            'shipping'   => '🚚 Shipping',
            'delivered'  => '✓ Delivered',
        ];
        $trackerKeys = array_keys($trackerSteps);
      ?>
      <?php foreach ($orders as $order): ?>
        <?php
          $itemStmt->execute([$order['id']]);
          $lines = $itemStmt->fetchAll();
          $isUnpaid = ($order['payment_status'] ?? 'unpaid') === 'unpaid';

          $orderStatus  = $order['status'];
          $isCancelled  = $orderStatus === 'cancelled';
          $currentIndex = array_search($orderStatus, $trackerKeys, true);
        ?>
        <div class="order-card <?= $isUnpaid ? '' : 'is-paid' ?>">

          <?php if (!$isUnpaid): ?>
            <div class="big-tick-badge">
              <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <path d="M7 12.5l3 3 7-7"/>
              </svg>
            </div>
          <?php endif; ?>

          <div class="order-card-head">
            <h2>
              Order #<?= (int)$order['id'] ?>
              <span class="pill"><?= h(ucfirst($order['status'])) ?></span>
            </h2>
            <span class="mono" style="color:var(--ink-soft);font-size:12.5px;">
              <?= h(date('M j, Y g:ia', strtotime($order['created_at']))) ?>
            </span>
          </div>

          <div class="order-meta">
            <?php if ($isUnpaid): ?>
              <span class="status-chip pending">🕒 Payment pending</span>
            <?php else: ?>
              <span class="status-chip paid">✓ Paid</span>
            <?php endif; ?>

            <span class="payment-via">via <?= h(strtoupper($order['payment_method'] ?? 'COD')) ?></span>

            <?php if ($isUnpaid && !$isCancelled): ?>
              <a href="pay_order.php?order_id=<?= (int)$order['id'] ?>" class="btn btn-accent btn-sm pay-now-btn">
                Complete payment →
              </a>
            <?php endif; ?>
          </div>

          <div class="order-lines">
            <?php foreach ($lines as $line): ?>
              <?php
                $img = $line['product_image'] ?? null;
                $hasImg = $img && is_file(__DIR__ . '/../uploads/products/' . $img);
                $cat = $line['product_category'] ?? null;
              ?>
              <div class="order-line">
                <div class="order-line-thumb" style="background:<?= $cat==='laptop' ? '#E4F0EA' : '#E1F2F3' ?>;color:<?= $cat==='laptop' ? '#2E7D5B' : '#2FA8B3' ?>">
                  <?php if ($hasImg): ?>
                    <img src="../uploads/products/<?= h($img) ?>" alt="<?= h($line['product_name']) ?>">
                  <?php elseif ($cat): ?>
                    <?= icon($cat) ?>
                  <?php else: ?>
                    📦
                  <?php endif; ?>
                </div>
                <div class="order-line-info">
                  <div class="order-line-name"><?= h($line['product_name']) ?></div>
                  <div class="order-line-sub"><?= money($line['price']) ?> × <?= (int)$line['quantity'] ?></div>
                </div>
                <div class="order-line-total"><?= money($line['price'] * $line['quantity']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="order-total-row">
            <span style="color:var(--ink-soft);">Order total</span>
            <b class="mono"><?= money($order['total_amount']) ?></b>
          </div>

          <div class="delivery-card <?= $orderStatus === 'delivered' ? 'is-delivered' : '' ?>">

            <div class="delivery-title">
              <span>📍 Delivery Information</span>
              <?php if ($isCancelled): ?>
                <span class="delivery-status-chip cancelled">✕ Order cancelled</span>
              <?php endif; ?>
            </div>

            <?php if (!$isCancelled): ?>
              <div class="status-tracker">
                <?php foreach ($trackerSteps as $key => $label): ?>
                  <?php
                    $stepIndex = array_search($key, $trackerKeys, true);
                    $stateClass = $stepIndex < $currentIndex ? 'done' : ($stepIndex === $currentIndex ? 'active' : '');
                  ?>
                  <div class="tracker-step <?= $stateClass ?>">
                    <div class="tracker-dot"></div>
                    <div class="tracker-label"><?= $label ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="delivery-grid" style="margin-top:16px;">

              <div class="delivery-item">
                <span class="delivery-label">Receiver</span>
                <span class="delivery-value"><?= h($order['receiver_name']) ?></span>
              </div>

              <div class="delivery-item">
                <span class="delivery-label">Phone</span>
                <span class="delivery-value"><?= h($order['receiver_phone']) ?></span>
              </div>

              <div class="delivery-item">
                <span class="delivery-label">City</span>
                <span class="delivery-value"><?= h($order['city']) ?></span>
              </div>

              <?php if (!empty($order['postal_code'])): ?>
              <div class="delivery-item">
                <span class="delivery-label">Postal Code</span>
                <span class="delivery-value"><?= h($order['postal_code']) ?></span>
              </div>
              <?php endif; ?>

              <div class="delivery-item delivery-address">
                <span class="delivery-label">Delivery Address</span>
                <span class="delivery-value"><?= nl2br(h($order['delivery_address'])) ?></span>
              </div>

            </div>

          </div>

        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>
</div>
</body>
</html>