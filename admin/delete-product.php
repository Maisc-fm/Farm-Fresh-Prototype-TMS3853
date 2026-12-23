
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: products.php");
    exit();
}

$id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: products.php?delete=invalid");
    exit();
}

// Check whether the product exists
$stmt = $pdo->prepare(
    "SELECT image FROM products WHERE product_id = ?"
);
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header("Location: products.php?delete=notfound");
    exit();
}

// Prevent deletion if the product is included in an order
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM order_items WHERE product_id = ?"
);
$stmt->execute([$id]);
$orderCount = (int) $stmt->fetchColumn();

if ($orderCount > 0) {
    header("Location: products.php?delete=used");
    exit();
}

// Delete the product
$stmt = $pdo->prepare(
    "DELETE FROM products WHERE product_id = ?"
);
$stmt->execute([$id]);

// Delete its image file, if it exists
if (!empty($product["image"])) {
    $imagePath = __DIR__ . "/../assets/images/products/" .
                 basename($product["image"]);

    if (is_file($imagePath)) {
        unlink($imagePath);
    }
}

header("Location: products.php?delete=success");
exit();
