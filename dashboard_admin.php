<?php
include('db.php');
session_start();

// Check user permissions
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: no_permission.php");
    exit();
}

// Initialize message variable
$admin_id = $_SESSION['user_id'];
$error = "";
$success = "";
$message = '';

// Fetch admin data
$sql = "SELECT u.name, u.email, ad.profile_picture 
        FROM users u 
        JOIN admin_details ad ON u.user_id = ad.admin_id 
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

// Default date filter: Current month and year
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('m');
$selectedYear = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Generate a list of months and years for the dropdown
$months = range(1, 12);
$years = range(date('Y') - 5, date('Y'));

// Initialize variables
$totalComplaints = 0;
$complaintsByType = [];
$statusDistribution = [];
$selectedComplaintType = isset($_GET['complaint_type']) ? $_GET['complaint_type'] : 'all';

// Fetch total complaints
function fetchTotalComplaints($conn, $month, $year) {
    $sql = "SELECT COUNT(*) as total FROM complaints WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['total'] ?? 0;
}

// Fetch complaints by type
function fetchComplaintsByType($conn, $month, $year) {
    $sql = "SELECT complaint_type, COUNT(*) as count FROM complaints WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? GROUP BY complaint_type";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    $complaintsByType = [];
    while ($row = $result->fetch_assoc()) {
        $complaintsByType[$row['complaint_type']] = $row['count'];
    }
    return $complaintsByType;
}

// Fetch status distribution
function fetchStatusDistribution($conn, $month, $year) {
    $sql = "SELECT status, COUNT(*) as count FROM complaints WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? GROUP BY status";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Initialize the status distribution
    $statusDistribution = [
        'pending' => 0,
        'in_progress' => 0,
        'completed' => 0,
        'rejected' => 0,
        'awaiting_approval' => 0
    ];
    
    // Update the counts for each status
    while ($row = $result->fetch_assoc()) {
        $statusDistribution[$row['status']] = $row['count'];
    }

    // Modify the status labels for the chart
    $statusDistributionLabels = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
        'awaiting_approval' => 'Awaiting Approval'
    ];

    // Map the status keys to user-friendly labels
    $mappedStatusDistribution = [];
    foreach ($statusDistribution as $status => $count) {
        $mappedStatusDistribution[$statusDistributionLabels[$status]] = $count;
    }

    return $mappedStatusDistribution;
}


// Fetch complaints over time
function fetchComplaintsOverTime($conn, $complaintType, $startDate, $endDate) {
    if ($complaintType === 'all') {
        $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM complaints WHERE created_at BETWEEN ? AND ? GROUP BY month ORDER BY month ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $startDate, $endDate);
    } else {
        $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM complaints WHERE complaint_type = ? AND created_at BETWEEN ? AND ? GROUP BY month ORDER BY month ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $complaintType, $startDate, $endDate);
    }
    $stmt->execute();
    return $stmt->get_result();
}

// Fetch complaints data
$totalComplaints = fetchTotalComplaints($conn, $selectedMonth, $selectedYear);
$complaintsByType = fetchComplaintsByType($conn, $selectedMonth, $selectedYear);
$statusDistribution = fetchStatusDistribution($conn, $selectedMonth, $selectedYear);

// Prepare complaints over time data
$startDate = date('Y-m-01', strtotime('-11 months'));
$endDate = date('Y-m-t');
$result = fetchComplaintsOverTime($conn, $selectedComplaintType, $startDate, $endDate);

$complaintsOverTime = [];
while ($row = $result->fetch_assoc()) {
    $complaintsOverTime[$row['month']] = $row['count'];
}

// Fill in missing months with zero complaints
$filledComplaintsOverTime = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $filledComplaintsOverTime[$month] = $complaintsOverTime[$month] ?? 0;
}

// Format the month labels as short month names (e.g., Jan, Feb, Mar)
$filledComplaintsOverTimeFormatted = [];
foreach ($filledComplaintsOverTime as $month => $count) {
    $timestamp = strtotime($month . '-01');
    // Use 'M' format for short month name (Jan, Feb, etc.)
    $formattedMonth = date('M', $timestamp);
    $filledComplaintsOverTimeFormatted[$formattedMonth] = $count;
}


