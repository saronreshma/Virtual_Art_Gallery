<?php
include 'config.php';
include 'functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$cart_items = [];
$total_amount = 0;

// Fetch cart items for order creation
$sql = "SELECT ci.id AS cart_item_id, a.id AS artwork_id, a.title, a.price, ci.quantity 
        FROM cart_items ci JOIN artworks a ON ci.artwork_id = a.id 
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

if (count($cart_items) === 0) {
    redirect('cart.php?message=empty_cart');
}

// Start transaction
$conn->begin_transaction();
try {
    // Insert into orders table
    $sql_order = "INSERT INTO orders (user_id, total_amount) VALUES (?, ?)";
    if ($stmt_order = $conn->prepare($sql_order)) {
        $stmt_order->bind_param("id", $user_id, $total_amount);
        if (!$stmt_order->execute()) {
            throw new Exception("Error creating order: " . $stmt_order->error);
        }
        $order_id = $stmt_order->insert_id;
        $stmt_order->close();
    } else {
        throw new Exception("Failed to prepare order statement.");
    }

    // Insert into order_details table and clear cart
    foreach ($cart_items as $item) {
        $sql_detail = "INSERT INTO order_details (order_id, artwork_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)";
        if ($stmt_detail = $conn->prepare($sql_detail)) {
            $stmt_detail->bind_param("iiid", $order_id, $item['artwork_id'], $item['quantity'], $item['price']);
            if (!$stmt_detail->execute()) {
                throw new Exception("Error adding order detail for " . $item['title'] . ": " . $stmt_detail->error);
            }
            $stmt_detail->close();
        } else {
            throw new Exception("Failed to prepare order detail statement.");
        }

        // Remove item from cart
        $sql_delete_cart = "DELETE FROM cart_items WHERE id = ?";
        if ($stmt_delete_cart = $conn->prepare($sql_delete_cart)) {
            $stmt_delete_cart->bind_param("i", $item['cart_item_id']);
            if (!$stmt_delete_cart->execute()) {
                throw new Exception("Error clearing cart item: " . $stmt_delete_cart->error);
            }
            $stmt_delete_cart->close();
        } else {
            throw new Exception("Failed to prepare cart deletion statement.");
        }
    }

    // Commit transaction
    $conn->commit();
    redirect('my_orders.php?order_success=true&order_id=' . $order_id);

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo "<h1>Order Placement Failed</h1>";
    echo "<p>An error occurred while processing your order: " . $e->getMessage() . "</p>";
    echo "<p><a href='cart.php'>Back to Cart</a></p>";
}

$conn->close();
?>