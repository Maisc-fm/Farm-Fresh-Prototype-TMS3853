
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
    $pdo->beginTransaction();

    // Retrieve order and payment status.
    $stmt = $pdo->prepare("
        SELECT
            o.order_status,
            p.payment_status
        FROM orders o
        LEFT JOIN payments p ON o.order_id = p.order_id
        WHERE o.order_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new Exception("Order not found.");
    }

    if ($order["order_status"] === "Cancelled") {
        throw new Exception("Cancelled orders cannot be updated.");
    }

    // Processing, shipping and delivery require successful payment.
    if (
        in_array($newStatus, ["Processing", "Shipped", "Delivered"], true) &&
        $order["payment_status"] !== "Successful"
    ) {
        throw new Exception(
            "Payment must be verified successfully before processing this order."
        );
    }

    // Update order status.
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

    $pdo->commit();

    header("Location: order-details.php?id=" . $orderId);
    exit();

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    die(
        "Unable to update order: " .
        htmlspecialchars($e->getMessage())
    );
}
?>

