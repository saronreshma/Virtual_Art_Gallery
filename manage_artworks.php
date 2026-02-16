<?php
require_once '../config.php';
require_once '../functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$message = '';

// Handle Delete Artwork
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_artwork'])) {
    $artwork_id = (int)$_POST['artwork_id'];

    // First, get the image URL to delete the file
    $sql_get_image = "SELECT image_url FROM artworks WHERE id = ?";
    if ($stmt_get_image = $conn->prepare($sql_get_image)) {
        $stmt_get_image->bind_param("i", $artwork_id);
        $stmt_get_image->execute();
        $stmt_get_image->bind_result($image_url);
        $stmt_get_image->fetch();
        $stmt_get_image->close();

        // Delete from database
        $sql_delete = "DELETE FROM artworks WHERE id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $artwork_id);
            if ($stmt_delete->execute()) {
                // Delete the image file from the server
                if (!empty($image_url) && file_exists($image_url)) {
                    unlink($image_url);
                }
                $message = "<p class='message success-message'>Artwork deleted successfully!</p>";
            } else {
                $message = "<p class='message error-message-box'>Error deleting artwork: " . $stmt_delete->error . "</p>";
            }
            $stmt_delete->close();
        } else {
            $message = "<p class='message error-message-box'>Database error preparing delete statement.</p>";
        }
    } else {
        $message = "<p class='message error-message-box'>Database error getting image URL.</p>";
    }
}

// Fetch all artworks
$artworks = [];
$sql = "SELECT id, title, artist_name, price, image_url, created_at FROM artworks ORDER BY created_at DESC";
if ($result = $conn->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $artworks[] = $row;
    }
    $result->free();
} else {
    $message = "<p class='message error-message-box'>Error fetching artworks: " . $conn->error . "</p>";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Artworks - Admin - The Art Cart 23</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="admin-table-container">
        <h2>Manage Artworks</h2>
        <?php echo $message; ?>

        <?php if (!empty($artworks)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Artist</th>
                        <th>Price</th>
                        <th>Uploaded On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($artworks as $artwork): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($artwork['id']); ?></td>
                            <td><img src="<?php echo htmlspecialchars($artwork['image_url']); ?>" alt="<?php echo htmlspecialchars($artwork['title']); ?>"></td>
                            <td><?php echo htmlspecialchars($artwork['title']); ?></td>
                            <td><?php echo htmlspecialchars($artwork['artist_name']); ?></td>
                            <td>$<?php echo number_format($artwork['price'], 2); ?></td>
                            <td><?php echo date("Y-m-d", strtotime($artwork['created_at'])); ?></td>
                            <td class="action-buttons">
                                <a href="edit_artwork.php?id=<?php echo $artwork['id']; ?>" class="edit-btn">Edit</a>
                                <form action="manage_artworks.php" method="post" style="display:inline-block;">
                                    <input type="hidden" name="artwork_id" value="<?php echo $artwork['id']; ?>">
                                    <button type="submit" name="delete_artwork" class="delete-btn" onclick="return confirm('Are you sure you want to delete this artwork? This cannot be undone.');">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-message">No artworks found.</p>
        <?php endif; ?>
        <p style="margin-top: 20px;"><a href="../upload_art.php" class="btn btn-primary">Add New Artwork</a></p>
    </div>
</body>
</html>