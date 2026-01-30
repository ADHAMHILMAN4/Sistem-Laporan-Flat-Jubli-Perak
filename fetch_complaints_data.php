<?php
include('db.php');

// Function to fetch the total complaints by status for a specific month and year
function fetchComplaintStatusCounts($conn, $month, $year) {
    $sql = "SELECT status, COUNT(*) as count 
            FROM complaints 
            WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? 
            GROUP BY status";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();

    // Initialize counts for resolved and unresolved complaints
    $statusCounts = [
        'resolved' => 0,
        'unresolved' => 0,
    ];

    // Iterate through the query result to categorize complaints by status
    while ($row = $result->fetch_assoc()) {
        if ($row['status'] == 'completed') {
            $statusCounts['resolved'] = $row['count'];
        } else {
            $statusCounts['unresolved'] = $row['count'];
        }
    }

    return $statusCounts;
}

// Get month and year from query parameters (or default to current month/year)
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Fetch complaint counts based on status
$statusCounts = fetchComplaintStatusCounts($conn, $month, $year);

// Return the data as JSON
echo json_encode($statusCounts);

// Close the database connection
$conn->close();
?>
