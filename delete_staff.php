<?php
include('db.php');
session_start();

// Check if the user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: no_permission.php");
    exit();
}

// Check if staff ID is set
if (isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']); // Ensure user_id is an integer to prevent SQL injection
    
    // Delete query for the user table and related staff_details table
    $delete_user_query = "DELETE FROM users WHERE user_id = $user_id";
    $delete_staff_query = "DELETE FROM staff_details WHERE staff_id = $user_id";

    // Execute queries
    if ($conn->query($delete_staff_query) === TRUE) {
        if ($conn->query($delete_user_query) === TRUE) {
            echo "success";
        } else {
            echo "Error deleting user: " . $conn->error;
        }
    } else {
        echo "Error deleting staff details: " . $conn->error;
    }
} else {
    echo "Invalid request!";
}

$conn->close();
?>
