
<?php
require_once "../includes/role-check.php";
requireRole("member");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Failed - Farm Fresh</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="checkout-container">

    <h1>Payment Failed</h1>

    <p>
        Your simulated payment was unsuccessful.
        No order has been created.
    </p>

    <p>
        Your cart has not been cleared, so you can try again.
    </p>

    <a href="checkout.php">Return to Checkout</a>

    <br><br>

    <a href="cart.php">View Cart</a>

</div>

</body>
</html>