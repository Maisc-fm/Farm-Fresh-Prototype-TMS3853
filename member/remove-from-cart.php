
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

if (!$itemId) {
    die("Invalid cart item.");
}

// Only remove items belonging to the logged-in member
$sql = "DELETE ci FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.cart_id
        WHERE ci.cart_item_id = ?
        AND c.user_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $itemId,
    $_SESSION['user_id']
]);

header("Location: cart.php");
exit();

?>
