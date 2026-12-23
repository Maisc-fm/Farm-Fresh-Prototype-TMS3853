
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

$message = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $message = "Please enter your email and password.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT user_id, full_name, email, password, role
             FROM users
             WHERE email = ?"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["role"] = $user["role"];

            // Redirect according to account role
            if ($user["role"] === "member") {
                header("Location: index.php");
            } elseif ($user["role"] === "staff") {
                header("Location: staff/dashboard.php");
            } elseif ($user["role"] === "admin") {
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
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Farm Fresh</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">

<main class="auth-container">

    <div class="auth-brand">
        <img src="assets/logo.webp" alt="Farm Fresh Logo">
        <h1>Farm Fresh</h1>
    </div>

    <section class="auth-card">

        <h2>Welcome Back</h2>
        <p class="auth-description">
            Log in to your Farm Fresh account.
        </p>

        <?php if (!empty($message)): ?>
            <div class="auth-message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="auth-form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars($email) ?>"
                    required
                >
            </div>

            <div class="auth-form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <button type="submit" class="auth-submit-btn">
                Login
            </button>

        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="register.php">Create an account</a>
        </p>
                
        <div class="auth-guest">
            <span>OR</span>
            <a href="index.php" class="auth-guest-btn">
                Continue as Guest
            </a>
        </div>

    </section>

    <p class="auth-footer">
        © Farm Fresh. All rights reserved.
    </p>

</main>

</body>
</html>
