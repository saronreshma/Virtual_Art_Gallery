<?php
require_once 'config.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = get_current_user_id();
$orders = [];
$message = '';

$sql = "SELECT o.id AS order_id, o.order_date, o.total_amount, o.status,
               od.quantity, od.price_at_purchase,
               a.title AS artwork_title, a.image_url
        FROM orders o
        JOIN order_details od ON o.id = od.order_id
        JOIN artworks a ON od.artwork_id = a.id
        WHERE o.user_id = ?
        ORDER BY o.order_date DESC, o.id DESC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // Group order details by order ID
    while ($row = $result->fetch_assoc()) {
        $order_id = $row['order_id'];
        if (!isset($orders[$order_id])) {
            $orders[$order_id] = [
                'order_id' => $row['order_id'],
                'order_date' => $row['order_date'],
                'total_amount' => $row['total_amount'],
                'status' => $row['status'],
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
    $stmt->close();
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
    <title>My Orders - The Art Cart 23</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="admin-table-container">
        <h2>My Orders</h2>
        <?php echo $message; ?>

        <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $order): ?>
                <div style="border: 1px solid var(--accent); border-radius: 8px; margin-bottom: 30px; padding: 20px; background-color: var(--title-bg);">
                    <h3>Order #<?php echo htmlspecialchars($order['order_id']); ?></h3>
                    <p><strong>Order Date:</strong> <?php echo date("F j, Y, g:i a", strtotime($order['order_date'])); ?></p>
                    <p><strong>Total Amount:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
                    <p><strong>Status:</strong> <span style="font-weight: bold; color: <?php echo ($order['status'] == 'completed' ? 'green' : ($order['status'] == 'cancelled' ? 'red' : 'orange')); ?>;"><?php echo htmlspecialchars(ucfirst($order['status'])); ?></span></p>

                    <h4>Items:</h4>
                    <ul style="list-style: none; padding: 0;">
                        <?php foreach ($order['items'] as $item): ?>
                            <li style="display: flex; align-items: center; margin-bottom: 10px; border-bottom: 1px dashed #ddd; padding-bottom: 5px;">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['artwork_title']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px; margin-right: 15px;">
                                <div>
                                    <strong><?php echo htmlspecialchars($item['artwork_title']); ?></strong><br>
                                    Quantity: <?php echo htmlspecialchars($item['quantity']); ?> x $<?php echo number_format($item['price_at_purchase'], 2); ?>
                                    = $<?php echo number_format($item['quantity'] * $item['price_at_purchase'], 2); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-message">You have not placed any orders yet.</p>
        <?php endif; ?>
    </div>
</body>
</html>