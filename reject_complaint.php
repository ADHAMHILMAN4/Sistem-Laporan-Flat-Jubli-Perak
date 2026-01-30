<?php
session_start();
include 'db.php'; 

if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

// Retrieve complaint_id and explanation from POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complaint_id = $_POST['complaint_id'];
    $explanation = $_POST['explanation'];

    // Update complaint status to "rejected" and add explanation
    $sql = "UPDATE complaints SET status = 'rejected', explanation = ? WHERE complaint_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $explanation, $complaint_id); // 'si' means string, integer

    if ($stmt->execute()) {
        // Redirect back to the previous page or show a success message
        header("Location: view_complaint_admin.php?message=Complaint+rejected+successfully");
        exit();
    } else {
        echo "Error rejecting complaint: " . $conn->error;
    }
}
?>
