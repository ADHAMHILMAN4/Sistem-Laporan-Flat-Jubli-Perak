<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit();
}

$staff_id = $_SESSION['user_id']; // Logged-in maintenance staff ID

// Fetch unique years from the complaints table for the filter
$sql_years = "SELECT DISTINCT YEAR(created_at) as year FROM complaints ORDER BY year DESC";
$result_years = $conn->query($sql_years);
$years = [];
while ($row = $result_years->fetch_assoc()) {
    $years[] = $row['year'];
}

// Get selected month and year from query parameters
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : intval(date('m')); 
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));

// Pagination settings
$items_per_page = 3;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// Search functionality
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'in_progress'; // Default to 'in_progress'
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Complaint Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css"> 
    <link rel="stylesheet" href="css/sidebar.css"> 
    <script defer src="js/sidebar.js"></script>

    <style>
        body {
           font-family: 'Arial', sans-serif;
           margin: 0;
           padding: 0;
           background-color: #eef1f6;
        }

.main-content {
    padding: 40px;
    margin: auto;
    min-height: 800px;
}

.tabs {
    display: flex;
    justify-content: space-around;
    margin-bottom: 20px;
    border-bottom: 2px solid #ccc;
}

.tabs a {
    padding: 10px 20px;
    text-decoration: none;
    color: #333;
    font-weight: 500;
    border-bottom: 2px solid transparent;
    cursor: pointer;
}

.tabs a.active {
    border-bottom: 2px solid #0a0a5b;
    color: #0a0a5b;
}


.directory-list {
    margin-top: 20px;
}

.directory-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border: 1px solid #ddd;
    margin-bottom: 10px;
    border-radius: 5px;
}

.directory-item p {
    margin: 0;
}

.directory-item a {
    color: #192653;
    font-size: 1.2rem;
    text-decoration: none;
}


.content-wrapper {
    display: flex;
    justify-content: space-between;
    margin-top: 20px;
}

 .tabs {
            display: flex;
            border-bottom: 1px solid #ccc;
            margin-bottom: 20px;
        }
        .tabs a {
            padding: 10px 20px;
            text-decoration: none;
            color: black;
            border-bottom: 2px solid transparent;
        }
        .tabs a.active {
            border-bottom: 2px solid #0a0a5b;
            color: #0a0a5b;
        }
        .complaint-card {
            background-color: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 6px;
            border: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
        }
        .complaint-card .details {
            max-width: 80%;
        }
        .complaint-card .details p {
            margin: 5px 0;
        }
        .complaint-card .details .status {
            color: green;
        }
        .complaint-card .details .status.finished {
            color: green;
        }
        .complaint-card .details .status.in-progress {
            color: orange;
        }
        .complaint-card button {
            background-color: #e0e7ff;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            color: #0a0a5b;
            cursor: pointer;
            position: absolute;
            bottom: 20px;
            right: 20px;
        }
        .complaint-card button:hover {
            background-color: #c7d2fe;
        }


.header-content {
    display: flex;
    align-items: center;
    gap: 10px; /* Adjust spacing between image and text */
}

        .block-section {
            padding: 30px;
            background-color: #fff;
            border-radius: 4px;
            margin-top: 10px;
            margin-bottom: 30px;
            border: 1px solid #e0e0e0;
            overflow-x: auto;
        }

.filter-section form {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    align-items: center; 
}

.filter-section label {
     font-weight: bold;
}

.filter-section select {
    padding: 5px 10px;
}

.filter-section select:focus {
    border-color: #007bff;
    outline: none;
}

.filter-section button {
    padding: 5px 10px;
}

.filter-section button:hover {
    background-color: #0056b3;
}



        .search-section form {
           margin-bottom: 20px;
           display: flex;
           gap: 10px;
           align-items: center; 
        }

        .search-section input {
            padding: 8px;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            width: 300px;
        }

        .search-section button {
            padding: 8px 16px;
            background-color:  #4a90e2;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            cursor: pointer;
        }
      
   .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            margin-bottom: 250px;
        }

        .pagination a {
            margin: 0 5px;
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            text-decoration: none;
            color: #007bff;
        }

        .pagination a.active {
            background-color: #007bff;
            color: white;
            pointer-events: none;
        } 

