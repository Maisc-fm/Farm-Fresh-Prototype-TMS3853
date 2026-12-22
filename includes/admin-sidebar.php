<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="admin-sidebar">

    <div class="admin-brand">
        <img
            src="<?= BASE_URL ?>assets/images/farmfresh-logo.png"
            alt="Farm Fresh Logo"
        >
        <span>Farm Fresh</span>
    </div>

    <nav class="admin-nav">

        <a href="<?= BASE_URL ?>admin/dashboard.php"
           class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <span>▦</span> Dashboard
        </a>

        <a href="<?= BASE_URL ?>admin/products.php"
           class="<?= in_array($currentPage, ['products.php', 'add-product.php', 'edit-product.php']) ? 'active' : '' ?>">
            <span>▣</span> Products
        </a>

        <a href="<?= BASE_URL ?>admin/members.php"
           class="<?= in_array($currentPage, ['members.php', 'member-details.php']) ? 'active' : '' ?>">
            <span>♙</span> Members
        </a>

        <a href="<?= BASE_URL ?>admin/transactions.php"
           class="<?= $currentPage == 'transactions.php' ? 'active' : '' ?>">
            <span>▤</span> Transactions
        </a>

        <a href="<?= BASE_URL ?>admin/sales-report.php"
           class="<?= $currentPage == 'sales-report.php' ? 'active' : '' ?>">
            <span>▥</span> Sales Report
        </a>

        <a href="<?= BASE_URL ?>admin/promotions.php"
           class="<?= $currentPage == 'promotions.php' ? 'active' : '' ?>">
            <span>％</span> Promotions
        </a>

        <a href="<?= BASE_URL ?>admin/inventory.php"
           class="<?= $currentPage == 'inventory.php' ? 'active' : '' ?>">
            <span>▦</span> Inventory
        </a>

        <a href="<?= BASE_URL ?>admin/orders.php"
           class="<?= $currentPage == 'orders.php' ? 'active' : '' ?>">
            <span>🛒</span> Orders
        </a>

    </nav>

    <div class="admin-sidebar-bottom">
        <a href="<?= BASE_URL ?>logout.php">
            <span>↪</span> Logout
        </a>
    </div>

</aside>