<?php
require_once 'config.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = get_current_user_id();
$cart_items = [];
$total_amount = 0;
$message = '';

// Handle actions (update quantity, remove item)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quantity'])) {
        $cart_item_id = (int)$_POST['cart_item_id'];
        $new_quantity = (int)$_POST['quantity'];

        if ($new_quantity <= 0) {
            $message = "<p class='message error-message-box'>Quantity must be at least 1.</p>";
        } else {
            $sql = "UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("iii", $new_quantity, $cart_item_id, $user_id);
                if ($stmt->execute()) {
                    $message = "<p class='message success-message'>Cart updated successfully.</p>";
                } else {
                    $message = "<p class='message error-message-box'>Error updating cart.</p>";
                }
                $stmt->close();
            }
        }
    } elseif (isset($_POST['remove_item'])) {
        $cart_item_id = (int)$_POST['cart_item_id'];

        $sql = "DELETE FROM cart_items WHERE id = ? AND user_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ii", $cart_item_id, $user_id);
            if ($stmt->execute()) {
                $message = "<p class='message success-message'>Item removed from cart.</p>";
            } else {
                $message = "<p class='message error-message-box'>Error removing item.</p>";
            }
            $stmt->close();
        }
    }
}

// Fetch cart items
$sql = "SELECT ci.id AS cart_item_id, a.id AS artwork_id, a.title, a.image_url, a.price, ci.quantity
        FROM cart_items ci
        JOIN artworks a ON ci.artwork_id = a.id
        WHERE ci.user_id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
        $total_amount += $row['price'] * $row['quantity'];
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - The Art Cart 23</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="form-container">
        <h2>Your Shopping Cart</h2>
        <?php echo $message; ?>

        <?php if (!empty($cart_items)): ?>
            <ul class="cart-items">
                <?php foreach ($cart_items as $item): ?>
                    <li class="cart-item">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                        <div class="item-details">
                            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p>Price: $<?php echo number_format($item['price'], 2); ?></p>
                            <p>Subtotal: $<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                        </div>
                        <div class="item-actions">
                            <form action="cart.php" method="post" style="display: flex; align-items: center;">
                                <input type="hidden" name="cart_item_id" value="<?php echo $item['cart_item_id']; ?>">
                                <input type="number" name="quantity" value="<?php echo htmlspecialchars($item['quantity']); ?>" min="1">
                                <button type="submit" name="update_quantity" class="btn add-to-cart-btn">Update</button>
                            </form>
                            <form action="cart.php" method="post">
                                <input type="hidden" name="cart_item_id" value="<?php echo $item['cart_item_id']; ?>">
                                <button type="submit" name="remove_item" class="btn remove-btn">Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="cart-summary">
                <h3>Total: $<?php echo number_format($total_amount, 2); ?></h3>
                <a href="place_order.php" class="btn btn-primary">Proceed to Checkout</a>
            </div>
        <?php else: ?>
            <p class="empty-message">Your cart is empty. <a href="gallery.php">Start Browse artworks!</a></p>
        <?php endif; ?>
    </div>
</body>
</html>