
<?php
require_once "../config/database.php";
require_once "../config/session.php";

// Protect this page before processing form submissions.
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Access denied.");
}

$pageTitle = "Add New Product";
$message = "";

$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

$name = "";
$description = "";
$category_id = "";
$price = "";
$stock = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["product_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category_id = filter_input(INPUT_POST, "category_id", FILTER_VALIDATE_INT);
    $price = trim($_POST["price"] ?? "");
    $stock = trim($_POST["stock_quantity"] ?? "");

    $imageName = "";

    // Validate ordinary product details.
    $validCategory = false;

    if ($category_id) {
        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM categories WHERE category_id = ?"
        );
        $check->execute([$category_id]);
        $validCategory = (int) $check->fetchColumn() > 0;
    }

    if (
        $name === "" ||
        !$validCategory ||
        !is_numeric($price) ||
        (float) $price < 0 ||
        !preg_match('/^\d+$/', $stock)
    ) {
        $message = "Please enter valid product information.";
    }

    // Validate the uploaded image, if one was selected.
    $uploadedFile = $_FILES["product_image"] ?? null;

    if ($message === "" && $uploadedFile &&
        $uploadedFile["error"] !== UPLOAD_ERR_NO_FILE) {

        if ($uploadedFile["error"] !== UPLOAD_ERR_OK) {
            $message = "The image upload failed. Please try again.";
        } elseif ($uploadedFile["size"] > 5 * 1024 * 1024) {
            $message = "The image must not exceed 5 MB.";
        } else {
            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png"  => "png",
                "image/webp" => "webp"
            ];

            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($uploadedFile["tmp_name"]);

            if (
                !isset($allowedTypes[$mimeType]) ||
                getimagesize($uploadedFile["tmp_name"]) === false
            ) {
                $message = "Please upload a valid JPG, PNG or WEBP image.";
            } else {
                $extension = $allowedTypes[$mimeType];

                // Generate a unique filename to avoid overwriting images.
                $imageName = bin2hex(random_bytes(16)) . "." . $extension;

                $uploadDirectory = __DIR__ . "/../assets/images/products/";

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }

                $destination = $uploadDirectory . $imageName;

                if (!move_uploaded_file(
                    $uploadedFile["tmp_name"],
                    $destination
                )) {
                    $message = "Unable to save the uploaded image.";
                }
            }
        }
    }

    // Save the product details in the database.
    if ($message === "") {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO products
                (product_name, description, category_id, price, stock_quantity, image)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $description,
                $category_id,
                $price,
                $stock,
                $imageName
            ]);

            header("Location: products.php");
            exit();

        } catch (PDOException $e) {
            // Remove the uploaded image if saving the product fails.
            if ($imageName !== "" && isset($destination) && file_exists($destination)) {
                unlink($destination);
            }

            $message = "Unable to add the product. Please try again.";
        }
    }
}

require "../includes/admin-header.php";
?>

<div class="admin-page-heading">
    <h1>Add New Product</h1>
    <p>Enter the details below to add a product to the store.</p>
</div>

<div class="admin-panel admin-form-panel">

    <?php if ($message !== ""): ?>
        <div class="admin-form-error">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="admin-form">

        <div class="admin-form-group">
            <label for="product_name">Product Name</label>
            <input
                type="text"
                id="product_name"
                name="product_name"
                maxlength="150"
                value="<?= htmlspecialchars($name) ?>"
                required
            >
        </div>

        <div class="admin-form-group">
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                rows="4"
            ><?= htmlspecialchars($description) ?></textarea>
        </div>

        <div class="admin-form-row">
            <div class="admin-form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select a category</option>

                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?= $category["category_id"] ?>"
                            <?= (string)$category_id === (string)$category["category_id"] ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($category["category_name"]) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="admin-form-group">
                <label for="price">Price (RM)</label>
                <input
                    type="number"
                    id="price"
                    name="price"
                    min="0"
                    step="0.01"
                    value="<?= htmlspecialchars($price) ?>"
                    required
                >
            </div>
        </div>

        <div class="admin-form-row">
            <div class="admin-form-group">
                <label for="stock_quantity">Stock Quantity</label>
                <input
                    type="number"
                    id="stock_quantity"
                    name="stock_quantity"
                    min="0"
                    step="1"
                    value="<?= htmlspecialchars($stock) ?>"
                    required
                >
            </div>

            <div class="admin-form-group">
                <label for="product_image">Product Image</label>
                <input
                    type="file"
                    id="product_image"
                    name="product_image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >
                <small>JPG, PNG or WEBP. Maximum size: 5 MB.</small>
            </div>
        </div>

        <div class="admin-form-actions">
            <a href="products.php" class="admin-secondary-btn">Cancel</a>
            <button type="submit" class="admin-primary-btn">
                Add Product
            </button>
        </div>

    </form>
</div>

<?php require "../includes/admin-footer.php"; ?>
