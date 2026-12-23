
<?php

require_once "../config/database.php";

$pageTitle = "Product Management";

// Search and filter
$search = trim($_GET["search"] ?? "");
$categoryFilter = filter_input(
    INPUT_GET,
    "category",
    FILTER_VALIDATE_INT
);

$sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.price,
        p.stock_quantity,
        p.image,
        c.category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.category_id
    WHERE 1 = 1
";

$params = [];

if ($search !== "") {
    $sql .= " AND p.product_name LIKE ?";
    $params[] = "%" . $search . "%";
}

if ($categoryFilter) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY p.product_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retrieve categories for filter
$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

require "../includes/admin-header.php";

?>

<div class="admin-page-heading">
    <h1>Manage Products</h1>
    <p>View, add, update and manage your Farm Fresh products.</p>
</div>

<div class="admin-panel">

    <div class="admin-section-heading">
        <h3>Product Records (<?= count($products) ?>)</h3>

        <a href="add-product.php" class="admin-primary-btn">
            + Add New Product
        </a>
    </div>

    <form method="GET" class="admin-search-form">

        <input
            type="text"
            name="search"
            placeholder="Search product name..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <select name="category">
            <option value="">All Categories</option>

            <?php foreach ($categories as $category): ?>
                <option
                    value="<?= (int)$category["category_id"] ?>"
                    <?= $categoryFilter == $category["category_id"]
                        ? "selected" : "" ?>
                >
                    <?= htmlspecialchars($category["category_name"]) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>

        <?php if ($search !== "" || $categoryFilter): ?>
            <a href="products.php">Clear</a>
        <?php endif; ?>

    </form>

    <?php if (empty($products)): ?>

        <div class="admin-empty">
            No products found.
        </div>

    <?php else: ?>

        <table class="admin-table">

            <thead>
                <tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock Quantity</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($products as $product): ?>

                    <tr>
                        <td>
                            #<?= (int)$product["product_id"] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($product["product_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $product["category_name"] ?? "Uncategorised"
                            ) ?>
                        </td>

                        <td>
                            RM <?= number_format(
                                (float)$product["price"],
                                2
                            ) ?>
                        </td>

                        <td>
                            <?= (int)$product["stock_quantity"] ?>
                        </td>

                        <td>
                            <div class="admin-action-buttons">

                                <a
                                    href="edit-product.php?id=<?= (int)$product["product_id"] ?>"
                                    class="admin-edit-btn"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="delete-product.php"
                                    onsubmit="return confirm('Are you sure you want to delete this product?');"
                                >
                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= (int)$product["product_id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="admin-delete-btn"
                                    >
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

<?php require "../includes/admin-footer.php"; ?>
