
<?php
require_once "config/database.php";
require_once "config/session.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: products.php");
    exit();
}

$productId = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);

if (!$productId || !$quantity || $quantity < 1) {
    die("Invalid product or quantity.");
}

// Check product and stock
$stmt = $pdo->prepare("
    SELECT product_id, stock_quantity
    FROM products
    WHERE product_id = ?
");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product || $product["stock_quantity"] < 1) {
    die("Product is unavailable.");
}

$userId = $_SESSION["user_id"] ?? null;

if ($userId && ($_SESSION["role"] ?? "") === "member") {

    // Registered member: use database cart
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            SELECT cart_id FROM carts WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $cartId = $stmt->fetchColumn();

        if (!$cartId) {
            $stmt = $pdo->prepare("
                INSERT INTO carts (user_id) VALUES (?)
            ");
            $stmt->execute([$userId]);
            $cartId = $pdo->lastInsertId();
        }

        $stmt = $pdo->prepare("
            SELECT cart_item_id, quantity
            FROM cart_items
            WHERE cart_id = ? AND product_id = ?
        ");
        $stmt->execute([$cartId, $productId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        $newQuantity = $quantity +
            ($existing ? (int)$existing["quantity"] : 0);

        if ($newQuantity > (int)$product["stock_quantity"]) {
            throw new Exception("Not enough stock available.");
        }

        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE cart_items
                SET quantity = ?
                WHERE cart_item_id = ?
            ");
            $stmt->execute([
                $newQuantity,
                $existing["cart_item_id"]
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO cart_items
                    (cart_id, product_id, quantity)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$cartId, $productId, $quantity]);
        }

        $pdo->commit();

        header("Location: member/cart.php");
        exit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        die(htmlspecialchars($e->getMessage()));
    }

} else {

    // Public visitor: use session cart
    if (!isset($_SESSION["guest_cart"])) {
        $_SESSION["guest_cart"] = [];
    }

    $currentQuantity =
        $_SESSION["guest_cart"][$productId] ?? 0;

    $newQuantity = (int)$currentQuantity + $quantity;

    if ($newQuantity > (int)$product["stock_quantity"]) {
        die("Not enough stock available.");
    }

    $_SESSION["guest_cart"][$productId] = $newQuantity;

    header("Location: cart.php");
    exit();
}
?>
