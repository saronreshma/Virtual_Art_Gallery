<?php
require_once '../config.php';
require_once '../functions.php';

// Check if user is logged in and is an admin
if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$total_users = 0;
$total_artworks = 0;
$total_orders = 0;
$total_revenue = 0;

// Fetch dashboard statistics
$sql_users = "SELECT COUNT(*) AS count FROM users";
$sql_artworks = "SELECT COUNT(*) AS count FROM artworks";
$sql_orders = "SELECT COUNT(*) AS count FROM orders";
$sql_revenue = "SELECT SUM(total_amount) AS revenue FROM orders WHERE status = 'completed'";

$result_users = $conn->query($sql_users);
if ($result_users) {
    $total_users = $result_users->fetch_assoc()['count'];
}

$result_artworks = $conn->query($sql_artworks);
if ($result_artworks) {
    $total_artworks = $result_artworks->fetch_assoc()['count'];
}

$result_orders = $conn->query($sql_orders);
if ($result_orders) {
    $total_orders = $result_orders->fetch_assoc()['count'];
}

$result_revenue = $conn->query($sql_revenue);
if ($result_revenue) {
    $total_revenue = $result_revenue->fetch_assoc()['revenue'] ?? 0;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - The Art Cart 23</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .dashboard-card {
            background-color: var(--title-bg);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            text-align: center;
        }
        .dashboard-card h3 {
            font-size: 24px;
            color: var(--accent);
            margin-bottom: 10px;
        }
        .dashboard-card p {
            font-size: 36px;
            font-weight: bold;
            color: var(--highlight);
        }
    </style>
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="admin-table-container">
        <h2>Admin Dashboard</h2>
        <div class="dashboard-cards">
            <div class="dashboard-card">
                <h3>Total Users</h3>
                <p><?php echo $total_users; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Total Artworks</h3>
                <p><?php echo $total_artworks; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Total Orders</h3>
                <p><?php echo $total_orders; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Total Revenue</h3>
                <p>$<?php echo number_format($total_revenue, 2); ?></p>
            </div>
        </div>

        <h3 style="margin-top: 40px; color: var(--accent);">Quick Actions:</h3>
        <div style="display: flex; justify-content: center; gap: 15px; margin-top: 20px; flex-wrap: wrap;">
            <a href="manage_artworks.php" class="btn btn-primary">Manage Artworks</a>
            <a href="manage_users.php" class="btn btn-primary">Manage Users</a>
            <a href="manage_orders.php" class="btn btn-primary">Manage Orders</a>
        </div>
    </div>
</body>
</html>