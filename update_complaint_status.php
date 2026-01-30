<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

// Check if the user is logged in
if (!isset($_SESSION['role'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Decode the JSON request
$data = json_decode(file_get_contents('php://input'), true);
$complaint_id = $data['complaint_id'] ?? null;
$action = $data['action'] ?? null;

// Validate the inputs
if (!$complaint_id || !$action) {
    echo json_encode(['success' => false, 'message' => 'Complaint ID and action are required']);
    exit();
}

// Set the new status based on the action
$new_status = '';
if ($action === 'approve') {
    $new_status = 'completed';
} elseif ($action === 'reject') {
    $new_status = 'in_progress';
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

// Update the complaint status in the database
$sql_update = "UPDATE complaints SET status = ? WHERE complaint_id = ?";
$stmt = $conn->prepare($sql_update);
$stmt->bind_param("si", $new_status, $complaint_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update complaint status']);
}
$stmt->close();
$conn->close();
?>
