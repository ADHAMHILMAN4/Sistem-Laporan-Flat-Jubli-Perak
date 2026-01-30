<?php
// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

// Database connection
include('db.php');

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];

    // Your database query to fetch user based on email
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Check if the user exists
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $reset_token = bin2hex(random_bytes(16)); // Generate a reset token
        $reset_token_expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Update the reset token and expiration time in the database
        $stmt_update = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiration = ? WHERE email = ?");
        $stmt_update->bind_param("sss", $reset_token, $reset_token_expiration, $email);
        $stmt_update->execute();

        // PHPMailer setup
        $mail = new PHPMailer(true);
        try {
            //Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'adhamhilman26@gmail.com';
                $mail->Password = 'wnds okgp avbd eufm';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;


            //Recipients
            $mail->setFrom('adhamhilman26@gmail.com', 'En. Adham');
            $mail->addAddress($email); // Add recipient's email

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset';
            $mail->Body    = 'Click <a href="http://localhost/fgps2/reset_password.php?token=' . $reset_token . '">here</a> to reset your password. This link will expire in 1 hour.';

            $mail->send();
            $message = 'Password reset link has been sent to your email address.';
        } catch (Exception $e) {
            $message = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        $message = 'No user found with that email address.';
    }
}

$conn->close();
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <!-- External Stylesheets -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet"> <!-- Poppins Font -->
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f4f4f4;
            margin: 0;
        }
        .form-container {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        .form-container h3 {
            text-align: center;
            margin-bottom: 20px;
        }
        .form-container .btn-custom {
            background-color: #0a0a45;
            color: white;
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border-radius: 25px;
            cursor: pointer;
        }
        .form-container .btn-custom:hover {
            background-color: #333;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h3>Forgot Your Password?</h3>
        <form action="forgot_password.php" method="POST">
            <div class="form-group">
                <label for="email">Enter your email address</label>
                <input type="email" name="email" class="form-control" id="email" placeholder="Email Address" required>
            </div>
            <button type="submit" class="btn-custom">Send Reset Link</button>
        </form>
        <?php if (isset($message)): ?>
            <div class="alert alert-danger mt-3"><?php echo $message; ?></div>
        <?php endif; ?>
    </div>
</body>
</html>
