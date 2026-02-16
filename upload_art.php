<?php
require_once 'config.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php'); // Only logged-in users can upload
}

$title = $artist_name = $description = $price = '';
$title_err = $artist_name_err = $description_err = $price_err = $image_err = '';
$upload_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    if (empty(trim($_POST['title']))) {
        $title_err = "Please enter the artwork title.";
    } else {
        $title = trim($_POST['title']);
    }

    if (empty(trim($_POST['artist_name']))) {
        $artist_name_err = "Please enter the artist's name.";
    } else {
        $artist_name = trim($_POST['artist_name']);
    }

    $description = trim($_POST['description']); // Description is optional

    if (empty(trim($_POST['price']))) {
        $price_err = "Please enter the price.";
    } elseif (!is_numeric(trim($_POST['price'])) || floatval(trim($_POST['price'])) <= 0) {
        $price_err = "Please enter a valid positive price.";
    } else {
        $price = floatval(trim($_POST['price']));
    }

    // Handle image upload
    $target_dir = "uploads/";
    $image_name = '';
    if (isset($_FILES["artwork_image"]) && $_FILES["artwork_image"]["error"] == 0) {
        $file_extension = strtolower(pathinfo($_FILES["artwork_image"]["name"], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "gif", "webp");
        if (in_array($file_extension, $allowed_extensions)) {
            $image_name = uniqid('art_', true) . '.' . $file_extension;
            $target_file = $target_dir . $image_name;
            if (!move_uploaded_file($_FILES["artwork_image"]["tmp_name"], $target_file)) {
                $image_err = "Sorry, there was an error uploading your file.";
            }
        } else {
            $image_err = "Sorry, only JPG, JPEG, PNG, GIF, & WEBP files are allowed.";
        }
    } else {
        $image_err = "Please select an image file.";
    }

    // Check input errors before inserting into database
    if (empty($title_err) && empty($artist_name_err) && empty($price_err) && empty($image_err)) {
        $sql = "INSERT INTO artworks (title, description, artist_name, price, image_url, uploaded_by_user_id) VALUES (?, ?, ?, ?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sssdss", $param_title, $param_description, $param_artist_name, $param_price, $param_image_url, $param_user_id);
            $param_title = $title;
            $param_description = $description;
            $param_artist_name = $artist_name;
            $param_price = $price;
            $param_image_url = $target_file; // Store the full path or just the image name
            $param_user_id = get_current_user_id();

            if ($stmt->execute()) {
                $upload_message = "<p class='message success-message'>Artwork uploaded successfully!</p>";
                // Clear form fields
                $title = $artist_name = $description = $price = '';
            } else {
                $upload_message = "<p class='message error-message-box'>Error: " . $stmt->error . "</p>";
            }
            $stmt->close();
        }
    } else {
        $upload_message = "<p class='message error-message-box'>Please fix the errors:</p>";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Art - The Art Cart 23</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="form-container">
        <h2>Upload Your Artwork</h2>
        <?php echo $upload_message; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Artwork Title</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
                <span class="error-message"><?php echo $title_err; ?></span>
            </div>
            <div class="form-group">
                <label for="artist_name">Artist Name</label>
                <input type="text" id="artist_name" name="artist_name" value="<?php echo htmlspecialchars($artist_name); ?>" required>
                <span class="error-message"><?php echo $artist_name_err; ?></span>
            </div>
            <div class="form-group">
                <label for="description">Description (Optional)</label>
                <textarea id="description" name="description"><?php echo htmlspecialchars($description); ?></textarea>
                <span class="error-message"><?php echo $description_err; ?></span>
            </div>
            <div class="form-group">
                <label for="price">Price ($)</label>
                <input type="number" id="price" name="price" step="0.01" min="0.01" value="<?php echo htmlspecialchars($price); ?>" required>
                <span class="error-message"><?php echo $price_err; ?></span>
            </div>
            <div class="form-group">
                <label for="artwork_image">Artwork Image</label>
                <input type="file" id="artwork_image" name="artwork_image" accept="image/*" required>
                <span class="error-message"><?php echo $image_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn-primary" value="Upload Artwork">
            </div>
        </form>
    </div>
</body>
</html>