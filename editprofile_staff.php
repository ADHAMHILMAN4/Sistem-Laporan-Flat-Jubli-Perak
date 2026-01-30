<?php
session_start();
include 'db.php'; 

// Ensure the user is a maintenance staff member
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'maintenance_staff') {
    header("Location: no_permission.php");
    exit();
}

$maintenance_staff_id = $_SESSION['user_id'];
$error = "";
$success = "";

// Fetch maintenance staff data
$sql = "SELECT u.name, u.email, sd.phone_number, sd.profile_picture 
        FROM users u 
        LEFT JOIN staff_details sd ON u.user_id = sd.staff_id 
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maintenance_staff_id);
$stmt->execute();
$result = $stmt->get_result();
$staff = $result->fetch_assoc();

// Handle case when no data is found
if (!$staff) {
    $error = "Staff details not found. Please contact the administrator.";
    $staff = [
        'name' => '', 
        'email' => '', 
        'phone_number' => '', 
        'profile_picture' => 'userprofile_image/profile-circle.svg'
    ];
}

// Update staff data
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone_number = $_POST['phone_number'];
    $profilePicture = $staff['profile_picture'];

    // Handle profile picture upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
        $targetDir = "userprofile_image/";
        $targetFile = $targetDir . basename($_FILES["profile_picture"]["name"]);
        $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        $check = getimagesize($_FILES["profile_picture"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $targetFile)) {
                $profilePicture = $targetFile;
            } else {
                $error = "Sorry, there was an error uploading your file.";
            }
        } else {
            $error = "File is not an image.";
        }
    }

    // Update users table
    $sql_users = "UPDATE users SET name = ?, email = ? WHERE user_id = ?";
    $stmt_users = $conn->prepare($sql_users);
    $stmt_users->bind_param("ssi", $name, $email, $maintenance_staff_id);

    // Update staff_details table
    $sql_staff = "UPDATE staff_details SET phone_number = ?, profile_picture = ? WHERE staff_id = ?";
    $stmt_staff = $conn->prepare($sql_staff);
    $stmt_staff->bind_param("ssi", $phone_number, $profilePicture, $maintenance_staff_id);

    if ($stmt_users->execute() && $stmt_staff->execute()) {
        $success = true;
        $_SESSION['name'] = $name; // Update the session name
        $staff['name'] = $name;
        $staff['email'] = $email;
        $staff['phone_number'] = $phone_number;
        $staff['profile_picture'] = $profilePicture;
    } else {
        $error = "Error updating profile: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Edit Staff Profile</title>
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


.profile-header {
    display: flex;
    flex-direction: column; /* Stack items vertically */
    align-items: flex-start; /* Align items to the left */
    padding: 20px;
    background-color: #fff;
    border-radius: 4px;
    margin-top: 10px;
    margin-bottom: 30px;
    border: 1px solid #e0e0e0;
}

.greeting {
    font-size: 1.5rem;
    font-weight: bold;
    margin-bottom: 5px; /* Add spacing between welcome and date-time */
}
.datetime {
    font-size: 1rem;
    color: #555;
}

        .profile-card {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            margin-top: 20px;
        }

        .profile-card img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;

        }

        .profile-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .profile-info .name {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .profile-info .email {
            color: #555;
            font-style: italic;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .save-btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #4CAF50;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 20px;
        }

        .save-btn:hover {
            background-color: #45a049;
        }

        .error {
            color: red;
        }

        .success {
            color: green;
        }

.profile-image-container {
    position: relative;
    width: 100px;
    height: 100px;
    border-radius: 50%;
    display: inline-block;
    cursor: pointer;
}

.profile-image-container:hover {
    transform: scale(1.05); /* Slightly enlarge on hover */
}

.profile-image-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}


.edit-icon-overlay {
    position: absolute;
    bottom: 5px; /* Adjusted for better visibility */
    right: 5px; /* Adjusted for better visibility */
    background: rgba(0, 0, 0, 0.6);
    color: whitesmoke;
    border-radius: 50%;
    padding: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    opacity: 1; /* Set to 1 to always be visible */
}

.email-section {
    margin-top: 20px;
    background-color: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.email-item {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
    margin-top: 20px;
}

.email-item .icon {
    margin-right: 10px;
    color: #007bff; /* Change icon color */
}

.email-item input {
    flex-grow: 1;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
    transition: border-color 0.3s;
}

.email-item input:focus {
    border-color: #007bff; /* Change border color on focus */
}

#editPicBtn {
    background-color: #007bff; /* Bootstrap primary color */
    color: #fff; /* White text color */
    padding: 10px 15px; /* Vertical and horizontal padding */
    border: none; /* Remove default border */
    border-radius: 5px; /* Rounded corners */
    cursor: pointer; /* Pointer cursor on hover */
    font-size: 1rem; /* Font size */
    transition: background-color 0.3s, transform 0.2s; /* Smooth transition for hover effects */
    display: inline-flex; /* Align icon and text */
    align-items: center; /* Center items vertically */
}

#editPicBtn:hover {
    transform: translateY(-2px); /* Slight lift effect on hover */
}

