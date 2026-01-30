<?php
include('db.php');
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();
if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}
// Check if the user is an admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $role = $_POST['role'];
    $unit = $_POST['unit'] ?? null; // Get the unit number if provided
    $access_code = rand(100000, 999999); // Generate a 6-digit access code

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
    } else {
        $conn->begin_transaction(); // Start a transaction

        try {
            // Insert new user into the `users` table (is_verified = 0 by default)
            $stmt = $conn->prepare("INSERT INTO users (email, role, verification_code, is_verified) VALUES (?, ?, ?, 0)");
            $stmt->bind_param("ssi", $email, $role, $access_code);

            if ($stmt->execute()) {
                $user_id = $stmt->insert_id; // Get the inserted user ID

                // If the role is 'resident', insert unit details into the `resident_details` table
                if ($role === 'resident' && $unit) {
                    $residentStmt = $conn->prepare("INSERT INTO resident_details (user_id, unit) VALUES (?, ?)");
                    $residentStmt->bind_param("is", $user_id, $unit);
                    $residentStmt->execute();
                    $residentStmt->close();
                }
            } else {
                throw new Exception("Error inserting user: " . $stmt->error);
            }

            $stmt->close();

            // Commit the transaction
            $conn->commit();

            // Send access code to the user's email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'adhamhilman26@gmail.com';
                $mail->Password = 'wnds okgp avbd eufm';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('adhamhilman26@gmail.com', 'Flat Jubli Perak System');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Access Code for Registration';
                $mail->Body = "Your access code is: <strong>$access_code</strong>";

                $mail->send();
                $message = "Access code sent to $email successfully!";
            } catch (Exception $e) {
                $message = "Failed to send access code. Error: {$mail->ErrorInfo}";
            }
        } catch (Exception $e) {
            // Rollback the transaction if an error occurs
            $conn->rollback();
            $message = $e->getMessage();
        }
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
    <title>Add New User</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&amp;display=swap" rel="stylesheet"/>

    <!-- Link to your external CSS files for header and sidebar -->
    <link rel="stylesheet" href="css/header.css"> <!-- Link to header CSS -->
    <link rel="stylesheet" href="css/sidebar.css"> <!-- Link to sidebar CSS -->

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

        .form-container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 2px;
            border: 1px solid #e0e0e0;
        }

        .form-container h3 {
            margin-top: 0;
            font-size: 22px;
            color: #333;
            font-weight: bold;
            text-align: center;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #555;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: #007bff;
            outline: none;
        }

        .unit-field {
            display: none;
        }

        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            font-size: 16px;
            color: white;
            background-color: #007bff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            text-transform: uppercase;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .alert {
            text-align: center;
            margin-top: 20px;
            padding: 12px;
            border: 1px solid #d4edda;
            border-radius: 5px;
            background-color: #d4edda;
            color: #155724;
            font-weight: bold;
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
            <h2>Add New User</h2>
        </header>
        <div class="custom-divider"></div>

        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <input type="email" name="email" class="form-control" placeholder="User Email" required>
                </div>
                <div class="form-group">
                    <select name="role" id="role" class="form-control" required onchange="toggleUnitField()">
                        <option value="" disabled selected>Select Role</option>
                        <option value="resident">Resident</option>
                        <option value="maintenance_staff">Maintenance Staff</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group unit-field" id="unit-field">
                    <input type="text" name="unit" class="form-control" placeholder="Enter Resident Unit">
                </div>
                <button type="submit" class="btn btn-primary">Send Access Code</button>
                <?php if ($message): ?>
                    <div class="alert alert-success mt-3"><?php echo $message; ?></div>
                <?php endif; ?>
            </form>
        </div>
    </div>

        <?php include('footer_admin.php'); ?>

    <script>

        function toggleUnitField() {
            const roleSelect = document.getElementById('role');
            const unitField = document.getElementById('unit-field');

            if (roleSelect.value === 'resident') {
                unitField.style.display = 'block';
            } else {
                unitField.style.display = 'none';
            }
        }

        document.querySelector('form').addEventListener('submit', function (e) {
        const role = document.getElementById('role').value;
        const unitField = document.getElementById('unit-field');
        const unit = document.querySelector('[name="unit"]').value;

        if (role === 'resident' && !unit) {
            alert('Please enter the resident unit.');
            e.preventDefault(); // Prevent form submission
        }
    });

    </script>
</body>
</html>
