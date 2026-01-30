<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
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
    <title>Task Status</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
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

        .form-group span.value {
            display: block;
            padding: 10px;
            background-color: #f9f9f9;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .form-group .image-container img {
            max-width: 100%;
            max-height: 400px;
            object-fit: contain;
            border-radius: 4px;
            border: 1px solid #ccc;
        }
    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="hero">
        <h2>Awaiting Approval Task</h2>
    </div>

    <div class="main-content">
        <div class="form-container">
            <h2>Complaint Form Status</h2>

            <!-- Title Section -->
            <div class="form-group">
                <label>Title:</label>
                <span class="value"><?php echo htmlspecialchars($complaint['title']); ?></span>
            </div>

            <!-- Complaint Type Section -->
            <div class="form-group">
                <label>Complaint Type:</label>
                <span class="value"><?php echo htmlspecialchars($complaint['complaint_type']); ?></span>
            </div>

            <!-- Description Section -->
            <div class="form-group">
                <label>Description:</label>
                <span class="value"><?php echo htmlspecialchars($complaint['description']); ?></span>
            </div>

            <!-- Evidence Section -->
            <div class="form-group">
                <label>Evidence:</label>
                <div class="image-container">
                    <?php if (!empty($complaint['evidence'])): ?>
                        <img src="<?php echo htmlspecialchars($complaint['evidence']); ?>" alt="Uploaded evidence">
                    <?php else: ?>
                        <span class="value">No evidence uploaded.</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Maintenance Staff Section -->
            <div class="form-group">
                <label>Task Assigned To:</label>
                <span class="value">
                    <?php echo !empty($complaint['maintenance_staff']) 
                        ? htmlspecialchars($complaint['maintenance_staff']) 
                        : "Not assigned yet."; ?>
                </span>
            </div>

            <!-- Maintenance Task Section -->
            <div class="form-group">
                <label>Maintenance Task:</label>
                <div class="image-container">
                    <?php if (!empty($complaint['maintenance_task'])): ?>
                        <img src="<?php echo htmlspecialchars($complaint['maintenance_task']); ?>" alt="Maintenance task image">
                    <?php else: ?>
                        <span class="value">No work progress yet.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
