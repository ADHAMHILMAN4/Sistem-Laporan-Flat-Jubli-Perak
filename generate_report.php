<?php 
if (isset($_GET['generate_report'])) {
    include('db.php');

    // Get the selected month and year from the request
    $month = $_GET['month'];
    $year = $_GET['year'];

    // Prepare SQL query to fetch complaints for the selected month and year
    $sql = "SELECT complaint_id, title, complaint_type, description, status, created_at FROM complaints WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();



    // Prepare data for charts: complaints by type and by status
    $complaintsByType = [];
    $complaintsByStatus = ['pending' => 0, 'in_progress' => 0, 'completed' => 0, 'rejected' => 0, 'awaiting_approval' => 0];

    while ($row = $result->fetch_assoc()) {
        // Complaints by type
        $complaintsByType[$row['complaint_type']] = isset($complaintsByType[$row['complaint_type']])
            ? $complaintsByType[$row['complaint_type']] + 1
            : 1;

        // Complaints by status
        if (isset($complaintsByStatus[$row['status']])) {
            $complaintsByStatus[$row['status']] += 1;
        }
    }

        // Query to find the staff with the most completed complaints
    $sql_staff = "
        SELECT maintenance_staff AS user_id, COUNT(*) AS completed_count
        FROM complaints
        WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? AND status = 'completed'
        GROUP BY maintenance_staff
        ORDER BY completed_count DESC
        LIMIT 1";
    $stmt_staff = $conn->prepare($sql_staff);
    $stmt_staff->bind_param("ii", $month, $year);
    $stmt_staff->execute();
    $result_staff = $stmt_staff->get_result();

    $topStaff = $result_staff->fetch_assoc();
    $staffName = "Unknown";
    if ($topStaff) {
        $sql_staff_name = "SELECT name FROM users WHERE user_id = ?";
        $stmt_staff_name = $conn->prepare($sql_staff_name);
        $stmt_staff_name->bind_param("i", $topStaff['user_id']);
        $stmt_staff_name->execute();
        $result_staff_name = $stmt_staff_name->get_result();
        $staffNameRow = $result_staff_name->fetch_assoc();
        $staffName = $staffNameRow['name'] ?? "Unknown";
    }

    // Prepare JSON data for charts
    $complaintsByTypeData = json_encode(array_values($complaintsByType));
    $complaintsByTypeLabels = json_encode(array_keys($complaintsByType));

    $complaintsByStatusData = json_encode(array_values($complaintsByStatus));
    $complaintsByStatusLabels = json_encode(array_keys($complaintsByStatus));


    function formatStatus($status) {
    $statusMapping = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
        'awaiting_approval' => 'Awaiting Approval'
    ];
    return $statusMapping[$status] ?? $status;
}
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
        <title>Report</title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
        <link rel="stylesheet" href="css/header.css">
        <link rel="stylesheet" href="css/sidebar.css">
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
        <script defer src="js/sidebar.js"></script>
    <style>
        body {
            background-color: #f7fafc;
            font-family: Arial, sans-serif;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            margin-top: 20px;
            background-color: #fff;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .headerr {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .headerr img {
            height: 50px;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
        }
        .campaign-info {
            background-color: #4a5568;
            color: #fff;
            text-align: center;
            padding: 10px;
            margin-bottom: 20px;
        }

        .summary-info {
            background-color: #6a7a95;
            color: #fff;
            text-align: center;
            padding: 10px;
            margin-top: 20px;
        }
        .text-center {
             text-align: center;
        }

        .textt-center {
             font-size: 12px; 
        }

        .report-info {
            text-align: center;
            margin-bottom: 40px;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
            word-wrap: break-word;
        }
        tr:nth-child(even) {
            background-color: #f7fafc;
        }
        tr:hover {
            background-color: #edf2f7;
        }
        .chart-container {
            display: flex;
            justify-content: center; /* Horizontally center the charts */
            gap: 20px; /* Add some space between the charts */
            margin-bottom: 20px; /* Optional: Add spacing below the charts */
        }

        .btn-download {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            margin-top: 20px;
            font-size: 16px;
            text-align: center;
        }
        .btn-download:hover {
            background-color: #0056b3;
        }
    </style>

    </head>
    <body>

    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="container">
        <div class="headerr">
            <img alt="Your Business Logo" src="logojubli2.svg"/>
            <h1 class="title">Monthly Complaint Report</h1>
        </div>
        <div class="campaign-info">
            Monthly Complaint Report
        </div>
        <h2 class="text-center">Complaint Report for <?php echo date('F Y', strtotime("$year-$month-01")); ?></h2>
        <p class="report-info">
            Date: <?php echo date('d/m/Y', strtotime("$year-$month-01")); ?> - <?php echo date('d/m/Y', strtotime("$year-$month-01 +1 month -1 day")); ?>
        </p>

        <!-- Complaints Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Complaint Type</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['complaint_id']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['title']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['complaint_type']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['description']) . '</td>';
                        echo '<td>' . htmlspecialchars(formatStatus($row['status'])) . '</td>';
                        echo '<td>' . date('d/m/Y', strtotime($row['created_at'])) . '</td>';
                        echo '</tr>';
                    }
                ?>
                </tbody>
            </table>
        </div>

        <div class="summary-info">
            Summary
        </div>

        <!-- Complaints by Type Table -->
        <div class="table-container">
            <h3>Complaints by Type</h3>
            <table>
                <thead>
                    <tr>
                        <th>Complaint Type</th>
                        <th>Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaintsByType as $type => $count): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($type); ?></td>
                            <td><?php echo $count; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Complaints by Status Table -->
        <div class="table-container">
            <h3>Complaints by Status</h3>
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Count</th>
                    </tr>
                </thead>
