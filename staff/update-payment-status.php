

<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("staff");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: verify-payment.php");
    exit();
}

$paymentId = filter_input(
    INPUT_POST,
    "payment_id",
    FILTER_VALIDATE_INT
);

$newStatus = $_POST["payment_status"] ?? "";

if (
    !$paymentId ||
    !in_array($newStatus, ["Successful", "Failed"], true)
) {
    die("Invalid payment information.");
}

$staffId = $_SESSION["user_id"];

try {
    $pdo->beginTransaction();

    // Lock the payment and its related order.
    $stmt = $pdo->prepare("
        SELECT
            p.payment_id,
            p.order_id,
            p.payment_status,
            o.order_status
        FROM payments p
        JOIN orders o ON p.order_id = o.order_id
        WHERE p.payment_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception("Payment record not found.");
    }

    // Only Pending payments can be verified.
    if ($payment["payment_status"] !== "Pending") {
        throw new Exception("This payment has already been verified.");
    }

    if ($payment["order_status"] === "Cancelled") {
        throw new Exception("This order has already been cancelled.");
    }

    $orderId = $payment["order_id"];

    // Update payment status.
    $stmt = $pdo->prepare("
        UPDATE payments
        SET payment_status = ?
        WHERE payment_id = ?
          AND payment_status = 'Pending'
    ");

    $stmt->execute([$newStatus, $paymentId]);

    if ($stmt->rowCount() !== 1) {
        throw new Exception("Payment could not be updated.");
    }

    if ($newStatus === "Failed") {

        // Restore stock reserved when the order was created.
        $stmt = $pdo->prepare("
            SELECT product_id, quantity
            FROM order_items
            WHERE order_id = ?
        ");

        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $restoreStock = $pdo->prepare("
            UPDATE products
            SET stock_quantity = stock_quantity + ?
            WHERE product_id = ?
        ");

        foreach ($items as $item) {
            $restoreStock->execute([
                $item["quantity"],
                $item["product_id"]
            ]);
        }

        // Cancel the rejected order.
        $stmt = $pdo->prepare("
            UPDATE orders
            SET
                order_status = 'Cancelled',
                staff_id = ?
            WHERE order_id = ?
        ");

        $stmt->execute([$staffId, $orderId]);
    }

    $pdo->commit();

    header("Location: verify-payment.php");
    exit();

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    die(
        "Unable to update payment: " .
        htmlspecialchars($e->getMessage())
    );
}
?>
