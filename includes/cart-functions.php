
<?php

// Find the member's cart.
// Create one if it does not exist.

function getOrCreateCart($pdo, $userId) {

    $stmt = $pdo->prepare(
        "SELECT cart_id FROM carts WHERE user_id = ?"
    );

    $stmt->execute([$userId]);

    $cart = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cart) {
        return $cart['cart_id'];
    }

    $stmt = $pdo->prepare(
        "INSERT INTO carts (user_id) VALUES (?)"
    );

    $stmt->execute([$userId]);

    return $pdo->lastInsertId();
}

?>
