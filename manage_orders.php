<?php
require_once '../config.php';
require_once '../functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$message = '';

// Handle Order Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];

    $allowed_statuses = ['pending', 'completed', 'cancelled'];
    if (!in_array($new_status, $allowed_statuses)) {
        $message = "<p class='message error-message-box'>Invalid status provided.</p>";
    } else {
        $sql = "UPDATE orders SET status = ? WHERE id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("si", $new_status, $order_id);
            if ($stmt->execute()) {
                $message = "<p class='message success-message'>Order #{$order_id} status updated to " . htmlspecialchars($new_status) . ".</p>";
            } else {
                $message = "<p class='message error-message-box'>Error updating order status: " . $stmt->error . "</p>";
            }
            $stmt->close();
        } else {
            $message = "<p class='message error-message-box'>Database error preparing update statement.</p>";
        }
    }
}

// Fetch all orders with details
$orders = [];
$sql = "SELECT o.id AS order_id, o.order_date, o.total_amount, o.status,
               u.username, u.email,
               od.quantity, od.price_at_purchase,
               a.title AS artwork_title, a.image_url
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN order_details od ON o.id = od.order_id
        JOIN artworks a ON od.artwork_id = a.id
        ORDER BY o.order_date DESC, o.id DESC";

if ($result = $conn->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $order_id = $row['order_id'];
        if (!isset($orders[$order_id])) {
            $orders[$order_id] = [
                'order_id' => $row['order_id'],
                'order_date' => $row['order_date'],
                'total_amount' => $row['total_amount'],
                'status' => $row['status'],
                'username' => $row['username'],
                'user_email' => $row['email'],
                'items' => []
            ];
        }
        $orders[$order_id]['items'][] = [
            'artwork_title' => $row['artwork_title'],
            'image_url' => $row['image_url'],
            'quantity' => $row['quantity'],
            'price_at_purchase' => $row['price_at_purchase']
        ];
    }
    $result->free();
} else {
    $message = "<p class='message error-message-box'>Error fetching orders: " . $conn->error . "</p>";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin - The Art Cart 23</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .order-detail-card {
            background-color: var(--card-bg);
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            text-align: left;
        }
        .order-detail-card h3 {
            color: var(--accent);
            margin-bottom: 10px;
        }
        .order-detail-card p {
            margin-bottom: 5px;
        }
        .order-detail-card ul {
            list-style: none;
            padding: 0;
            margin-top: 15px;
        }
        .order-detail-card li {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #eee;
        }
        .order-detail-card li:last-child {
            border-bottom: none;
        }
        .order-detail-card li img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 15px;
        }
        .order-detail-card .status-form {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .order-detail-card .status-form select {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        .order-detail-card .status-form button {
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            background-color: var(--accent);
            color: white;
            border: none;
        }
        .order-detail-card .status-form button:hover {
            background-color: var(--btn-hover);
        }
    </style>
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="admin-table-container">
        <h2>Manage Orders</h2>
        <?php echo $message; ?>

        <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-detail-card">
                    <h3>Order #<?php echo htmlspecialchars($order['order_id']); ?></h3>
                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['username']); ?> (<?php echo htmlspecialchars($order['user_email']); ?>)</p>
                    <p><strong>Order Date:</strong> <?php echo date("F j, Y, g:i a", strtotime($order['order_date'])); ?></p>
                    <p><strong>Total Amount:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
                    <p><strong>Current Status:</strong> <span style="font-weight: bold; color: <?php echo ($order['status'] == 'completed' ? 'green' : ($order['status'] == 'cancelled' ? 'red' : 'orange')); ?>;"><?php echo htmlspecialchars(ucfirst($order['status'])); ?></span></p>

                    <h4>Items in this Order:</h4>
                    <ul>
                        <?php foreach ($order['items'] as $item): ?>
                            <li>
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['artwork_title']); ?>">
                                <div>
                                    <strong><?php echo htmlspecialchars($item['artwork_title']); ?></strong><br>
                                    Quantity: <?php echo htmlspecialchars($item['quantity']); ?> x $<?php echo number_format($item['price_at_purchase'], 2); ?>
                                    = $<?php echo number_format($item['quantity'] * $item['price_at_purchase'], 2); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <form action="manage_orders.php" method="post" class="status-form">
                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                        <label for="status-<?php echo $order['order_id']; ?>">Update Status:</label>
                        <select name="status" id="status-<?php echo $order['order_id']; ?>">
                            <option value="pending" <?php echo ($order['status'] == 'pending' ? 'selected' : ''); ?>>Pending</option>
                            <option value="completed" <?php echo ($order['status'] == 'completed' ? 'selected' : ''); ?>>Completed</option>
                            <option value="cancelled" <?php echo ($order['status'] == 'cancelled' ? 'selected' : ''); ?>>Cancelled</option>
                        </select>
                        <button type="submit" name="update_order_status">Update</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-message">No orders found.</p>
        <?php endif; ?>
    </div>
</body>
</html>