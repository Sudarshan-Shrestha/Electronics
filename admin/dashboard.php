<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('admin', '../');

$active = 'dashboard';

$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalUsers    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalOrders   = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue  = (float) $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();

$paidCount       = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$unpaidCount     = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'unpaid'")->fetchColumn();
$processingCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'processing'")->fetchColumn();
$packingCount    = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'packing'")->fetchColumn();
$shippingCount   = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'shipping'")->fetchColumn();
$deliveredCount  = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();

$lowStock = $pdo->query('SELECT * FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5')->fetchAll();

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all'; // all | paid | unpaid | processing | packing | shipping | delivered

$sql = "SELECT o.*, u.full_name, u.email
        FROM orders o
        JOIN users u ON u.id = o.user_id";

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(u.full_name LIKE ? OR u.email LIKE ? OR CAST(o.id AS CHAR) LIKE ?)";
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
$recentOrders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin dashboard — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
    .order-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 4px;
        flex-wrap: wrap;
    }
    .order-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid var(--border, #e2e2e2);
        color: #4b5563;
        background: #fff;
        transition: all .15s;
    }
    .order-tab:hover { border-color: #b8b8b8; }
    .order-tab.active {
        background: #111827;
        border-color: #111827;
        color: #fff;
    }
    .order-tab .count-badge {
        background: rgba(0,0,0,0.08);
        border-radius: 999px;
        padding: 1px 7px;
        font-size: 11.5px;
    }
    .order-tab.active .count-badge { background: rgba(255,255,255,0.18); }

    .order-row { cursor: pointer; }
    .order-row:hover { background: #fafafa; }

    /* Full-row light blue highlight for delivered orders — easy at-a-glance scanning */
    .order-row.row-delivered,
    .order-row.row-delivered td {
        background: #DBEAFE !important;
    }
    .order-row.row-delivered:hover,
    .order-row.row-delivered:hover td {
        background: #C7DDFB !important;
    }
    .order-detail-row.row-delivered td {
        background: #EAF2FE !important;
    }

    .pill-status {
        padding: 5px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .status-dropdown {
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
    }
    .status-dropdown:focus { outline: 2px solid #c7d2fe; }

    .order-detail-row td {
        background: #fbfbfd;
        padding: 0 !important;
    }
    .order-detail-inner {
        padding: 18px 24px;
        border-top: 1px dashed var(--border, #e2e2e2);
        display: none;
    }
    .order-detail-inner.open { display: block; }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }
    .detail-cell {
        background: #fff;
        border: 1px solid var(--border, #e6e6e6);
        border-radius: 10px;
        padding: 10px 14px;
    }
    .detail-cell .dc-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #9ca3af;
        margin-bottom: 3px;
    }
    .detail-cell .dc-value {
        font-size: 13.5px;
        font-weight: 600;
        color: #1f2937;
        word-break: break-word;
    }
    .detail-cell.full { grid-column: 1 / -1; }

    .toggle-arrow {
        display: inline-block;
        transition: transform .15s;
        margin-left: 6px;
        color: #9ca3af;
        font-size: 11px;
    }
    .order-row.expanded .toggle-arrow { transform: rotate(90deg); }
</style>
</head>
<body>
<div class="dash">
  <?php include '../includes/admin_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Dashboard</h1>
        <p>A quick look at the store's health.</p>
      </div>
      <a href="products.php" class="btn btn-primary"><?= icon('plus') ?> Manage products</a>
    </div>

    <div class="stat-grid">
      <div class="stat-card"><span>Total products</span><b><?= $totalProducts ?></b></div>
      <div class="stat-card"><span>Registered users</span><b><?= $totalUsers ?></b></div>
      <div class="stat-card"><span>Orders placed</span><b><?= $totalOrders ?></b></div>
      <div class="stat-card"><span>Revenue</span><b><?= money($totalRevenue) ?></b></div>
    </div>

    <div class="panel" id="recent-orders">

      <div class="panel-head" style="flex-direction:column;align-items:stretch;gap:12px;">

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
          <h2>Recent Orders</h2>

          <div style="display:flex;gap:10px;align-items:center;">
            <input
              type="text"
              id="searchOrder"
              placeholder="Search customer, email or order..."
              value="<?= h($search) ?>"
              style="padding:10px 14px;width:260px;border:1px solid #d1d5db;border-radius:10px;">
            <button class="btn btn-primary" id="searchBtn" type="button">Search</button>
            <?php if ($search !== '' || $filter !== 'all'): ?>
              <a href="dashboard.php#recent-orders" class="btn btn-outline">Clear</a>
            <?php endif; ?>
          </div>
        </div>

        <div class="order-tabs" id="orderTabs">
          <a href="#recent-orders" class="order-tab <?= $filter==='all' ? 'active' : '' ?>" data-filter="all">
            All <span class="count-badge"><?= $totalOrders ?></span>
          </a>
          <a href="#recent-orders" class="order-tab <?= $filter==='paid' ? 'active' : '' ?>" data-filter="paid">
            ✓ Paid <span class="count-badge"><?= $paidCount ?></span>
          </a>
          <a href="#recent-orders" class="order-tab <?= $filter==='unpaid' ? 'active' : '' ?>" data-filter="unpaid">
            🕒 Unpaid <span class="count-badge"><?= $unpaidCount ?></span>
          </a>
          <a href="#recent-orders" class="order-tab <?= $filter==='processing' ? 'active' : '' ?>" data-filter="processing">
            ⏳ Processing <span class="count-badge"><?= $processingCount ?></span>
          </a>
          <a href="#recent-orders" class="order-tab <?= $filter==='packing' ? 'active' : '' ?>" data-filter="packing">
            📦 Packing <span class="count-badge"><?= $packingCount ?></span>
          </a>
          <a href="#recent-orders" class="order-tab <?= $filter==='shipping' ? 'active' : '' ?>" data-filter="shipping">
            🚚 Shipping <span class="count-badge"><?= $shippingCount ?></span>
          </a>
          <a href="#recent-orders" class="order-tab <?= $filter==='delivered' ? 'active' : '' ?>" data-filter="delivered">
            ✓ Delivered <span class="count-badge"><?= $deliveredCount ?></span>
          </a>
        </div>

      </div>

      <?php if (!$recentOrders): ?>
        <p style="color:var(--ink-soft);padding:20px 0;">No matching orders found.</p>
      <?php else: ?>

        <table class="data-table">
          <thead>
            <tr>
              <th>Order</th>
              <th>Customer</th>
              <th>Total</th>
              <th>Order Status</th>
              <th>Payment</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody id="ordersTable">
            <?php include 'orders_table_rows.php'; ?>
          </tbody>
        </table>

      <?php endif; ?>

    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Low stock alerts</h2>
      </div>
      <?php if (!$lowStock): ?>
        <p style="color:var(--ink-soft);font-size:13.5px;">Everything is well stocked.</p>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Product</th><th>Category</th><th>Stock</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($lowStock as $p): ?>
              <tr>
                <td><?= h($p['name']) ?></td>
                <td><?= h(ucfirst($p['category'])) ?></td>
                <td><span class="pill <?= $p['stock']==0 ? 'red' : 'amber' ?>"><?= (int)$p['stock'] ?> left</span></td>
                <td><a href="product_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Restock</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>

<script>
let currentFilter = '<?= h($filter) ?>';

function loadOrders() {
    const search = document.getElementById('searchOrder').value;
    fetch('search_orders.php?search=' + encodeURIComponent(search) + '&filter=' + encodeURIComponent(currentFilter))
        .then(res => res.text())
        .then(html => {
            document.getElementById('ordersTable').innerHTML = html;
        });
}

document.getElementById('searchOrder').addEventListener('keyup', loadOrders);
document.getElementById('searchBtn').addEventListener('click', loadOrders);

document.getElementById('orderTabs').addEventListener('click', function (e) {
    const tab = e.target.closest('.order-tab');
    if (!tab) return;
    e.preventDefault();

    document.querySelectorAll('.order-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    currentFilter = tab.dataset.filter;
    loadOrders();
});

document.getElementById('ordersTable').addEventListener('change', function (e) {
    const dropdown = e.target.closest('.status-dropdown');
    if (!dropdown) return;

    const orderId   = dropdown.dataset.orderId;
    const newStatus = dropdown.value;

    if (newStatus === 'cancelled' && !confirm('Cancel this order? This cannot be undone.')) {
        loadOrders(); // reset dropdown to its real value
        return;
    }

    dropdown.disabled = true;

    fetch('order_update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'order_id=' + encodeURIComponent(orderId) + '&status=' + encodeURIComponent(newStatus)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadOrders();
        } else {
            alert(data.message || 'Could not update the order.');
            dropdown.disabled = false;
            loadOrders();
        }
    });
});

// Expand/collapse an order row to show delivery details
document.getElementById('ordersTable').addEventListener('click', function (e) {

    if (e.target.closest('.status-dropdown')) return; // don't toggle when interacting with the dropdown

    const row = e.target.closest('.order-row');
    if (!row) return;

    const detail = document.getElementById('detail-' + row.dataset.orderId);
    if (!detail) return;

    const isOpen = detail.classList.contains('open');
    document.querySelectorAll('.order-detail-inner.open').forEach(d => d.classList.remove('open'));
    document.querySelectorAll('.order-row.expanded').forEach(r => r.classList.remove('expanded'));

    if (!isOpen) {
        detail.classList.add('open');
        row.classList.add('expanded');
    }
});
</script>
</body>
</html>