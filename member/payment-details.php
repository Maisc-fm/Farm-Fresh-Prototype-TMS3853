
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];
$addressId = (int)($_POST["address_id"] ?? 0);
$method = $_POST["payment_method"] ?? "";

$allowedMethods = [
    "Online Banking",
    "Credit/Debit Card",
    "E-Wallet"
];

if (!in_array($method, $allowedMethods, true) || $addressId < 1) {
    die("Invalid checkout information.");
}

// Retrieve the selected address belonging to this member
$stmt = $pdo->prepare("
    SELECT
        recipient_name,
        phone_number,
        delivery_address
    FROM member_addresses
    WHERE address_id = ? AND user_id = ?
");
$stmt->execute([$addressId, $userId]);
$address = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$address) {
    die("The selected delivery address could not be found.");
}

// Check that the member still has cart items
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

// Store selected delivery and payment details
$_SESSION["pending_checkout"] = [
    "address_id" => $addressId,
    "recipient_name" => $address["recipient_name"],
    "address" => $address["delivery_address"],
    "phone" => $address["phone_number"],
    "method" => $method
];

// Generate a one-time payment token
$_SESSION["payment_token"] = bin2hex(random_bytes(32));

require "../includes/header.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Details - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Payment Details</h1>

    <h2>Delivery Information</h2>

    <div class="payment-address-card">

        <p>
            <strong>Recipient:</strong>
            <?= htmlspecialchars($address["recipient_name"]) ?>
        </p>

        <p>
            <strong>Delivery Address:</strong><br>
            <?= nl2br(htmlspecialchars($address["delivery_address"])) ?>
        </p>

        <p>
            <strong>Phone Number:</strong>
            <?= htmlspecialchars($address["phone_number"]) ?>
        </p>

        <a href="checkout.php">Change delivery address</a>

    </div>

    <hr>

    <h2>Payment Method</h2>

    <p>
        <?= htmlspecialchars(
            $method === "Card Simulation"
                ? "Debit / Credit Card"
                : "Online Banking"
        ) ?>
    </p>

    <p>
        This is a simulated payment page for the Farm Fresh project.
        No real payment will be made.
    </p>

    <hr>

    <h2>Complete Simulated Payment</h2>

    <p>
        Choose an option below to simulate your payment result.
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
