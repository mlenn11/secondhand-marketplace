<?php
// Page header + navigation.
// Before including, a page can set:
//   $bodyClass  - 'customer-page', 'admin-page' or 'auth-page'
//   $showNav    - false to hide the top bar (login / register pages)

$isLoggedIn = isset($_SESSION['user_id']);
$role       = $_SESSION['role'] ?? null;
$bodyClass  = $bodyClass ?? '';
$showNav    = $showNav ?? true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxe &amp; Linen Marketplace</title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="<?= e($bodyClass) ?>">

<?php if ($showNav): ?>
<header class="main-header">
    <div class="logo-wrapper">
        <a href="<?= $isLoggedIn ? home_url($base) : $base . 'login.php' ?>">
            <img src="<?= $base ?>assets/images/logo.png" alt="Luxe and Linen Marketplace">
        </a>
        <span class="site-title">Luxe &amp; Linen Marketplace</span>
    </div>

    <!-- Top-right nav icons -->
    <div class="top-right-nav">
        <?php if ($isLoggedIn): ?>
            <?php if ($role === 'customer'): ?>
                <?php $cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?>
                <a href="<?= $base ?>customer/dashboard.php" class="home-icon" title="Home"><i class="fas fa-home"></i></a>
                <a href="<?= $base ?>customer/cart.php" title="Cart" class="cart-link">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= $base ?>customer/order_history.php" title="Order History"><i class="fa-solid fa-clock-rotate-left"></i></a>
            <?php elseif ($role === 'admin'): ?>
                <a href="<?= $base ?>admin/dashboard.php" class="home-icon" title="Home"><i class="fas fa-home"></i></a>
                <a href="<?= $base ?>admin/manage_products.php" title="Manage Products"><i class="fa-solid fa-boxes-stacked"></i></a>
                <a href="<?= $base ?>admin/order_history.php" title="Customer Orders"><i class="fa-solid fa-receipt"></i></a>
            <?php endif; ?>
            <a href="<?= $base ?>profile.php" title="My Profile"><i class="fa-solid fa-user"></i></a>
            <a href="<?= $base ?>logout.php" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
        <?php else: ?>
            <a href="<?= $base ?>login.php" title="Login"><i class="fa-solid fa-right-to-bracket"></i></a>
        <?php endif; ?>
    </div>
</header>
<?php endif; ?>
