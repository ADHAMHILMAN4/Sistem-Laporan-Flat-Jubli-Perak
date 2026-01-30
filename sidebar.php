
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to get the current page
function getCurrentPage() {
    return basename($_SERVER['PHP_SELF']);
}

$current_page = getCurrentPage();
?>

<div class="sidebar" id="sidebar">
    <div class="top-section">
        <h2>Home</h2>
    </div>
    <div class="logo-section">
        <img src="logojubli.png" alt="fgps logo"/>
    </div>
    <nav class="nav-links" id="nav-links">
        <?php if ($_SESSION['role'] === 'resident'): ?>
        <a href="dashboard_resident.php" class="<?php echo $current_page == 'dashboard_resident.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            Dashboard
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'resident'): ?>
        <a href="newspage.php" class="<?php echo $current_page == 'newspage.php' ? 'active' : ''; ?>">
            <i class="fas fa-newspaper"></i>
            News
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'resident'): ?>
        <a href="editprofile.php" class="<?php echo $current_page == 'editprofile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i>
            Profile
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="dashboard_admin.php" class="<?php echo $current_page == 'dashboard_admin.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            Dashboard
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="features_admin.php" class="<?php echo $current_page == 'features_admin.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            Features
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="newspage_admin.php" class="<?php echo $current_page == 'newspage_admin.php' ? 'active' : ''; ?>">
            <i class="fas fa-newspaper"></i>
            News
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="editprofile_admin.php" class="<?php echo $current_page == 'editprofile_admin.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i>
            Profile
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'maintenance_staff'): ?>
        <a href="features_staff.php" class="<?php echo $current_page == 'dashboard_staff.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            Dashboard
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'maintenance_staff'): ?>
        <a href="view_tasks.php" class="<?php echo $current_page == 'view_tasks.php' ? 'active' : ''; ?>">
            <i class="fas fa-tasks"></i>
            Task
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'maintenance_staff'): ?>
        <a href="editprofile_staff.php" class="<?php echo $current_page == 'editprofile_staff.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i>
            Profile
        </a>
        <?php endif; ?>

        <?php if (isset($_SESSION['email'])): ?>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        <?php else: ?>
            <a href="login.php">
                <i class="fas fa-sign-in-alt"></i>
                Login
            </a>
        <?php endif; ?>
    </nav>
</div>

<!-- Overlay outside the sidebar -->
<div class="overlay" id="overlay"></div>


