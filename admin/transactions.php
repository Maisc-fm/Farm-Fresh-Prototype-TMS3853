
<?php
require_once "../config/database.php";

$pageTitle = "Transaction History";

$search = trim($_GET["search"] ?? "");
$status = trim($_GET["status"] ?? "");
$period = trim($_GET["period"] ?? "");

$allowedStatuses = ["Pending", "Successful", "Failed"];
$allowedPeriods = ["day", "week", "month"];

$sql = "
    SELECT
        p.payment_id,
        p.order_id,
        p.payment_method,
        p.payment_amount,
        p.payment_status,
        p.transaction_reference,
        p.payment_date,
        p.created_at,
        u.full_name,
        u.email
    FROM payments p
    INNER JOIN orders o ON p.order_id = o.order_id
    INNER JOIN users u ON o.user_id = u.user_id
    WHERE 1=1
";

$params = [];

// Search transaction, order or customer
if ($search !== "") {
    $sql .= "
        AND (
            CAST(p.payment_id AS CHAR) LIKE ?
            OR CAST(p.order_id AS CHAR) LIKE ?
            OR p.transaction_reference LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";

    for ($i = 0; $i < 5; $i++) {
        $params[] = $keyword;
    }
}

// Filter by payment status
if (in_array($status, $allowedStatuses, true)) {
    $sql .= " AND p.payment_status = ?";
    $params[] = $status;
}

// Filter by date period
if (in_array($period, $allowedPeriods, true)) {
    if ($period === "day") {
        $sql .= " AND DATE(COALESCE(p.payment_date, p.created_at)) = CURDATE()";
    } elseif ($period === "week") {
        $sql .= "
            AND YEARWEEK(COALESCE(p.payment_date, p.created_at), 1)
                = YEARWEEK(CURDATE(), 1)
        ";
    } elseif ($period === "month") {
        $sql .= "
            AND YEAR(COALESCE(p.payment_date, p.created_at)) = YEAR(CURDATE())
            AND MONTH(COALESCE(p.payment_date, p.created_at)) = MONTH(CURDATE())
        ";
    }
}

$sql .= " ORDER BY COALESCE(p.payment_date, p.created_at) DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

require "../includes/admin-header.php";
?>

<div class="admin-page-heading">
    <h1>Transaction History</h1>
    <p>View and monitor customer payment transactions.</p>
</div>

<div class="admin-panel">

    <form method="GET" class="admin-search-form">

        <input
            type="text"
            name="search"
            placeholder="Search transaction, order or customer..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <select name="status">
            <option value="">All Payment Statuses</option>

            <?php foreach ($allowedStatuses as $paymentStatus): ?>
                <option value="<?= htmlspecialchars($paymentStatus) ?>"
                    <?= $status === $paymentStatus ? "selected" : "" ?>>
                    <?= htmlspecialchars($paymentStatus) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="period">
            <option value="">All Dates</option>
            <option value="day" <?= $period === "day" ? "selected" : "" ?>>
                Today
            </option>
            <option value="week" <?= $period === "week" ? "selected" : "" ?>>
                This Week
            </option>
            <option value="month" <?= $period === "month" ? "selected" : "" ?>>
                This Month
            </option>
        </select>

        <button type="submit">Filter</button>

        <?php if ($search !== "" || $status !== "" || $period !== ""): ?>
            <a href="transactions.php">Clear</a>
        <?php endif; ?>

    </form>

    <h3>Transaction Records (<?= count($transactions) ?>)</h3>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Payment ID</th>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Payment Method</th>
                <th>Amount (RM)</th>
                <th>Transaction Reference</th>
                <th>Payment Date</th>
                <th>Payment Status</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($transactions) > 0): ?>

                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td>#<?= (int)$transaction["payment_id"] ?></td>

                        <td>
                            <a href="order-details.php?id=<?= (int)$transaction["order_id"] ?>">
                                #<?= (int)$transaction["order_id"] ?>
                            </a>
                        </td>

                        <td>
                            <?= htmlspecialchars($transaction["full_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($transaction["payment_method"]) ?>
                        </td>

                        <td>
                            RM <?= number_format((float)$transaction["payment_amount"], 2) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($transaction["transaction_reference"] ?? "N/A") ?>
                        </td>

                        <td>
                            <?php
                            $date = $transaction["payment_date"]
                                ?: $transaction["created_at"];
                            ?>
                            <?= $date ? date("d M Y, h:i A", strtotime($date)) : "N/A" ?>
                        </td>

                        <td>
                            <span class="status-badge status-<?= strtolower($transaction["payment_status"]) ?>">
                                <?= htmlspecialchars($transaction["payment_status"]) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" style="text-align:center;">
                        No transactions found.
                    </td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>

</div>

<?php require "../includes/admin-footer.php"; ?>
