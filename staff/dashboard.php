
<?php
require_once '../includes/role-check.php';

requireRole("staff");
?>

<h1>Staff Dashboard</h1>

<h2>
Welcome,
<?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
</h2>

<p>Staff can manage customer orders and inventory.</p>

<a href="orders.php">
    Manage Customer Orders
</a>

<a href="../logout.php">Logout</a>