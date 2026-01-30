<?php
// Include database connection and custom functions
include('db.php');
include('functions.php');

// Start the session
session_start();

// Check if the user is not logged in, redirect to no_permission.php
if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit(); 
}

// Initialize message variable
$message = '';

// Handle form submission for adding a new user
if ($_SERVER["REQUEST_METHOD"] == "POST") { 
    $email = $_POST['email'];
    $role = $_POST['role'];
    $_SESSION['user_block'] = $user['block'];

    // Generate a 6-digit access code
    $access_code = rand(100000, 999999);

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
    } else {
        // Insert new user into the database
        if (insertNewUser($conn, $email, $role, $access_code)) {
            // Send the access code to the user's email
            if (sendAccessCodeEmail($email, $access_code)) {
                $message = "Access code sent to $email successfully!";
            } else {
                $message = "Failed to send access code.";
            }
        } else {
            $message = "Error: Unable to register user.";
        }
    }
}

    
// Check if the user is logged in and their role is maintenance_staff
if ($_SESSION['role'] === 'maintenance_staff') {
    // Get the logged-in maintenance staff's ID
    $staff_id = $_SESSION['user_id']; // Assuming the staff's ID is stored in the session

    // Initialize variables for status filtering
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build the base query
$sql_complaints = "SELECT c.*, r.unit 
                   FROM complaints c 
                   JOIN resident_details r ON c.user_id = r.user_id
                   WHERE c.maintenance_staff = ?";

// If a specific status is selected, append the filter condition
if ($status !== 'all') {
    $sql_complaints .= " AND c.status = ?";
}

// Use prepared statements
$stmt = $conn->prepare($sql_complaints);

// Bind parameters based on whether a status is selected
if ($status === 'all') {
    $stmt->bind_param("i", $staff_id);
} else {
    $stmt->bind_param("is", $staff_id, $status);
}

$stmt->execute();
$result_complaints = $stmt->get_result();

}




// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Staff</title>

    <!-- External CSS and Fonts -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/dashboard.css">

    <!-- JavaScript -->
    <script defer src="js/sidebar.js"></script>
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .hero {
            background-image: url('imgdashboard.jpg');
            background-size: cover;
            background-position: center;
            height: 400px;
            display: flex;
            justify-content: flex-start; /* Align to the left */
            align-items: center;
            padding-left: 50px; /* Padding from the left */
            color: white;
        }

        .hero-text {
        text-align: left; /* Align text to the left */
        }

        .hero img {
             width: 100%; 
             height: 100%; 
             object-fit: cover; 
             object-position: center;  
        }
        .hero h2 {
             font-size: 55px; /* Make the "Welcome" text larger */
             font-weight: bold; 
        }

        .discover-button {
           background-color: #007bff;
           color: white;
           border: none;
           padding: 10px 20px;
           font-size: 18px; /* Make button text larger */
           cursor: pointer;
           margin-top: 20px;
           border-radius: 5px;
        }

       .hero button {
        background-color: #007bff;
        color: white;
        border: none;
        padding: 10px 20px;
        font-size: 16px;
        cursor: pointer;
        margin-top: 20px;
        }

        .section {
            padding: 50px 0;
            text-align: center;
            background-color: #f4f4f4;
        }

        .info-sections {
            margin-top: 50px;
            background-color: #fff;
            padding: 40px 0;
            text-align: center;

        }

        .info-sections p {
            font-size: 16px;
            color: #777;

        }

        .info-sections h2 {
            font-size: 36px;
            font-weight: bold;
            color: #007bff;

        }

        .card-section {
            padding: 40px 0;
            text-align: center;
            background-color: #f4f4f4;
        }
        .card-section h2 {
            font-size: 32px;
            font-weight: 700;

        }
        .card-section p {
            font-size: 16px;
            color: #777;
        }
        .card-types {
            display: flex;
            justify-content: center;
            gap: 20px;
            background-color: #f4f4f4;
        }
        .card-type {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 5px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 150px;
        }
        .card-type i {
            font-size: 30px;
            margin-bottom: 10px;
        }
        .card-type h3 {
            font-size: 18px;
            font-weight: bold; 
            margin-bottom: 5px;

        }
        .card-type p {
            font-size: 14px;
            color: #777;
        }

        .card-type:hover {
            background-color: #0a0a45;
            color: white;
        }



