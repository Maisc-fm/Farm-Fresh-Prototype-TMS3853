
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';

requireRole("admin");

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid product ID.");
}

// Get the selected product
$stmt = $pdo->prepare(
    "SELECT * FROM products WHERE product_id = ?"
);
$stmt->execute([$id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

// Get categories
$categories = $pdo->query(
    "SELECT * FROM categories"
)->fetchAll(PDO::FETCH_ASSOC);

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["product_name"]);
    $description = trim($_POST["description"]);
    $category_id = (int) $_POST["category_id"];
    $price = $_POST["price"];
    $stock = $_POST["stock_quantity"];
    $image = trim($_POST["image"]);

    if (
        $name == "" ||
        !is_numeric($price) ||
        !is_numeric($stock) ||
        $price < 0 ||
        $stock < 0
    ) {

        $message = "Please enter valid information.";

    } else {

        $stmt = $pdo->prepare(
            "UPDATE products
             SET product_name = ?,
                 description = ?,
                 category_id = ?,
                 price = ?,
                 stock_quantity = ?,
                 image = ?
             WHERE product_id = ?"
        );

        $stmt->execute([
            $name,
            $description,
            $category_id,
            $price,
            $stock,
            $image,
            $id
        ]);

        header("Location: products.php");
        exit();
    }
}

?>

<h1>Edit Product</h1>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <label>Product Name</label><br>
    <input type="text" name="product_name"
           value="<?php echo htmlspecialchars($product['product_name']); ?>"
           required>

    <br><br>

    <label>Description</label><br>
    <textarea name="description"><?php
        echo htmlspecialchars($product['description'] ?? '');
    ?></textarea>

    <br><br>

    <label>Category</label><br>

    <select name="category_id" required>

        <?php foreach ($categories as $category): ?>

            <option value="<?php echo $category['category_id']; ?>"
                <?php
                echo $product['category_id'] == $category['category_id']
                    ? 'selected' : '';
                ?>>

                <?php echo htmlspecialchars($category['category_name']); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <br><br>

    <label>Price</label><br>
    <input type="number" name="price" step="0.01"
           min="0"
           value="<?php echo $product['price']; ?>" required>

    <br><br>

    <label>Stock</label><br>
    <input type="number" name="stock_quantity" min="0"
           value="<?php echo $product['stock_quantity']; ?>" required>

    <br><br>

    <label>Image Filename</label><br>
    <input type="text" name="image"
           value="<?php echo htmlspecialchars($product['image'] ?? ''); ?>">

    <br><br>

    <button type="submit">Save Changes</button>

</form>

<a href="products.php">Back</a>