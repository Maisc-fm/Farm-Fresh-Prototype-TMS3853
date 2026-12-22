
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

$userId = $_SESSION["user_id"];

$stmt = $pdo->prepare("
    SELECT cart_id FROM carts WHERE user_id = ?
");
$stmt->execute([$userId]);
$cart = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cart) {
    die("Your cart is empty.");
}

$stmt = $pdo->prepare("
    SELECT ci.quantity, p.product_name, p.price
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.product_id
    WHERE ci.cart_id = ?
");
$stmt->execute([$cart["cart_id"]]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($items)) {
    die("Your cart is empty.");
}

$total = 0;
foreach ($items as $item) {
    $total += $item["price"] * $item["quantity"];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Checkout - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Checkout</h1>

    <h2>Order Summary</h2>

    <?php foreach ($items as $item): ?>
        <p>
            <?= htmlspecialchars($item["product_name"]) ?>
            × <?= (int)$item["quantity"] ?>
            - RM<?= number_format(
                $item["price"] * $item["quantity"], 2
            ) ?>
        </p>
    <?php endforeach; ?>

    <h3>Total: RM<?= number_format($total, 2) ?></h3>

    <hr>

    <h2>Delivery Information</h2>

    <form action="payment-details.php" method="POST">

        <label>Delivery Address</label>
        <textarea
            name="delivery_address"
            rows="4"
            required
        ></textarea>

        <br><br>

        <label>Phone Number</label>
        <input
            type="tel"
            name="delivery_phone"
            maxlength="20"
            required
        >

        <br><br>

        <h2>Select Payment Method</h2>

        <label>
            <input
                type="radio"
                name="payment_method"
                value="Card Simulation"
                required
            >
            Debit / Credit Card
        </label>

        <br>

        <label>
            <input
                type="radio"
                name="payment_method"
                value="Online Banking Simulation"
                required
            >
            Online Banking
        </label>

        <br><br>

        <button type="submit">
            Continue to Payment
        </button>

    </form>

    <br>

    <a href="cart.php">Back to Cart</a>

</div>

</body>
</html>
