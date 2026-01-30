<?php
// Include database connection
include('db.php');

$message = '';
$reset_token = $_GET['token'] ?? '';

if ($reset_token) {
    // Check if the token exists in the database
    $stmt = $conn->prepare("SELECT * FROM users WHERE reset_token = ?");
    $stmt->bind_param("s", $reset_token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Check if the token has expired
        $current_time = date('Y-m-d H:i:s');
        if ($user['reset_token_expiration'] > $current_time) {
            // Token is valid, show reset password form
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $new_password = $_POST['password'];
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                // Update the user's password in the database
                $stmt_update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiration = NULL WHERE reset_token = ?");
                $stmt_update->bind_param("ss", $hashed_password, $reset_token);
                $stmt_update->execute();

                $message = 'Your password has been updated successfully!';
            }
        } else {
            // Token has expired
            $message = 'The reset token has expired. Please request a new password reset link.';
        }
    } else {
        // Invalid token
        $message = 'Invalid or expired token.';
    }

    // Close statement
    $stmt->close();
} else {
    $message = 'No reset token provided.';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container">
        <h2>Reset Your Password</h2>
        <?php if ($message): ?>
            <div class="alert alert-info"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (!$message || strpos($message, 'reset token has expired') === false): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
