<?php
session_start();
include 'db.php'; 

if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}

// Fetching data from the complaints table using the complaint_id
$complaint_id = $_GET['complaint_id'];
$sql_complaint = "
    SELECT 
        complaints.*, 
        users.name AS maintenance_staff 
    FROM 
        complaints 
    LEFT JOIN 
        users 
    ON 
        complaints.maintenance_staff = users.user_id 
    WHERE 
        complaints.complaint_id = '$complaint_id'
";
$result_complaint = $conn->query($sql_complaint);
$complaint = $result_complaint->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Complaint Status</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&amp;display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css"> 
    <link rel="stylesheet" href="css/sidebar.css">
    <style>

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #eef1f6;
        }

        .hero {
            background-image: url('newsheader.svg');
            background-size: cover;
            background-position: center;
            height: 200px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: whitesmoke;
            text-align: center;
            position: relative;
        }

        .hero:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
        }

        .hero h2 {
            font-size: 48px;
            font-weight: bold;
            margin: 0;
            z-index: 2;
            position: relative;
        }

        .main-content {
            padding: 40px;
            margin: auto;
            max-width: 1000px; /* Make the container wider */
        }

        .form-container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }

        .form-container h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            font-weight: bold;
            color: #333;
        }

.form-group .value {
    display: block;
    padding: 10px;
    background-color: #f0f0f0;
    border-radius: 4px;
    border: 1px solid #ccc;
}

        .form-group .image-container img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

.status {
   display: inline-block;
   padding: 5px 10px;
   border-radius: 4px;
   color: white;
   font-weight: bold;
}

.status.in-progress {
    background-color: #ff9800;
}


.form-actions {
    display: flex;
    justify-content: flex-end;
}
        .approval-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .approve-button, .reject-button {
            padding: 10px 20px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            color: white;
        }
        .approve-button {
            background-color: green;
        }
        .reject-button {
            background-color: red;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            width: 80%;
            max-width: 400px;
            text-align: center;
        }
        .modal-content h3 {
            color: #333;
            font-size: 24px;
        }
        .modal-content button {
            padding: 10px 20px;
            margin-top: 20px;
            border: none;
            background-color: #0a0a5b;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
    <script defer src="js/sidebar.js"></script>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="hero">
        <h2>Pending</h2>
    </div>

    <div class="main-content">
        <div class="form-container">
            <h2>Complaint Form Status</h2>
            <div class="form-group">
                <label>Title:</label>
                <span class="value"><?php echo htmlspecialchars($complaint['title']); ?></span>
            </div>
            <div class="form-group">
                <label>Complaint Type:</label>
                <span class="value"><?php echo htmlspecialchars($complaint['complaint_type']); ?></span>
            </div>
            <div class="form-group">
                <label>Description:</label>
                <span class="value"><?php echo htmlspecialchars($complaint['description']); ?></span>
            </div>
            <div class="form-group">
                <label>Evidence:</label>
                <div class="image-container">
                    <?php if (!empty($complaint['evidence'])): ?>
                        <img src="<?php echo htmlspecialchars($complaint['evidence']); ?>" alt="Uploaded picture of the issue" width="600" height="400"/>
                    <?php else: ?>
                        <p>No evidence uploaded.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <label>Task Assigned To:</label>
                <span class="value">
                    <?php 
                    echo !empty($complaint['maintenance_staff']) ? htmlspecialchars($complaint['maintenance_staff']) : "Not assigned yet.";
                    ?>
                </span>
            </div>

            <div class="form-group">
                <label>Approval:</label> 
                <div class="approval-buttons">
                    <button class="approve-button" onclick="showApproveModal()">Approve</button>
                    <button class="reject-button" onclick="showRejectModal()">Reject</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div class="modal" id="approveModal">
        <div class="modal-content">
            <h3>Confirm Approval</h3>
            <p>Are you sure you want to approve this complaint?</p>
            <button onclick="approveComplaint(<?php echo $complaint['complaint_id']; ?>)">Yes</button>
            <button onclick="closeApproveModal()">Cancel</button>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal" id="rejectModal">
        <div class="modal-content">
            <h3>Provide Explanation for Rejection</h3>
            <form action="reject_complaint.php" method="POST">
                <input type="hidden" name="complaint_id" value="<?php echo $complaint['complaint_id']; ?>">
                <div class="form-group">
                    <label for="explanation">Explanation:</label>
                    <textarea id="explanation" name="explanation" rows="4" required></textarea>
                </div>
                <button type="submit">Submit Rejection</button>
                <button type="button" onclick="closeRejectModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function goBack() {
            window.history.back();
        }
        function showApproveModal() {
            document.getElementById('approveModal').style.display = 'flex';
        }
        function closeApproveModal() {
            document.getElementById('approveModal').style.display = 'none';
        }
        function showRejectModal() {
            document.getElementById('rejectModal').style.display = 'flex';
        }
        function closeRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
        }
        function approveComplaint(complaintId) {
            window.location.href = `assign_complaint_admin.php?complaint_id=${complaintId}`;
        }
    </script>
</body>
</html>