<tbody>
    <?php foreach ($complaintsByStatus as $status => $count): ?>
        <tr>
            <td><?php echo htmlspecialchars(formatStatus($status)); ?></td>
            <td><?php echo $count; ?></td>
        </tr>
    <?php endforeach; ?>
</tbody>

            </table>

                        <!-- Top Staff Performer Table -->
            <h3>Top Staff Performer</h3>
            <table>
                <thead>
                    <tr>
                        <th>Staff Name</th>
                        <th>Completed Complaints</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($topStaff): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($staffName); ?></td>
                            <td><?php echo htmlspecialchars($topStaff['completed_count']); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="2">No complaints completed this month.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

<div class="footer">
    
<br><br><br><br>
        <p style="margin: 0; ">Prepared by:</p><br>
                <p style="margin: 5px 0; font-size: 18px; font-weight: bold; color: #000000;">
            <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong>
        </p>
        <p style="margin: 5px 0;">Administrator</p>
        <p style="margin: 5px 0;">Flat Jubli Perak,</p>
        <p style="margin: 5px 0;">Seksyen 4 Tambahan Bandar Baru Bangi,</p>
        <p style="margin: 5px 0;">43650 Bandar Baru Bangi, Selangor</p>
        
        <br>
        
    
    <p style="margin: 5px 0; color: grey;"><?php echo date('d F Y'); ?></p>
</div>


        </div>



        <form action="generate_report_pdf.php" method="get" style="text-align: center;">
            <input type="hidden" name="generate_report" value="1">
            <input type="hidden" name="month" value="<?php echo $month; ?>">
            <input type="hidden" name="year" value="<?php echo $year; ?>">
            <button type="submit" class="btn-download">Download Report as PDF</button>
        </form>
    </div>

    <script>
        // Complaints by Type Chart (Bar chart)
        var ctxType = document.getElementById("complaintsByTypeChart").getContext("2d");
        var complaintsByTypeChart = new Chart(ctxType, {
            type: "bar",
            data: {
                labels: <?php echo $complaintsByTypeLabels; ?>,
                datasets: [{
                    label: "Complaints by Type",
                    data: <?php echo $complaintsByTypeData; ?>,
                    backgroundColor: ["#FF5733", "#33FF57", "#3357FF", "#FF33A8", "#FFC300"],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Complaints by Status Chart (Pie chart)
        var ctxStatus = document.getElementById("complaintsByStatusChart").getContext("2d");
        var complaintsByStatusChart = new Chart(ctxStatus, {
            type: "pie",
            data: {
                labels: <?php echo $complaintsByStatusLabels; ?>,
                datasets: [{
                    label: "Complaints by Status",
                    data: <?php echo $complaintsByStatusData; ?>,
                    backgroundColor: ["#FFB74D", "#4CAF50", "#F44336", "#9E9E9E", "#FFC107"],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: false
            }
        });
    </script>

    </body>
    </html>

<?php
}
?>
