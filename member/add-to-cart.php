
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';
require_once '../includes/cart-functions.php';

requireRole("member");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: products.php");
    exit();
}

$productId = filter_input(
    INPUT_POST,
    'product_id',
    FILTER_VALIDATE_INT
);

$quantity = filter_input(
    INPUT_POST,
    'quantity',
    FILTER_VALIDATE_INT
);

if (!$productId || !$quantity || $quantity < 1) {
    die("Invalid product or quantity.");
}

// Check product and available stock
$stmt = $pdo->prepare(
    "SELECT * FROM products WHERE product_id = ?"
);

$stmt->execute([$productId]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

if ($quantity > $product['stock_quantity']) {
    die("Not enough stock available.");
}

// Get or create member cart
$cartId = getOrCreateCart(
    $pdo,
    $_SESSION['user_id']
);

// Check if product is already in cart
$stmt = $pdo->prepare(
    "SELECT quantity FROM cart_items
     WHERE cart_id = ? AND product_id = ?"
);

$stmt->execute([$cartId, $productId]);

$existingItem = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existingItem) {

    $newQuantity = $existingItem['quantity'] + $quantity;

    if ($newQuantity > $product['stock_quantity']) {
        die("You cannot add more than the available stock.");
    }

    $stmt = $pdo->prepare(
        "UPDATE cart_items
         SET quantity = ?
         WHERE cart_id = ? AND product_id = ?"
    );

    $stmt->execute([
        $newQuantity,
        $cartId,
        $productId
    ]);

} else {

    $stmt = $pdo->prepare(
        "INSERT INTO cart_items
         (cart_id, product_id, quantity)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $cartId,
        $productId,
        $quantity
    ]);
}

header("Location: cart.php");
exit();

?>
