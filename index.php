<?php
require_once 'config.php';
require_once 'functions.php';

// Fetch artworks for the gallery section on the homepage
$artworks = [];
$sql = "SELECT id, title, image_url FROM artworks ORDER BY created_at DESC LIMIT 9";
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
  <title>The Art Cart 23</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <?php include 'navbar.php'; ?>

  <div class="header">
    <img src="painting.webp" alt="Art Logo" />
    <h1>The Art</h1>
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
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No artworks found in the gallery.</p>
    <?php endif; ?>
  </div>

  <div class="modal" id="modal" onclick="closeModal(event)">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal(event)">&times;</span>
      <img id="modalImg" src="" alt="Artwork"/>
    </div>
  </div>

  <section class="top-artists">
    <h2>Top Artists</h2>
    <div class="artist-list">
      <div class="artist-card">
        <img src="https://tse3.mm.bing.net/th/id/OIP.2E07lekVgRORKdG-GtvMqwHaIQ?rs=1&pid=ImgDetMain&o=7&rm=3" alt="Artist 1" />
        <h4>Arjun</h4>
        <p>Contemporary Painter</p>
      </div>
      <div class="artist-card">
        <img src="https://cdn.sanity.io/images/cxgd3urn/production/d50f1aa32a6ee04a9ab606eb8e2a618c83ecb894-3648x5472.jpg?rect=203,1894,3243,2432&w=640&h=480&fit=crop&auto=format" alt="Artist 2" />
        <h4>Emily Carter</h4>
        <p>Digital Illustrator</p>
      </div>
      <div class="artist-card">
        <img src="https://tse4.mm.bing.net/th/id/OIP.JN4PpjTCByP0wsfB6jOF9QHaHA?rs=1&pid=ImgDetMain&o=7&rm=3" alt="Artist 4" />
        <h4>Ravi Singh</h4>
        <p>Sculptor</p>
      </div>
    </div>
  </section>

  <section class="events">
    <h2>Upcoming Events</h2>
    <ul>
      <li><strong>Art Workshop - July 30, 2025</strong><br />Join us for a hands-on painting workshop with local artists.</li>
      <li><strong>Summer Exhibition - August 15, 2025</strong><br />Featuring contemporary works by emerging artists.</li>
    </ul>
  </section>

  <section class="blog-highlights">
    <h2>Latest from Our Blog</h2>
    <article>
      <h3><a href="#">The Rise of Digital Art</a></h3>
      <p>Discover how technology is transforming the art world and inspiring new creativity.</p>
    </article>
    <article>
      <h3><a href="#">Interview with Emily Carter</a></h3>
      <p>Insights from one of our top artists on her creative process and inspirations.</p>
    </article>
  </section>

  <section class="cta">
    <h2>Become a Member</h2>
    <p>Support the arts and enjoy exclusive perks like early access to exhibitions.</p>
    <a href="register.php" class="btn">Join Now</a>
  </section>

  <section class="instagram-feed">
    <h2>Follow Us on Instagram</h2>
    <div class="insta-posts">
      <img src="https://i.pinimg.com/736x/f4/06/23/f40623ab05854ddf7cbff4d1ba2fbcf5.jpg" alt="Instagram Post 1" />
      <img src="https://tse2.mm.bing.net/th/id/OIP.dAgDdxjEgIsE3xv5YByBYAHaGJ?w=800&h=664&rs=1&pid=ImgDetMain&o=7&rm=3" alt="Instagram Post 2" />
      <img src="https://img.freepik.com/premium-psd/art-gallery-exhibition-instagram-posts-collection_23-2149721720.jpg?w=2000" alt="Instagram Post 3" />
    </div>
  </section>

  <section class="artist-spotlight">
    <h2>Artist Spotlight: Sophia Chen</h2>
    <div class="spotlight-content">
      <img src="https://tse1.mm.bing.net/th/id/OIP.aNfa0vmeGnSrj4-rQSFDPwHaHa?rs=1&pid=ImgDetMain&o=7&rm=3" alt="Sophia Chen" />
      <div>
        <p>Sophia Chen is a digital illustrator known for her vibrant and emotive works that blend traditional art techniques with modern technology. Her creations capture the beauty of human emotions and the complexity of nature.</p>
        <a href="#" class="btn">View More</a> </div>
    </div>
  </section>

  <script>
    // Wishlist toggle (updated to send AJAX request)
    function toggleWishlist(event, el, artworkId) {
        event.stopPropagation(); // Prevent triggering card click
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

    // Modal open
    function openModal(imgSrc) {
      const modal = document.getElementById('modal');
      const modalImg = document.getElementById('modalImg');
      modal.style.display = 'flex';
      modalImg.src = imgSrc;
    }

    // Modal close
    function closeModal(event) {
      if(event.target.classList.contains('modal') || event.target.classList.contains('close-btn')) {
        document.getElementById('modal').style.display = 'none';
      }
    }

    // Search functionality (client-side for visible cards)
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