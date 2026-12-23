
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";
requireRole("staff");

$stmt = $pdo->query("
    SELECT
        o.order_id,
        o.total_amount,
        o.order_status,
        o.order_date,
        u.full_name AS customer_name,
        p.payment_status
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    LEFT JOIN payments p ON o.order_id = p.order_id
    ORDER BY o.order_date DESC
");

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php
$pageTitle = "Manage Orders";
require "../includes/staff-header.php";
?>

<div class="admin-page-heading">
    <h1>Customer Orders</h1>
    <p>View and manage customer orders.</p>
</div>

<div class="admin-panel">

    <?php if (empty($orders)): ?>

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
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= (int)$order["order_id"] ?></td>

                        <td>
                            <?= htmlspecialchars($order["customer_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order["order_date"]) ?>
                        </td>

                        <td>
                            RM <?= number_format((float)$order["total_amount"], 2) ?>
                        </td>

                        <td>
                            <span class="status status-pending">
                                <?= htmlspecialchars($order["order_status"]) ?>
                            </span>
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