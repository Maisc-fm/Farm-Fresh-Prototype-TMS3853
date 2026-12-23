
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";
requireRole("staff");

$pageTitle = "Inventory Management";

require "../includes/staff-header.php";

$message = "";
$messageType = "";

// Update stock quantity
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
    $stock = filter_input(INPUT_POST, "stock_quantity", FILTER_VALIDATE_INT);

    if (!$id || $stock === false || $stock === null || $stock < 0) {

        $message = "Please enter a valid stock quantity.";
        $messageType = "error";

    } else {

        $check = $pdo->prepare(
            "SELECT product_id FROM products WHERE product_id = ?"
        );
        $check->execute([$id]);

        if (!$check->fetch()) {

            $message = "Product not found.";
            $messageType = "error";

        } else {

            $stmt = $pdo->prepare(
                "UPDATE products
                 SET stock_quantity = ?
                 WHERE product_id = ?"
            );

            $stmt->execute([$stock, $id]);

            $message = "Stock updated successfully.";
            $messageType = "success";
        }
    }
}

// Retrieve products
$search = trim($_GET["search"] ?? "");

$sql = "SELECT * FROM products";
$params = [];

if ($search !== "") {
    $sql .= " WHERE product_name LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY product_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Inventory summary
$totalProducts = count($products);
$lowStock = 0;
$outOfStock = 0;

foreach ($products as $product) {
    $stock = (int) $product["stock_quantity"];

    if ($stock === 0) {
        $outOfStock++;
    } elseif ($stock <= 5) {
        $lowStock++;
    }
}
?>

<div class="admin-page-heading">
    <h1>Inventory Management</h1>
    <p>Monitor product availability and update stock quantities.</p>
</div>

<?php if ($message !== ""): ?>
    <div class="admin-panel">
        <p style="color: <?= $messageType === 'success' ? '#287342' : '#b43d32' ?>;">
            <?= htmlspecialchars($message) ?>
        </p>
    </div>
<?php endif; ?>

<div class="admin-stats">

    <div class="admin-stat-card">
        <p>Total Products</p>
        <h2><?= number_format($totalProducts) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Low Stock (5 or fewer)</p>
        <h2><?= number_format($lowStock) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Out of Stock</p>
        <h2><?= number_format($outOfStock) ?></h2>
    </div>

</div>

<div class="admin-panel">

    <h3>Product Inventory</h3>

    <form method="GET" style="margin-bottom: 20px;">
        <input
            type="text"
            name="search"
            placeholder="Search product name..."
            value="<?= htmlspecialchars($search) ?>"
            style="padding: 10px; border: 1px solid #ddd; border-radius: 6px;"
        >

        <button type="submit">Search</button>

        <a href="inventory.php">Clear</a>
    </form>

    <table class="admin-table">

        <thead>
            <tr>
                <th>Product ID</th>
                <th>Product Name</th>
                <th>Current Stock</th>
                <th>Stock Status</th>
                <th>Update Stock</th>
            </tr>
        </thead>

        <tbody>

        <?php if (empty($products)): ?>

            <tr>
                <td colspan="5" class="admin-empty">
                    No products found.
                </td>
            </tr>

        <?php else: ?>

            <?php foreach ($products as $product): ?>

                <?php
                $stock = (int) $product["stock_quantity"];

                if ($stock === 0) {
                    $status = "Out of Stock";
                    $statusClass = "status-failed";
                } elseif ($stock <= 5) {
                    $status = "Low Stock";
                    $statusClass = "status-pending";
                } else {
                    $status = "In Stock";
                    $statusClass = "status-paid";
                }
                ?>

                <tr>
                    <td><?= (int) $product["product_id"] ?></td>

                    <td>
                        <?= htmlspecialchars($product["product_name"]) ?>
                    </td>

                    <td><?= $stock ?></td>

                    <td>
                        <span class="status <?= $statusClass ?>">
                            <?= $status ?>
                        </span>
                    </td>

                    <td>
                        <form method="POST">
                            <input
                                type="hidden"
                                name="product_id"
                                value="<?= (int) $product["product_id"] ?>"
                            >

                            <input
                                type="number"
                                name="stock_quantity"
                                min="0"
                                value="<?= $stock ?>"
                                required
                                style="width: 75px; padding: 7px;"
                            >

                            <button type="submit">Update</button>
                        </form>
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php require "../includes/staff-footer.php"; ?>
