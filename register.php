
<?php
require_once "config/database.php";
require_once "config/app.php";

$message = "";
$messageType = "";
$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validate full name: letters with spaces between names
    if ($name === "" || !preg_match('/^\p{L}+(?:\s+\p{L}+)*$/u', $name)) {
        $message = "Please enter a valid full name using letters and spaces only.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";

    // SRS password requirements
    } elseif (
        !preg_match(
            '/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{6,8}$/',
            $password
        )
    ) {
        $message = "Your password does not meet the required criteria.";

    } else {

        // Check whether email already exists
        $check = $pdo->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {
            $message = "This email address is already registered.";

        } else {

            // Securely hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, password)
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $name,
                    $email,
                    $hashedPassword
                ]);

                $message = "Registration successful! You can now log in.";
                $messageType = "success";

                $name = "";
                $email = "";

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $message = "Unable to complete registration. Please try again.";
            }
        }
    }

    if ($messageType !== "success") {
        $messageType = "error";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Farm Fresh</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">

    <main class="auth-container">

        <!-- Farm Fresh Branding -->
        <div class="auth-brand">
            <img src="assets/logo.webp" alt="Farm Fresh Logo">
            <h1>Farm Fresh</h1>
        </div>

        <!-- Registration Form -->
        <section class="auth-card">

            <h2>Create Account</h2>
            <p class="auth-description">
                Register to start shopping with Farm Fresh.
            </p>

            <?php if (!empty($message)): ?>
                <div class="auth-message <?= $messageType === 'success' ? 'success' : 'error' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="auth-form-group">
                    <label for="full_name">Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($name ?? '') ?>"
                        required
                    >
                </div>

                <div class="auth-form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars($email ?? '') ?>"
                        required
                    >
                </div>

                <div class="auth-form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        minlength="6"
                        maxlength="8"
                        required
                    >
                </div>

                <div class="password-requirements">
                    <strong>Password requirements:</strong>
                    <ul>
                        <li>6–8 characters</li>
                        <li>At least one uppercase letter</li>
                        <li>At least one number</li>
                        <li>At least one special character</li>
                        <li>No spaces</li>
                    </ul>
                </div>

                <button type="submit" class="auth-submit-btn">
                    Create Account
                </button>

            </form>

            <p class="auth-switch">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>

        </section>

        <p class="auth-footer">
            © Farm Fresh. All rights reserved.
        </p>

    </main>

</body>
</html>
