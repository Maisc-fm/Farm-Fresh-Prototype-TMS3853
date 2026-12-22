
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';

requireRole("admin");

$message = "";

// Retrieve categories for the dropdown
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

        $message = "Please enter valid product information.";

    } else {

        $stmt = $pdo->prepare(
            "INSERT INTO products
            (product_name, description, category_id,
             price, stock_quantity, image)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $name,
            $description,
            $category_id,
            $price,
            $stock,
            $image
        ]);

        header("Location: products.php");
        exit();
    }
}

?>

<h1>Add New Product</h1>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <label>Product Name</label><br>
    <input type="text" name="product_name" required>

    <br><br>

    <label>Description</label><br>
    <textarea name="description"></textarea>

    <br><br>

    <label>Category</label><br>

    <select name="category_id" required>

        <?php foreach ($categories as $category): ?>

            <option value="<?php echo $category['category_id']; ?>">
                <?php echo htmlspecialchars($category['category_name']); ?>
            </option>

        <?php endforeach; ?>

    </select>

    <br><br>

    <label>Price (RM)</label><br>
    <input type="number" name="price" step="0.01"
           min="0" required>

    <br><br>

    <label>Stock Quantity</label><br>
    <input type="number" name="stock_quantity"
           min="0" required>

    <br><br>

    <label>Image Filename</label><br>
    <input type="text" name="image"
           placeholder="full-cream-milk.jpg">

    <br><br>

    <button type="submit">Add Product</button>

</form>

<a href="products.php">Back to Products</a>