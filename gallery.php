<?php
require_once 'config.php';
require_once 'functions.php';

$artworks = [];
$sql = "SELECT id, title, image_url, price, artist_name FROM artworks ORDER BY created_at DESC";
if ($result = $conn->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $artworks[] = $row;
    }
    $result->free();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Art Gallery - The Art Cart 23</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <?php include 'navbar.php'; ?>

  <div class="header">
    <h1>Our Full Gallery</h1>
  </div>

  <div class="search-bar">
    <input type="text" id="searchInput" placeholder="Search artworks..." />
  </div>

  <div class="gallery" id="gallery">
    <?php if (!empty($artworks)): ?>
        <?php foreach ($artworks as $artwork): ?>
            <div class="card" data-title="<?php echo htmlspecialchars($artwork['title']); ?>" onclick="openModal('<?php echo htmlspecialchars($artwork['image_url']); ?>')">
              <span class="wishlist" onclick="toggleWishlist(event, this, <?php echo $artwork['id']; ?>)">❤️</span>
              <img src="<?php echo htmlspecialchars($artwork['image_url']); ?>" alt="<?php echo htmlspecialchars($artwork['title']); ?>" />
              <h3 class="art-title"><?php echo htmlspecialchars($artwork['title']); ?></h3>
              <p>By: <?php echo htmlspecialchars($artwork['artist_name']); ?></p>
              <p>Price: $<?php echo number_format($artwork['price'], 2); ?></p>
              <?php if (is_logged_in()): ?>
                <form action="add_to_cart.php" method="post" style="margin-top: 10px;">
                    <input type="hidden" name="artwork_id" value="<?php echo $artwork['id']; ?>">
                    <input type="number" name="quantity" value="1" min="1" style="width: 50px; text-align: center; margin-right: 5px;">
                    <button type="submit" class="btn add-to-cart-btn">Add to Cart</button>
                </form>
              <?php else: ?>
                <p style="font-size: 0.9em; margin-top: 10px;">Login to add to cart.</p>
              <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="empty-message">No artworks available yet.</p>
    <?php endif; ?>
  </div>

  <div class="modal" id="modal" onclick="closeModal(event)">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal(event)">&times;</span>
      <img id="modalImg" src="" alt="Artwork"/>
    </div>
  </div>

  <script>
    function toggleWishlist(event, el, artworkId) {
        event.stopPropagation();
        const isLiked = el.classList.contains('liked');
        const action = isLiked ? 'remove' : 'add';

        if (!<?php echo is_logged_in() ? 'true' : 'false'; ?>) {
            alert('Please login to add to wishlist!');
            window.location.href = 'login.php';
            return;
        }

        fetch('add_to_wishlist.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `artwork_id=${artworkId}&action=${action}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                el.classList.toggle('liked');
                alert(data.message);
            } else {
                alert(data.message || 'Failed to update wishlist.');
            }
        })
        .catch(error => console.error('Error:', error));
    }

    function openModal(imgSrc) {
      const modal = document.getElementById('modal');
      const modalImg = document.getElementById('modalImg');
      modal.style.display = 'flex';
      modalImg.src = imgSrc;
    }

    function closeModal(event) {
      if(event.target.classList.contains('modal') || event.target.classList.contains('close-btn')) {
        document.getElementById('modal').style.display = 'none';
      }
    }

    const searchInput = document.getElementById('searchInput');
    const gallery = document.getElementById('gallery');
    searchInput.addEventListener('input', function() {
      const filter = this.value.toLowerCase();
      const cards = gallery.querySelectorAll('.card');
      cards.forEach(card => {
        const title = card.dataset.title.toLowerCase();
        card.style.display = title.includes(filter) ? '' : 'none';
      });
    });
  </script>

</body>
</html>