.custom-divider {
    border-top: 1px solid #ccc;
    margin: 30px 0;
}    
    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="main-content">
        <header>
            <h2>Tasks</h2>
            <div class="custom-divider"></div>
        </header>

     
         <div class="block-section">

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" action="">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
                    <label for="month">Month:</label>
                    <select id="month" name="month">
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $i == $selected_month ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    
                    <label for="year">Year:</label>
                    <select id="year" name="year">
                        <?php foreach ($years as $year): ?>
                            <option value="<?php echo $year; ?>" <?php echo $year == $selected_year ? 'selected' : ''; ?>>
                                <?php echo $year; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit">Filter</button>
                </form>
            </div>

                        <!-- Search Section -->
            <div class="search-section">
                <form method="GET" action="">
                    <input type="hidden" name="month" value="<?php echo htmlspecialchars($selected_month); ?>">
                    <input type="hidden" name="year" value="<?php echo htmlspecialchars($selected_year); ?>">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
                    <input type="text" name="search" placeholder="Search complaints..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit">Search</button>
                </form>
            </div>



        <!-- Tabs Section -->
        <div class="tabs">
            <a href="?status=in_progress&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&search=<?php echo urlencode($search_query); ?>" class="<?php echo $status === 'in_progress' ? 'active' : ''; ?>">In Progress</a>
            <a href="?status=awaiting_approval&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&search=<?php echo urlencode($search_query); ?>" class="<?php echo $status === 'awaiting_approval' ? 'active' : ''; ?>">Awaiting Approval</a>
            <a href="?status=completed&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&search=<?php echo urlencode($search_query); ?>" class="<?php echo $status === 'completed' ? 'active' : ''; ?>">Completed</a>
        </div>

        <!-- Complaints Section -->
        <?php
        $sql = "SELECT SQL_CALC_FOUND_ROWS c.*, r.unit 
                FROM complaints c 
                JOIN resident_details r ON c.user_id = r.user_id
                WHERE c.status = ? AND c.maintenance_staff = ? 
                  AND MONTH(c.created_at) = ? AND YEAR(c.created_at) = ?
                  AND (c.title LIKE ? OR r.unit LIKE ?)
                LIMIT ?, ?";
        $search_param = "%$search_query%";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siissiii", $status, $staff_id, $selected_month, $selected_year, $search_param, $search_param, $offset, $items_per_page);
        $stmt->execute();
        $result = $stmt->get_result();

        $total_result = $conn->query("SELECT FOUND_ROWS() as total");
        $total_complaints = $total_result->fetch_assoc()['total'];
        $total_pages = ceil($total_complaints / $items_per_page);

        if ($result->num_rows > 0) {
            while ($complaint = $result->fetch_assoc()) {
                $view_page = $status === 'in_progress' ? "task_details.php" : 
                             ($status === 'awaiting_approval' ? "awaiting_approval_details.php" : "completed_details.php");
                $status_color = $status === 'in_progress' ? 'blue' : ($status === 'awaiting_approval' ? 'purple' : 'green');
                echo "<div class='complaint-card'>
                        <div class='details'>
                            <h3>" . htmlspecialchars($complaint['title']) . "</h3>
                            <p>Type: " . htmlspecialchars($complaint['complaint_type']) . "</p>
                            <p>Date: " . htmlspecialchars(date('d F Y', strtotime($complaint['created_at']))) . "</p>
                            <p>Complained by unit " . htmlspecialchars($complaint['unit']) . "</p>
                            <p class='status' style='color: $status_color;'>STATUS: " . strtoupper(str_replace('_', ' ', $status)) . "</p>
                        </div>
                        <a href='$view_page?complaint_id=" . htmlspecialchars($complaint['complaint_id']) . "'>
                            <button>View</button>
                        </a>
                      </div>";
            }
        } else {
            $formatted_status = str_replace('_', ' ', $status);
            echo "<p>No $formatted_status complaints found for the selected filters.</p>";
        }
        ?>

        <!-- Pagination -->
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?status=<?php echo urlencode($status); ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page - 1; ?>">&laquo; Previous</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?status=<?php echo urlencode($status); ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?status=<?php echo urlencode($status); ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page + 1; ?>">Next &raquo;</a>
            <?php endif; ?>
        </div>
    </div>
</div>

    <?php include 'footer_staff.php'; ?>
</body>
</html>