<?php
session_start();
include 'db.php';
$modal_display = false; // Initialize the modal display flag

// Fetch maintenance staff from the database
$maintenance_staff_list = [];
$sql = "SELECT user_id, name FROM users WHERE role = 'maintenance_staff'";
if ($result = $conn->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $maintenance_staff_list[] = $row;
    }
    $result->free();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign'])) {
    // Get the complaint ID and selected maintenance staff
    $complaint_id = $_POST['complaint_id'];
    $maintenance_staff_id = $_POST['maintenance_staff'];

    // Prepare SQL to update the maintenance_staff_id and status
    $sql_update = "UPDATE complaints SET maintenance_staff = ?, status = 'in_progress' WHERE complaint_id = ?";

    // Prepare the statement to prevent SQL injection
    if ($stmt = $conn->prepare($sql_update)) {
        $stmt->bind_param('ii', $maintenance_staff_id, $complaint_id); // 'ii' stands for two integers
        if ($stmt->execute()) {
            // Redirect to the same page with the complaint_id and modal=success
            header("Location: assign_complaint_admin.php?complaint_id=" . $complaint_id . "&modal=success");
            exit();
        } else {
            echo "Error updating record: " . $conn->error;
        }
        $stmt->close();
    } else {
        echo "Error preparing statement: " . $conn->error;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Assign Staff</title>
    <link rel="stylesheet" href="css/emergency_directory.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css"> 
    <link rel="stylesheet" href="css/sidebar.css"> 
    <script defer src="js/sidebar.js"></script>

    <style>

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #eef1f6;
        }

        .main-content {
            padding: 40px;
            margin: auto;
            min-height: 800px;
        }

.tabs {
    display: flex;
    justify-content: space-around;
    margin-bottom: 20px;
    border-bottom: 2px solid #ccc;
}

.tabs a {
    padding: 10px 20px;
    text-decoration: none;
    color: #333;
    font-weight: 500;
    border-bottom: 2px solid transparent;
    cursor: pointer;
}

.tabs a.active {
    border-bottom: 2px solid #0a0a5b;
    color: #0a0a5b;
}


.directory-list {
    margin-top: 20px;
}

.directory-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border: 1px solid #ddd;
    margin-bottom: 10px;
    border-radius: 5px;
}

.directory-item p {
    margin: 0;
}

.directory-item a {
    color: #192653;
    font-size: 1.2rem;
    text-decoration: none;
}


.content-wrapper {
    display: flex;
    justify-content: space-between;
    margin-top: 20px;
}

.content {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 2px;
            border: 1px solid #e0e0e0;
        }
        .content h3 {
            margin-top: 0;
        }
        .content select, .content input[type="radio"], .content button {
            display: block;
            margin: 10px 0;
        }
        .content select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            appearance: none;
            background-color: #fff;
            background-image: url('data:image/svg+xml;utf8,<svg fill="none" height="24" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg"><polyline points="6 9 12 15 18 9"></polyline></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 16px 16px;
        }
        .content select:focus {
            border-color: #007bff;
            outline: none;
        }
        .content label {
            display: flex;
            align-items: center;
            margin: 10px 0;
        }
        .content label input {
            margin-right: 10px;
        }
        .content .button-group {
            display: flex;
            justify-content: flex-start;
            gap: 10px;
        }
        .content button {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .content .assign-btn {
            background-color: #007bff;
            color: white;
        }
        .content .cancel-btn {
            background-color: #f5f5f5;
            color: black;
            border: 1px solid #ccc;
        }  background-color: #c7d2fe;
        }


.header-content {
    display: flex;
    align-items: center;
    gap: 10px; /* Adjust spacing between image and text */
}
        /* Modal styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
        }

        .modal-content {
            background-color: #fff;
            margin: 15% auto;
            padding: 20px;
            border-radius: 8px;
            width: 300px;
            text-align: center;
        }

        .modal-content button {
            margin-top: 15px;
            padding: 10px 20px;
        }

        .modal-content .fas {
            color: green;
            font-size: 130px;
        }

        /* Modal continue button styling */
        .modal-content button {
            background-color: #007bff; 
            color: white;              /* White text */
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 5px;        /* Rounded corners */
            cursor: pointer;
            transition: background-color 0.3s ease; /* Smooth transition for hover */
        }

        .modal-content button:hover {
            background-color: #0056b3;
        }

        .custom-divider {
            border-top: 1px solid #ccc;
            margin: 30px 0;
        }

    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>


    <div class="main-content">
        <header>
            <h2>Add Staff</h2>
        </header>
        <div class="custom-divider"></div>

        <div class="content">
            <h3>Select staff</h3>
            <form id="assignForm" action="assign_complaint_admin.php" method="POST">
                <input type="hidden" name="complaint_id" value="<?php echo $_GET['complaint_id']; ?>"> <!-- Pass complaint ID -->
                <select name="maintenance_staff" required>
                    <option value="" disabled selected>Select Staff</option>
                    <?php foreach ($maintenance_staff_list as $staff): ?>
                        <option value="<?php echo htmlspecialchars($staff['user_id']); ?>">
                            <?php echo htmlspecialchars($staff['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="button-group">
                    <button type="submit" name="assign" class="assign-btn">Assign</button>

                    <button type="button" class="cancel-btn" onclick="goBack()">Cancel</button>
                </div>
            </form>
        </div>
    </div>


    <!-- Modal for success -->
    <?php if (isset($_GET['modal']) && $_GET['modal'] == 'success'): ?>
        <div id="successModal" class="modal" style="display: block;">
            <div class="modal-content">
                <i class="fas fa-check-circle"></i>
                <h3>Complaint Assigned</h3>
                <p>The complaint has been assigned to the maintenance staff successfully. Please wait for them to finish.</p>
                <button onclick="redirectToViewComplaint()">Continue</button>
            </div>
        </div>
    <?php endif; ?>

    <?php include('footer_admin.php'); ?>
    <script>
        function redirectToViewComplaint() {
            // Hide the modal
            document.getElementById('successModal').style.display = 'none';
            // Redirect to view_complaint_admin.php
            window.location.href = "view_complaint_admin.php";
        }

        // Go Back Function
        function goBack() {
            window.history.back();
        }
    </script>
</body>
</html>
