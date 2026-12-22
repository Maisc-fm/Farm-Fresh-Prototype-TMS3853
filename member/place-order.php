
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit();
}

$userId = $_SESSION["user_id"];

$address = trim($_POST["delivery_address"] ?? "");
$phone = trim($_POST["delivery_phone"] ?? "");

if ($address === "" || $phone === "") {
    die("Please provide your delivery address and phone number.");
}

try {
    // Start database transaction
    $pdo->beginTransaction();

    // Find this member's cart
    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $cart = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cart) {
        throw new Exception("Cart not found.");
    }

    $cartId = $cart["cart_id"];

    // Lock cart products while checking stock
    $stmt = $pdo->prepare("
        SELECT
            ci.product_id,
            ci.quantity,
            p.product_name,
            p.price,
            p.stock_quantity
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$cartId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        throw new Exception("Your cart is empty.");
    }

    // Check stock and calculate total
    $total = 0;

    foreach ($items as $item) {

        if ($item["quantity"] > $item["stock_quantity"]) {
            throw new Exception(
                "Not enough stock for " . $item["product_name"]
            );
        }

        $total += $item["price"] * $item["quantity"];
    }

    // Create the main order
    $stmt = $pdo->prepare("
        INSERT INTO orders
        (
            user_id,
            delivery_address,
            delivery_phone,
            total_amount,
            order_status
        )
        VALUES (?, ?, ?, ?, 'Pending')
    ");

    $stmt->execute([
        $userId,
        $address,
        $phone,
        $total
    ]);

    $orderId = $pdo->lastInsertId();

    // Save individual order items
    $insertItem = $pdo->prepare("
        INSERT INTO order_items
        (
            order_id,
            product_id,
            product_name,
            quantity,
            unit_price,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    // Reduce product stock
    $updateStock = $pdo->prepare("
        UPDATE products
        SET stock_quantity = stock_quantity - ?
        WHERE product_id = ?
          AND stock_quantity >= ?
    ");

    foreach ($items as $item) {

        $subtotal = $item["price"] * $item["quantity"];

        $insertItem->execute([
            $orderId,
            $item["product_id"],
            $item["product_name"],
            $item["quantity"],
            $item["price"],
            $subtotal
        ]);

        $updateStock->execute([
            $item["quantity"],
            $item["product_id"],
            $item["quantity"]
        ]);

        if ($updateStock->rowCount() !== 1) {
            throw new Exception(
                "Stock changed. Please review your cart."
            );
        }
    }

    // Clear the member's cart after successful order creation
    $stmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE cart_id = ?
    ");
    $stmt->execute([$cartId]);

    // Save all changes
    $pdo->commit();

    // Go to order confirmation
    header("Location: order-confirmation.php?id=" . $orderId);
    exit();

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Keep technical details out of the page
    error_log($e->getMessage());

    die(
        "Unable to place your order. " .
        htmlspecialchars($e->getMessage())
    );
}
?>