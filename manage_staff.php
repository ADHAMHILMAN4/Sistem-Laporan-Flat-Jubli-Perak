<?php
include('db.php');
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: no_permission.php");
    exit();
}

// Fetch the search term
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Set the pagination variables
$limit = 5; // Number of records per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Current page
$offset = ($page - 1) * $limit; // Offset for SQL query

// Base SQL query
$sql = "SELECT u.user_id, u.name, u.email, r.phone_number, 
               IFNULL(r.profile_picture, 'No Picture') AS profile_picture,
               IFNULL(ROUND(
                   (SUM(CASE WHEN c.status = 'completed' THEN 1 ELSE 0 END) / COUNT(c.complaint_id)) * 100, 2), 0
               ) AS completed_percentage
        FROM users u
        LEFT JOIN staff_details r ON u.user_id = r.staff_id
        LEFT JOIN complaints c ON u.user_id = c.maintenance_staff
        WHERE u.role = 'maintenance_staff'";

// Apply search filter if provided
if (!empty($search)) {
    $sql .= " AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%' OR r.phone_number LIKE '%$search%')";
}

$sql .= " GROUP BY u.user_id, u.name, u.email, r.phone_number, r.profile_picture";
$sql .= " LIMIT $limit OFFSET $offset"; // Add pagination limits

$result = $conn->query($sql);

// Fetch all maintenance staff details into an array
$staffDetails = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $staffDetails[] = $row;
    }
}

// Get total number of records for pagination
$countSql = "SELECT COUNT(*) AS total FROM users u 
             LEFT JOIN staff_details r ON u.user_id = r.staff_id
             WHERE u.role = 'maintenance_staff'";
if (!empty($search)) {
    $countSql .= " AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%' OR r.phone_number LIKE '%$search%')";
}
$countResult = $conn->query($countSql);
$totalRecords = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit); // Calculate total pages
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Admin Dashboard - Maintenance Staff</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="js/sidebar.js"></script>
    <style>
        /* Your existing CSS */
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #eef1f6;;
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
            <h2>Staff List</h2>
        </header>
        <div class="custom-divider"></div>

        <!-- Search Form -->
        <form method="GET" action="" style="margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Search Staff" value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 4px;">
            <button type="submit" style="padding: 8px 16px; background-color: #4a90e2; color: #fff; border: none; border-radius: 4px; cursor: pointer;">Search</button>
        </form>

        <div class="container">
            <?php if (empty($staffDetails)) { ?>
                <p>No maintenance staff found.</p>
            <?php } else { ?>
                <table id="staffTable">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Profile</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Completed Complaints (%)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $count = $offset + 1;
                        foreach ($staffDetails as $staff) {
                            echo "<tr>";
                            echo "<td>{$count}</td>";
                            echo "<td>";
                            if ($staff['profile_picture'] != 'No Picture') {
                                echo "<img src='{$staff['profile_picture']}' alt='Profile Picture' style='border-radius: 50%; width: 50px; height: 50px; border: 2px solid #ddd;'>";
                            } else {
                                echo "<img src='userprofile_image/profile-circle.svg' alt='Default Profile' style='border-radius: 50%; width: 50px; height: 50px; border: 2px solid #ddd;'>";
                            }
                            echo "</td>";
                            echo "<td>{$staff['name']}</td>";
                            echo "<td>{$staff['email']}</td>";
                            echo "<td>{$staff['phone_number']}</td>";
                            echo "<td>{$staff['completed_percentage']}%</td>";
                            echo "<td class='actions'>";
                            echo "<form method='POST' action='delete_staff.php' onsubmit='return confirmDelete();'>";
echo "<input type='hidden' name='user_id' value='{$staff['user_id']}'>";
echo "<button type='submit' class='delete-btn'><i class='fas fa-trash-alt'></i> Delete</button>";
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
            <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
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
        let lastClickedColumn = null; // Tracks the last clicked column index
        const sortDirections = {}; // Tracks the sorting direction for each column (true = ascending, false = descending)

        // Function to sort the table based on column index
        function sortTable(columnIndex) {
            const table = document.getElementById("staffTable");
            const rows = Array.from(table.rows).slice(1); // Get all rows except the header row
            let sortedRows;

            // Determine the sort direction for this column
            const isAscending = (lastClickedColumn === columnIndex) ? !sortDirections[columnIndex] : true;

            // Set the sort direction for the current column
            sortDirections[columnIndex] = isAscending;

            // Set the current column as the last clicked one
            lastClickedColumn = columnIndex;

            // Sorting logic based on column type (numeric or string)
            sortedRows = rows.sort((a, b) => {
                const cellA = a.cells[columnIndex].innerText.trim().toLowerCase();
                const cellB = b.cells[columnIndex].innerText.trim().toLowerCase();
                return isAscending
                    ? (cellA > cellB ? 1 : cellA < cellB ? -1 : 0)
                    : (cellB > cellA ? 1 : cellB < cellA ? -1 : 0);
            });

            // Reattach the sorted rows to the table
            sortedRows.forEach(row => table.appendChild(row));
        }

        document.addEventListener("DOMContentLoaded", function() {
    const deleteButtons = document.querySelectorAll('.delete-btn');

    deleteButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault(); // Prevent form submission to handle via AJAX

            const staffId = this.closest('form').querySelector('input[name="user_id"]').value;
            const confirmation = confirm("Are you sure you want to delete this maintenance staff?");

            if (confirmation) {
                fetch('delete_staff.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'user_id=' + staffId // Send the correct parameter for deletion
                })
                .then(response => response.text())
                .then(data => {
                    if (data.trim() === "success") {
                        alert("Staff successfully deleted.");
                        location.reload(); // Refresh the page
                    } else {
                        alert("Error: " + data);
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert("An error occurred while deleting the staff.");
                });
            }
        });
    });
});


        function confirmDelete() {
    return confirm("Are you sure you want to delete this maintenance staff?");
}

    </script>
</body>
</html>
