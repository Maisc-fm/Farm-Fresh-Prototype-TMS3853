
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';

$pageTitle = "Product Management";
require "../includes/admin-header.php";

requireRole("admin");

$sql = "SELECT products.*, categories.category_name
        FROM products
        JOIN categories
        ON products.category_id = categories.category_id
        ORDER BY products.product_id DESC";

$stmt = $pdo->query($sql);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


?>

<h1>Manage Products</h1>

<a href="add-product.php">Add New Product</a>

<table border="1" cellpadding="10">

<tr>
    <th>ID</th>
    <th>Product</th>
    <th>Category</th>
    <th>Price</th>
    <th>Stock</th>
    <th>Actions</th>
</tr>

<?php foreach ($products as $product): ?>

<tr>

    <td><?php echo $product['product_id']; ?></td>

    <td>
        <?php echo htmlspecialchars($product['product_name']); ?>
    </td>

    <td>
        <?php echo htmlspecialchars($product['category_name']); ?>
    </td>

    <td>
        RM <?php echo number_format($product['price'], 2); ?>
    </td>

    <td><?php echo $product['stock_quantity']; ?></td>

    <td>
        <a href="edit-product.php?id=<?php echo $product['product_id']; ?>">
            Edit
        </a>

        <form method="POST" action="delete-product.php"
              style="display:inline;"
              onsubmit="return confirm('Delete this product?');">

            <input type="hidden" name="product_id"
                   value="<?php echo $product['product_id']; ?>">

            <button type="submit">Delete</button>

        </form>
    </td>

</tr>

<?php endforeach; ?>

</table>

<?php require "../includes/admin-footer.php"; ?>