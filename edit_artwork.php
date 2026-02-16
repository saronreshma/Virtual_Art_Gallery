<?php
require_once '../config.php';
require_once '../functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$artwork_id = $_GET['id'] ?? 0; // Get artwork ID from URL
$artwork = null;
$message = '';

// Fetch artwork details if ID is provided
if ($artwork_id > 0) {
    $sql_fetch = "SELECT id, title, description, artist_name, price, image_url FROM artworks WHERE id = ?";
    if ($stmt_fetch = $conn->prepare($sql_fetch)) {
        $stmt_fetch->bind_param("i", $artwork_id);
        $stmt_fetch->execute();
        $result_fetch = $stmt_fetch->get_result();
        if ($result_fetch->num_rows == 1) {
            $artwork = $result_fetch->fetch_assoc();
        } else {
            $message = "<p class='message error-message-box'>Artwork not found.</p>";
        }
        $stmt_fetch->close();
    } else {
        $message = "<p class='message error-message-box'>Database error fetching artwork.</p>";
    }
} else {
    $message = "<p class='message error-message-box'>No artwork ID provided.</p>";
}

// Handle form submission for updating artwork
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $artwork) {
    $title = trim($_POST['title']);
    $artist_name = trim($_POST['artist_name']);
    $description = trim($_POST['description']);
    $price = floatval(trim($_POST['price']));
    $current_image_url = $artwork['image_url'];

    $title_err = $artist_name_err = $price_err = '';

    if (empty($title)) { $title_err = "Title is required."; }
    if (empty($artist_name)) { $artist_name_err = "Artist name is required."; }
    if (!is_numeric($price) || $price <= 0) { $price_err = "Valid price is required."; }

    $new_image_url = $current_image_url;

    // Handle new image upload if provided
    if (isset($_FILES["artwork_image"]) && $_FILES["artwork_image"]["error"] == 0) {
        $target_dir = "../uploads/"; // Relative to this PHP file
        $file_extension = strtolower(pathinfo($_FILES["artwork_image"]["name"], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "gif", "webp");

        if (in_array($file_extension, $allowed_extensions)) {
            $image_name = uniqid('art_edit_', true) . '.' . $file_extension;
            $target_file = $target_dir . $image_name;

            if (move_uploaded_file($_FILES["artwork_image"]["tmp_name"], $target_file)) {
                $new_image_url = $target_file;
                // Delete old image if it's not the default or a placeholder
                if (!empty($current_image_url) && file_exists($current_image_url) && strpos($current_image_url, 'uploads/') !== false) {
                    unlink($current_image_url);
                }
            } else {
                $message = "<p class='message error-message-box'>Error uploading new image.</p>";
            }
        } else {
            $message = "<p class='message error-message-box'>Only JPG, JPEG, PNG, GIF, & WEBP files are allowed for image upload.</p>";
        }
    }

    if (empty($title_err) && empty($artist_name_err) && empty($price_err) && empty($message)) {
        $sql_update = "UPDATE artworks SET title = ?, description = ?, artist_name = ?, price = ?, image_url = ? WHERE id = ?";
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("sssdsi", $title, $description, $artist_name, $price, $new_image_url, $artwork_id);
            if ($stmt_update->execute()) {
                $message = "<p class='message success-message'>Artwork updated successfully!</p>";
                // Re-fetch artwork data to show updated info on page
                $artwork['title'] = $title;
                $artwork['description'] = $description;
                $artwork['artist_name'] = $artist_name;
                $artwork['price'] = $price;
                $artwork['image_url'] = $new_image_url;
            } else {
                $message = "<p class='message error-message-box'>Error updating artwork: " . $stmt_update->error . "</p>";
            }
            $stmt_update->close();
        } else {
            $message = "<p class='message error-message-box'>Database error preparing update statement.</p>";
        }
    } else {
        $message .= "<p class='message error-message-box'>Please correct the form errors.</p>";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Artwork - Admin - The Art Cart 23</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="form-container">
        <h2>Edit Artwork</h2>
        <?php echo $message; ?>

        <?php if ($artwork): ?>
            <form action="edit_artwork.php?id=<?php echo $artwork['id']; ?>" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Artwork Title</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($artwork['title']); ?>" required>
                    <span class="error-message"><?php echo $title_err ?? ''; ?></span>
                </div>
                <div class="form-group">
                    <label for="artist_name">Artist Name</label>
                    <input type="text" id="artist_name" name="artist_name" value="<?php echo htmlspecialchars($artwork['artist_name']); ?>" required>
                    <span class="error-message"><?php echo $artist_name_err ?? ''; ?></span>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?php echo htmlspecialchars($artwork['description']); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="price">Price ($)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0.01" value="<?php echo htmlspecialchars($artwork['price']); ?>" required>
                    <span class="error-message"><?php echo $price_err ?? ''; ?></span>
                </div>
                <div class="form-group">
                    <label>Current Image</label>
                    <img src="<?php echo htmlspecialchars($artwork['image_url']); ?>" alt="Current Artwork Image" style="max-width: 200px; height: auto; display: block; margin-top: 10px; border-radius: 8px;">
                </div>
                <div class="form-group">
                    <label for="artwork_image">Upload New Image (Optional)</label>
                    <input type="file" id="artwork_image" name="artwork_image" accept="image/*">
                </div>
                <div class="form-group">
                    <input type="submit" class="btn-primary" value="Update Artwork">
                </div>
                <p><a href="manage_artworks.php" class="btn" style="background-color: #6c757d;">Back to Manage Artworks</a></p>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>