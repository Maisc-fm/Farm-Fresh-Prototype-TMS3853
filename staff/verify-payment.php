
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("staff");

// Get all payment records.
$stmt = $pdo->query("
    SELECT
        p.payment_id,
        p.order_id,
        p.payment_method,
        p.payment_amount,
        p.payment_status,
        p.transaction_reference,
        p.payment_date,
        u.full_name AS customer_name
    FROM payments p
    JOIN orders o ON p.order_id = o.order_id
    JOIN users u ON o.user_id = u.user_id
    ORDER BY
        CASE WHEN p.payment_status = 'Pending' THEN 0 ELSE 1 END,
        p.payment_date DESC
");

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Verify Payments";
require "../includes/staff-header.php";
?>

<div class="admin-page-heading">
    <h1>Payment Verification</h1>
    <p>Review customer payments and verify transactions.</p>
</div>

<div class="admin-panel">

    <h3>Customer Payments</h3>

    <?php if (empty($payments)): ?>

        <p>No payment records found.</p>

    <?php else: ?>

        <table class="admin-table">

            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Reference</th>
                    <th>Payment Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($payments as $payment): ?>

                    <tr>
                        <td>
                            <?= (int)$payment["payment_id"] ?>
                        </td>

                        <td>
                            #<?= (int)$payment["order_id"] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment["customer_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment["payment_method"]) ?>
                        </td>

                        <td>
                            RM <?= number_format((float)$payment["payment_amount"], 2) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment["transaction_reference"] ?? "-") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment["payment_date"] ?? "-") ?>
                        </td>

                        <td>
                            <span class="status
                                <?= $payment["payment_status"] === "Successful"
                                    ? "status-paid"
                                    : ($payment["payment_status"] === "Failed"
                                        ? "status-failed"
                                        : "status-pending") ?>">
                                <?= htmlspecialchars($payment["payment_status"]) ?>
                            </span>
                        </td>

                        <td>

                            <?php if ($payment["payment_status"] === "Pending"): ?>

                                <form action="update-payment-status.php" method="POST">

                                    <input
                                        type="hidden"
                                        name="payment_id"
                                        value="<?= (int)$payment["payment_id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="payment_status"
                                        value="Successful"
                                        onclick="return confirm('Confirm this payment as successful?');"
                                    >
                                        Approve
                                    </button>

                                    <button
                                        type="submit"
                                        name="payment_status"
                                        value="Failed"
                                        onclick="return confirm('Reject this payment and cancel the order?');"
                                    >
                                        Reject
                                    </button>

                                </form>

                            <?php else: ?>

                                <a href="order-details.php?id=<?= (int)$payment["order_id"] ?>">
                                    View Order
                                </a>

                            <?php endif; ?>

                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

<?php require "../includes/staff-footer.php"; ?>