// Handle form submission for adding a new user
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $role = $_POST['role'];
    $access_code = rand(100000, 999999);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
    } else {
        if (insertNewUser ($conn, $email, $role, $access_code)) {
            $message = sendAccessCodeEmail($email, $access_code) ? "Access code sent to $email successfully!" : "Failed to send access code.";
        } else {
            $message = "Error: Unable to register user.";
        }
    }
}

// Default status to show is 'all'
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Fetch overall completion rate
function fetchOverallCompletionRate($conn) {
    $sql = "SELECT 
                (SELECT COUNT(*) FROM complaints WHERE status = 'completed') AS completed,
                (SELECT COUNT(*) FROM complaints) AS total";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    if ($row['total'] > 0) {
        return round(($row['completed'] / $row['total']) * 100, 2);
    }
    return 0;
}

// Fetch monthly completion rate
function fetchMonthlyCompletionRate($conn, $month, $year) {
    $sql = "SELECT 
                (SELECT COUNT(*) FROM complaints WHERE status = 'completed' AND MONTH(created_at) = ? AND YEAR(created_at) = ?) AS completed,
                (SELECT COUNT(*) FROM complaints WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?) AS total";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiii", $month, $year, $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    if ($row['total'] > 0) {
        return round(($row['completed'] / $row['total']) * 100, 2);
    }
    return 0;
}

// Calculate completion rates
$overallCompletionRate = fetchOverallCompletionRate($conn);
$monthlyCompletionRate = fetchMonthlyCompletionRate($conn, $selectedMonth, $selectedYear);


// Pagination variables
$limit = 4; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; 
$offset = ($page - 1) * $limit; 

// Prepare the SQL query based on the selected status
$sql_complaints = "SELECT c.*, r.unit FROM complaints c JOIN resident_details r ON c.user_id = r.user_id" . ($status !== 'all' ? " WHERE c.status = '$status'" : "") . " LIMIT $limit OFFSET $offset";
$result_complaints = $conn->query($sql_complaints);

