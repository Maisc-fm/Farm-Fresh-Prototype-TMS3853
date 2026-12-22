
<?php
require_once __DIR__ . "/../config/app.php";
?>

</main>

<footer class="site-footer">

    <div class="footer-container">

        <!-- Brand -->
        <div class="footer-brand">
            <h2>Farm Fresh</h2>

            <p>
                Bringing fresh and delicious dairy products
                closer to you.
            </p>
        </div>

        <!-- Explore -->
        <div class="footer-section">
            <h3>Explore</h3>

            <a href="<?= BASE_URL ?>index.php">Home</a>
            <a href="<?= BASE_URL ?>products.php">Products</a>
            <a href="<?= BASE_URL ?>products.php#categories">Categories</a>
            <a href="<?= BASE_URL ?>login.php">Login / Register</a>
        </div>

        <!-- Help -->
        <div class="footer-section">
            <h3>Help</h3>

            <a href="<?= BASE_URL ?>about.php">About Us</a>
            <a href="<?= BASE_URL ?>member/cart.php">Shopping Cart</a>
            <a href="<?= BASE_URL ?>member/transaction-history.php">
                My Orders
            </a>
        </div>

        <!-- Contact -->
        <div class="footer-section">
            <h3>Contact</h3>

            <p>Email: support@farmfresh.com.my</p>
            <p>Customer Support</p>
        </div>

    </div>

    <div class="footer-bottom">

        <p>
            &copy; <?= date("Y") ?> Farm Fresh.
            All rights reserved.
        </p>

        <div>
            <a href="#">Privacy Policy</a>
            <span>|</span>
            <a href="#">Terms of Use</a>
        </div>

    </div>

</footer>

</body>
</html>
