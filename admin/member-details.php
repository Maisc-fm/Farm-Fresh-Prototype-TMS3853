
<?php
require_once "../config/database.php";

$pageTitle = "Member Details";

// Validate member ID
$memberId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$memberId || $memberId <= 0) {
    header("Location: members.php");
    exit();
}

// Retrieve member information
$stmt = $pdo->prepare("
    SELECT
        user_id,
        full_name,
        email,
        created_at
    FROM users
    WHERE user_id = ?
      AND role = 'member'
");

$stmt->execute([$memberId]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    header("Location: members.php");
    exit();
}

// Retrieve member order history
$stmt = $pdo->prepare("
    SELECT
        o.order_id,
        o.order_date,
        o.total_amount,
        o.order_status,
        p.payment_method,
        p.payment_status,
        p.transaction_reference
    FROM orders o
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE o.user_id = ?
    ORDER BY o.order_date DESC
");

$stmt->execute([$memberId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate successful spending
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(o.total_amount), 0)
    FROM orders o
    JOIN payments p ON o.order_id = p.order_id
    WHERE o.user_id = ?
      AND p.payment_status = 'Successful'
");

$stmt->execute([$memberId]);
$totalSpent = (float)$stmt->fetchColumn();

require "../includes/admin-header.php";
?>

<div class="admin-page-heading">
    <h1>Member Details</h1>
    <p>View registered member information and purchase history.</p>
</div>

<div class="admin-panel">

    <h3>Account Information</h3>

    <table class="admin-table">

        <tr>
            <th>Member ID</th>
            <td>#<?= (int)$member["user_id"] ?></td>
        </tr>

        <tr>
            <th>Full Name</th>
            <td><?= htmlspecialchars($member["full_name"]) ?></td>
        </tr>

        <tr>
            <th>Email Address</th>
            <td><?= htmlspecialchars($member["email"]) ?></td>
        </tr>

        <tr>
            <th>Account Type</th>
            <td>Registered Member</td>
        </tr>

        <tr>
            <th>Registration Date</th>
            <td>
                <?= date("d M Y, h:i A", strtotime($member["created_at"])) ?>
            </td>
        </tr>

        <tr>
            <th>Total Orders</th>
            <td><?= count($orders) ?></td>
        </tr>

        <tr>
            <th>Total Successful Spending</th>
            <td>RM <?= number_format($totalSpent, 2) ?></td>
        </tr>

    </table>

</div>

<div class="admin-panel">

    <h3>Order History</h3>

    <?php if (empty($orders)): ?>

        <div class="admin-empty">
            This member has not placed any orders yet.
        </div>

    <?php else: ?>

        <table class="admin-table">

            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Order Date</th>
                    <th>Amount</th>
                    <th>Order Status</th>
                    <th>Payment Method</th>
                    <th>Payment Status</th>
                    <th>Transaction Reference</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($orders as $order): ?>

                    <tr>
                        <td>#<?= (int)$order["order_id"] ?></td>

                        <td>
                            <?= date(
                                "d M Y",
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
                            <?= htmlspecialchars($order["order_status"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order["payment_method"] ?? "-") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($order["payment_status"] ?? "No Payment") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $order["transaction_reference"] ?? "-"
                            ) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

<a href="members.php" class="admin-back-link">
    ← Back to Members
</a>

<?php require "../includes/admin-footer.php"; ?>
