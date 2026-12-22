
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit();
}

$address = trim($_POST["delivery_address"] ?? "");
$phone = trim($_POST["delivery_phone"] ?? "");
$method = $_POST["payment_method"] ?? "";

$allowedMethods = [
    "Card Simulation",
    "Online Banking Simulation"
];

if (
    $address === "" ||
    $phone === "" ||
    !in_array($method, $allowedMethods, true)
) {
    die("Invalid checkout information.");
}

// Check that the member still has cart items
$userId = $_SESSION["user_id"];

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM carts c
    JOIN cart_items ci ON c.cart_id = ci.cart_id
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);

if ((int)$stmt->fetchColumn() === 0) {
    die("Your cart is empty.");
}

// Temporarily store checkout details
$_SESSION["pending_checkout"] = [
    "address" => $address,
    "phone" => $phone,
    "method" => $method
];

// Create a one-time submission token
$_SESSION["payment_token"] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Details - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Payment</h1>

    <p>
        Payment Method:
        <strong>
            <?= htmlspecialchars($method) ?>
        </strong>
    </p>

    <p>
        This is a simulated payment page for the
        Farm Fresh project. No real payment will be made.
    </p>

    <hr>

    <h2>Complete Simulated Payment</h2>

    <p>
        Click the button below to simulate a successful
        payment. You can also simulate a failed payment
        for testing.
    </p>

    <form action="process-payment.php" method="POST">

        <input
            type="hidden"
            name="payment_token"
            value="<?= htmlspecialchars($_SESSION["payment_token"]) ?>"
        >

        <button
            type="submit"
            name="payment_result"
            value="success"
        >
            Simulate Successful Payment
        </button>

        <br><br>

        <button
            type="submit"
            name="payment_result"
            value="failed"
        >
            Simulate Failed Payment
        </button>

    </form>

    <br>

    <a href="checkout.php">Back to Checkout</a>

</div>

</body>
</html>
