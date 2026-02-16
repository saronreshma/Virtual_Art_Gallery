<?php
// navbar.php
// Assuming config.php (which starts session) is included before this
?>
<nav>
    <div class="logo">Beauty of Art Unfolded</div>
    <ul>
        <li><a href="index.php">Home</a></li>
        <li class="dropdown">
            <a href="#">Gallery ▾</a>
            <ul class="dropdown-menu">
                <li><a href="gallery.php">Main Gallery</a></li>
                </ul>
        </li>
        <li><a href="upload_art.php">Upload Art</a></li>
        <li><a href="wishlist.php">Wishlist</a></li>
        <li><a href="cart.php">Cart</a></li>

        <?php if (is_logged_in()): ?>
            <?php if (is_admin()): ?>
                <li class="dropdown">
                    <a href="#">Admin ▾</a>
                    <ul class="dropdown-menu">
                        <li><a href="admin/dashboard.php">Dashboard</a></li>
                        <li><a href="admin/manage_artworks.php">Manage Artworks</a></li>
                        <li><a href="admin/manage_users.php">Manage Users</a></li>
                        <li><a href="admin/manage_orders.php">Manage Orders</a></li>
                    </ul>
                </li>
            <?php endif; ?>
            <li><a href="my_orders.php">My Orders</a></li>
            <li><a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
        <?php else: ?>
            <li><a href="login.php">Login</a></li>
            <li><a href="register.php">Register</a></li>
        <?php endif; ?>
    </ul>
    <button class="toggle-btn" onclick="toggleDark()">🌙 Mode</button>
</nav>

<script>
    // Dark Mode toggle - This should be global, perhaps in a separate JS file or within each page's <script> block
    function toggleDark() {
      document.body.classList.toggle('dark');
    }
</script>