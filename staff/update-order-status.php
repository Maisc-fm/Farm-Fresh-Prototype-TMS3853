
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("staff");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit();
}

$orderId = filter_input(
    INPUT_POST,
    "order_id",
    FILTER_VALIDATE_INT
);

$newStatus = $_POST["order_status"] ?? "";

$allowedStatuses = [
    "Pending",
    "Processing",
    "Shipped",
    "Delivered",
    "Cancelled"
];

if (
    !$orderId ||
    !in_array($newStatus, $allowedStatuses, true)
) {
    die("Invalid order information.");
}

$staffId = $_SESSION["user_id"];

try {

    $stmt = $pdo->prepare("
        UPDATE orders
        SET
            order_status = ?,
            staff_id = ?
        WHERE order_id = ?
    ");

    $stmt->execute([
        $newStatus,
        $staffId,
        $orderId
    ]);

    header(
        "Location: order-details.php?id=" . $orderId
    );
    exit();

} catch (PDOException $e) {

    error_log($e->getMessage());

    die("Unable to update the order status.");
}
?>
