<?php
$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$cartCount = (int)$stmt->fetchColumn();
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
                Electronics Store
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
        MAIN MENU
    </div>

    <!-- Navigation -->

    <nav style="
        display:flex;
        flex-direction:column;
        gap:6px;
    ">

        <!-- Browse -->

        <a href="dashboard.php"
        style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:10px;
        text-decoration:none;
        background:<?= $active=='shop' ? '#eef2ff' : 'transparent' ?>;
        color:<?= $active=='shop' ? '#4338ca' : '#374151' ?>;
        font-weight:600;
        border-left:3px solid <?= $active=='shop' ? '#4338ca' : 'transparent' ?>;
        ">

            <span style="width:22px;height:22px;display:flex;">
                <?= icon('grid') ?>
            </span>

            Browse Devices

        </a>

        <!-- Cart -->

        <a href="cart.php"
        style="
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:10px;
        text-decoration:none;
        background:<?= $active=='cart' ? '#eef2ff' : 'transparent' ?>;
        color:<?= $active=='cart' ? '#4338ca' : '#374151' ?>;
        font-weight:600;
        border-left:3px solid <?= $active=='cart' ? '#4338ca' : 'transparent' ?>;
        ">

            <span style="width:22px;height:22px;display:flex;">
                <?= icon('cart') ?>
            </span>

            <span style="flex:1;">
                My Cart
            </span>

            <?php if($cartCount): ?>

            <span style="
                background:#4338ca;
                color:#fff;
                border-radius:20px;
                padding:2px 8px;
                font-size:11px;
                font-weight:700;
            ">
                <?= $cartCount ?>
            </span>

            <?php endif; ?>

        </a>

        <!-- Orders -->

        <a href="orders.php"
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

            My Orders

        </a>

    </nav>

    <!-- Bottom -->

    <div style="margin-top:auto;">

        <!-- User -->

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
                    Customer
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