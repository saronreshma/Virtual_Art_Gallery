<?php
require_once 'config.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = get_current_user_id();
$wishlist_items = [];
$message = '';

// Handle removal from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_from_wishlist'])) {
    $artwork_id = (int)$_POST['artwork_id'];

    $sql = "DELETE FROM wishlist WHERE user_id = ? AND artwork_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $user_id, $artwork_id);
        if ($stmt->execute()) {
            $message = "<p class='message success-message'>Artwork removed from wishlist.</p>";
        } else {
            $message = "<p class='message error-message-box'>Error removing artwork.</p>";
        }
        $stmt->close();
    }
}

// Fetch wishlist items
$sql = "SELECT w.id AS wishlist_id, a.id AS artwork_id, a.title, a.image_url, a.price, a.artist_name
        FROM wishlist w
        JOIN artworks a ON w.artwork_id = a.id
        WHERE w.user_id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $wishlist_items[] = $row;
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
    <title>Your Wishlist - The Art Cart 23</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="form-container">
        <h2>Your Wishlist</h2>
        <?php echo $message; ?>

        <?php if (!empty($wishlist_items)): ?>
            <ul class="wishlist-items">
                <?php foreach ($wishlist_items as $item): ?>
                    <li class="wishlist-item">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                        <div class="item-details">
                            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p>By: <?php echo htmlspecialchars($item['artist_name']); ?></p>
                            <p>Price: $<?php echo number_format($item['price'], 2); ?></p>
                        </div>
                        <div class="item-actions">
                            <form action="add_to_cart.php" method="post" style="margin-right: 10px;">
                                <input type="hidden" name="artwork_id" value="<?php echo $item['artwork_id']; ?>">
                                <input type="hidden" name="quantity" value="1"> <button type="submit" class="btn add-to-cart-btn">Add to Cart</button>
                            </form>
                            <form action="wishlist.php" method="post">
                                <input type="hidden" name="artwork_id" value="<?php echo $item['artwork_id']; ?>">
                                <button type="submit" name="remove_from_wishlist" class="btn remove-btn">Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="empty-message">Your wishlist is empty. <a href="gallery.php">Browse artworks to add some!</a></p>
        <?php endif; ?>
    </div>
</body>
</html>