
<?php
require_once "config/database.php";
require_once "config/session.php";
require_once "config/app.php";

$pageTitle = "Shop Products - Farm Fresh";

// Get search keyword and category
$search = trim($_GET["q"] ?? "");
$categoryId = filter_input(
    INPUT_GET,
    "category",
    FILTER_VALIDATE_INT
);

// Get all categories
$stmt = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build product query
$sql = "
    SELECT
        p.*,
        c.category_name
    FROM products p
    JOIN categories c
        ON p.category_id = c.category_id
    WHERE 1 = 1
";

$params = [];

// Search product name or description
if ($search !== "") {

    $sql .= "
        AND (
            p.product_name LIKE :name_search
            OR p.description LIKE :description_search
        )
    ";

    $keyword = "%" . $search . "%";

    $params["name_search"] = $keyword;
    $params["description_search"] = $keyword;
}

// Filter by category
if ($categoryId) {
    $sql .= " AND p.category_id = :category_id";
    $params["category_id"] = $categoryId;
}

$sql .= " ORDER BY p.product_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

require "includes/header.php";
?>

<div class="shop-page">

    <div class="shop-heading">

        <p class="breadcrumb">
            Home / Products
        </p>

        <h1>Shop Products</h1>

        <p>
            Browse fresh milk, yoghurt, plant-based milk
            and ice cream.
        </p>

    </div>

    <!-- Category Filter -->
    <section id="categories" class="category-filter">

        <h2>Filter by Category</h2>

        <div class="category-buttons">

            <a href="products.php?q=<?= urlencode($search) ?>">
                All Products
            </a>

            <?php foreach ($categories as $category): ?>

                <a href="products.php?category=<?= (int)$category["category_id"] ?>&q=<?= urlencode($search) ?>">
                    <?= htmlspecialchars($category["category_name"]) ?>
                </a>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Search Results -->
    <div class="product-results-heading">

        <h2>
            <?php if ($search !== ""): ?>
                Search Results
            <?php else: ?>
                All Products
            <?php endif; ?>
        </h2>

        <p>
            <?= count($products) ?> product(s) found
        </p>

    </div>

    <!-- Product Cards -->
    <div class="product-grid">

        <?php if (empty($products)): ?>

            <div class="no-products">
                <h3>No products found</h3>

                <p>
                    Try another product name or category.
                </p>

                <a href="products.php">View All Products</a>
            </div>

        <?php else: ?>

            <?php foreach ($products as $product): ?>

                <?php
                $imageName = basename(
                    $product["image"] ?? ""
                );

                $imagePath = "assets/images/products/" . $imageName;

                $imageExists = (
                    $imageName !== "" &&
                    file_exists(__DIR__ . "/" . $imagePath)
                );
                ?>

                <div class="product-card">

                    <a
                        href="product-details.php?id=<?= (int)$product["product_id"] ?>"
                        class="product-image-link"
                    >

                        <?php if ($imageExists): ?>

                            <img
                                src="<?= BASE_URL . htmlspecialchars($imagePath) ?>"
                                alt="<?= htmlspecialchars($product["product_name"]) ?>"
                                class="product-image"
                            >

                        <?php else: ?>

                            <div class="product-image-placeholder">
                                Farm Fresh
                            </div>

                        <?php endif; ?>

                    </a>

                    <div class="product-info">

                        <p class="product-category">
                            <?= htmlspecialchars($product["category_name"]) ?>
                        </p>

                        <h3>
                            <?= htmlspecialchars($product["product_name"]) ?>
                        </h3>

                        <p class="product-price">
                            RM<?= number_format($product["price"], 2) ?>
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

                                    <input
                                        type="hidden"
                                        name="quantity"
                                        value="1"
                                    >

                                    <button
                                        type="submit"
                                        class="add-cart-btn"
                                    >
                                        Add to Cart
                                    </button>

                                </form>

                            <?php else: ?>

                                <a
                                    href="<?= BASE_URL ?>login.php"
                                    class="add-cart-btn"
                                >
                                    Login to Add
                                </a>

                            <?php endif; ?>

                        <?php else: ?>

                            <button class="add-cart-btn" disabled>
                                Out of Stock
                            </button>

                        <?php endif; ?>

                        <a
                            href="product-details.php?id=<?= (int)$product["product_id"] ?>"
                            class="view-product-link"
                        >
                            View Details
                        </a>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>

<?php require "includes/footer.php"; ?>
