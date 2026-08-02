<?php
// Expects $active to be set by the including page
?>

<aside style="
position:fixed;
left:0;
top:0;
width:230px;
height:100vh;
background:#fff;
border-right:1px solid #e5e7eb;
padding:22px 16px;
box-sizing:border-box;
display:flex;
flex-direction:column;
overflow:hidden;
z-index:1000;
">

    <!-- Logo -->

    <a href="../index.php" style="
        display:flex;
        align-items:center;
        gap:12px;
        text-decoration:none;
        margin-bottom:30px;
    ">

        <div style="
            width:38px;
            height:38px;
            border-radius:10px;
            background:#eef2ff;
            color:#4338ca;
            display:flex;
            align-items:center;
            justify-content:center;
        ">
            <span style="width:20px;height:20px;display:flex;">
                <?= icon('bolt') ?>
            </span>
        </div>

        <div>
            <div style="
                font-size:18px;
                font-weight:700;
                color:#111827;
                line-height:1.2;
            ">
                TechNova
            </div>

            <div style="
                font-size:12px;
                color:#6b7280;
            ">
                Admin Panel
            </div>
        </div>

    </a>

    <!-- Menu Title -->

    <div style="
        font-size:11px;
        font-weight:700;
        letter-spacing:1.5px;
        color:#9ca3af;
        margin-bottom:10px;
    ">
        ADMIN MENU
    </div>

    <!-- Navigation -->

    <nav style="
        display:flex;
        flex-direction:column;
        gap:6px;
    " id="adminNav">

        <!-- Dashboard -->

        <a href="dashboard.php"
        id="nav-dashboard"
        style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:10px;
        text-decoration:none;
        background:<?= $active=='dashboard' ? '#eef2ff' : 'transparent' ?>;
        color:<?= $active=='dashboard' ? '#4338ca' : '#374151' ?>;
        font-weight:600;
        border-left:3px solid <?= $active=='dashboard' ? '#4338ca' : 'transparent' ?>;
        ">

            <span style="width:22px;height:22px;display:flex;">
                <?= icon('grid') ?>
            </span>

            Dashboard

        </a>

        <!-- Orders -->

        <a href="dashboard.php#recent-orders"
        id="nav-orders"
        style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:10px;
        text-decoration:none;
        background:<?= $active=='orders' ? '#eef2ff' : 'transparent' ?>;
        color:<?= $active=='orders' ? '#4338ca' : '#374151' ?>;
        font-weight:600;
        border-left:3px solid <?= $active=='orders' ? '#4338ca' : 'transparent' ?>;
        ">

            <span style="width:22px;height:22px;display:flex;">
                <?= icon('orders') ?>
            </span>

            Orders

        </a>

        <!-- Products -->

        <a href="products.php"
        style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:10px;
        text-decoration:none;
        background:<?= $active=='products' ? '#eef2ff' : 'transparent' ?>;
        color:<?= $active=='products' ? '#4338ca' : '#374151' ?>;
        font-weight:600;
        border-left:3px solid <?= $active=='products' ? '#4338ca' : 'transparent' ?>;
        ">

            <span style="width:22px;height:22px;display:flex;">
                <?= icon('box') ?>
            </span>

            Products

        </a>

        <!-- Users -->

        <a href="users.php"
        style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:10px;
        text-decoration:none;
        background:<?= $active=='users' ? '#eef2ff' : 'transparent' ?>;
        color:<?= $active=='users' ? '#4338ca' : '#374151' ?>;
        font-weight:600;
        border-left:3px solid <?= $active=='users' ? '#4338ca' : 'transparent' ?>;
        ">

            <span style="width:22px;height:22px;display:flex;">
                <?= icon('users') ?>
            </span>

            Users

        </a>

    </nav>

    <!-- Bottom -->

    <div style="margin-top:auto;">

        <!-- User Card -->

        <div style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px;
        border:1px solid #e5e7eb;
        border-radius:10px;
        background:#fafafa;
        margin-bottom:10px;
        ">

            <div style="
            width:34px;
            height:34px;
            border-radius:50%;
            background:#e0e7ff;
            color:#4338ca;
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight:700;
            font-size:14px;
            ">
                <?= h(strtoupper(substr($_SESSION['full_name'],0,1))) ?>
            </div>

            <div>

                <div style="
                font-size:14px;
                font-weight:600;
                color:#111827;
                ">
                    <?= h($_SESSION['full_name']) ?>
                </div>

                <div style="
                font-size:12px;
                color:#6b7280;
                ">
                    Administrator
                </div>

            </div>

        </div>

        <!-- Logout -->

        <a href="../logout.php"
        style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        text-decoration:none;
        color:#6b7280;
        border-radius:10px;
        font-weight:500;
        ">

            <span style="width:20px;height:20px;display:flex;">
                <?= icon('logout') ?>
            </span>

            Logout

        </a>

    </div>

</aside>

<?php if ($active === 'dashboard'): ?>
<script>
// If we've landed on the dashboard via the #recent-orders anchor, swap the
// sidebar highlight from "Dashboard" to "Orders" so it reflects where the
// user actually is on the page.
if (window.location.hash === '#recent-orders') {
    const navDashboard = document.getElementById('nav-dashboard');
    const navOrders     = document.getElementById('nav-orders');

    if (navDashboard && navOrders) {
        navDashboard.style.background   = 'transparent';
        navDashboard.style.color        = '#374151';
        navDashboard.style.borderLeft   = '3px solid transparent';

        navOrders.style.background   = '#eef2ff';
        navOrders.style.color        = '#4338ca';
        navOrders.style.borderLeft   = '3px solid #4338ca';
    }
}
</script>
<?php endif; ?>