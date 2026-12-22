
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';

requireRole("member");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cart.php");
    exit();
}

$itemId = filter_input(
    INPUT_POST,
    'cart_item_id',
    FILTER_VALIDATE_INT
);

$quantity = filter_input(
    INPUT_POST,
    'quantity',
    FILTER_VALIDATE_INT
);

if (!$itemId || !$quantity || $quantity < 1) {
    die("Invalid cart quantity.");
}

// Verify that this item belongs to the logged-in member
$sql = "SELECT ci.cart_item_id, p.stock_quantity
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.cart_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_item_id = ?
        AND c.user_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $itemId,
    $_SESSION['user_id']
]);

$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die("Cart item not found.");
}

if ($quantity > $item['stock_quantity']) {
    die("Quantity exceeds available stock.");
}

$stmt = $pdo->prepare(
    "UPDATE cart_items
     SET quantity = ?
     WHERE cart_item_id = ?"
);

$stmt->execute([$quantity, $itemId]);

header("Location: cart.php");
exit();

?>
