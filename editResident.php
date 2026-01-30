<?php
include('db.php');

$message = ''; // Message placeholder
$formVisible = true; // Flag to control form visibility

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['user_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $unit = $_POST['unit'];
    $phone = $_POST['phone'];

    $sql = "UPDATE users u
            JOIN resident_details r ON u.user_id = r.user_id
            SET u.name = ?, u.email = ?, r.unit = ?, r.phone_number = ?
            WHERE u.user_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $name, $email, $unit, $phone, $userId);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $message = '<div class="alert alert-success text-center">
                            <i class="fas fa-check-circle" style="font-size: 130px; color: green;"></i><br>
                            <strong style="color: green; font-size: 24px;">Successful!</strong><br>
                            Resident details updated successfully
                        </div>';
            $formVisible = false; // Hide the form after successful update
        } else {
            $message = '<div class="alert alert-warning">No changes were made to the resident details.</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Error updating resident: ' . $stmt->error . '</div>';
    }
    
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Resident</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Checkmark Icon -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 50px;
        }
        .container {
            max-width: 800px;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        h2 {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin-bottom: 20px;
        }
        .btn-back {
            background-color: #007bff;
            color: white;
            font-size: 16px;
            border-radius: 5px;
            padding: 10px 20px;
            text-decoration: none;
        }
        .btn-back:hover {
            background-color: #0056b3;
        }
        .form-group label {
            font-size: 14px;
            font-weight: bold;
        }
        .form-control {
            border-radius: 5px;
            box-shadow: none;
            font-size: 14px;
        }
        .alert {
            font-size: 16px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 14px;
            color: #666;
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Header -->
    <h2 class="text-center mb-4">Update Resident</h2>

    <!-- Success/Error Message -->
    <?php echo $message; ?>

    <!-- Resident Update Form (only show if update hasn't been made yet) -->
    <?php if ($formVisible): ?>
        <form method="POST" action="">
            <input type="hidden" name="user_id" value="<?php echo $userId; ?>">

            <div class="form-group">
                <label for="name">Resident Name</label>
                <input type="text" id="name" name="name" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="unit">Unit</label>
                <input type="text" id="unit" name="unit" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Update Resident</button>
        </form>
    <?php endif; ?>

    <!-- Back to Manage Residents -->
    <div class="text-center mt-4">
        <a href="manage_resident.php?block=1&block_table=&search=&page=1" class="btn-back">Back to Manage Residents</a>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; 2025 Your University Health Center</p>
    </div>
</div>

<!-- Bootstrap JS & Dependencies -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>
</html>