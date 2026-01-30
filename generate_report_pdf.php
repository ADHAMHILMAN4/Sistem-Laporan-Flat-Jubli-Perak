<?php 
session_start();
require __DIR__ . '/dompdf/vendor/autoload.php'; // Autoload Dompdf
use Dompdf\Dompdf;
use Dompdf\Options;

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

    // Prepare data for complaints by type and status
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

// Get the staff details
$topStaff = $result_staff->fetch_assoc();
$staffName = "Unknown";
if ($topStaff) {
    // Fetch staff name using user_id
    $sql_staff_name = "SELECT name FROM users WHERE user_id = ?";
    $stmt_staff_name = $conn->prepare($sql_staff_name);
    $stmt_staff_name->bind_param("i", $topStaff['user_id']);
    $stmt_staff_name->execute();
    $result_staff_name = $stmt_staff_name->get_result();
    $staffNameRow = $result_staff_name->fetch_assoc();
    $staffName = $staffNameRow['name'] ?? "Unknown";
}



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

    // Start generating the HTML content for the PDF
    ob_start();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Monthly Complaint Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
            color: #333;
        }

        .report-container {
            max-width: 900px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .report-header {
            position: relative;
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-container {
            position: absolute;
            top: 0;
            right: 0;
        }

        .logo {
            width: 30px;
            height: auto;
        }

        h1 {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
        }

        p {
            font-size: 16px;
            color: #7f8c8d;
            margin: 10px 0;
        }

        h2 {
            font-size: 20px;
            color: #34495e;
            margin-top: 30px;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        table th {
            background-color: #34495e;
            color: white;
            padding: 12px;
            text-align: left;
            font-size: 14px;
            text-transform: uppercase;
        }

        table td {
            background-color: #f9f9f9;
            padding: 10px;
            font-size: 14px;
            color: #2c3e50;
            border-bottom: 1px solid #ddd;
        }

        table tr:hover td {
            background-color: #ecf0f1;
        }

        .footer {
            text-align: left;
            margin-top: 40px;
            font-size: 14px;
            color: #7f8c8d;
        }

        .footer strong {
            color: #34495e;
        }

        .no-data {
            text-align: center;
            padding: 20px;
            color: #7f8c8d;
        }

        .summary-table th {
            background-color: #2c3e50;
        }
    </style>
</head>
<body>
    <div class="report-container">
        <div class="report-header">
            <div class="logo-container">
                <img src="http://localhost/flatjubli/logojubli2.svg" alt="Logo" class="logo">
            </div>
            <h1>Monthly Complaint Report</h1>
            <p>Report for <?php echo date('F Y', strtotime("$year-$month-01")); ?></p>
        </div>

        <h2>Complaints List</h2>
        <?php if ($result->num_rows > 0): ?>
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
                    ?>
                        <tr>
                            <td><?php echo $row['complaint_id']; ?></td>
                            <td><?php echo $row['title']; ?></td>
                            <td><?php echo $row['complaint_type']; ?></td>
                            <td><?php echo $row['description']; ?></td>
                            <td><?php echo htmlspecialchars(formatStatus($row['status'])); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">No complaints found for the selected month and year.</div>
        <?php endif; ?>

        <h2>Summary</h2>
        <h2>Complaints by Type</h2>
        <table class="summary-table">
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
                        <td><?php echo htmlspecialchars($count); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Complaints by Status</h2>
        <table class="summary-table">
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
                        <td><?php echo htmlspecialchars($count); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Top Staff Performer</h2>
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
</body>
</html>
    <?php
    $html = ob_get_clean();

    // Initialize Dompdf
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Output the PDF to the browser as a download
    $dompdf->stream('complaint_report.pdf', ['Attachment' => true]);
    exit;
}
?>
