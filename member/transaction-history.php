
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

$userId = $_SESSION["user_id"];

$stmt = $pdo->prepare("
    SELECT
        o.*,
        p.payment_status,
        p.payment_method
    FROM orders o
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE o.user_id = ?
    ORDER BY o.order_date DESC
");

$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

require "../includes/header.php";
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>My Orders</h1>

    <?php if (empty($orders)): ?>

        <p>You have not placed any orders yet.</p>

        <a href="products.php">Start Shopping</a>

    <?php else: ?>

        <table class="cart-table">

            <tr>
                <th>Order ID</th>
                <th>Date</th>
                <th>Total</th>
                <th>Status</th>
                <th>Details</th>
                <th>Payment Status</th>
            </tr>

            <?php foreach ($orders as $order): ?>

                <tr>
                    <td>
                        #<?= (int)$order["order_id"] ?>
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
                        <a href="order-confirmation.php?id=<?= (int)$order["order_id"] ?>">
                            View
                        </a>
                    </td>
                    
                    <td>
                        <?= htmlspecialchars($order["payment_status"] ?? "Unpaid") ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </table>

    <?php endif; ?>

</div>

</body>
</html>
