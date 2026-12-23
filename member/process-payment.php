
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit();
}

$checkout = $_SESSION["pending_checkout"] ?? null;
$token = $_POST["payment_token"] ?? "";
$result = $_POST["payment_result"] ?? "";

if (
    !$checkout ||
    empty($_SESSION["payment_token"]) ||
    !hash_equals($_SESSION["payment_token"], $token)
) {
    die("Invalid or expired payment session.");
}

if (!in_array($result, ["success", "failed"], true)) {
    die("Invalid payment result.");
}

// Simulated payment failure: retain existing failure behaviour.
if ($result === "failed") {
    unset($_SESSION["pending_checkout"]);
    unset($_SESSION["payment_token"]);

    header("Location: payment-failed.php");
    exit();
}

$userId = $_SESSION["user_id"];

try {
    $pdo->beginTransaction();

    // Get the member's cart.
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

    // Get cart products and lock product rows.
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

    // Check stock and calculate total.
    $total = 0;

    foreach ($items as $item) {
        if ($item["quantity"] > $item["stock_quantity"]) {
            throw new Exception(
                "Insufficient stock for " . $item["product_name"]
            );
        }

        $total += $item["price"] * $item["quantity"];
    }

    // Create order with Pending status.
    $stmt = $pdo->prepare("
        INSERT INTO orders (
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
        $checkout["address"],
        $checkout["phone"],
        $total
    ]);

    $orderId = $pdo->lastInsertId();

    // Insert order items.
    $insertItem = $pdo->prepare("
        INSERT INTO order_items (
            order_id,
            product_id,
            product_name,
            quantity,
            unit_price,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    // Reserve stock by deducting it from available stock.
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
            throw new Exception("Stock changed. Please try again.");
        }
    }

    // Save payment as Pending for staff verification.
    $reference = "FF-" . strtoupper(bin2hex(random_bytes(6)));

    $stmt = $pdo->prepare("
        INSERT INTO payments (
            order_id,
            payment_method,
            payment_amount,
            payment_status,
            transaction_reference,
            payment_date
        )
        VALUES (?, ?, ?, 'Pending', ?, NOW())
    ");

    $stmt->execute([
        $orderId,
        $checkout["method"],
        $total,
        $reference
    ]);

    // Empty the cart.
    $stmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE cart_id = ?
    ");
    $stmt->execute([$cartId]);

    $pdo->commit();

    // Clear temporary checkout data.
    unset($_SESSION["pending_checkout"]);
    unset($_SESSION["payment_token"]);

    header("Location: order-confirmation.php?id=" . $orderId);
    exit();

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    unset($_SESSION["pending_checkout"]);
    unset($_SESSION["payment_token"]);

    die("Payment could not be completed. Please return to your cart and try again.");
}
?>
