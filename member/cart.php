
<?php

require_once '../config/database.php';
require_once '../includes/role-check.php';
require_once '../includes/cart-functions.php';

requireRole("member");

$cartId = getOrCreateCart(
    $pdo,
    $_SESSION['user_id']
);

// Retrieve cart products
$sql = "SELECT
            ci.cart_item_id,
            ci.quantity,
            p.product_id,
            p.product_name,
            p.price,
            p.image,
            p.stock_quantity
        FROM cart_items ci
        JOIN products p
        ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$cartId]);

$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Shopping Cart</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<header class="shop-header">

    <h2>Farm Fresh</h2>

    <nav>
        <a href="dashboard.php">Home</a>
        <a href="products.php">Products</a>
        <a href="cart.php">My Cart</a>
        <a href="../logout.php">Logout</a>
    </nav>

</header>

<main class="shop-container">

    <h1>My Shopping Cart</h1>

    <?php if (count($items) == 0): ?>

        <p>Your shopping cart is empty.</p>

        <a href="products.php">Continue Shopping</a>

    <?php else: ?>

        <table class="cart-table">

            <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
                <th>Action</th>
            </tr>

            <?php foreach ($items as $item): ?>

                <?php

                $subtotal = $item['price'] * $item['quantity'];

                $total += $subtotal;

                $imageName = basename($item['image'] ?? '');

                ?>

                <tr>

                    <td>

                        <?php if (
                            $imageName !== '' &&
                            file_exists(__DIR__ . '/../assets/images/products/' . $imageName)
                        ): ?>

                            <img
                                src="../assets/images/products/<?php echo htmlspecialchars($imageName); ?>"
                                width="65"
                                alt=""
                            >

                        <?php endif; ?>

                        <?php echo htmlspecialchars($item['product_name']); ?>

                    </td>

                    <td>
                        RM <?php echo number_format($item['price'], 2); ?>
                    </td>

                    <td>

                        <form method="POST" action="update-cart.php">

                            <input
                                type="hidden"
                                name="cart_item_id"
                                value="<?php echo $item['cart_item_id']; ?>"
                            >

                            <input
                                type="number"
                                name="quantity"
                                value="<?php echo $item['quantity']; ?>"
                                min="1"
                                max="<?php echo $item['stock_quantity']; ?>"
                                required
                            >

                            <button type="submit">Update</button>

                        </form>

                    </td>

                    <td>
                        RM <?php echo number_format($subtotal, 2); ?>
                    </td>

                    <td>

                        <form method="POST" action="remove-from-cart.php">

                            <input
                                type="hidden"
                                name="cart_item_id"
                                value="<?php echo $item['cart_item_id']; ?>"
                            >

                            <button type="submit">Remove</button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

        <h2 class="cart-total">
            Total: RM <?php echo number_format($total, 2); ?>
        </h2>

        <a href="checkout.php" class="checkout-btn">
            Proceed to Checkout
        </a>

        <a href="products.php">Continue Shopping</a>

    <?php endif; ?>

</main>

</body>
</html>
