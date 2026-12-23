
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

$userId = $_SESSION["user_id"];
$orderId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$orderId) {
    die("Invalid order.");
}

// Retrieve the order belonging to this member.
$stmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE order_id = ? AND user_id = ?
");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found.");
}

// Retrieve ordered products.
$stmt = $pdo->prepare("
    SELECT *
    FROM order_items
    WHERE order_id = ?
");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retrieve payment status.
$stmt = $pdo->prepare("
    SELECT payment_method, payment_amount, payment_status,
           transaction_reference, payment_date
    FROM payments
    WHERE order_id = ?
");
$stmt->execute([$orderId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

require "../includes/header.php";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Confirmation - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Order Submitted</h1>

    <p>
        Your simulated payment has been submitted.
        It is awaiting staff verification.
    </p>

    <p>
        <strong>Receipt Number:</strong>
        FF-<?= str_pad($order["order_id"], 6, "0", STR_PAD_LEFT) ?>
    </p>

    <h2>Order #<?= (int)$order["order_id"] ?></h2>

    <p>
        <strong>Order Date:</strong>
        <?= htmlspecialchars($order["order_date"]) ?>
    </p>

    <p>
        <strong>Order Status:</strong>
        <?= htmlspecialchars($order["order_status"]) ?>
    </p>

    <?php if ($payment): ?>
        <p>
            <strong>Payment Status:</strong>
            <?= htmlspecialchars($payment["payment_status"]) ?>
        </p>

        <p>
            <strong>Payment Method:</strong>
            <?= htmlspecialchars($payment["payment_method"]) ?>
        </p>

        <p>
            <strong>Transaction Reference:</strong>
            <?= htmlspecialchars($payment["transaction_reference"]) ?>
        </p>
    <?php endif; ?>

    <p>
        <strong>Delivery Address:</strong>
        <?= nl2br(htmlspecialchars($order["delivery_address"])) ?>
    </p>

    <p>
        <strong>Phone:</strong>
        <?= htmlspecialchars($order["delivery_phone"]) ?>
    </p>

    <h2>Ordered Products</h2>

    <?php foreach ($items as $item): ?>
        <p>
            <?= htmlspecialchars($item["product_name"]) ?>
            × <?= (int)$item["quantity"] ?>
            - RM<?= number_format($item["subtotal"], 2) ?>
        </p>
    <?php endforeach; ?>

    <h3>
        Total: RM<?= number_format($order["total_amount"], 2) ?>
    </h3>

    <a href="transaction-history.php">View My Orders</a>

    <br><br>

    <a href="products.php">Continue Shopping</a>

</div>

</body>
</html>
