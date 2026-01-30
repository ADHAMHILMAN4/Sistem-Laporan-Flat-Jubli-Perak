<?php
include('db.php');

if (isset($_GET['user_id'])) {
    $userId = $_GET['user_id'];

    // Start a transaction for safer deletion
    $conn->begin_transaction();
    $message = "";
    $alertClass = "";

    try {
        // Step 1: Delete related records from the complaints table
        $sqlComplaints = "DELETE FROM complaints WHERE user_id = ?";
        $stmtComplaints = $conn->prepare($sqlComplaints);
        $stmtComplaints->bind_param("i", $userId);
        $stmtComplaints->execute();

        // Step 2: Delete the resident details and user
        $sql = "DELETE u, r
                FROM users u
                LEFT JOIN resident_details r ON u.user_id = r.user_id
                WHERE u.user_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        if ($stmt->affected_rows > 0) {
            $message = "Resident deleted successfully!";
            $alertClass = "alert-success";
        } else {
            $message = "Error deleting resident.";
            $alertClass = "alert-danger";
        }

    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
        $alertClass = "alert-danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Resident</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-danger text-white">
                Delete Resident
            </div>
            <div class="card-body text-center">
                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo $alertClass; ?>" role="alert">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <a href="manage_resident.php" class="btn btn-primary mt-3">Back to Manage Residents</a>
            </div>
        </div>
    </div>

    <!-- Optional JS libraries -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.4.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
