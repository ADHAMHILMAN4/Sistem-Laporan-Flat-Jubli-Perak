<?php
session_start();
include 'db.php'; 

if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}

// Fetch unique years from the complaints table for the filter
$sql_years = "SELECT DISTINCT YEAR(created_at) as year FROM complaints ORDER BY year DESC";
$result_years = $conn->query($sql_years);
$years = [];
while ($row = $result_years->fetch_assoc()) {
    $years[] = $row['year'];
}

// Get selected month and year from query parameters
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m'); 
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Complaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css"> 
    <link rel="stylesheet" href="css/sidebar.css"> 
    <script defer src="js/view_complaint_admin.js"></script>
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
            border-radius: 8px;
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


h2 {
    font-size: 1.8rem;
    font-weight: bold;
    margin-top: 10px; /* Adds space between the back button and the title */
    color: #333;
}   

        .filter-form {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .filter-form label {
            font-weight: bold;
        }
        .filter-form select, .filter-form button {
            padding: 5px 10px;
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

/* Filter Section Styling */
.filter-section {
    width: 100%;
    max-width: 600px;
    margin: 10px auto;
    padding: 20px;
    background-color: #f4f4f9;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.filter-section form {
    display: flex;
    justify-content: space-between; /* Align elements side by side */
    gap: 15px;
    align-items: center; /* Vertically align the items */
}

.filter-section label {
    font-size: 1rem;
    font-weight: bold;
    color: #333;
}

.filter-section select {
    padding: 10px;
    font-size: 1rem;
    border: 1px solid #ccc;
    border-radius: 4px;
    background-color: #fff;
    color: #333;
    transition: border-color 0.3s ease;
}

.filter-section select:focus {
    border-color: #007bff;
    outline: none;
}

.filter-section button {
    padding: 12px 20px;
    background-color: #007bff;
    color: #fff;
    border: none;
    border-radius: 4px;
    font-size: 1rem;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.filter-section button:hover {
    background-color: #0056b3;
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
            <h2>Complaint</h2>
        </header>
        <div class = "custom-divider"> </div>  
        
        <!-- Filter Section -->
        <div class="block-section">
            <form method="GET" class="filter-form">
                <label for="month">Month:</label>
                <select id="month" name="month">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>" <?php echo $i == $selected_month ? 'selected' : ''; ?>>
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
        
        
        <!-- Tabs -->
        <div class="tabs">
            <a class="active" href="#" id="pendingTab">Pending</a>
            <a href="#" id="in_progressTab">In Progress</a>
            <a href="#" id="awaiting_approvalTab">Awaiting Approval</a>
            <a href="#" id="rejectedTab">Rejected</a>
            <a href="#" id="completedTab">Completed</a>
        </div>

        <!-- Complaint Sections -->
        <?php
        $statuses = ['pending', 'in_progress', 'awaiting_approval', 'rejected', 'completed'];
        foreach ($statuses as $status) {
            echo "<div id='{$status}-section'" . ($status !== 'pending' ? " style='display: none;'" : '') . ">";
            
            // Fetch complaints based on filter and status
            $sql = "SELECT c.*, r.unit FROM complaints c 
                    JOIN resident_details r ON c.user_id = r.user_id
                    WHERE c.status = '$status' AND MONTH(c.created_at) = '$selected_month' AND YEAR(c.created_at) = '$selected_year'";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while ($complaint = $result->fetch_assoc()) {
                $status_label = strtoupper(str_replace('_', ' ', $status)); // Format status in uppercase without underscores
                $status_color = $status === 'pending' ? 'orange' :
                    ($status === 'in_progress' ? 'blue' :
                    ($status === 'awaiting_approval' ? 'purple' :
                    ($status === 'rejected' ? 'red' : 'green')));



                    echo "<div class='complaint-card'>
                            <div class='details'>
                                <h3>" . htmlspecialchars($complaint['title']) . "</h3>
                                <p>Type: " . htmlspecialchars($complaint['complaint_type']) . "</p>
                                <p>Date: " . htmlspecialchars(date('d F Y', strtotime($complaint['created_at']))) . "</p>
                                <p>Complained by unit " . htmlspecialchars($complaint['unit']) . "</p>
                                <p class='status' style='color: $status_color;'>STATUS: $status_label</p>
                            </div>
                            <a href='view_{$status}_details.php?complaint_id=" . htmlspecialchars($complaint['complaint_id']) . "'>
                                <button>View</button>
                            </a>
                          </div>";
                }
            } else {
                echo "<p>No $status complaints available for the selected month and year.</p>";
            }

            echo "</div>";
        }
        ?>
    </div>
</div>

<?php include('footer_admin.php'); ?>
    <script>
        // Toggle between complaint sections
        const sections = ["pending", "in_progress", "awaiting_approval", "rejected", "completed"];
        sections.forEach((section) => {
            document.getElementById(`${section}Tab`).addEventListener("click", function () {
                toggleSections(section);
            });
        });

        function toggleSections(activeSection) {
            sections.forEach((section) => {
                document.getElementById(`${section}-section`).style.display = 
                    section === activeSection ? "block" : "none";
                document.getElementById(`${section}Tab`).classList.toggle("active", section === activeSection);
            });
        }

        function goBack() {
            window.history.back();
        }


    </script>
</body>
</html>
