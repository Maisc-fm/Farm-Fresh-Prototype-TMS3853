
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("admin");

// 1. Gross paid revenue
$stmt = $pdo->query("
    SELECT COALESCE(SUM(o.total_amount), 0)
    FROM orders o
    JOIN payments p ON o.order_id = p.order_id
    WHERE p.payment_status = 'Successful'
");
$totalRevenue = (float)$stmt->fetchColumn();

// 2. Number of successfully paid orders
$stmt = $pdo->query("
    SELECT COUNT(DISTINCT o.order_id)
    FROM orders o
    JOIN payments p ON o.order_id = p.order_id
    WHERE p.payment_status = 'Successful'
");
$totalOrders = (int)$stmt->fetchColumn();

// 3. Number of registered members
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'member'
");
$totalMembers = (int)$stmt->fetchColumn();

// 4. Total products
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM products
");
$totalProducts = (int)$stmt->fetchColumn();

// 5. Orders awaiting processing
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE order_status = 'Pending'
");
$pendingOrders = (int)$stmt->fetchColumn();

// 6. Monthly revenue for the latest six months
$startDate = new DateTimeImmutable("first day of this month");
$startDate = $startDate->modify("-5 months");

$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(o.order_date, '%Y-%m') AS month_key,
        SUM(o.total_amount) AS revenue
    FROM orders o
    JOIN payments p ON o.order_id = p.order_id
    WHERE p.payment_status = 'Successful'
      AND o.order_date >= ?
    GROUP BY DATE_FORMAT(o.order_date, '%Y-%m')
    ORDER BY month_key ASC
");

$stmt->execute([$startDate->format("Y-m-d")]);
$monthlyResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare six months, including months with no sales
$monthLabels = [];
$monthRevenue = [];

$monthlyLookup = [];

foreach ($monthlyResults as $row) {
    $monthlyLookup[$row["month_key"]] =
        (float)$row["revenue"];
}

for ($i = 0; $i < 6; $i++) {

    $month = $startDate->modify("+$i months");
    $key = $month->format("Y-m");

    $monthLabels[] = $month->format("M Y");
    $monthRevenue[] = $monthlyLookup[$key] ?? 0;
}

// 7. Order status distribution
$stmt = $pdo->query("
    SELECT
        order_status,
        COUNT(*) AS total
    FROM orders
    GROUP BY order_status
    ORDER BY order_status
");

$statusResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = [];
$statusCounts = [];

foreach ($statusResults as $row) {
    $statusLabels[] = $row["order_status"];
    $statusCounts[] = (int)$row["total"];
}

// 8. Best-selling products
$stmt = $pdo->query("
    SELECT
        oi.product_name,
        SUM(oi.quantity) AS units_sold,
        SUM(oi.subtotal) AS sales_amount
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN payments p ON o.order_id = p.order_id
    WHERE p.payment_status = 'Successful'
    GROUP BY oi.product_id, oi.product_name
    ORDER BY units_sold DESC
    LIMIT 5
");

$bestSellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 9. Sales by category
$stmt = $pdo->query("
    SELECT
        c.category_name,
        SUM(oi.subtotal) AS category_sales
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    JOIN orders o ON oi.order_id = o.order_id
    JOIN payments pay ON o.order_id = pay.order_id
    WHERE pay.payment_status = 'Successful'
    GROUP BY c.category_id, c.category_name
    ORDER BY category_sales DESC
");

$categoryResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categoryLabels = [];
$categorySales = [];

foreach ($categoryResults as $row) {
    $categoryLabels[] = $row["category_name"];
    $categorySales[] = (float)$row["category_sales"];
}

require "../includes/admin-header.php";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Analytics - Farm Fresh</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<div class="analytics-container">

    <h1>Admin Analytics Dashboard</h1>

    <p>Overview of Farm Fresh sales and business performance.</p>

    <!-- Summary Cards -->
    <div class="analytics-cards">

        <div class="analytics-card">
            <h3>Gross Paid Revenue</h3>
            <p>RM<?= number_format($totalRevenue, 2) ?></p>
        </div>

        <div class="analytics-card">
            <h3>Paid Orders</h3>
            <p><?= $totalOrders ?></p>
        </div>

        <div class="analytics-card">
            <h3>Registered Members</h3>
            <p><?= $totalMembers ?></p>
        </div>

        <div class="analytics-card">
            <h3>Total Products</h3>
            <p><?= $totalProducts ?></p>
        </div>

        <div class="analytics-card">
            <h3>Pending Orders</h3>
            <p><?= $pendingOrders ?></p>
        </div>

    </div>

    <!-- Monthly Revenue Chart -->
    <div class="analytics-chart">

        <h2>Monthly Revenue</h2>

        <canvas id="revenueChart"></canvas>

    </div>

    <!-- Order Status Chart -->
    <div class="analytics-chart">

        <h2>Order Status Distribution</h2>

        <canvas id="statusChart"></canvas>

    </div>

    <!-- Category Sales Chart -->
    <div class="analytics-chart">

        <h2>Sales by Category</h2>

        <canvas id="categoryChart"></canvas>

    </div>

    <!-- Best Selling Products -->
    <div class="analytics-chart">

        <h2>Top 5 Best-Selling Products</h2>

        <?php if (empty($bestSellers)): ?>

            <p>No sales data available yet.</p>

        <?php else: ?>

            <table class="cart-table">

                <tr>
                    <th>Product</th>
                    <th>Units Sold</th>
                    <th>Sales Amount</th>
                </tr>

                <?php foreach ($bestSellers as $product): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($product["product_name"]) ?>
                        </td>

                        <td>
                            <?= (int)$product["units_sold"] ?>
                        </td>

                        <td>
                            RM<?= number_format(
                                $product["sales_amount"], 2
                            ) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

        <?php endif; ?>

    </div>

    <br>

    <a href="dashboard.php">Back to Admin Dashboard</a>

</div>

<script>

// Monthly Revenue
new Chart(document.getElementById("revenueChart"), {

    type: "bar",

    data: {
        labels: <?= json_encode($monthLabels) ?>,

        datasets: [{
            label: "Revenue (RM)",
            data: <?= json_encode($monthRevenue) ?>,
            borderWidth: 1
        }]
    },

    options: {
        responsive: true,
        plugins: {
            legend: {
                display: true
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }

});

// Order Status Distribution
new Chart(document.getElementById("statusChart"), {

    type: "doughnut",

    data: {
        labels: <?= json_encode($statusLabels) ?>,

        datasets: [{
            label: "Orders",
            data: <?= json_encode($statusCounts) ?>
        }]
    },

    options: {
        responsive: true
    }

});

// Sales by Category
new Chart(document.getElementById("categoryChart"), {

    type: "pie",

    data: {
        labels: <?= json_encode($categoryLabels) ?>,

        datasets: [{
            label: "Sales (RM)",
            data: <?= json_encode($categorySales) ?>
        }]
    },

    options: {
        responsive: true
    }

});

</script>

</body>
</html>
