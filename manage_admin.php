<?php
include('db.php');
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: no_permission.php");
    exit();
}

// Get search term from the query string or set default
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Get the current page or set default to 1
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 5; // Number of entries per page
$offset = ($page - 1) * $limit;

// Query to fetch admins with pagination and search
$sql = "SELECT u.user_id, u.name, u.email, a.phone_number, IFNULL(a.profile_picture, 'No Picture') AS profile_picture 
        FROM users u
        LEFT JOIN admin_details a ON u.user_id = a.admin_id
        WHERE u.role = 'admin' AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%')
        LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);
$admins = $result->fetch_all(MYSQLI_ASSOC);

// Query to count total records for pagination
$total_query = "SELECT COUNT(*) as total FROM users u
                LEFT JOIN admin_details a ON u.user_id = a.admin_id
                WHERE u.role = 'admin' AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%')";
$total_result = $conn->query($total_query);
$total = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Admin Dashboard - Admin Details</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script defer src="js/sidebar.js"></script>
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #eef1f6;
            margin: 0;
            padding: 0;
        }
        .main-content {
            padding: 40px;
            margin: auto;
            min-height: 800px;
        }
.container {
    max-width: 100%;
    overflow-x: auto; /* Enable horizontal scrolling for small screens */
    margin: 0 auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
    word-wrap: break-word; /* Break long text to prevent overflow */
}

@media (max-width: 350px) {
    th, td {
        font-size: 14px; /* Adjust font size for smaller screens */
    }
    table {
        display: block; /* Makes the table behave like a block element */
    }
    thead {
        display: none; /* Hide table headers for small screens */
    }
    tbody tr {
        display: flex;
        flex-direction: column;
        margin-bottom: 10px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }
    tbody td {
        display: flex;
        justify-content: space-between;
        padding: 8px;
        border: none;
    }
    tbody td:before {
        content: attr(data-label); /* Add labels for accessibility */
        font-weight: bold;
        margin-right: 10px;
    }
}

        th {
            background-color: #f9fafb;
            font-weight: 500;
            text-transform: uppercase;
            color: #333;

        }
        td img {
            border-radius: 50%;
            width: 50px;
            height: 50px;
            border: 2px solid #ddd;
        }
        tr:hover {
            background-color: #f1f3f5;
        }
        .actions button {
            background-color: #e94e77;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
        }
        .actions button i {
            margin-right: 5px;
        }
        .actions button:hover {
            background-color: #d63a65;
        }
        .floating-button {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #4a90e2;
            color: #ffffff;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .custom-divider {
            border-top: 1px solid #ccc;
            margin: 30px 0;
        }
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .custom-divider {
            border-top: 1px solid #ccc;
            margin: 30px 0;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }
        .pagination a {
            margin: 0 5px;
            padding: 8px 12px;
            background-color: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .pagination a.active {
            background-color: #2c5f9e;
        }
        .pagination a:hover {
            background-color: #3c77ba;
        }
    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="main-content">
        <header>
            <h2>Admin List</h2>
        </header>
        <div class="custom-divider"></div>

        <!-- Search Form -->
        <form method="GET" action="" style="margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Search Admin" value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 4px;">
            <button type="submit" style="padding: 8px 16px; background-color: #4a90e2; color: #fff; border: none; border-radius: 4px; cursor: pointer;">Search</button>
        </form>

<?php if (isset($_SESSION['error'])): ?>
    <p style="color: red; font-weight: bold;"><?php echo $_SESSION['error']; ?></p>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>


        <div class="container">
            <?php if (empty($admins)) { ?>
                <p>No admin records found.</p>
            <?php } else { ?>
                <table id="adminTable">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Profile</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
<tbody>
    <?php
    $count = 1;
    foreach ($admins as $admin) {
        echo "<tr>";
        echo "<td data-label='No.'>{$count}</td>";
        echo "<td data-label='Profile'>";
        if ($admin['profile_picture'] != 'No Picture') {
            echo "<img src='{$admin['profile_picture']}' alt='Profile Picture'>";
        } else {
            echo "<img src='userprofile_image/profile-circle.svg' alt='Default Profile'>";
        }
        echo "</td>";
        echo "<td data-label='Name'>{$admin['name']}</td>";
        echo "<td data-label='Email'>{$admin['email']}</td>";
        echo "<td data-label='Phone Number'>{$admin['phone_number']}</td>";
        echo "<td data-label='Actions' class='actions'>";
        echo "<form method='POST' action='delete_admin.php' onsubmit='return confirmDelete();'>";
        echo "<input type='hidden' name='user_id' value='{$admin['user_id']}'>";
        echo "<button type='submit' class='delete'><i class='fas fa-trash-alt'></i> Delete </button>";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
        $count++;
    }
    ?>
</tbody>

                </table>
            <?php } ?>
        </div>

        <!-- Pagination -->
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php } ?>
        </div>
        <button class="floating-button" onclick="window.location.href='adduser.php'">
            <i class="fas fa-plus"></i>
        </button>
    </div>
    <?php include('footer_admin.php'); ?>

    <script>
        function confirmDelete() {
            return confirm("Are you sure you want to delete this admin?");
        }
    </script>
</body>
</html>
