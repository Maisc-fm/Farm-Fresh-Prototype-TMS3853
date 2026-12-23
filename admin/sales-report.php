
<?php
require_once "../config/database.php";

$pageTitle = "Sales Reports";

// Default reporting period: current month
$startDate = $_GET["start_date"] ?? date("Y-m-01");
$endDate = $_GET["end_date"] ?? date("Y-m-d");

$dateError = "";

$start = DateTime::createFromFormat("!Y-m-d", $startDate);
$end = DateTime::createFromFormat("!Y-m-d", $endDate);

if (
    !$start || $start->format("Y-m-d") !== $startDate ||
    !$end || $end->format("Y-m-d") !== $endDate ||
    $startDate > $endDate
) {
    $dateError = "Please select a valid date range.";
}

$reportRows = [];
$totalRevenue = 0;
$totalTransactions = 0;

if ($dateError === "") {

    // Daily successful sales
    $stmt = $pdo->prepare("
        SELECT
            DATE(COALESCE(p.payment_date, p.created_at)) AS sales_date,
            COUNT(p.payment_id) AS total_transactions,
            SUM(p.payment_amount) AS daily_revenue
        FROM payments p
        WHERE p.payment_status = 'Successful'
          AND DATE(COALESCE(p.payment_date, p.created_at))
              BETWEEN ? AND ?
        GROUP BY DATE(COALESCE(p.payment_date, p.created_at))
        ORDER BY sales_date ASC
    ");

    $stmt->execute([$startDate, $endDate]);
    $reportRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($reportRows as $row) {
        $totalRevenue += (float)$row["daily_revenue"];
        $totalTransactions += (int)$row["total_transactions"];
    }
}

// Prepare chart data
$chartLabels = [];
$chartValues = [];

foreach ($reportRows as $row) {
    $chartLabels[] = date("d M Y", strtotime($row["sales_date"]));
    $chartValues[] = (float)$row["daily_revenue"];
}

require "../includes/admin-header.php";
?>

<div class="admin-page-heading">
    <h1>Sales Reports</h1>
    <p>View sales performance and revenue within a selected period.</p>
</div>

<!-- Date Filter -->
<div class="admin-panel admin-report-filter">

    <h3>Select Reporting Period</h3>

    <form method="GET" class="admin-report-form">

        <div>
            <label for="start_date">Start Date</label>
            <input
                type="date"
                id="start_date"
                name="start_date"
                value="<?= htmlspecialchars($startDate) ?>"
                required
            >
        </div>

        <div>
            <label for="end_date">End Date</label>
            <input
                type="date"
                id="end_date"
                name="end_date"
                value="<?= htmlspecialchars($endDate) ?>"
                required
            >
        </div>

        <button type="submit" class="admin-primary-btn">
            Generate Report
        </button>

        <a href="sales-report.php" class="admin-secondary-btn">
            Reset
        </a>

    </form>

    <?php if ($dateError !== ""): ?>
        <div class="admin-alert">
            <?= htmlspecialchars($dateError) ?>
        </div>
    <?php endif; ?>

</div>

<?php if ($dateError === ""): ?>

    <!-- Report Summary -->
    <div class="admin-stats">

        <div class="admin-stat-card">
            <p>Total Sales Revenue</p>
            <h2>RM <?= number_format($totalRevenue, 2) ?></h2>
        </div>

        <div class="admin-stat-card">
            <p>Successful Transactions</p>
            <h2><?= number_format($totalTransactions) ?></h2>
        </div>

        <div class="admin-stat-card">
            <p>Average Transaction Value</p>
            <h2>
                RM <?= number_format(
                    $totalTransactions > 0
                        ? $totalRevenue / $totalTransactions
                        : 0,
                    2
                ) ?>
            </h2>
        </div>

    </div>

    <!-- Sales Chart -->
    <div class="admin-panel admin-report-chart">

        <div class="admin-report-heading">
            <div>
                <h3>Daily Sales Revenue</h3>
                <p>
                    <?= date("d M Y", strtotime($startDate)) ?>
                    -
                    <?= date("d M Y", strtotime($endDate)) ?>
                </p>
            </div>

            <button type="button"
                    class="admin-primary-btn no-print"
                    onclick="window.print()">
                Download / Print PDF
            </button>
        </div>

        <?php if (empty($reportRows)): ?>

            <div class="admin-empty">
                No successful sales found for this period.
            </div>

        <?php else: ?>

            <canvas id="dailySalesChart"></canvas>

        <?php endif; ?>

    </div>

    <!-- Daily Sales Records -->
    <div class="admin-panel">

        <h3>Daily Sales Records</h3>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Successful Transactions</th>
                    <th>Sales Revenue (RM)</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($reportRows)): ?>

                    <?php foreach ($reportRows as $row): ?>
                        <tr>
                            <td>
                                <?= date(
                                    "d M Y",
                                    strtotime($row["sales_date"])
                                ) ?>
                            </td>

                            <td>
                                <?= (int)$row["total_transactions"] ?>
                            </td>

                            <td>
                                RM <?= number_format(
                                    (float)$row["daily_revenue"],
                                    2
                                ) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr>
                        <th>Total</th>
                        <th><?= number_format($totalTransactions) ?></th>
                        <th>RM <?= number_format($totalRevenue, 2) ?></th>
                    </tr>

                <?php else: ?>

                    <tr>
                        <td colspan="3" style="text-align:center;">
                            No sales records available.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php if ($dateError === "" && !empty($reportRows)): ?>
<script>
const salesLabels = <?= json_encode($chartLabels) ?>;
const salesValues = <?= json_encode($chartValues) ?>;

new Chart(document.getElementById("dailySalesChart"), {
    type: "bar",
    data: {
        labels: salesLabels,
        datasets: [{
            label: "Sales Revenue (RM)",
            data: salesValues,
            backgroundColor: "#78b66b",
            borderColor: "#4d9145",
            borderWidth: 1,
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: "Revenue (RM)"
                }
            },
            x: {
                title: {
                    display: true,
                    text: "Date"
                }
            }
        }
    }
});
</script>
<?php endif; ?>

<?php require "../includes/admin-footer.php"; ?>
