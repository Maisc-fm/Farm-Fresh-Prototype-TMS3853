
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';

requireRole("admin");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = filter_input(
        INPUT_POST,
        'product_id',
        FILTER_VALIDATE_INT
    );

    if (!$id) {
        die("Invalid product ID.");
    }

    $stmt = $pdo->prepare(
        "DELETE FROM products WHERE product_id = ?"
    );

    $stmt->execute([$id]);

    header("Location: products.php");
    exit();
}

header("Location: products.php");
exit();

?>