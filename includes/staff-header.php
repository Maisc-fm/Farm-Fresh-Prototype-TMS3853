
<?php
require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/role-check.php";

requireRole("staff");

$pageTitle = $pageTitle ?? "Staff Dashboard";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?> | Farm Fresh Staff</title>

    <link rel="stylesheet"
          href="<?= BASE_URL ?>assets/css/admin.css">
</head>

<body class="admin-body">

<div class="admin-layout">

    <?php require __DIR__ . "/staff-sidebar.php"; ?>

    <div class="admin-main">

        <header class="admin-topbar">
            <div>
                <h2><?= htmlspecialchars($pageTitle) ?></h2>
            </div>

            <div class="admin-user">
                <span>Staff</span>
                <strong>
                    <?= htmlspecialchars($_SESSION["full_name"] ?? "Staff") ?>
                </strong>
            </div>
        </header>

        <main class="admin-content">
