
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';

requireRole("staff");

$message = "";

// Update stock when staff submits the form
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = filter_input(
        INPUT_POST,
        'product_id',
        FILTER_VALIDATE_INT
    );

    $stock = filter_input(
        INPUT_POST,
        'stock_quantity',
        FILTER_VALIDATE_INT
    );

    if (!$id || $stock === false || $stock === null || $stock < 0) {

        $message = "Invalid stock information.";

    } else {

        $stmt = $pdo->prepare(
            "UPDATE products
             SET stock_quantity = ?
             WHERE product_id = ?"
        );

        $stmt->execute([$stock, $id]);

        $message = "Stock updated successfully.";
    }
}

// Retrieve products
$stmt = $pdo->query(
    "SELECT * FROM products ORDER BY product_name"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<h1>Staff Inventory Management</h1>

<p><?php echo htmlspecialchars($message); ?></p>

<table border="1" cellpadding="10">

<tr>
    <th>Product</th>
    <th>Current Stock</th>
    <th>Update Stock</th>
</tr>

<?php foreach ($products as $product): ?>

<tr>

    <td>
        <?php echo htmlspecialchars($product['product_name']); ?>
    </td>

    <td><?php echo $product['stock_quantity']; ?></td>

    <td>

        <form method="POST">

            <input type="hidden" name="product_id"
                   value="<?php echo $product['product_id']; ?>">

            <input type="number" name="stock_quantity"
                   min="0"
                   value="<?php echo $product['stock_quantity']; ?>"
                   required>

            <button type="submit">Update</button>

        </form>

    </td>

</tr>

<?php endforeach; ?>

</table>

<a href="../logout.php">Logout</a>