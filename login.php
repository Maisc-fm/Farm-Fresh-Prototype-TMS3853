

<?php
session_start();

require_once 'config/database.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE email = ?"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["full_name"] = $user["full_name"];
        $_SESSION["role"] = $user["role"];

        // Redirect based on account role
        if ($user["role"] == "member") {

            header("Location: member/dashboard.php");

        } elseif ($user["role"] == "staff") {

            header("Location: staff/dashboard.php");

        } elseif ($user["role"] == "admin") {

            header("Location: admin/dashboard.php");

        } else {

            session_destroy();
            die("Invalid account role.");

        }

        exit();

    } else {

        $message = "Invalid email or password.";

    }
}
?>

<h2>Farm Fresh Login</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <input type="email" name="email"
           placeholder="Email" required>

    <br><br>

    <input type="password" name="password"
           placeholder="Password" required>

    <br><br>

    <button type="submit">Login</button>

</form>

<p>Don't have an account?
<a href="register.php">Register here</a></p>