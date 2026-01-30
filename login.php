<?php
// db.php - Include database connection
include('db.php');

// Start the session
session_start();

$message = '';

// Process the login form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Use prepared statements to prevent SQL injection
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if user exists
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Check if the account is verified
        if ($user['is_verified'] == 1) {
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Start session for user
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];

                // If the user is a resident, fetch and set the block information
                if ($user['role'] === 'resident') {
                    // Fetch the block info from the resident_details table
                    $stmt_block = $conn->prepare("SELECT unit FROM resident_details WHERE user_id = ?");
                    $stmt_block->bind_param("i", $user['user_id']);
                    $stmt_block->execute();
                    $result_block = $stmt_block->get_result();

                    if ($result_block->num_rows > 0) {
                        $block_info = $result_block->fetch_assoc();
                        $_SESSION['user_block'] = $block_info['unit']; // Store block info in session
                    }

                    $stmt_block->close();
                }

                // Redirect based on user role
                if ($user['role'] === 'admin') {
                    $_SESSION['admin_name'] = $user['name']; // Set admin's name in the session
                    header("Location: dashboard_admin.php"); // Admin dashboard
                }elseif ($user['role'] === 'resident') {
                    header("Location: dashboard_resident.php"); // Resident dashboard
                } elseif ($user['role'] === 'maintenance_staff'){
                    header("Location: features_staff.php"); // Maintenance Staff dashboard
                }
                exit(); // Exit after redirect
            } else {
                $message = "Invalid password!";
            }
        } else {
            $message = "Please verify your email address before logging in.";
        }
    } else {
        $message = "No user found with that email!";
    }

    // Close prepared statement
    $stmt->close();
}

// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Login</title>

    <!-- External Stylesheets -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet"> <!-- Poppins Font -->

    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Poppins', sans-serif;
        }

        .container {
            display: flex;
            height: 100vh;
        }

        .left-side, .right-side {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .left-side {
            background-color: #f8f9fa;
            padding: 20px;
        }

        .form-container {
            background: transparent;
            padding: 0;
            border-radius: 10px;
            max-width: 350px;
            width: 100%;
        }

        .login-title {
            text-align: center;
            margin-bottom: 1px;
            font-size: 48px;
            font-weight: bold;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 60px;
            font-size: 16px;
            color: gray;
        }

        .alert {
            text-align: center;
        }

        .right-side {
            background-image: url('flat3.jpg');
            background-repeat: no-repeat;
            background-position: center;
            background-size: cover;
        }

        .register-link {
            text-align: left;
            margin-top: 15px;
            font-size: 12px;
        }

        .forgot-password-link {
            text-align: left;
            margin-top: 15px;
            font-size: 12px;
        }

        /* Custom button styles */
        .btn-custom {
            background-color: black;
            color: white;
            border-radius: 25px;
            padding: 10px 20px;
        }

        .btn-custom:hover {
            background-color: #333;
            color: white;
        }

        /* Navbar Styling */
        .navbar {
            background-color: white;
            padding: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: black;
            border-bottom: 1px solid #000000;
        }

        .navbar-left, .navbar-right {
            display: flex;
            align-items: center;
        }

        #languageSelect {
            background-color: #FFFFFF;
            color: black;
            border: none;
            padding: 5px;
            margin-right: 10px;
            border-radius: 5px;
        }

        .btn-light {
            color: black;
            background-color: white;
            border-radius: 10px;
            padding: 5px 15px;
            border: 2px solid #000000;
        }
    </style>
</head>
<body>
    <!-- Top Taskbar -->
    <nav class="navbar">
        <div class="container-fluid">
            <div class="navbar-left"></div>
            <div class="navbar-right">
                <!-- Language Dropdown -->
                <select id="languageSelect" class="form-select">
                    <option value="en">English</option>
                    <option value="my">Malay</option>
                </select>
                <!-- Register Button -->
                <a href="register.php" class="btn btn-light">Register</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Left Side with Login Form -->
        <div class="left-side">
            <div class="form-container">
                <div class="login-title">Login</div>
                <div class="welcome-text">Welcome to Flat Jubli Perak Community!</div>
                <form method="POST" action="">
                    <div class="form-group">
                        <input type="email" name="email" class="form-control" placeholder="Email Address" required>
                    </div>
                    <div class="form-group">
                        <input type="password" name="password" class="form-control" placeholder="Password" required minlength="6" maxlength="15">
                    </div>
                    <div class="register-link">
                        Don't have an account? <a href="register.php">Register now!</a>
                    </div>
                    <div class="forgot-password-link">
                        <a href="forgot_password.php">Forgot Password?</a>
                    </div>
                    <button type="submit" class="btn btn-custom btn-block">Login</button>
                    <?php if ($message): ?>
                        <div class="alert alert-danger mt-3"><?php echo $message; ?></div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Right Side with Full Background Image -->
        <div class="right-side"></div>
    </div>

    <!-- Language Change Script -->
    <script src="js/translationsLogin.js"></script>
    <script>
        document.getElementById("languageSelect").addEventListener("change", function() {
            const selectedLanguage = this.value;
            updateLanguage(selectedLanguage);
        });
    </script>
</body>
</html>
