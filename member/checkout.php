
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

$userId = (int)$_SESSION["user_id"];
$message = "";

require "../includes/header.php";

// Add a new delivery address directly from checkout
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "add_address") {

    $label = trim($_POST["address_label"] ?? "");
    $recipient = trim($_POST["recipient_name"] ?? "");
    $phone = trim($_POST["address_phone"] ?? "");
    $address = trim($_POST["delivery_address"] ?? "");

    if ($label === "" || $recipient === "" ||
        $phone === "" || $address === "") {

        $message = "Please complete all delivery address fields.";

    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM member_addresses
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $isFirstAddress = ((int)$stmt->fetchColumn() === 0);

            $makeDefault = $isFirstAddress ||
                isset($_POST["is_default"]);

            $pdo->beginTransaction();

            if ($makeDefault) {
                $stmt = $pdo->prepare("
                    UPDATE member_addresses
                    SET is_default = 0
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
            }

            $stmt = $pdo->prepare("
                INSERT INTO member_addresses (
                    user_id,
                    address_label,
                    recipient_name,
                    phone_number,
                    delivery_address,
                    is_default
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $label,
                $recipient,
                $phone,
                $address,
                $makeDefault ? 1 : 0
            ]);

            $pdo->commit();

            header("Location: checkout.php?address_added=1");
            exit();

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $message = "Unable to save the address. Please try again.";
        }
    }
}

if (isset($_GET["address_added"])) {
    $message = "Your new delivery address has been saved.";
}

// Get member's cart
$stmt = $pdo->prepare("
    SELECT cart_id
    FROM carts
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$cart = $stmt->fetch(PDO::FETCH_ASSOC);

$items = [];

if ($cart) {
    $stmt = $pdo->prepare("
        SELECT
            ci.quantity,
            p.product_name,
            p.price
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?
    ");
    $stmt->execute([$cart["cart_id"]]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (empty($items)) {
    header("Location: cart.php?empty=1");
    exit();
}

$total = 0;

foreach ($items as $item) {
    $total += $item["price"] * $item["quantity"];
}

// Get saved delivery addresses
$stmt = $pdo->prepare("
    SELECT *
    FROM member_addresses
    WHERE user_id = ?
    ORDER BY is_default DESC, address_id DESC
");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$defaultAddressId = 0;

foreach ($addresses as $address) {
    if ($address["is_default"]) {
        $defaultAddressId = (int)$address["address_id"];
        break;
    }
}

if (!$defaultAddressId && !empty($addresses)) {
    $defaultAddressId = (int)$addresses[0]["address_id"];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Checkout</h1>

    <?php if ($message !== ""): ?>
        <p class="checkout-notice">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <h2>Order Summary</h2>

    <table class="cart-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item["product_name"]) ?></td>
                    <td>RM<?= number_format($item["price"], 2) ?></td>
                    <td><?= (int)$item["quantity"] ?></td>
                    <td>
                        RM<?= number_format(
                            $item["price"] * $item["quantity"], 2
                        ) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3 class="checkout-total">
        Total: RM<?= number_format($total, 2) ?>
    </h3>

    <hr>

    <h2>Delivery Address</h2>

    <?php if (empty($addresses)): ?>

        <div class="checkout-address-empty">
            <h3>No delivery address saved yet</h3>
            <p>Please add a delivery address before continuing to payment.</p>
        </div>

    <?php else: ?>

        <form action="payment-details.php" method="POST">

            <div class="checkout-address-options">

                <?php foreach ($addresses as $address): ?>

                    <label class="checkout-address-option">

                        <input
                            type="radio"
                            name="address_id"
                            value="<?= (int)$address["address_id"] ?>"
                            <?= (int)$address["address_id"] === $defaultAddressId
                                ? "checked" : "" ?>
                            required
                        >

                        <span class="checkout-address-info">

                            <strong>
                                <?= htmlspecialchars($address["address_label"]) ?>
                            </strong>

                            <?php if ($address["is_default"]): ?>
                                <span class="default-address-badge">
                                    Default
                                </span>
                            <?php endif; ?>

                            <span>
                                <?= htmlspecialchars($address["recipient_name"]) ?>
                            </span>

                            <span>
                                <?= nl2br(htmlspecialchars($address["delivery_address"])) ?>
                            </span>

                            <span>
                                Phone: <?= htmlspecialchars($address["phone_number"]) ?>
                            </span>

                        </span>

                    </label>

                <?php endforeach; ?>

            </div>

            <h2>Select Payment Method</h2>

            <label class="checkout-payment-option">
                <input type="radio" name="payment_method"
                       value="Online Banking" required>
                Online Banking
            </label>
                                        
            <label class="checkout-payment-option">
                <input type="radio" name="payment_method"
                       value="Credit/Debit Card">
                Credit/Debit Card
            </label>
                                        
            <label class="checkout-payment-option">
                <input type="radio" name="payment_method"
                       value="E-Wallet">
                E-Wallet
            </label>
            <br>

            <button type="submit" class="checkout-btn">
                Continue to Payment
            </button>

        </form>

    <?php endif; ?>

    <details class="checkout-add-address">

        <summary>
            + Add Another Delivery Address
        </summary>

        <form method="POST" class="checkout-address-form">

            <input type="hidden" name="action" value="add_address">

            <label>Address Label</label>
            <input
                type="text"
                name="address_label"
                placeholder="e.g. Home, University, Office"
                required
            >

            <label>Recipient Name</label>
            <input
                type="text"
                name="recipient_name"
                value="<?= htmlspecialchars($_SESSION["full_name"] ?? "") ?>"
                required
            >

            <label>Phone Number</label>
            <input
                type="tel"
                name="address_phone"
                maxlength="20"
                placeholder="Enter phone number"
                required
            >

            <label>Full Delivery Address</label>
            <textarea
                name="delivery_address"
                rows="4"
                placeholder="House number, street, area, city, postcode and state"
                required
            ></textarea>

            <label class="checkout-default-checkbox">
                <input type="checkbox" name="is_default" value="1">
                Set as default delivery address
            </label>

            <button type="submit" class="checkout-btn">
                Save Address
            </button>

        </form>

    </details>

    <br>
    <a href="cart.php">Back to Cart</a>

</div>

</body>
</html>
