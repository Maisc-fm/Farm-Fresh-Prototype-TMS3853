
<?php
require_once "../config/database.php";

$pageTitle = "Customer Orders";

$search = trim($_GET["search"] ?? "");
$status = trim($_GET["status"] ?? "");

$allowedStatuses = [
    "Pending",
    "Processing",
    "Shipped",
    "Delivered",
    "Cancelled"
];

$sql = "
    SELECT
        o.order_id,
        o.order_date,
        o.total_amount,
        o.order_status,
        u.full_name,
        u.email,
        p.payment_status
    FROM orders o
    INNER JOIN users u ON o.user_id = u.user_id
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE 1=1
";

$params = [];

if ($search !== "") {
    $sql .= "
        AND (
            CAST(o.order_id AS CHAR) LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if (in_array($status, $allowedStatuses, true)) {
    $sql .= " AND o.order_status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY o.order_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

require "../includes/admin-header.php";
?>

<div class="admin-page-heading">
    <h1>Customer Orders</h1>
    <p>View customer orders and monitor their current status.</p>
</div>

<div class="admin-panel">

    <form method="GET" class="admin-search-form">

        <input
            type="text"
            name="search"
            placeholder="Search order ID, customer name or email..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <select name="status">
            <option value="">All Order Statuses</option>

            <?php foreach ($allowedStatuses as $orderStatus): ?>
                <option value="<?= htmlspecialchars($orderStatus) ?>"
                    <?= $status === $orderStatus ? "selected" : "" ?>>
                    <?= htmlspecialchars($orderStatus) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>

        <?php if ($search !== "" || $status !== ""): ?>
            <a href="orders.php">Clear</a>
        <?php endif; ?>

    </form>

    <h3>Order Records (<?= count($orders) ?>)</h3>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Email</th>
                <th>Order Date</th>
                <th>Total (RM)</th>
                <th>Payment</th>
                <th>Order Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($orders) > 0): ?>

                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= (int)$order["order_id"] ?></td>

                        <td>
                            <?= htmlspecialchars($order["full_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order["email"]) ?>
                        </td>

                        <td>
                            <?= date(
                                "d M Y, h:i A",
                                strtotime($order["order_date"])
                            ) ?>
                        </td>

                        <td>
                            RM <?= number_format(
                                (float)$order["total_amount"],
                                2
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $order["payment_status"] ?? "Not Available"
                            ) ?>
                        </td>

                        <td>
                            <span class="status-badge status-<?= strtolower($order["order_status"]) ?>">
                                <?= htmlspecialchars($order["order_status"]) ?>
                            </span>
                        </td>

                        <td>
                            <a
                                href="order-details.php?id=<?= (int)$order["order_id"] ?>"
                                class="admin-edit-btn"
                            >
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" style="text-align:center;">
                        No orders found.
                    </td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>

</div>

<?php require "../includes/admin-footer.php"; ?>
