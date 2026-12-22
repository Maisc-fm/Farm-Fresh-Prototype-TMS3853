
<?php
require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/session.php";

$loggedIn = isset($_SESSION["user_id"]);
$role = $_SESSION["role"] ?? "guest";

$searchValue = htmlspecialchars(
    $_GET["q"] ?? "",
    ENT_QUOTES,
    "UTF-8"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle ?? "Farm Fresh") ?></title>

    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<header class="site-header">

    <div class="header-inner">

        <!-- Logo -->
        <a href="<?= BASE_URL ?>index.php" class="brand">
            <img
                src="<?= BASE_URL ?>assets/logo.webp"
                alt="Farm Fresh Logo"
                class="brand-logo"
            >
            <span>Farm Fresh</span>
        </a>

        <!-- Navigation -->
        <nav class="main-nav">

            <a href="<?= BASE_URL ?>index.php">Home</a>

            <a href="<?= BASE_URL ?>products.php">Products</a>

            <a href="<?= BASE_URL ?>products.php#categories">
                Categories
            </a>

        </nav>

        <!-- Search -->
        <form
            action="<?= BASE_URL ?>products.php"
            method="GET"
            class="header-search"
        >

            <input
                type="search"
                name="q"
                placeholder="Search products..."
                value="<?= $searchValue ?>"
                aria-label="Search products"
            >

            <button type="submit" aria-label="Search">
                🔍
            </button>

        </form>

        <!-- Account and Cart -->
        <div class="header-actions">

            <?php if (!$loggedIn): ?>

                <a href="<?= BASE_URL ?>login.php">
                    Login
                </a>

                <span>/</span>

                <a href="<?= BASE_URL ?>register.php">
                    Register
                </a>

            <?php elseif ($role === "member"): ?>

                <a href="<?= BASE_URL ?>member/dashboard.php">
                    My Account
                </a>

            <?php elseif ($role === "staff"): ?>

                <a href="<?= BASE_URL ?>staff/dashboard.php">
                    Staff Dashboard
                </a>

            <?php elseif ($role === "admin"): ?>

                <a href="<?= BASE_URL ?>admin/dashboard.php">
                    Admin Dashboard
                </a>

            <?php endif; ?>

            <a href="<?= BASE_URL ?>cart.php" class="cart-link">
                🛒 Cart
            </a>

            <?php if ($loggedIn): ?>

                <a href="<?= BASE_URL ?>logout.php">
                    Logout
                </a>

            <?php endif; ?>

        </div>

    </div>

</header>

<main class="site-main">
