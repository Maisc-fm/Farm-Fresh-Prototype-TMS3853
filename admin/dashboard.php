
<?php
require_once '../includes/role-check.php';

requireRole("admin");
?>


<?php
require_once "../config/database.php";

$pageTitle = "Dashboard";

require "../includes/admin-header.php";

// Total products
$productStmt = $pdo->query("
    SELECT COUNT(*) FROM products
");
$totalProducts = $productStmt->fetchColumn();

// Total registered members
$memberStmt = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'member'
");
$totalMembers = $memberStmt->fetchColumn();

// Total successful transactions
$transactionStmt = $pdo->query("
    SELECT COUNT(*)
    FROM payments
    WHERE payment_status = 'Successful'
");
$totalTransactions = $transactionStmt->fetchColumn();

// Total paid revenue
$revenueStmt = $pdo->query("
    SELECT COALESCE(SUM(o.total_amount), 0)
    FROM orders o
    INNER JOIN payments p
        ON o.order_id = p.order_id
    WHERE p.payment_status = 'Successful'
");
$totalRevenue = $revenueStmt->fetchColumn();

// Recent transactions
$recentStmt = $pdo->query("
    SELECT
        p.transaction_reference,
        u.full_name,
        o.order_date,
        o.total_amount,
        p.payment_status
    FROM payments p
    INNER JOIN orders o
        ON p.order_id = o.order_id
    INNER JOIN users u
        ON o.user_id = u.user_id
    ORDER BY p.payment_date DESC
    LIMIT 5
");

$recentTransactions = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly revenue for the last six months
$monthlyStmt = $pdo->query("
    SELECT
        DATE_FORMAT(o.order_date, '%Y-%m') AS month_key,
        COALESCE(SUM(o.total_amount), 0) AS revenue
    FROM orders o
    INNER JOIN payments p
        ON o.order_id = p.order_id
    WHERE p.payment_status = 'Successful'
      AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
    GROUP BY DATE_FORMAT(o.order_date, '%Y-%m')
    ORDER BY month_key ASC
");

$monthlyData = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

$monthLabels = [];
$revenueValues = [];

foreach ($monthlyData as $row) {
    $monthLabels[] = date(
        "M Y",
        strtotime($row["month_key"] . "-01")
    );

    $revenueValues[] = (float) $row["revenue"];
}
?>

<div class="admin-page-heading">
    <h1>Welcome to Farm Fresh Admin</h1>
    <p>Here's an overview of your online store.</p>
</div>

<!-- Summary Cards -->
<div class="admin-stats">

    <div class="admin-stat-card">
        <p>Total Products</p>
        <h2><?= number_format($totalProducts) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Registered Members</p>
        <h2><?= number_format($totalMembers) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Total Transactions</p>
        <h2><?= number_format($totalTransactions) ?></h2>
    </div>

    <div class="admin-stat-card">
        <p>Total Revenue</p>
        <h2>RM <?= number_format((float)$totalRevenue, 2) ?></h2>
    </div>

</div>

<!-- Sales Overview -->
<div class="admin-panel">

    <h3>Sales Overview</h3>

    <?php if (empty($monthlyData)): ?>

        <div class="admin-empty">
            No sales data available yet.
        </div>

    <?php else: ?>

        <canvas id="salesChart"></canvas>

    <?php endif; ?>

</div>

<!-- Recent Transactions -->
<div class="admin-panel">

    <h3>Recent Transactions</h3>

    <?php if (empty($recentTransactions)): ?>

        <div class="admin-empty">
            No transactions have been recorded yet.
        </div>

    <?php else: ?>

        <table class="admin-table">

            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Payment Status</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($recentTransactions as $transaction): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars(
                                $transaction["transaction_reference"]
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $transaction["full_name"]
                            ) ?>
                        </td>

                        <td>
                            <?= date(
                                "d M Y",
                                strtotime($transaction["order_date"])
                            ) ?>
                        </td>

                        <td>
                            RM <?= number_format(
                                (float)$transaction["total_amount"],
                                2
                            ) ?>
                        </td>

                        <td>
                            <span class="status status-paid">
                                <?= htmlspecialchars(
                                    $transaction["payment_status"]
                                ) ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const salesLabels = <?= json_encode(
    $monthLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;

const salesValues = <?= json_encode(
    $revenueValues,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;

const chartElement = document.getElementById("salesChart");

if (chartElement) {
    new Chart(chartElement, {
        type: "bar",

        data: {
            labels: salesLabels,

            datasets: [{
                label: "Monthly Revenue (RM)",
                data: salesValues,
                backgroundColor: "#dce9ce",
                borderColor: "#174b38",
                borderWidth: 1,
                borderRadius: 5
            }]
        },

        options: {
            responsive: true,

            plugins: {
                legend: {
                    display: false
                }
            },

            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}
</script>

<?php require "../includes/admin-footer.php"; ?>
