<?php
require_once '../config.php';
require_once '../functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$message = '';

// Handle Delete User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = (int)$_POST['user_id'];

    if ($user_id === get_current_user_id()) {
        $message = "<p class='message error-message-box'>You cannot delete your own admin account.</p>";
    } else {
        $sql_delete = "DELETE FROM users WHERE id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $user_id);
            if ($stmt_delete->execute()) {
                $message = "<p class='message success-message'>User deleted successfully!</p>";
            } else {
                $message = "<p class='message error-message-box'>Error deleting user: " . $stmt_delete->error . "</p>";
            }
            $stmt_delete->close();
        } else {
            $message = "<p class='message error-message-box'>Database error preparing delete statement.</p>";
        }
    }
}

// Fetch all users
$users = [];
$sql = "SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC";
if ($result = $conn->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $result->free();
} else {
    $message = "<p class='message error-message-box'>Error fetching users: " . $conn->error . "</p>";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin - The Art Cart 23</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="admin-table-container">
        <h2>Manage Users</h2>
        <?php echo $message; ?>

        <?php if (!empty($users)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                            <td><?php echo date("Y-m-d", strtotime($user['created_at'])); ?></td>
                            <td class="action-buttons">
                                <?php if ($user['id'] !== get_current_user_id()): ?>
                                    <form action="manage_users.php" method="post" style="display:inline-block;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="delete_user" class="delete-btn" onclick="return confirm('Are you sure you want to delete this user? This cannot be undone.');">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #6c757d;">(Your Account)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-message">No users found.</p>
        <?php endif; ?>
    </div>
</body>
</html>