#editPicBtn:focus {
    outline: none; /* Remove default outline */
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.5); /* Add a focus ring */
}

/* Modal Styles */
.modal {
    display: none; /* Hidden by default */
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    background-color: rgba(0, 0, 0, 0.6); /* Black background with opacity */
    backdrop-filter: blur(5px); /* Blur effect for the background */
}

.modal-content {
    background-color: #fff;
    margin: 10% auto; /* Decreased to make it closer to the bottom */
    padding: 20px 30px;
    border: none;
    border-radius: 10px;
    width: 30%; /* Made the modal a bit wider for better proportion */
    text-align: center;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Soft shadow for depth */
    animation: slideDown 0.4s ease-out; /* Slide down animation */
}


@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal .close {
    color: #555;
    font-size: 24px;
    font-weight: bold;
    position: absolute;
    top: 10px;
    right: 15px;
    cursor: pointer;
    transition: color 0.3s;
}

.modal .close:hover,
.modal .close:focus {
    color: #000;
}

.modal p {
    font-size: 1.2rem;
    color: #333;
    margin-top: 20px;
    margin-bottom: 20px; /* Added spacing between text and button */
    font-family: 'Roboto', sans-serif;
}

.modal-content .success-icon {
    font-size: 130px; /* Increased size for a bigger icon */
    color: #4CAF50; /* Ensure the color remains green */
    margin-bottom: 15px; /* Maintain spacing below the icon */
}


.modal button {
    margin-top: 20px; /* Additional spacing above the button */
    background-color: #007bff;
    color: #fff;
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1rem;
    transition: background-color 0.3s;
}

.modal button:hover {
    background-color: #0056b3;
}

.modal-content .success-message {
    font-size: 1.5rem; /* Slightly larger font for emphasis */
    font-weight: bold; /* Make it bold */
    color: #4CAF50 !important; /* Force green color */
    margin-top: 10px; /* Add spacing above the message */
    margin-bottom: 15px; /* Add spacing below the message */
    font-family: 'Roboto', sans-serif;
}
    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>
    
    <div class="main-content"> 
        <div class="container">
            <div class="profile-header">
                <div class="greeting">Welcome, <?php echo htmlspecialchars($staff['name']); ?>!</div>
                <div class="datetime" id="datetime"></div>
            </div>

            <?php if ($error) echo "<p class='error'>$error</p>"; ?>
            

            <form action="editprofile_staff.php" method="POST" enctype="multipart/form-data">
                <div class="profile-card">
                    <div class="profile-image-container">
                        <div class="edit-icon-overlay" id="editPicOverlay">
                            <i class="fas fa-edit"></i>
                        </div>
                        <img id="profileImage" src="<?php echo $staff['profile_picture'] ? htmlspecialchars($staff['profile_picture']) : 'userprofile_image/profile-circle.svg'; ?>" alt="Profile Picture">
                    </div>
                    <div class="profile-info">
                        <div class="name"><?php echo htmlspecialchars($staff['name']); ?></div>
                        <div class="email"><?php echo htmlspecialchars($staff['email']); ?></div>
                    </div>
                    <input type="file" id="profilePicInput" name="profile_picture" accept="image/*" hidden>
                </div>

                <div class="form">
                    <div class="form-group">
                        <label for="name">Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($staff['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone_number">Phone Number:</label>
                        <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($staff['phone_number']); ?>" pattern="^\+60\d{9,10}$" title="Format: +60XXXXXXXXX" required>
                    </div>
                    <div class="email-section">
                        <h3>Email Address</h3>
                        <div class="email-item">
                            <div class="icon">
                               <i class="fas fa-envelope"></i>
                            </div>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($staff['email']); ?>" readonly>
                        </div>
                    </div>

                    <button type="submit" class="save-btn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Success Modal -->
<div id="successModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <p class="success-message">Successful!</p> <!-- Added success message -->
        <p>Profile updated successfully</p>
        <button onclick="closeModal()">Close</button>
    </div>
</div>

    <?php include 'footer_staff.php'; ?>
  

    <script>
        // Real-time date and time update
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
            };
            document.getElementById('datetime').innerText = now.toLocaleDateString('en-US', options);
        }
        
        setInterval(updateDateTime, 1000);
        updateDateTime();

        document.getElementById('editPicOverlay').addEventListener('click', () => {
            document.getElementById('profilePicInput').click();
        });

        document.getElementById('profilePicInput').addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (file) {
                document.getElementById('profileImage').src = URL.createObjectURL(file);
            }
        });

            // Modal JavaScript
    const modal = document.getElementById('successModal');
    const closeBtn = document.querySelector('.modal .close');

    // Show the modal if the profile update was successful
    <?php if ($success): ?>
        modal.style.display = 'block';
    <?php endif; ?>

    // Close the modal when the "X" is clicked
    closeBtn.onclick = function () {
        modal.style.display = 'none';
    };

    function closeModal() {
        modal.style.display = 'none';
    }


    // Close the modal when clicking outside the modal content
    window.onclick = function (event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    };
    </script>
</body>
</html>
