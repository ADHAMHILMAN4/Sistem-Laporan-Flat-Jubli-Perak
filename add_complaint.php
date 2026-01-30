<?php 
include('db.php');
session_start();

if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

$message = '';
$success_message = '';

if (!isset($_SESSION['user_id'])) {
    die("User not logged in. Please log in first.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $title = $_POST['title'];
    $complaint_type = $_POST['type'];
    $description = $_POST['description'];
    $status = 'pending';
    $evidence = null; // Default to null for no picture.

    if (isset($_FILES['upload-picture']) && $_FILES['upload-picture']['error'] === 0) {
        $fileType = mime_content_type($_FILES['upload-picture']['tmp_name']);
        $fileExtension = strtolower(pathinfo($_FILES['upload-picture']['name'], PATHINFO_EXTENSION));
        $allowedTypes = ['image/jpeg', 'image/png'];
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        $maxFileSize = 5 * 1024 * 1024; // 5 MB

        if (in_array($fileType, $allowedTypes) && in_array($fileExtension, $allowedExtensions) && $_FILES['upload-picture']['size'] <= $maxFileSize) {
            $uploadDir = 'complaint_image/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = uniqid('complaint_', true) . '.' . $fileExtension;
            $evidence = $uploadDir . $fileName;
            if (!move_uploaded_file($_FILES['upload-picture']['tmp_name'], $evidence)) {
                $message = "Failed to upload the file.";
                $evidence = null; // Reset evidence to null if upload fails.
            }
        } else {
            $message = "Invalid file! Only JPG and PNG files under 5 MB are allowed.";
            $evidence = null; // Reset evidence to null for invalid files.
        }
    }

    // Insert data into the database
    if (empty($message)) {
        $stmt = $conn->prepare("INSERT INTO complaints (user_id, title, complaint_type, description, status, created_at, evidence) 
            VALUES (?, ?, ?, ?, ?, NOW(), ?)");
        
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        // Bind parameters with `null` for evidence if no file is uploaded
        $stmt->bind_param("isssss", $user_id, $title, $complaint_type, $description, $status, $evidence);

        if ($stmt->execute()) {
            $success_message = "Complaint submitted successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();
        $conn->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image">
    <title>Add Complaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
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
            padding: 0 20px;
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

header {
    text-align: center;
}

header h2 {
    font-size: 24px;
    font-weight: bold;
    color: #333;
}


.main-content.active {
    margin-left: 250px; /* Show content offset */
}

.main-content {
    margin-left: 0px;
    padding: 16px;
    transition: margin-left 0.3s ease;
}

.dashboard-welcome-section {
    margin-bottom: 20px;
}

.welcome-section h2 {
    font-size: 36px;
    margin: 0;
}

.content-wrapper {
    display: flex;
    justify-content: space-between;
    margin-top: 20px;
}

.form-container {
    background-color: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    margin: 20px auto;
}

.form-container h2 {
    margin-top: 20px;
}

.form-group {
    margin: 30px;
}

.form-group label {
    font-size: 16px;
    color: #333;
    margin-bottom: 8px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.form-group textarea {
    min-height: 150px;
    resize: vertical; /* Allow resizing vertically */
    margin-bottom: 20px;
}

.form-group .upload-container {
    display: flex;
    align-items: center;
}

.form-group .upload-container input[type="file"] {
    display: none;
}

.upload-container label {
    border: 1px dashed #0a0a5b;
    padding: 10px;
    text-align: center;
    color: #0a0a5b;
    cursor: pointer;
}

.form-group .upload-container label {
    background-color: #e0e0e0;
    padding: 10px 20px;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
}

.form-group .upload-container label i {
    margin-right: 10px;
}

.form-group .upload-container span {
    margin-left: 10px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
}

.form-actions button {
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    margin-left: 10px;
}

.form-actions .submit-btn {
    background-color: #0a0a5b;
    color: white;
}

.form-actions .submit-btn:hover {
    background-color: #0b0b6d;
    transition: background-color 0.3s ease;
}


.form-actions .cancel-btn {
    background-color: white;
    color: #0a0a5b;
    border: 1px solid #0a0a5b;
}

.sidebar-toggle {
    transform: translateX(-250px);
}

.main-content-toggle {
    margin-left: 0;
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
    padding: 40px;
    border-radius: 4px;
    width: 100%;
    max-width: 400px;
    text-align: center;
}

.modal-content h3 {
    color: #333;
    font-size: 24px;
    margin-bottom: 20px;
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

.custom-divider {
    border-top: 1px solid #ccc;
    margin: 30px 0;
}

    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="hero">
        <h2>Complaint Page</h2>
    </div>
    <div class="main-content">
    <header>
            <h2>Complaint Form</h2>
    </header>
        <div class="form-container">
            <h2>We are here to assist you!</h2>
            <p>Please complete the form below for your complaints.</p>
            <div class="custom-divider"></div>

            <?php if ($message): ?>
                <p style="color:red;"><?php echo $message; ?></p>
            <?php endif; ?>

            <form id="complaintForm" action="add_complaint.php" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Title:</label>
                    <input id="title" name="title" placeholder="Complaint Title" type="text" required minlength="1" maxlength="100" />
                </div>
                <div class="form-group">
                    <label for="type">Complaint Type:</label>
                    <select id="type" name="type" required>
                        <option value="" disabled selected>Select Type</option>
                        <option value="noise">Noise</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="security">Security</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="description">Describe the issue:</label>
                    <textarea id="description" name="description" placeholder="Provide a detailed description..." required minlength="1" maxlength="255"></textarea>
                </div>
                <div class="form-group">
                    <label>Upload a Picture:</label>
                    <div class="upload-container">
                        <label for="upload-picture">
                            <i class="fas fa-upload"></i> Choose File
                        </label>
                        <input id="upload-picture" name="upload-picture" type="file" accept="image/*" onchange="updateFileName()" /> 
                        <span id="file-name">No file chosen</span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="submit-btn">Submit</button>
                    <button type="button" class="cancel-btn" onclick="window.location.href='complaint_main.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="successModal" class="modal">
        <div class="modal-content">
            <h3>Complaint Submitted</h3>
            <p>Thank you for filing a complaint with us! We will review the complaint and contact you if necessary.</p>
            <button onclick="window.location.href='dashboard_resident.php'">Continue</button>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        function showSuccessModal() {
            document.getElementById("successModal").style.display = "flex";
        }

        document.getElementById("complaintForm").addEventListener("submit", function(event) {
                const fileInput = document.getElementById('upload-picture');
    if (fileInput.files.length > 0) {
        const file = fileInput.files[0];
        const allowedTypes = ['image/jpeg', 'image/png'];
        const maxFileSize = 5 * 1024 * 1024; // 5 MB

        if (!allowedTypes.includes(file.type) || file.size > maxFileSize) {
            event.preventDefault();
            alert('Invalid file! Only JPG and PNG files under 5 MB are allowed.');
            return;
        }
    }

            event.preventDefault();
            const formData = new FormData(this);
            fetch("add_complaint.php", {
                method: "POST",
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                if (data.includes("Complaint submitted successfully!")) {
                    showSuccessModal();
                } else {
                    alert("Error: " + data);
                }
            })
            .catch(error => console.error("Error:", error));
        });

        function updateFileName() {
            const fileInput = document.getElementById("upload-picture");
            const fileNameDisplay = document.getElementById("file-name");
            fileNameDisplay.textContent = fileInput.files.length > 0 ? fileInput.files[0].name : "No file chosen";
        }
    </script>
</body>
</html>
