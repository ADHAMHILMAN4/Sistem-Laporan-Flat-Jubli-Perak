<?php
include('db.php');
session_start();

// Ensure the user is logged in as an admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: no_permission.php");
    exit();
}

// Check if user_id is provided via POST
if (isset($_POST['user_id']) && is_numeric($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);

    // Prevent the admin from deleting themselves
    if ($user_id === intval($_SESSION['user_id'])) {
        $_SESSION['error'] = "You cannot delete yourself!";
        header("Location: manage_admin.php");
        exit();
    }

    // Begin transaction to ensure data integrity
    $conn->begin_transaction();

    try {
        // Delete from admin_details table
        $deleteAdminDetails = "DELETE FROM admin_details WHERE admin_id = ?";
        $stmt1 = $conn->prepare($deleteAdminDetails);
        $stmt1->bind_param("i", $user_id);
        $stmt1->execute();

        // Delete from users table
        $deleteUser = "DELETE FROM users WHERE user_id = ?";
        $stmt2 = $conn->prepare($deleteUser);
        $stmt2->bind_param("i", $user_id);
        $stmt2->execute();

        // Check if the deletion was successful
        if ($stmt2->affected_rows > 0) {
            // Commit the transaction
            $conn->commit();
            $_SESSION['success'] = "Admin successfully deleted.";
        } else {
            // Rollback the transaction on failure
            $conn->rollback();
            $_SESSION['error'] = "Failed to delete admin. Admin may not exist.";
        }
    } catch (Exception $e) {
        // Rollback on exception and store error
        $conn->rollback();
        $_SESSION['error'] = "An error occurred: " . $e->getMessage();
    }

    // Close statements
    $stmt1->close();
    $stmt2->close();
} else {
    $_SESSION['error'] = "Invalid request. No admin ID provided.";
}

// Redirect back to the admin management page
header("Location: manage_admin.php");
exit();
?>
