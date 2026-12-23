
<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="admin-sidebar">

    <div class="admin-brand">
        <img
            src="<?= BASE_URL ?>assets/logo.webp"
            alt="Farm Fresh Logo"
        >
        <span>Farm Fresh</span>
    </div>

    <nav class="admin-nav">

        <a href="<?= BASE_URL ?>staff/dashboard.php"
           class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <span>▦</span> Dashboard
        </a>

        <a href="<?= BASE_URL ?>staff/orders.php"
           class="<?= in_array($currentPage, ['orders.php', 'order-details.php']) ? 'active' : '' ?>">
            <span>🛒</span> Manage Orders
        </a>

        <a href="<?= BASE_URL ?>staff/verify-payment.php"
           class="<?= in_array($currentPage, ['verify-payment.php', 'update-payment-status.php']) ? 'active' : '' ?>">
            <span>▤</span> Verify Payments
        </a>

        <a href="<?= BASE_URL ?>staff/inventory.php"
           class="<?= $currentPage == 'inventory.php' ? 'active' : '' ?>">
            <span>▦</span> Inventory
        </a>

    </nav>

    <div class="admin-sidebar-bottom">
        <a href="<?= BASE_URL ?>logout.php">
            <span>↪</span> Logout
        </a>
    </div>

</aside>
