<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Footer</title>
    <style>
        * {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }

        .footer {
            background-color: #0a0b44;
            padding: 40px 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            color: #fff;
        }

        .footer .column {
            flex: 1;
            min-width: 250px;
            margin: 15px;
            padding: 20px;
        }

        .footer .column h3 {
            font-size: 20px;
            margin-bottom: 15px;
        }

        .footer .column ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer .column ul li {
            margin-bottom: 10px;
        }

        .footer .column ul li a {
            color: #bdc3c7;
            text-decoration: none;
            font-size: 16px;
            opacity: 0.9;
            transition: color 0.3s ease;
        }

        .footer .column ul li a:hover {
            color: #0a0b45;
        }

        .footer .complaintt {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .footer .complaintt button {
            margin-top: 14px;
            padding: 12px;
            border: none;
            border-radius: 5px;
            background-color: #27ae60;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
        }

        .footer .complaintt button:hover {
            background-color: #2ecc71;
        }

        .footer .logo {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .footer .logo img {
            width: 40px;
            margin-right: 10px;
        }

        .footer .logo h2 {
            margin: 0;
            font-size: 24px;
        }

        .footerBottom {
            background-color: white;
            padding: 20px;
            text-align: center;
        }
        .footerBottom p {
            color: black;
        }
    </style>
</head>
<body>
    <footer>
        <div class="footer">
            <!-- Subscription Column -->
            <div class="column">
                <div class="logo">
                    <img alt="jubli logo" height="40" src="logojubli2.svg" width="40"/>
                </div>
                <h3>Do Have a Complaint?</h3>
                <p>Let us know if you have any complaints or suggestions!</p>
                <div class="complaintt">
                    <button onclick="window.location.href='add_complaint.php'">File a Complaint</button>
                </div>
            </div>

            <!-- Layouts Column -->
            <div class="column">
                <h3>LAYOUTS</h3>
                <nav class="nav-links" id="nav-links">
                    <?php if ($_SESSION['role'] === 'resident'): ?>
                        <ul>
                            <li><a href="dashboard_resident.php" class="<?= $current_page == 'dashboard_resident.php' ? 'active' : ''; ?>">Dashboard Page</a></li>
                            <li><a href="newspage.php" class="<?= $current_page == 'newspage.php' ? 'active' : ''; ?>">News Page</a></li>
                            <li><a href="editprofile.php" class="<?= $current_page == 'editprofile.php' ? 'active' : ''; ?>">Profile Page</a></li>
                        </ul>
                    <?php elseif ($_SESSION['role'] === 'admin'): ?>
                        <ul>
                            <li><a href="dashboard_admin.php" class="<?= $current_page == 'dashboard_admin.php' ? 'active' : ''; ?>">Dashboard Page</a></li>
                            <li><a href="features_admin.php" class="<?= $current_page == 'features_admin.php' ? 'active' : ''; ?>">Features Page</a></li>
                            <li><a href="newspage_admin.php" class="<?= $current_page == 'newspage_admin.php' ? 'active' : ''; ?>">News Page</a></li>
                            <li><a href="editprofile_admin.php" class="<?= $current_page == 'editprofile_admin.php' ? 'active' : ''; ?>">Profile Page</a></li>
                        </ul>
                    <?php elseif ($_SESSION['role'] === 'maintenance_staff'): ?>
                        <ul>
                            <li><a href="dashboard_staff.php" class="<?= $current_page == 'dashboard_staff.php' ? 'active' : ''; ?>">Dashboard Page</a></li>
                            <li><a href="view_tasks.php" class="<?= $current_page == 'view_tasks.php' ? 'active' : ''; ?>">Tasks Page</a></li>
                            <li><a href="editprofile_staff.php" class="<?= $current_page == 'editprofile_staff.php' ? 'active' : ''; ?>">Profile Page</a></li>
                        </ul>
                    <?php endif; ?>
                </nav>
            </div>
        </div>

        <!-- Footer Bottom -->
         <div class="footerBottom">
            <p>Copyright © 2024, eKumpulan.</p>
        </div>

    </footer>
</body>
</html>
