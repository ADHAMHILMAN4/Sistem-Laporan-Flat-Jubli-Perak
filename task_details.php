<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

if (!isset($_GET['complaint_id']) || empty($_GET['complaint_id'])) {
    echo "<script>alert('Complaint ID is missing or invalid.'); window.location.href = 'view_tasks.php';</script>";
    exit();
}

$complaint_id = $_GET['complaint_id'];
$sql_complaint = "SELECT * FROM complaints WHERE complaint_id = ?";
$stmt = $conn->prepare($sql_complaint);
$stmt->bind_param("i", $complaint_id);
$stmt->execute();
$result_complaint = $stmt->get_result();
$complaint = $result_complaint->fetch_assoc();

if (!$complaint) {
    echo "<script>alert('No complaint found with the given ID.'); window.location.href = 'view_tasks.php';</script>";
    exit();
}

$success = false; // Default: modal does not show

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['complaint_id']) && is_numeric($_POST['complaint_id'])) {
        $complaint_id = intval($_POST['complaint_id']);
        $uploadFile = null;

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo "<script>alert('Picture is required. Please upload an image.');</script>";
} else {
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileMimeType = mime_content_type($_FILES['image']['tmp_name']);
    $fileExtension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($fileMimeType, $allowedMimeTypes) || !in_array($fileExtension, $allowedExtensions)) {
        echo "<script>alert('Invalid file type. Only JPG, PNG, and GIF images are allowed.');</script>";
        $uploadFile = null;
    } else {
        $uploadDir = 'staff_image/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $filename = uniqid('task_', true) . '.' . $fileExtension;
        $uploadFile = $uploadDir . $filename;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
            echo "<script>alert('Error uploading image. Please try again.');</script>";
            $uploadFile = null;
        }
    }
}


        if ($uploadFile) {
            $sql_update = "UPDATE complaints SET status = 'awaiting_approval', maintenance_task = ? WHERE complaint_id = ?";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("si", $uploadFile, $complaint_id);

            if ($stmt->execute()) {
                $success = true; // Set success flag
            } else {
                echo "<script>alert('Database update failed. Please try again.');</script>";
            }
        }
    } else {
        echo "<script>alert('Invalid complaint ID.');</script>";
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Task Details</title>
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
            max-width: 800px;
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
            height: auto;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        .finish-button {
            display: block;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            margin-top: 20px;
            text-align: center;
        }

        .finish-button:hover {
            background-color: #218838;
        }

        .upload-section input[type="file"] {
            display: block;
            margin-top: 10px;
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

    <div class="hero">
        <h2>Task Details</h2>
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
                        <img src="<?php echo htmlspecialchars($complaint['evidence']); ?>" alt="Evidence">
                    <?php else: ?>
                        <p>No evidence uploaded.</p>
                    <?php endif; ?>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="complaint_id" value="<?php echo htmlspecialchars($complaint_id); ?>">
<div class="upload-section">
    <label>Upload Picture:</label>
    <input type="file" name="image" accept="image/jpeg, image/png, image/gif" required>
</div>

                <button type="submit" class="finish-button">Finish</button>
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
        <p>Task updated successfully</p>
        <button onclick="closeModal()">Close</button>
    </div>
</div>

<script>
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
    redirectToTasks();
};

function closeModal() {
    redirectToTasks();
}

// Close the modal when clicking outside the modal content
window.onclick = function (event) {
    if (event.target == modal) {
        redirectToTasks();
    }
};

// Function to redirect to view_tasks.php
function redirectToTasks() {
    window.location.href = 'view_tasks.php';
}

document.querySelector('form').addEventListener('submit', function (e) {
    const fileInput = document.querySelector('input[name="image"]');
    const file = fileInput.files[0];

    if (!file) {
        e.preventDefault();
        alert('Picture is required. Please upload an image.');
        return;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!allowedTypes.includes(file.type)) {
        e.preventDefault();
        alert('Invalid file type. Only JPG, PNG, and GIF images are allowed.');
    }

    const maxFileSize = 5 * 1024 * 1024; // 5 MB
    if (file.size > maxFileSize) {
        e.preventDefault();
        alert('File is too large. Maximum size allowed is 5 MB.');
    }
});



</script>
</body>
</html>
