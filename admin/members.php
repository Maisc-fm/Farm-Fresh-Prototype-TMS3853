
<?php
require_once "../config/database.php";

$pageTitle = "Members";

// Search members
$search = trim($_GET["search"] ?? "");

$sql = "
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.created_at,
        COUNT(DISTINCT o.order_id) AS total_orders,
        COALESCE(SUM(
            CASE
                WHEN p.payment_status = 'Successful'
                THEN o.total_amount
                ELSE 0
            END
        ), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON u.user_id = o.user_id
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE u.role = 'member'
";

$params = [];

if ($search !== "") {
    $sql .= "
        AND (
            u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}

$sql .= "
    GROUP BY
        u.user_id,
        u.full_name,
        u.email,
        u.created_at
    ORDER BY u.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

require "../includes/admin-header.php";
?>

<div class="admin-page-heading">
    <h1>Registered Members</h1>
    <p>View and manage registered customer account information.</p>
</div>

<div class="admin-panel">

    <form method="GET" class="admin-search-form">

        <input
            type="text"
            name="search"
            placeholder="Search by member name or email..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <button type="submit">Search</button>

        <?php if ($search !== ""): ?>
            <a href="members.php">Clear</a>
        <?php endif; ?>

    </form>

    <h3>Member Records (<?= count($members) ?>)</h3>

    <?php if (empty($members)): ?>

        <div class="admin-empty">
            No registered members found.
        </div>

    <?php else: ?>

        <table class="admin-table">

            <thead>
                <tr>
                    <th>Member ID</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Registration Date</th>
                    <th>Total Orders</th>
                    <th>Total Spent</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($members as $member): ?>

                    <tr>
                        <td>
                            #<?= (int)$member["user_id"] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($member["full_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($member["email"]) ?>
                        </td>

                        <td>
                            <?= date(
                                "d M Y",
                                strtotime($member["created_at"])
                            ) ?>
                        </td>

                        <td>
                            <?= (int)$member["total_orders"] ?>
                        </td>

                        <td>
                            RM <?= number_format(
                                (float)$member["total_spent"],
                                2
                            ) ?>
                        </td>

                        <td>
                            <a href="member-details.php?id=<?= (int)$member["user_id"] ?>">
                                View Details
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

<?php require "../includes/admin-footer.php"; ?>
