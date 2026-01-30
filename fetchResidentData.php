<?php
include('db.php');

// Get unit from the query parameter
$unit = $_GET['unit'] ?? '';

if ($unit) {
    // Query to fetch resident data for a specific unit
    $sql = "SELECT u.name, u.email, r.phone_number, r.unit, r.profile_picture
            FROM users u
            LEFT JOIN resident_details r ON u.user_id = r.user_id
            WHERE r.unit = ? AND u.role = 'resident'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $unit);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if a resident was found
    if ($row = $result->fetch_assoc()) {
        // Return the resident data as JSON
        echo json_encode($row);
    } else {
        // If no resident is found, return an error message
        echo json_encode(['error' => 'No data found']);
    }
}
?>
