
<?php
require_once "../config/database.php";

$pageTitle = "Dashboard";
require "../includes/staff-header.php";

// Total customer orders
$totalOrders = $pdo->query("
    SELECT COUNT(*) FROM orders
")->fetchColumn();

// Orders awaiting processing
$pendingOrders = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE order_status = 'Pending'
")->fetchColumn();

// Payments awaiting verification
$pendingPayments = $pdo->query("
    SELECT COUNT(*)
    FROM payments
    WHERE payment_status = 'Pending'
")->fetchColumn();

// Products with low stock
$lowStock = $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE stock_quantity <= 10
")->fetchColumn();

// Recent customer orders
$stmt = $pdo->query("
    SELECT
        o.order_id,
        u.full_name AS customer_name,
        o.order_date,
        o.total_amount,
        o.order_status,
        p.payment_status
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    LEFT JOIN payments p ON o.order_id = p.order_id
    ORDER BY o.order_date DESC
    LIMIT 5
");

$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="admin-page-heading">
    <h1>Welcome to Farm Fresh Staff</h1>
    <p>Here's an overview of your daily store operations.</p>
</div>

<!-- Summary Cards -->
<div class="admin-stats">

    <div class="admin-stat-card">
        <p>Total Orders</p>
        <h2><?= number_format($totalOrders) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Pending Orders</p>
        <h2><?= number_format($pendingOrders) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Pending Payments</p>
        <h2><?= number_format($pendingPayments) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Low Stock Products</p>
        <h2><?= number_format($lowStock) ?></h2>
    </div>

</div>

<!-- Recent Orders -->
<div class="admin-panel">

    <h3>Recent Customer Orders</h3>

    <?php if (empty($recentOrders)): ?>

        <div class="admin-empty">
            No customer orders found.
        </div>

    <?php else: ?>

        <table class="admin-table">

            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Order Status</th>
                    <th>Payment Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($recentOrders as $order): ?>

                    <tr>
                        <td>#<?= (int)$order["order_id"] ?></td>

                        <td>
                            <?= htmlspecialchars($order["customer_name"]) ?>
                        </td>

                        <td>
                            <?= date("d M Y", strtotime($order["order_date"])) ?>
                        </td>

                        <td>
                            RM <?= number_format((float)$order["total_amount"], 2) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order["order_status"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order["payment_status"] ?? "No Payment") ?>
                        </td>

                        <td>
                            <a href="order-details.php?id=<?= (int)$order["order_id"] ?>">
                                View Details
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

<?php require "../includes/staff-footer.php"; ?>
