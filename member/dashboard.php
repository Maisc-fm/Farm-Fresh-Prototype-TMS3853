
<?php
require_once "../config/database.php";
require_once "../includes/role-check.php";

requireRole("member");

$pageTitle = "My Account - Farm Fresh";

require "../includes/header.php";
?>

<h1>Member Dashboard</h1>

<h2>
Welcome,
<?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
</h2>

<p>You are logged in as a Farm Fresh member.</p>

<a href="../logout.php">Logout</a>

<?php require "../includes/footer.php"; ?>