
<?php
require_once "config/database.php";
require_once "config/session.php";
require_once "config/app.php";

$pageTitle = "Home - Farm Fresh";

// Get categories
$stmt = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_id
    LIMIT 4
");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get 4 featured products
$stmt = $pdo->query("
    SELECT
        p.*,
        c.category_name
    FROM products p
    JOIN categories c
        ON p.category_id = c.category_id
    WHERE p.stock_quantity > 0
    ORDER BY p.product_id DESC
    LIMIT 4
");
$featuredProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

require "includes/header.php";
?>

<!-- HERO BANNER -->
<section class="hero-section">

    <div class="hero-content">

        <p class="hero-small-text">
            FRESHNESS DELIVERED TO YOU
        </p>

        <h1>
            Good mornings<br>
            start fresh.
        </h1>

        <p>
            Discover fresh dairy products and delicious
            favourites for your everyday moments.
        </p>

        <a href="products.php" class="hero-button">
            Shop Now
        </a>

    </div>

    <div class="hero-feature">

        <div class="hero-feature-text">
            <p>PRODUCT OF THE DAY</p>

            <h2>Fresh<br>Milk</h2>

            <span>
                Fresh taste for a healthier everyday.
            </span>
        </div>

        <div class="hero-milk-decoration">
            🥛
        </div>

    </div>

</section>


<!-- SHOP BY CATEGORY -->
<section class="home-section">

    <div class="section-heading">

        <div>
            <p class="section-label">FIND YOUR FAVOURITES</p>
            <h2>Shop by category</h2>
        </div>

        <a href="products.php" class="section-link">
            View all products →
        </a>

    </div>

    <div class="home-category-grid">

        <?php
        $categoryColors = [
            "#E7F0DC",
            "#F1E7F2",
            "#F5EDD9",
            "#F6E5E0"
        ];

        $categoryIcons = [
            "🥛",
            "🍦",
            "🌱",
            "🍨"
        ];
        ?>

        <?php foreach ($categories as $index => $category): ?>

            <a
                href="products.php?category=<?= (int)$category["category_id"] ?>"
                class="home-category-card"
                style="background-color: <?= $categoryColors[$index % 4] ?>"
            >

                <div>
                    <span class="category-number">
                        0<?= $index + 1 ?>
                    </span>

                    <h3>
                        <?= htmlspecialchars($category["category_name"]) ?>
                    </h3>
                </div>

                <span class="category-icon">
                    <?= $categoryIcons[$index % 4] ?>
                </span>

                <span class="category-arrow">→</span>

            </a>

        <?php endforeach; ?>

    </div>

</section>


<!-- FEATURED PRODUCTS -->
<section class="home-section featured-section">

    <div class="section-heading">

        <div>
            <p class="section-label">FRESH PICKS FOR YOU</p>
            <h2>Featured products</h2>
        </div>

        <a href="products.php" class="section-link">
            View all products →
        </a>

    </div>

    <div class="home-product-grid">

        <?php if (empty($featuredProducts)): ?>

            <p>No products available at the moment.</p>

        <?php else: ?>

            <?php foreach ($featuredProducts as $product): ?>

                <?php
                $imageName = basename($product["image"] ?? "");
                $imagePath = "assets/images/products/" . $imageName;

                $imageExists = (
                    $imageName !== "" &&
                    file_exists(__DIR__ . "/" . $imagePath)
                );
                ?>

                <div class="home-product-card">

                    <a href="product-details.php?id=<?= (int)$product["product_id"] ?>">

                        <?php if ($imageExists): ?>

                            <img
                                src="<?= BASE_URL . htmlspecialchars($imagePath) ?>"
                                alt="<?= htmlspecialchars($product["product_name"]) ?>"
                            >

                        <?php else: ?>

                            <div class="home-product-placeholder">
                                Farm Fresh
                            </div>

                        <?php endif; ?>

                    </a>

                    <div class="home-product-info">

                        <p>
                            <?= htmlspecialchars($product["category_name"]) ?>
                        </p>

                        <h3>
                            <?= htmlspecialchars($product["product_name"]) ?>
                        </h3>

                        <strong>
                            RM<?= number_format($product["price"], 2) ?>
                        </strong>

                        <form action="add-to-cart.php" method="POST">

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

                            <button type="submit" class="home-add-cart">
                                Add to Cart
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</section>


<!-- ABOUT FARM FRESH -->
<section class="home-about">

    <div class="about-content">

        <p class="section-label">GET TO KNOW US</p>

        <h2>About Farm Fresh</h2>

        <p>
            Farm Fresh brings a range of dairy and plant-based
            products to customers, from fresh milk and yoghurt
            to delicious ice cream.
        </p>

        <p>
            Explore our product range and discover fresh
            favourites for your everyday needs.
        </p>

        <a href="products.php" class="about-button">
            Explore Our Products
        </a>

    </div>

    <div class="about-decoration">
        <span>🥛</span>
        <span>🌱</span>
        <span>🍦</span>
    </div>

</section>

<?php require "includes/footer.php"; ?>
