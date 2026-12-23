
<?php
require_once "config/database.php";
require_once "config/session.php";
require_once "config/app.php";

$pageTitle = "Product Details - Farm Fresh";

$productId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$productId) {
    header("Location: products.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT
        p.*,
        c.category_name
    FROM products p
    JOIN categories c
        ON p.category_id = c.category_id
    WHERE p.product_id = ?
");

$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

$imageName = basename($product["image"] ?? "");
$imagePath = "assets/images/products/" . $imageName;

$imageExists = (
    $imageName !== "" &&
    file_exists(__DIR__ . "/" . $imagePath)
);

require "includes/header.php";
?>

<div class="product-details-container">

    <p class="breadcrumb">
        <a href="index.php">Home</a> /
        <a href="products.php">Products</a> /
        <?= htmlspecialchars($product["product_name"]) ?>
    </p>

    <div class="product-details">

        <div class="details-image">

            <?php if ($imageExists): ?>

                <img
                    src="<?= BASE_URL . htmlspecialchars($imagePath) ?>"
                    alt="<?= htmlspecialchars($product["product_name"]) ?>"
                >

            <?php else: ?>

                <div class="product-image-placeholder">
                    Farm Fresh
                </div>

            <?php endif; ?>

        </div>

        <div class="details-info">

            <p class="product-category">
                <?= htmlspecialchars($product["category_name"]) ?>
            </p>

            <h1>
                <?= htmlspecialchars($product["product_name"]) ?>
            </h1>

            <h2 class="product-price">
                RM<?= number_format($product["price"], 2) ?>
            </h2>

            <p>
                <?= nl2br(htmlspecialchars(
                    $product["description"] ?? ""
                )) ?>
            </p>

            <p>
                Availability:
                <?php if ((int)$product["stock_quantity"] > 0): ?>
                    <strong>In Stock</strong>
                <?php else: ?>
                    <strong>Out of Stock</strong>
                <?php endif; ?>
            </p>

            <?php if ((int)$product["stock_quantity"] > 0): ?>

                <?php if (
                    isset($_SESSION["user_id"]) &&
                    ($_SESSION["role"] ?? "") === "member"
                ): ?>

                    <form
                        action="<?= BASE_URL ?>member/add-to-cart.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)$product["product_id"] ?>"
                        >

                        <label for="quantity">Quantity</label>

                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            value="1"
                            min="1"
                            max="<?= (int)$product["stock_quantity"] ?>"
                            required
                        >

                        <button type="submit" class="add-cart-btn">
                            Add to Cart
                        </button>

                    </form>

                <?php else: ?>

                    
                <form
                    action="<?= BASE_URL ?>add-to-cart.php"
                    method="POST"
                >
                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= (int)$product["product_id"] ?>"
                    >

                    <label for="quantity">Quantity</label>

                    <input
                        type="number"
                        id="quantity"
                        name="quantity"
                        value="1"
                        min="1"
                        max="<?= (int)$product["stock_quantity"] ?>"
                        required
                    >

                    <button type="submit" class="add-cart-btn">
                        Add to Cart
                    </button>
                </form>


                <?php endif; ?>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php require "includes/footer.php"; ?>