.pagination-controls {
    margin-top: 20px;
    text-align: center;
}

.pagination-controls a {
    margin: 0 5px;
    padding: 5px 10px;
    text-decoration: none;
    color: #007bff;
}

.pagination-controls a.active {
    font-weight: bold;
    color: #27ae60;
}

.pagination-controls a:hover {
    text-decoration: underline;
}

.for-your-info {
    background-color: #ffffff;
    /* Removed border-radius to eliminate rounded corners */
    margin-top: 20px; /* Added top margin to space it from cards section */
    padding: 15px;
}

#forYourInfoContainer {
    background-color: #ffffff;
    display: block; /* Ensure it is visible */
    visibility: visible; /* Ensure it's not hidden */
    opacity: 1; /* Ensure it is fully visible */
}

/* Individual news item styling */
.news-item {
    padding: 15px;
    margin-bottom: 10px;
     text-align: left;
}

/* Title styling */
.news-title {
    font-size: 28px;
    font-weight: bold;
    margin: 0 0 10px;
    color: #333;
    text-align: left; /* Align title to the left */
}

/* Date styling */
.news-date {
    color: #757575;
    font-size: 14px;
    margin: 0 0 20px;
    text-align: left; /* Align date to the left */
}

/* Content styling */
.news-content {
    color: #555;
    font-size: 16px;
    line-height: 1.6;
    margin: 0 0 20px;
    text-align: left; /* Align content to the left */
}

.read-more-btn {
    background-color: transparent;
    display: inline-block;
    color: #007bff;
    padding: 12px 20px;
    text-decoration: none;
    border: 2px solid #007bff;
    border-radius: 8px;
    margin-top: 20px; /* Space it from the content */
    text-align: center;
    font-weight: bold;

}


.read-more-btn:hover {
    background-color: #007bff;
    color: #fff;
}

.read-more-btn:focus {
    outline: none;
    border: 2px solid #0056b3;
}

.complaints-section {
    margin-top: 50px;
    background-color: #fff;
    padding: 40px 0;
    text-align: center;
}

.complaints-section p {
    font-size: 16px;
    color: #777;
}

.complaints-section h2 {
    font-size: 32px;
    font-weight: 700;

}
.complaints-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.complaints-header h2 {
    margin: 0;
    font-size: 24px;
}

.complaints-header .tabs {
    display: flex;
    margin-top: 10px;

}

.complaints-header .tabs button {
    background-color: #f5f5f5;
    border: none;
    padding: 10px 20px;
    cursor: pointer;
    margin-left: 10px;
}

.complaints-header .tabs button.active {
    background-color: #007bff;
    color: white;
}

.complaint {
    background-color: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    margin-top: 20px;
    text-align: left;
}

.complaint h3 {
    margin: 0;
    font-size: 18px;
    text-align: left;
}

.complaint p {
    color: #666;
    margin: 5px 0;
    text-align: left;
}

.complaint .status-completed {
    color: green;
    font-weight: bold;
}

.complaint .status-rejected {
    color: red;
    font-weight: bold;
}

.complaint .status-pending {
    color: orange;
    font-weight: bold;
}

.complaint .status-in_progress {
    color: blue;
    font-weight: bold;
}

.complaint .status-awaiting_approval {
    color: purple;
    font-weight: bold;
}

.tab.active {
    background-color: blue;
    color: white;
}

.tab:hover {
    background-color: lightgray;
}

.date-filter {
    margin-top: 10px;
}

.date-filter button {
    background-color: #f5f5f5;
    border: none;
    padding: 10px 20px;
    cursor: pointer;
    margin-left: 10px;
}