// Get total number of complaints for pagination
$total_sql = "SELECT COUNT(*) as total FROM complaints" . ($status !== 'all' ? " WHERE status = '$status'" : "");
$total_result = $conn->query($total_sql);
$total_row = $total_result->fetch_assoc();
$total_complaints = $total_row['total'];
$total_pages = ceil($total_complaints / $limit); 

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/dashboard.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>

    <script defer src="js/sidebar.js"></script>
    <style>

        body {
           font-family: 'Roboto', sans-serif;
           margin: 0;
           padding: 0;
           background-color: #eef1f6;
        }

        .charts-container {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        .chart-card {
            flex: 1;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 4px;
            margin-top: 10px;
            border: 1px solid #e0e0e0;
        }

        .chart-cards {
            flex: 1;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 4px;
            margin-top: 10px;
            border: 1px solid #e0e0e0;
        }
        canvas {
           width: 100%; /* Adjust width */
           max-height: 300px; /* Adjust height */
           margin: 0 auto; /* Center the canvas */
        }


/* Card container layout */
.card-container-horizontal {
    display: flex;
    flex-wrap: wrap;
    flex-direction: column;
    justify-content: space-between;
    margin-bottom: 20px;
    gap: 0px;
}

/* General card styles */
.cardd {
    padding: 0.6rem;
    background-color: #ffffff;
    margin: 10px;
    flex: 1 1 calc(12.5% - 10px);
    min-width: 150px;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

/* Card content layout */
.card-content {
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Icon styles */
.cardd i {
    font-size: 28px;
    margin: 0;
    margin-left: 10px;
    margin-right: 8px;
}

/* Text styles */
.cardd h3 {
    margin: 0;
    font-size: 2rem;
    font-weight: 700;
}

.cardd p {
    margin: 5px 0 0;
    font-size: 12px;
    color: black;
}

/* Color styles for numbers and icons */
.red {
    color: #ff6b6b;
}

.red-icon {
    color: #ff6b6b;
}

.orange { 
    color: #f39c12; 
}

.orange-icon {
    color: #f39c12;
}

.blue {
    color: #3498db;
}

.blue-icon {
    color: #3498db;
}

.green {
    color: #2ecc71;
}

.green-icon {
    color: #2ecc71;
}

.purple {
 color: #9b59b6; 
}

.purple-icon {
    color: #9b59b6;
}

/* Ensure the color classes for each status match */
.awaiting_approval {
    color: #9b59b6; /* Purple */
}

.awaiting_approval-icon {
    color: #9b59b6;
}

.pending {
    color: #f39c12; /* Orange */
}

.pending-icon {
    color: #f39c12;
}

.in_progress {
    color: #3498db; /* Blue */
}

.in_progress-icon {
    color: #3498db;
}

.completed {
    color: #2ecc71; /* Green */
}

.completed-icon {
    color: #2ecc71;
}

.rejected {
    color: #ff6b6b; /* Red */
}

.rejected-icon {
    color: #ff6b6b;
}


.cardd h3.red {
    color: #ff6b6b; /* Red for Total Complaints */
}

.cardd h3.Pending {
    color: #f39c12; /* Orange for Pending */
}

.cardd h3.In Progress {
    color: #3498db; /* Blue for In Progress */
}

.cardd h3.Completed {
    color: #2ecc71; /* Green for Completed */
}

.cardd h3.Rejected {
    color: #e74c3c; /* Red for Rejected */
}

.cardd h3.Awaiting Approval {
    color: #9b59b6; /* Purple for Awaiting Approval */
}

.cardd h3.green {
    color: #27ae60; /* Green for Overall Completion Rate */
}

.cardd h3.blue {
    color: #2980b9; /* Blue for Monthly Completion Rate */
}


        
.main-content {
            padding: 20px;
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


.profile-header {
    display: flex;
    flex-direction: column; /* Stack items vertically */
    align-items: flex-start; /* Align items to the left */
    padding: 20px;
    background-color: #fff;
    border-radius: 4px;
    margin-top: 10px;
    border: 1px solid #e0e0e0;
}

.greeting {
    font-size: 1.5rem;
    font-weight: bold;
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


.datetime {
    font-size: 1rem;
    color: #555;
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

.filters button {
    padding: 10px 20px;
    font-size: 12px;
    font-weight: bold;
    background-color: #4CAF50; /* Green background */
    color: white; /* White text */
    border: none; /* Remove border */
    border-radius: 5px; /* Rounded corners */
    cursor: pointer; /* Pointer cursor */
    transition: background-color 0.3s ease, transform 0.2s ease; /* Smooth transition for hover effects */
    margin-left: 20px;
    margin-bottom: 20px;
}

.filters button:hover {
    background-color: #45a049; /* Darker green on hover */
    transform: scale(1.05); /* Slightly enlarge the button on hover */
}

.filters button:active {
    transform: scale(0.95); /* Shrink the button slightly when clicked */
}

.filters select {
    padding: 8px;
    font-size: 14px;
    border-radius: 5px;
    background-color: #ffffff; /* White background */
    color: #333; /* Dark text */
    transition: border-color 0.3s ease;
}

.filters select:focus {
    outline: none; /* Remove default focus outline */
    border-color: #4CAF50; /* Green border on focus */
}

.row {
    display: flex;
    gap: 2px;
    justify-content: space-between;
    margin-bottom: 2px;
}

.upper-row .cardd {
    flex: 1; /* Ensures equal width for cards in the upper row */
}

.bottom-row {
    flex-wrap: wrap; /* Wraps status cards to the next line if necessary */
}

.bottom-row .cardd {
    flex: 1; /* Adjust width of status cards as needed */
    max-width: calc(33.333% - 8px); /* Example for 3 cards per row */
    box-sizing: border-box;
}
        
</style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>


    <div class="main-content">

        <!-- Filters Section -->
        <div class="filters">
        <form method="GET" action="">
        <select name="month">
            <?php foreach ($months as $month) : ?>
                <option value="<?php echo $month; ?>" <?php echo $selectedMonth == $month ? 'selected' : ''; ?>>
                    <?php echo date('F', mktime(0, 0, 0, $month, 10)); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="year">
            <?php foreach ($years as $year) : ?>
                <option value="<?php echo $year; ?>" <?php echo $selectedYear == $year ? 'selected' : ''; ?>>
                    <?php echo $year; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply</button>
    </form>
</div>

<div class="card-container-horizontal">

    <!-- Upper Row -->
    <div class="row upper-row">
        <!-- Total Complaints Card -->
        <div class="cardd">
            <div class="card-content">
                <i class="fas fa-exclamation-circle red-icon"></i>
                <div>
                    <h3 class="red"><?php echo $totalComplaints; ?></h3>
                    <p>TOTAL COMPLAINTS</p>
                </div>
            </div>
        </div>

        <!-- Overall Completion Rate Card -->
        <div class="cardd">
            <div class="card-content">
                <i class="fas fa-chart-line green-icon"></i>
                <div>
                    <h3 class="green"><?php echo $overallCompletionRate; ?>%</h3>
                    <p>OVERALL COMPLETION RATE</p>
                </div>
            </div>
        </div>

        <!-- Monthly Completion Rate Card -->
        <div class="cardd">
            <div class="card-content">
                <i class="fas fa-calendar-check blue-icon"></i>
                <div>
                    <h3 class="blue"><?php echo $monthlyCompletionRate; ?>%</h3>
                    <p>MONTHLY COMPLETION RATE</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="row bottom-row">
        <!-- Cards for Each Complaint Status -->
        <?php foreach ($statusDistribution as $status => $count): ?>
            <div class="cardd">
                <div class="card-content">
                    <?php
                    // Determine the icon for each status
                    $icon = '';
                    $statusClass = strtolower(str_replace(' ', '_', $status)); // Convert status to snake_case for matching CSS classes
                    switch ($statusClass) {
                        case 'pending':
                            $icon = '<i class="fas fa-hourglass-half orange-icon"></i>';
                            break;
                        case 'in_progress':
                            $icon = '<i class="fas fa-spinner blue-icon"></i>';
                            break;
                        case 'completed':
                            $icon = '<i class="fas fa-check-circle green-icon"></i>';
                            break;
                        case 'rejected':
                            $icon = '<i class="fas fa-times-circle red-icon"></i>';
                            break;
                        case 'awaiting_approval':
                            $icon = '<i class="fas fa-user-clock purple-icon"></i>';
                            break;
                    }
                    echo $icon;
                    ?>
                    <div>
                        <h3 class="<?php echo $statusClass; ?>"><?php echo $count; ?></h3>
                        <p>
                            <?php echo strtoupper(str_replace('_', ' ', $status)); ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

   
<!-- Charts Container -->
<div class="charts-container">

    

    <!-- Complaints by Type -->
    <div class="chart-card">
        <h3>Complaints by Type</h3>
        <canvas id="complaintsByTypeChart"></canvas>
    </div>

    <!-- Status Distribution -->
    <div class="chart-card">
        <h3>Status Distribution</h3>
        <canvas id="statusDistributionChart"></canvas>
    </div>
</div>

<div class="charts-container">
    <!-- Complaints Over Time (Line Chart) -->
    <div class="chart-cards">
        <h3>Complaints Over Time (Last 12 Months)</h3>
        <canvas id="complaintsOverTimeChart"></canvas>
    </div>
    </div>
</div>




</div>
<div class="filters">
            <form method="GET" action="generate_report.php">
                <input type="hidden" name="month" value="<?php echo $selectedMonth; ?>">
                <input type="hidden" name="year" value="<?php echo $selectedYear; ?>">
                <button type="submit" name="generate_report">Generate Report</button>
            </form>
        </div>

  <?php include 'footer_admin.php'; ?>       
    <script>
 // Import the Chart.js plugin
Chart.register(ChartDataLabels);

// Total Complaints (Bar or Pie Chart)
const totalComplaintsData = {
    labels: ['Complaints'],
    datasets: [{
        label: 'Total Complaints',
        data: [<?php echo $totalComplaints; ?>],
        backgroundColor: ['rgba(255, 99, 132, 0.2)'],
        borderColor: ['rgba(255, 99, 132, 1)'],
        borderWidth: 1
    }]
};

const totalComplaintsConfig = {
    type: 'pie',  // Change to 'bar' for bar chart
    data: totalComplaintsData,
    options: {
        responsive: true,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function (context) {
                        const value = context.raw;
                        return `Total Complaints: ${value}`;
                    }
                }
            }
        }
    }
};
new Chart(document.getElementById('totalComplaintsChart'), totalComplaintsConfig);

// Complaints by Type Chart (Bar)
const complaintsByTypeData = {
    labels: <?php echo json_encode(array_keys($complaintsByType)); ?>,
    datasets: [{
        label: 'Complaints by Type',
        data: <?php echo json_encode(array_values($complaintsByType)); ?>,
        backgroundColor: [
            'rgba(255, 99, 132, 0.2)',
            'rgba(54, 162, 235, 0.2)',
            'rgba(255, 206, 86, 0.2)',
            'rgba(75, 192, 192, 0.2)',
            'rgba(153, 102, 255, 0.2)'
        ],
        borderColor: [
            'rgba(255, 99, 132, 1)',
            'rgba(54, 162, 235, 1)',
            'rgba(255, 206, 86, 1)',
            'rgba(75, 192, 192, 1)',
            'rgba(153, 102, 255, 1)'
        ],
        borderWidth: 1
    }]
};
const complaintsByTypeConfig = {
    type: 'bar',
    data: complaintsByTypeData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: {
                title: {
                    display: true,
                    text: 'Complaint Types',
                }
            },
            y: {
                title: {
                    display: true,
                    text: 'Number of Complaints',
                },
                beginAtZero: true
            }
        }
    }
};
new Chart(document.getElementById('complaintsByTypeChart'), complaintsByTypeConfig);

// Status Distribution Chart (Pie)
const statusDistributionData = {
    labels: <?php echo json_encode(array_keys($statusDistribution)); ?>,  // Labels are now user-friendly (e.g., "In Progress")
    datasets: [{
        label: 'Status Distribution',
        data: <?php echo json_encode(array_values($statusDistribution)); ?>,
        backgroundColor: [
            'rgba(255, 99, 132, 0.2)',
            'rgba(54, 162, 235, 0.2)',
            'rgba(255, 206, 86, 0.2)',
            'rgba(75, 192, 192, 0.2)',
            'rgba(153, 102, 255, 0.2)'
        ],
        borderColor: [
            'rgba(255, 99, 132, 1)',
            'rgba(54, 162, 235, 1)',
            'rgba(255, 206, 86, 1)',
            'rgba(75, 192, 192, 1)',
            'rgba(153, 102, 255, 1)'
        ],
        borderWidth: 1
    }]
};

const statusDistributionConfig = {
    type: 'pie',
    data: statusDistributionData,
    options: {
        responsive: true,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function (context) {
                        const value = context.raw;
                        const sum = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((value / sum) * 100).toFixed(1);
                        return `${context.label}: ${value} (${percentage}%)`;
                    }
                }
            },
            legend: {
                display: true,
                position: 'top',
            },
            datalabels: {
                color: '#ffffff',
                font: {
                    weight: 'bold',
                },
                formatter: (value, context) => {
                    const sum = context.dataset.data.reduce((a, b) => a + b, 0);
                    const percentage = ((value / sum) * 100).toFixed(1);
                    return `${percentage}%`;
                }
            }
        },
        animation: {
            animateRotate: true,
            animateScale: true
        }
    },
    plugins: [ChartDataLabels]
};

