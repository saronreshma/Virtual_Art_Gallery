<?php
require_once 'config.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php'); // Users must be logged in to add to cart
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['artwork_id'], $_POST['quantity'])) {
    $user_id = get_current_user_id();
    $artwork_id = (int)$_POST['artwork_id'];
    $quantity = (int)$_POST['quantity'];

    if ($quantity <= 0) {
        // Invalid quantity, redirect back or show error
        redirect('gallery.php?status=invalid_quantity');
    }

    // Check if the item already exists in the cart
    $sql = "SELECT id, quantity FROM cart_items WHERE user_id = ? AND artwork_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $user_id, $artwork_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            // Item exists, update quantity
            $stmt->bind_result($cart_item_id, $current_quantity);
            $stmt->fetch();
            $new_quantity = $current_quantity + $quantity;

            $update_sql = "UPDATE cart_items SET quantity = ? WHERE id = ?";
            if ($update_stmt = $conn->prepare($update_sql)) {
                $update_stmt->bind_param("ii", $new_quantity, $cart_item_id);
                if ($update_stmt->execute()) {
                    redirect('cart.php?status=updated');
                } else {
                    redirect('gallery.php?status=update_failed');
                }
                $update_stmt->close();
            }
        } else {
            // Item does not exist, insert new
            $insert_sql = "INSERT INTO cart_items (user_id, artwork_id, quantity) VALUES (?, ?, ?)";
            if ($insert_stmt = $conn->prepare($insert_sql)) {
                $insert_stmt->bind_param("iii", $user_id, $artwork_id, $quantity);
                if ($insert_stmt->execute()) {
                    redirect('cart.php?status=added');
                } else {
                    redirect('gallery.php?status=add_failed');
                }
                $insert_stmt->close();
            }
        }
        $stmt->close();
    }
} else {
    redirect('gallery.php'); // Redirect if accessed directly or missing data
}

$conn->close();
?>