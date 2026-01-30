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

// Fetch admin data
$admin_id = $_SESSION['user_id'];
$sql = "SELECT u.name, u.email, ad.profile_picture 
        FROM users u  
        JOIN admin_details ad ON u.user_id = ad.admin_id 
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

// Default status and date filters
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : null;
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : null;

// Pagination setup
$limit = 3; // Number of complaints per page
$page = isset($_GET['page']) ? $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build the SQL query with filters
$sql_complaints = "SELECT c.*, r.unit FROM complaints c 
                   JOIN resident_details r ON c.user_id = r.user_id";
$where_clauses = [];

// Status filter
if ($status != 'all') {
    $where_clauses[] = "c.status = '$status'";
}

// Date range filter
if ($from_date && $to_date) {
    if ($from_date > $to_date) {
        $error = "Invalid date range. 'From' date cannot be after 'To' date.";
    } else {
        $where_clauses[] = "DATE(c.created_at) BETWEEN '$from_date' AND '$to_date'";
    }
}

// Combine filters with WHERE clause
if (!empty($where_clauses)) {
    $sql_complaints .= " WHERE " . implode(" AND ", $where_clauses);
}

// Add pagination
$sql_complaints .= " LIMIT $limit OFFSET $offset";
$result_complaints = $conn->query($sql_complaints);

// Get total complaints count for pagination
$sql_total_complaints = "SELECT COUNT(*) AS total FROM complaints c 
                         JOIN resident_details r ON c.user_id = r.user_id";
if (!empty($where_clauses)) {
    $sql_total_complaints .= " WHERE " . implode(" AND ", $where_clauses);
}
$result_total_complaints = $conn->query($sql_total_complaints);
$total_complaints = $result_total_complaints->fetch_assoc()['total'];
$total_pages = ceil($total_complaints / $limit);

// Close database connection
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Dashboard</title>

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
            background-color: #eef1f6;
        }


        .main-content {
            padding: 20px;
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

.card-container-horizontal {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    margin-bottom: 20px;
}

.cardd {
    padding: 0.6rem;
    background-color: #ffffff;
    margin: 10px;
    flex: 1 1 calc(23% - 10px);
    min-width: 200px;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
    transition: transform 0.3s ease, background-color 0.3s ease;
    cursor: pointer;
}

.cardd:hover {
    background-color: #0a0b44;
    color: white;
}

.card-content {
    display: flex;
    align-items: center;
    gap: 12px; /* Space between icon and text block */
}

.card-icon {
    width: 30px;
    height: 30px;
    flex-shrink: 0; /* Ensures the icon size doesn't shrink */
    margin-left: 10px;
}

.text-container {
    display: flex;
    flex-direction: column; 
    margin-left: 10px;
}

.cardd h3 {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 700;
}

.cardd p {
    margin: 5px 0 0;
    font-size: 0.9rem;
    color: #555;
}

.cardd:hover h3, .cardd:hover p {
    color: white; /* Changes text color on hover */
}

.profile {
    padding: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;; /* Align items to the left */
    padding: 20px;
    background-color: #fff;
    border-radius: 4px;
    margin-top: 10px;
    border: 1px solid #e0e0e0;
}

.profile img {
    border-radius: 50%;
    width: 80px;
    height: 80px;
    border: 5px solid #fff;
}

.profile .info {
    text-align: center;
    margin-top: 10px;
}

.profile .info h2 {
    margin: 0;
    font-size: 24px;
    
}

.profile .info p {
    margin: 5px 0 ;
    
}

.profile .info .details {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-top: 10px;
}

.profile .info .details i {
    margin-right: 5px;
}


.profile-image-container {
    border-radius: 50%;
    width: 80px;
    height: 80px;
    border: 5px solid #fff;r;
}

.profile-image-container:hover {
    transform: scale(1.05); /* Slightly enlarge on hover */
}

.profile-image-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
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

.complaints-section {
    display: flex;
    flex-direction: column; /* Stack items vertically */
    padding: 20px;
    background-color: #fff;
    border-radius: 4px;
    margin-top: 10px;
    margin-bottom: 10px;
    border: 1px solid #e0e0e0;
}
}