.date-filter button:hover {
    background-color: #007bff;
    color: white;
}

.date-filter button.active {
    background-color: #007bff;
    color: white;
}


</style>
</head>
<body>
    <!-- Include header and sidebar -->
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>
    
    <div class="hero">
       <div class="hero-text">
        <h2>Welcome to Flat Jubli Perak Seksyen 4 Community!</h2>
        <button class="discover-button" onclick="scrollToSection()">DISCOVER MORE</button>
    </div>
    </div>
    <div class="card-section" id="card-section">
        <h2>Feature</h2>
        <p>DISCOVER MORE</p>


    <?php if ($_SESSION['role'] === 'maintenance_staff'): ?>
    <!-- MAINTENANCE STAFF -->
    <div class="card-types">
        <div class="card-type" onclick="window.location.href='view_tasks.php'">
            <img src="complains.png" alt="Complaints Icon" class="card-icon">
            <h3>Task</h3>
            <p>Manage Task</p> <!-- Fixed closing tag -->
        </div>

<?php endif; ?>

<?php if ($_SESSION['role'] === 'maintenance_staff'): ?>
    <!-- MAINTENANCE STAFF -->
        <div class="card-type" onclick="window.location.href='editprofile_staff.php'">
            <img src="profile.png" alt="Profile Icon" class="card-icon">
            <h3>Profile</h3>
            <p>Edit your profile</p>
        </div>
    </div>
<?php endif; ?>
</div>
</div>
</div>

<div>

</div>

</div>
</div>
</div>
    <?php if ($_SESSION['role'] === 'maintenance_staff'): ?>
        <div class="complaints-section">
            <h2>Task</h2>
            <p>VIEW TASK</p>    
                <div class="complaints-header">
                    <div class="tabs">
                        <button id="in_progress-tab" onclick="setActiveTab(this, 'in_progress')">In Progress</button>
                        <button id="awaiting_approval-tab" onclick="setActiveTab(this, 'awaiting_approval')">Awaiting Approval</button>
                        <button id="completed-tab" onclick="setActiveTab(this, 'completed')">Completed</button>
                    </div>
                    <div class="date-filter">
                        <button id="1-month" onclick="setDateFilter('1')">1 Month Ago</button>
                        <button id="2-months" onclick="setDateFilter('2')">2 Months Ago</button>
                        <button id="3-months" onclick="setDateFilter('3')">3 Months Ago</button>
                        <button id="all-date" onclick="setDateFilter('all')">All</button>
                    </div>
                </div>

                <!-- Fetch From Database -->
                    <?php if (isset($result_complaints) && $result_complaints->num_rows > 0): ?>
                        <?php while ($complaint = $result_complaints->fetch_assoc()): ?>
                            <div class="complaint" data-status="<?php echo htmlspecialchars($complaint['status']); ?>">
                                <h3><?php echo htmlspecialchars($complaint['title']); ?></h3>
                                <p>Date: <?php echo htmlspecialchars(date('d F Y', strtotime($complaint['created_at']))); ?></p>
                                <p>Complained by unit <?php echo htmlspecialchars($complaint['unit']); ?></p>
                                <p class="status status-<?php echo htmlspecialchars($complaint['status']); ?>">STATUS : <?php echo strtoupper(htmlspecialchars($complaint['status'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No complaints available.</p>
                    <?php endif; ?>

        </div>
        <?php endif; ?>
    </div>
</div>
 <?php include 'footer_staff.php'; ?>
<script>
    function setDateFilter(months) {
    let url = window.location.href;
    let newUrl;

    // Check if there's already a date filter in the URL
    if (url.includes('date_filter')) {
        newUrl = url.replace(/date_filter=[^&]+/, 'date_filter=' + months);
    } else {
        if (url.includes('?')) {
            newUrl = url + '&date_filter=' + months;
        } else {
            newUrl = url + '?date_filter=' + months;
        }
    }

    window.location.href = newUrl;
}
</script>
    <script src="js/pagination.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
