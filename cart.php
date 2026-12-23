
<?php
require_once "config/database.php";
require_once "config/session.php";
require_once "config/app.php";

if (
    isset($_SESSION["user_id"]) &&
    ($_SESSION["role"] ?? "") === "member"
) {
    header("Location: member/cart.php");
    exit();
}

$pageTitle = "Shopping Cart - Farm Fresh";

$guestCart = $_SESSION["guest_cart"] ?? [];
$cartProducts = [];
$total = 0;

if (!empty($guestCart)) {
    $ids = array_map("intval", array_keys($guestCart));
    $placeholders = implode(",", array_fill(0, count($ids), "?"));

    $stmt = $pdo->prepare("
        SELECT product_id, product_name, price, image, stock_quantity
        FROM products
        WHERE product_id IN ($placeholders)
    ");

    $stmt->execute($ids);
    $cartProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require "includes/header.php";
?>

<div class="shop-page">

    <h1>Shopping Cart</h1>

    <?php if (empty($cartProducts)): ?>

        <p>Your shopping cart is empty.</p>
        <a href="products.php" class="hero-button">
            Continue Shopping
        </a>

    <?php else: ?>

        <table class="cart-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($cartProducts as $product): ?>

                    <?php
                    $qty = (int)$guestCart[$product["product_id"]];
                    $subtotal = $qty * (float)$product["price"];
                    $total += $subtotal;
                    ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($product["product_name"]) ?>
                        </td>

                        <td>
                            RM<?= number_format($product["price"], 2) ?>
                        </td>

                        <td><?= $qty ?></td>

                        <td>
                            RM<?= number_format($subtotal, 2) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>
        </table>

        <h2>
            Total: RM<?= number_format($total, 2) ?>
        </h2>

       <div class="guest-checkout-section">

            <p>
                Please create an account or log in to continue with checkout.
            </p>

            <a href="register.php" class="checkout-btn">
                Register to Checkout
            </a>

            <p class="guest-login-link">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>

        </div>
        
    <?php endif; ?>

</div>

<?php require "includes/footer.php"; ?>
