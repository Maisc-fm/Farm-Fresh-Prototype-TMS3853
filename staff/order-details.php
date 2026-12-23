
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";
requireRole("staff");

$orderId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$orderId) {
    die("Invalid order ID.");
}

// Get order and customer information.
$stmt = $pdo->prepare("
    SELECT
        o.*,
        u.full_name AS customer_name,
        u.email AS customer_email,
        s.full_name AS staff_name
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    LEFT JOIN users s ON o.staff_id = s.user_id
    WHERE o.order_id = ?
");

$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found.");
}

// Get ordered products.
$stmt = $pdo->prepare("
    SELECT *
    FROM order_items
    WHERE order_id = ?
");

$stmt->execute([$orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get payment record.
$stmt = $pdo->prepare("
    SELECT
        payment_method,
        payment_amount,
        payment_status,
        transaction_reference,
        payment_date
    FROM payments
    WHERE order_id = ?
");

$stmt->execute([$orderId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

$allowedStatuses = [
    "Pending",
    "Processing",
    "Shipped",
    "Delivered",
    "Cancelled"
];

require "../includes/staff-header.php";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Details - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Order #<?= (int)$order["order_id"] ?></h1>

    <h2>Customer Information</h2>

    <p>
        <strong>Name:</strong>
        <?= htmlspecialchars($order["customer_name"]) ?>
    </p>

    <p>
        <strong>Email:</strong>
        <?= htmlspecialchars($order["customer_email"]) ?>
    </p>

    <p>
        <strong>Delivery Address:</strong>
        <?= nl2br(htmlspecialchars($order["delivery_address"])) ?>
    </p>

    <p>
        <strong>Phone:</strong>
        <?= htmlspecialchars($order["delivery_phone"]) ?>
    </p>

    <hr>

    <h2>Ordered Products</h2>

    <table class="cart-table">

        <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($items as $item): ?>

            <tr>
                <td>
                    <?= htmlspecialchars($item["product_name"]) ?>
                </td>

                <td>
                    <?= (int)$item["quantity"] ?>
                </td>

                <td>
                    RM<?= number_format($item["unit_price"], 2) ?>
                </td>

                <td>
                    RM<?= number_format($item["subtotal"], 2) ?>
                </td>
            </tr>

        <?php endforeach; ?>

    </table>

    <h3>
        Total: RM<?= number_format($order["total_amount"], 2) ?>
    </h3>

    <hr>

    <h2>Payment Information</h2>

    <?php if ($payment): ?>

        <p>
            <strong>Payment Method:</strong>
            <?= htmlspecialchars($payment["payment_method"]) ?>
        </p>

        <p>
            <strong>Payment Amount:</strong>
            RM<?= number_format($payment["payment_amount"], 2) ?>
        </p>

        <p>
            <strong>Payment Status:</strong>
            <?= htmlspecialchars($payment["payment_status"]) ?>
        </p>

        <p>
            <strong>Transaction Reference:</strong>
            <?= htmlspecialchars($payment["transaction_reference"] ?? "-") ?>
        </p>

        <p>
            <strong>Payment Date:</strong>
            <?= htmlspecialchars($payment["payment_date"] ?? "-") ?>
        </p>

        <?php if ($payment["payment_status"] === "Pending"): ?>

            <p>
                <a href="verify-payment.php">
                    Verify This Payment
                </a>
            </p>

        <?php endif; ?>

    <?php else: ?>

        <p>No payment record found.</p>

    <?php endif; ?>

    <hr>

    <h2>Update Order Status</h2>

    <p>
        Current Status:
        <strong><?= htmlspecialchars($order["order_status"]) ?></strong>
    </p>

    <form action="update-order-status.php" method="POST">

        <input
            type="hidden"
            name="order_id"
            value="<?= (int)$order["order_id"] ?>"
        >

        <label>New Status</label>

        <select name="order_status" required>

            <?php foreach ($allowedStatuses as $status): ?>

                <option
                    value="<?= htmlspecialchars($status) ?>"
                    <?= $order["order_status"] === $status ? "selected" : "" ?>
                >
                    <?= htmlspecialchars($status) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <button type="submit">
            Update Order
        </button>

    </form>

    <br>

    <a href="orders.php">Back to Orders</a>

</div>

</body>
</html>

<?php require "../includes/staff-footer.php"; ?>