new Chart(document.getElementById('statusDistributionChart'), statusDistributionConfig);



// Complaints Over Time Chart (Line)
const complaintsOverTimeData = {
    labels: <?php echo json_encode(array_keys($filledComplaintsOverTimeFormatted)); ?>, // Shortened month names (Jan, Feb, etc.)
    datasets: [{
        label: 'Total Complaints',
        data: <?php echo json_encode(array_values($filledComplaintsOverTimeFormatted)); ?>,
        borderColor: 'rgba(75, 192, 192, 1)',
        backgroundColor: 'rgba(75, 192, 192, 0.2)',
        fill: true,
        tension: 0.1
    }]
};

const complaintsOverTimeConfig = {
    type: 'line',
    data: complaintsOverTimeData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: {
                title: {
                    display: true,
                    text: 'Months'  // Title for the X-axis
                },
                ticks: {
                    autoSkip: false,  // Prevent auto-skipping of labels
                    maxRotation: 0,   // Prevent label rotation
                    minRotation: 0,   // Ensure the labels are fully horizontal
                }
            },
            y: {
                title: {
                    display: true,
                    text: 'Complaints Count'  // Title for the Y-axis
                },
                beginAtZero: true
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function (context) {
                        return `Month: ${context.label} - ${context.raw} Complaints`;
                    }
                }
            }
        }
    }
};

new Chart(document.getElementById('complaintsOverTimeChart'), complaintsOverTimeConfig);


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
    <script src="js/pagination.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
