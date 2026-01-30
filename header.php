<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<header class="header">
    <div class="menu-icon" id="menu-icon" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i> <!-- Menu icon to toggle sidebar -->
    </div>

     <!-- Navbar content for session login/logout -->
    <div class="header-right">
        <?php if (isset($_SESSION['email'])): ?>
            <!-- User dropdown with username -->
            <div class="navbar-dropdown">
                <span class="username">
                    Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>
                </span>
                <div class="dropdown-menu">
                    <a href="logout.php" class="logout-link">Logout</a>
                </div>
            </div>
        <?php else: ?>
            <a href="login.php" class="login-link">Login</a>
        <?php endif; ?>
    </div>
</header>