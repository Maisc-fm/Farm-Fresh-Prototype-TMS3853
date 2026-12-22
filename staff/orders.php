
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
        u.full_name AS customer_name
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.order_date DESC
");

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Orders - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Customer Orders</h1>

    <?php if (empty($orders)): ?>

        <p>No customer orders found.</p>

    <?php else: ?>

        <table class="cart-table">

            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php foreach ($orders as $order): ?>

                <tr>

                    <td>
                        #<?= (int)$order["order_id"] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($order["customer_name"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($order["order_date"]) ?>
                    </td>

                    <td>
                        RM<?= number_format(
                            $order["total_amount"], 2
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($order["order_status"]) ?>
                    </td>

                    <td>
                        <a href="order-details.php?id=<?= (int)$order["order_id"] ?>">
                            View Details
                        </a>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    <?php endif; ?>

</div>

</body>
</html>
