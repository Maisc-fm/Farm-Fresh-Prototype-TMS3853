
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("admin");

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid product ID.");
}

// Get product details
$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

// Get categories for the dropdown
$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

$message = "";
$pageTitle = "Edit Product";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["product_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category_id = filter_var($_POST["category_id"] ?? null, FILTER_VALIDATE_INT);
    $price = $_POST["price"] ?? "";
    $stock = $_POST["stock_quantity"] ?? "";

    $image = $product["image"] ?? "";
    $newImagePath = null;

    if (
        $name === "" ||
        !$category_id ||
        !is_numeric($price) ||
        !is_numeric($stock) ||
        (float)$price < 0 ||
        (int)$stock < 0 ||
        (string)(int)$stock !== (string)$stock
    ) {
        $message = "Please enter valid product information.";
    } else {

        // Check that the selected category exists
        $categoryCheck = $pdo->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );
        $categoryCheck->execute([$category_id]);

        if (!$categoryCheck->fetch()) {
            $message = "Please select a valid category.";
        } else {

            // Process a replacement image, if provided
            if (
                isset($_FILES["product_image"]) &&
                $_FILES["product_image"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES["product_image"];

                if ($file["error"] !== UPLOAD_ERR_OK) {
                    $message = "Image upload failed.";
                } elseif ($file["size"] > 5 * 1024 * 1024) {
                    $message = "Image must not exceed 5MB.";
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file["tmp_name"]);

                    $allowedTypes = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    if (
                        !isset($allowedTypes[$mime]) ||
                        getimagesize($file["tmp_name"]) === false
                    ) {
                        $message = "Only JPG, PNG and WEBP images are allowed.";
                    } else {
                        $extension = $allowedTypes[$mime];
                        $newFilename = bin2hex(random_bytes(16)) . "." . $extension;

                        $uploadDirectory = __DIR__ . "/../assets/images/products/";
                        $newImagePath = $uploadDirectory . $newFilename;

                        if (!is_dir($uploadDirectory)) {
                            $message = "Product image folder was not found.";
                        } elseif (!move_uploaded_file($file["tmp_name"], $newImagePath)) {
                            $message = "Unable to save the uploaded image.";
                            $newImagePath = null;
                        } else {
                            $image = $newFilename;
                        }
                    }
                }
            }

            if ($message === "") {
                try {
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

                    // Remove the previous image only after successful update
                    if ($newImagePath !== null && !empty($product["image"])) {
                        $oldFilename = basename($product["image"]);
                        $oldImagePath = __DIR__ . "/../assets/images/products/" . $oldFilename;

                        if (is_file($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }

                    header("Location: products.php");
                    exit();

                } catch (PDOException $e) {
                    // Remove the newly uploaded file if the database update fails
                    if ($newImagePath !== null && is_file($newImagePath)) {
                        unlink($newImagePath);
                    }

                    $message = "Unable to update the product. Please try again.";
                }
            }
        }
    }

    // Preserve submitted values if validation fails
    $product["product_name"] = $name;
    $product["description"] = $description;
    $product["category_id"] = $category_id;
    $product["price"] = $price;
    $product["stock_quantity"] = $stock;
}

require "../includes/admin-header.php";
?>

<?php if (isset($_GET["delete"])): ?>
    <?php
    $messages = [
        "success" => "Product deleted successfully.",
        "used" => "This product cannot be deleted because it is included in an existing order.",
        "invalid" => "Invalid product ID.",
        "notfound" => "Product not found."
    ];

    $deleteMessage = $messages[$_GET["delete"]] ?? "";
    ?>

    <?php if ($deleteMessage !== ""): ?>
        <div class="admin-alert">
            <?= htmlspecialchars($deleteMessage) ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="admin-page-heading">
    <div>
        <h1>Edit Product</h1>
        <p>Update product information, pricing, stock and image.</p>
    </div>

    <a href="products.php" class="admin-secondary-btn">
        Back to Products
    </a>
</div>

<?php if ($message !== ""): ?>
    <div class="admin-alert">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="admin-panel admin-product-form">
    <form method="POST" enctype="multipart/form-data">

        <div class="admin-form-group">
            <label>Product Name</label>
            <input type="text" name="product_name"
                   value="<?= htmlspecialchars($product["product_name"]) ?>"
                   required>
        </div>

        <div class="admin-form-group">
            <label>Description</label>
            <textarea name="description" rows="4"><?= htmlspecialchars($product["description"] ?? "") ?></textarea>
        </div>

        <div class="admin-form-group">
            <label>Category</label>
            <select name="category_id" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category["category_id"] ?>"
                        <?= $product["category_id"] == $category["category_id"] ? "selected" : "" ?>>
                        <?= htmlspecialchars($category["category_name"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="admin-form-group">
            <label>Price (RM)</label>
            <input type="number" name="price" step="0.01" min="0"
                   value="<?= htmlspecialchars((string)$product["price"]) ?>"
                   required>
        </div>

        <div class="admin-form-group">
            <label>Stock Quantity</label>
            <input type="number" name="stock_quantity" min="0" step="1"
                   value="<?= htmlspecialchars((string)$product["stock_quantity"]) ?>"
                   required>
        </div>

        <div class="admin-form-group">
            <label>Current Product Image</label>

            <?php if (!empty($product["image"])): ?>
                <p>
                    <img
                        src="../assets/images/products/<?= rawurlencode(basename($product["image"])) ?>"
                        alt="Current product image"
                        style="width:120px; height:120px; object-fit:cover; border-radius:8px;">
                </p>
            <?php else: ?>
                <p>No image uploaded.</p>
            <?php endif; ?>
        </div>

        <div class="admin-form-group">
            <label>Upload New Image (Optional)</label>
            <input type="file" name="product_image"
                   accept=".jpg,.jpeg,.png,.webp">
            <small>Maximum 5MB. Leave empty to keep the current image.</small>
        </div>

        <button type="submit" class="admin-primary-btn">
            Save Changes
        </button>

        <a href="products.php" class="admin-secondary-btn">
            Cancel
        </a>

    </form>
</div>

<?php require "../includes/admin-footer.php"; ?>
