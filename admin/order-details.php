
<?php
require_once "../config/database.php";

$pageTitle = "Order Details";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid order ID.");
}

// Retrieve order and customer information
$stmt = $pdo->prepare("
    SELECT
        o.*,
        u.full_name,
        u.email,
        p.payment_method,
        p.payment_amount,
        p.payment_status,
        p.transaction_reference,
        p.payment_date
    FROM orders o
    INNER JOIN users u ON o.user_id = u.user_id
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE o.order_id = ?
");

$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found.");
}

// Retrieve purchased products
$stmt = $pdo->prepare("
    SELECT
        product_id,
        product_name,
        quantity,
        unit_price,
        subtotal
    FROM order_items
    WHERE order_id = ?
");

$stmt->execute([$id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

require "../includes/admin-header.php";
?>

<div class="admin-page-heading">
    <div>
        <h1>Order #<?= (int)$order["order_id"] ?></h1>
        <p>View complete customer order and payment information.</p>
    </div>

    <a href="orders.php" class="admin-secondary-btn">
        Back to Orders
    </a>
</div>

<div class="admin-detail-grid">

    <!-- Customer Information -->
    <div class="admin-panel">
        <h3>Customer Information</h3>

        <p><strong>Name:</strong>
            <?= htmlspecialchars($order["full_name"]) ?>
        </p>

        <p><strong>Email:</strong>
            <?= htmlspecialchars($order["email"]) ?>
        </p>
    </div>

    <!-- Delivery Information -->
    <div class="admin-panel">
        <h3>Delivery Information</h3>

        <p><strong>Address:</strong>
            <?= nl2br(htmlspecialchars($order["delivery_address"] ?? "Not provided")) ?>
        </p>

        <p><strong>Phone:</strong>
            <?= htmlspecialchars($order["delivery_phone"] ?? "Not provided") ?>
        </p>
    </div>

    <!-- Order Information -->
    <div class="admin-panel">
        <h3>Order Information</h3>

        <p><strong>Order Date:</strong>
            <?= date("d M Y, h:i A", strtotime($order["order_date"])) ?>
        </p>

        <p><strong>Order Status:</strong>
            <span class="status-badge status-<?= strtolower($order["order_status"]) ?>">
                <?= htmlspecialchars($order["order_status"]) ?>
            </span>
        </p>

        <p><strong>Order Total:</strong>
            RM <?= number_format((float)$order["total_amount"], 2) ?>
        </p>
    </div>

    <!-- Payment Information -->
    <div class="admin-panel">
        <h3>Payment Information</h3>

        <p><strong>Payment Method:</strong>
            <?= htmlspecialchars($order["payment_method"] ?? "Not available") ?>
        </p>

        <p><strong>Payment Amount:</strong>
            RM <?= number_format((float)($order["payment_amount"] ?? 0), 2) ?>
        </p>

        <p><strong>Payment Status:</strong>
            <?= htmlspecialchars($order["payment_status"] ?? "Not available") ?>
        </p>

        <p><strong>Transaction Reference:</strong>
            <?= htmlspecialchars($order["transaction_reference"] ?? "Not available") ?>
        </p>

        <p><strong>Payment Date:</strong>
            <?= !empty($order["payment_date"])
                ? date("d M Y, h:i A", strtotime($order["payment_date"]))
                : "Not available" ?>
        </p>
    </div>

</div>

<!-- Purchased Products -->
<div class="admin-panel">
    <h3>Purchased Products</h3>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Product ID</th>
                <th>Product Name</th>
                <th>Unit Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($items) > 0): ?>

                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= (int)$item["product_id"] ?></td>

                        <td>
                            <?= htmlspecialchars($item["product_name"]) ?>
                        </td>

                        <td>
                            RM <?= number_format((float)$item["unit_price"], 2) ?>
                        </td>

                        <td><?= (int)$item["quantity"] ?></td>

                        <td>
                            RM <?= number_format((float)$item["subtotal"], 2) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" style="text-align:center;">
                        No purchased products found.
                    </td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require "../includes/admin-footer.php"; ?>
