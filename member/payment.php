
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

$userId = $_SESSION["user_id"];
$orderId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$orderId) {
    die("Invalid order.");
}

// Get order belonging to this member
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

// Only unpaid pending orders can be paid
if ($order["order_status"] !== "Pending") {
    die("This order is not awaiting payment.");
}

// Check whether a payment has already been recorded
$stmt = $pdo->prepare("
    SELECT payment_id
    FROM payments
    WHERE order_id = ?
");
$stmt->execute([$orderId]);

if ($stmt->fetch()) {
    die("A payment attempt has already been recorded for this order.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Payment</h1>

    <h2>Order #<?= (int)$order["order_id"] ?></h2>

    <h3>
        Amount to Pay:
        RM<?= number_format($order["total_amount"], 2) ?>
    </h3>

    <p>
        Select your payment method and simulate the payment result.
    </p>

    <form action="process-payment.php" method="POST">

        <input
            type="hidden"
            name="order_id"
            value="<?= (int)$order["order_id"] ?>"
        >

        <label>Payment Method</label>

        <select name="payment_method" required>
            <option value="">Select payment method</option>
            <option value="Online Banking">Online Banking</option>
            <option value="Credit/Debit Card">Credit/Debit Card</option>
            <option value="E-Wallet">E-Wallet</option>
        </select>

        <br><br>

        <label>Simulated Payment Result</label>

        <select name="payment_result" required>
            <option value="">Select test result</option>
            <option value="Successful">Successful</option>
            <option value="Failed">Failed</option>
        </select>

        <br><br>

        <button type="submit">
            Confirm Payment
        </button>

    </form>

    <p>
        <small>
            Demo only. No actual payment will be made.
        </small>
    </p>

</div>

</body>
</html>