.complaints-section p {
    font-size: 16px;
    color: #777;
}

.complaints-section h2 {
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 20px;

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
    border-radius: 6px;
    margin-top: 20px;
    text-align: left;
    border: 1px solid #e0e0e0;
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


.profile-header {
    display: flex;
    flex-direction: column; /* Stack items vertically */
    align-items: flex-start; /* Align items to the left */
    padding: 20px;
    background-color: #fff;
    border-radius: 4px;
    margin-top: 10px;
    margin-bottom: 10px;
    border: 1px solid #e0e0e0;
}


.greeting {
    font-size: 1.5rem;
    font-weight: bold;
    margin-bottom: 5px; /* Add spacing between welcome and date-time */
}

.datetime {
    font-size: 1rem;
    color: #555;
}

.profile-card {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            margin-top: 20px;
        }

        .profile-card img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;

        }

        .profile-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .profile-info .name {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .profile-info .email {
            color: #555;
            font-style: italic;
        }


.pagination {
    display: flex;
    justify-content: center;
    margin-top: 20px;
}

.page-link {
    padding: 10px;
    margin: 0 5px;
    text-decoration: none;
    background-color: #f5f5f5;
    color: #007bff;
    border-radius: 5px;
}

.page-link:hover {
    background-color: #007bff;
    color: white;
}

.page-info {
    margin: 0 10px;
    align-self: center;
}
/* Style for the filter button */
button[type="submit"] {
    background-color: #808080;  /* Green background */
    color: white;               /* White text */
    padding: 5px 20px;         /* Padding inside the button */
    border: none;               /* Remove the default border */
    border-radius: 5px;         /* Rounded corners */
    font-size: 16px;            /* Font size */
    cursor: pointer;           /* Change cursor to pointer when hovering */
    transition: background-color 0.3s ease, transform 0.2s ease;  /* Add smooth transition */
}

/* Style for button on hover */
button[type="submit"]:hover {
    background-color: #45a049;  /* Darker green on hover */
    transform: translateY(-2px); /* Slightly raise the button */
}

/* Style for button when clicked (active) */
button[type="submit"]:active {
    background-color: #3e8e41;  /* Even darker green when clicked */
    transform: translateY(0);    /* Reset the button position */
}




</style>
</head>
<body>
    <!-- Include header and sidebar -->
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="main-content">
    <div class="profile-header">
    <div class="container">
         <div class="profile">
            <img src="<?php echo $admin['profile_picture'] ? htmlspecialchars($admin['profile_picture']) : 'userprofile_image/profile-circle.svg'; ?>" alt="Profile Picture"> 
            <div class="info">
                
                <h2><?php echo htmlspecialchars($admin['name']); ?> </h2>
                <p>Administrator</p>
                <p> <?php echo htmlspecialchars($admin['email']); ?> </p> 
            
            <div class="datetime" id="datetime"></div>
        </div>
    </div> 

    <div class="card-container-horizontal">
    <!-- Complaints -->
    <div class="cardd" id="cardd">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="card-content" onclick="window.location.href='view_complaint_admin.php'">
                <img src="complains.png" alt="Complaints Icon" class="card-icon">
                <div class="text-container">
                    <h3>Complaints</h3>
                    <p>Manage complaint</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- News -->
    <div class="cardd" id="cardd">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="card-content" onclick="window.location.href='newspage_admin.php'">
                <img src="news.png" alt="News Icon" class="card-icon">
                <div class="text-container">
                    <h3>News</h3>
                    <p>Manage announcement</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Emergency Directory -->
    <div class="cardd" id="cardd">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="card-content" onclick="window.location.href='emergencyAdmin.php'">
                <img src="emergency.png" alt="Emergency Directory Icon" class="card-icon">
                <div class="text-container">
                    <h3>Emergency Directory</h3>
                    <p>Manage contact information</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Resident -->
    <div class="cardd" id="cardd">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="card-content" onclick="window.location.href='manage_resident.php?block=1'">
                <img src="resident.png" alt="Resident Icon" class="card-icon">
                <div class="text-container">
                    <h3>Resident</h3>
                    <p>Manage resident</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Maintenance Staff -->
    <div class="cardd" id="cardd">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="card-content" onclick="window.location.href='manage_staff.php'">
                <img src="staff.png" alt="Maintenance Staff Icon" class="card-icon">
                <div class="text-container">
                    <h3>Maintenance Staff</h3>
                    <p>Manage maintenance staff</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Admin -->
    <div class="cardd" id="cardd">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="card-content" onclick="window.location.href='manage_admin.php'">
                <img src="admin.png" alt="Admin Icon" class="card-icon">
                <div class="text-container">
                    <h3>Admin</h3>
                    <p>Manage admin</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Profile -->
    <div class="cardd" id="cardd">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="card-content" onclick="window.location.href='editprofile_admin.php'">
                <img src="profile.png" alt="Profile Icon" class="card-icon">
                <div class="text-container">
                    <h3>Profile</h3>
                    <p>Edit your profile</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>
</div>

    <div class="complaints-section">
    <h2>Complaint</h2>

    <div class="complaints-header">
    <form method="GET">
            <label for="status">Status:</label>
            <select name="status" id="status">
                <option value="all" <?= $status == 'all' ? 'selected' : '' ?>>All</option>
                <option value="pending" <?= $status == 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="in_progress" <?= $status == 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="awaiting_approval" <?= $status == 'awaiting_approval' ? 'selected' : '' ?>>Awaiting Approval</option>
                <option value="rejected" <?= $status == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                <option value="completed" <?= $status == 'completed' ? 'selected' : '' ?>>Completed</option>
            </select>


            <label for="from_date">From:</label>
            <input type="date" name="from_date" value="<?= $from_date ?>">
            <label for="to_date">To:</label>
            <input type="date" name="to_date" value="<?= $to_date ?>">
            <button type="submit">Filter</button>
        </form>
    </div>
    
        <?php if (!empty($error)) : ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>

    <?php if ($result_complaints->num_rows > 0): ?>
        <?php while ($complaint = $result_complaints->fetch_assoc()): ?>
            <div class="complaint">
                <h3><?php echo htmlspecialchars($complaint['title']); ?></h3>
                <p><strong>Complaint ID:</strong> <?php echo htmlspecialchars($complaint['complaint_id']); ?></p>
                <p><strong>Date:</strong> <?php echo htmlspecialchars($complaint['created_at']); ?></p>
                <p><strong>Unit:</strong> <?php echo htmlspecialchars($complaint['unit']); ?></p>
                <p class="status-<?php echo htmlspecialchars($complaint['status']); ?>">
                    <strong>Status:</strong> <?php echo strtoupper(str_replace('_', ' ', $complaint['status'])); ?> 
                </p>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No complaints found.</p>
    <?php endif; ?>

   <!-- Pagination -->
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                <a href="?page=<?= $i ?>&status=<?= $status ?>&from_date=<?= $from_date ?>&to_date=<?= $to_date ?>"
                   class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
</div>

<?php include('footer_admin.php'); ?>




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

// Real-time date and time update
function updateDateTime() {
    const now = new Date();

    // Format time as "HH:MM AM/PM"
    const timeOptions = {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    };
    const time = now.toLocaleTimeString('en-US', timeOptions);

    // Format date as "DD.MM.YY"
    const day = String(now.getDate()).padStart(2, '0');
    const month = String(now.getMonth() + 1).padStart(2, '0'); // Months are 0-based
    const year = String(now.getFullYear()).slice(-2);
    const date = `${day}.${month}.${year}`;

    // Set formatted date and time in HTML
    document.getElementById('datetime').innerHTML = `
        <div class="details">
            <i class="fas fa-clock"></i> ${time}
            <i class="fas fa-calendar-alt" style="margin-left: 20px;"></i> ${date}
        </div>
    `;
}

// Call the function once and set it to update every second
updateDateTime();
setInterval(updateDateTime, 1000);
</script>
    <script src="js/dashboard.js"></script>

</body>
</html>

