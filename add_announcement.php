<?php
include('db.php');
session_start();

if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

$fileUploadMessage = "";
$successMessage = ""; // Variable for displaying the modal message

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $target_block = $_POST['target_block'];
    $date = $_POST['date'];
    $author_id = $_SESSION['user_id'];

    $fileDestination = null;

if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
    $fileName = $_FILES['file']['name'];
    $fileTmpName = $_FILES['file']['tmp_name'];
    $fileType = mime_content_type($fileTmpName);
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // Allowed MIME types and file extensions
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($fileType, $allowedMimeTypes) && in_array($fileExtension, $allowedExtensions)) {
        $uploadDirectory = 'news_image/';
        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }

        $fileDestination = $uploadDirectory . basename($fileName);
        if (!move_uploaded_file($fileTmpName, $fileDestination)) {
            $fileUploadMessage = "Error uploading file.";
            $fileDestination = null;
        }
    } else {
        $fileUploadMessage = "Invalid file type. Only JPG, PNG, and GIF images are allowed.";
        $fileDestination = null;
    }
}


    $created_at = $updated_at = date('Y-m-d H:i:s');
    $is_published = 1;

    $sql = "INSERT INTO news (title, content, author_id, created_at, updated_at, is_published, image_path, target_block)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssisssss", $title, $content, $author_id, $created_at, $updated_at, $is_published, $fileDestination, $target_block);
        if ($stmt->execute()) {
            $successMessage = "Announcement added successfully";
        } else {
            $fileUploadMessage = "Error adding announcement: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $fileUploadMessage = "Error preparing the SQL statement.";
    }
    $conn->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Announcement</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css"> 
    <link rel="stylesheet" href="css/sidebar.css"> 
    <script defer src="js/add_announcement.js"></script>
    <script defer src="js/sidebar.js"></script>

    <style>

body {
    font-family: 'Roboto', sans-serif;
    margin: 0;
    padding: 0;
    background-color: #eef1f6;
}

.main-content {
    margin-left: 0px;
    padding: 16px;
    transition: margin-left 0.3s ease;
}

.form-container {
    background-color: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    margin: 20px auto;
}

.form-container h3 {
    margin-top: 0;
}

.form-container h2 {
    margin-top: 20px;
}

.custom-divider {
    border-top: 1px solid #ccc;
    margin: 30px 0;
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



.content {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            height: calc(100vh - 80px);
            box-sizing: border-box;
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


        .form-group input[type="checkbox"] {
            width: auto;
        }
        .form-group .upload-btn {
            display: flex;
            align-items: center;
        }
        .form-group .upload-btn input {
            display: none;
        }
        .form-group .upload-btn label {
            background-color: #0c0c5f;
            color: white;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: background-color 0.3s ease;
        }
        .form-group .upload-btn label i {
            margin-right: 10px;
        }
        .form-group .upload-btn label:hover {
            background-color: #0a0a4a;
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
            background-color: #0c0c5f;
            color: white;
        }
        .form-actions .cancel-btn {
            background-color: #ccc;
        }

.file-upload-message {
    margin-top: 8px;
    color: green; /* Or red for errors */
    font-size: 0.9rem;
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
            background-color: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            width: 80%;
            max-width: 400px;
            text-align: center;
        }

        .modal-content h3 {
    font-size: 1.5rem; /* Slightly larger font for emphasis */
    font-weight: bold; /* Make it bold */
    color: #4CAF50 !important; /* Force green color */
    margin-top: 10px; /* Add spacing above the message */
    margin-bottom: 15px; /* Add spacing below the message */
    font-family: 'Roboto', sans-serif;
        }

        /* Success icon styling */
        .modal-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        /* Success icon above the text */
        .success-icon {
            font-size: 130px;
            color: #4CAF50;
            margin-bottom: 20px; /* Space between icon and text */
        }

        /* Modal continue button styling */
        .modal-content button {
            padding: 10px 20px;
            margin-top: 20px;
            border: none;
            background-color: #0a0a5b;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }

        .modal-content button:hover {
            background-color: #0c0c8f;
        }

    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>
    

  <div class="main-content">
    <header>
            <h2>Add News</h2>
    </header>
        <div class="form-container">
            <h2>Create News</h2>
            <p>Please complete the form below for your news.</p>
            <div class="custom-divider"></div>

            <?php if ($fileUploadMessage): ?>
                <p style="color:red;"><?php echo $fileUploadMessage; ?></p>
            <?php endif; ?>
            <form id="announcementForm" action="add_announcement.php" method="POST" enctype="multipart/form-data">
                <!-- Form Fields -->
                <div class="form-group">
                    <label for="name">Title:</label>
                    <input id="name" name="title" type="text" required minlength="1" maxlength="100" />
                </div>
                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="content" required minlength="1" maxlength="255"></textarea>
                </div>
                <div class="form-group">
                    <label for="block">Target Block:</label>
                    <select id="block" name="target_block" required>
                        <option value="">Select Block</option>
                        <option value="1">Block 1</option>
                        <option value="2">Block 2</option>
                        <option value="3">Block 3</option>
                        <option value="4">Block 4</option>
                        <option value="5">Block 5</option>
                        <option value="6">Block 6</option>
                        <option value="7">Block 7</option>
                        <option value="8">Block 8</option>
                        <option value="9">Block 9</option>
                        <option value="10">Block 10</option>
                        <option value="11">Block 11</option>
                        <option value="12">Block 12</option>
                        <option value="13">Block 13</option>
                        <option value="0">All</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date">Date:</label>
                    <input id="date" name="date" type="date" required />
                </div>
                <div class="form-group">
                    <label for="file">Upload File:</label>
                    <input id="file" name="file" type="file" />
                </div>
                <div class="form-actions">
                    <button class="submit-btn" type="submit">Submit</button>
                    <button class="cancel-btn" type="button" onclick="window.location.href='newspage_admin.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>


    <!-- Success Modal -->
    <?php if (!empty($successMessage)): ?>
    <div id="successModal" class="modal" style="display: flex;">
        <div class="modal-content">
            <i class="fas fa-check-circle success-icon"></i> <!-- Tick icon above -->
            <h3>Successful!</h3>
            <p><?php echo $successMessage; ?></p>
            <button onclick="window.location.href='newspage_admin.php'">Continue</button>
        </div>
    </div>
    <?php endif; ?>


 <?php include('footer_admin.php'); ?> 
      <script>

document.getElementById('file').addEventListener('change', function (event) {
    const fileInput = event.target;
    const file = fileInput.files[0];


    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];

    if (!allowedTypes.includes(file.type)) {
        alert('Invalid file type. Only JPG, PNG, and GIF images are allowed.');
        fileInput.value = ''; // Clear the file input
        return;
    }

    const maxFileSize = 5 * 1024 * 1024; // 5 MB
    if (file.size > maxFileSize) {
        alert('File is too large. Maximum size allowed is 5 MB.');
        fileInput.value = ''; // Clear the file input
    }

    if (!file) {
        // No file selected, clear the message
        document.getElementById('file-upload-message').textContent = "No file selected.";
        document.getElementById('file-upload-message').style.color = 'red';
        return;
    }

    const formData = new FormData();
    formData.append('file', file);

    const messageElement = document.getElementById('file-upload-message');
    messageElement.textContent = 'Uploading...'; // Show uploading message
    messageElement.style.color = 'blue';

    // Send the file using AJAX
    fetch('upload_file.php', {
        method: 'POST',
        body: formData,
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                messageElement.textContent = data.message; // Show success message
                messageElement.style.color = 'green';
            } else {
                messageElement.textContent = data.message; // Show error message
                messageElement.style.color = 'red';
            }
        })
        .catch((error) => {
            console.error('Error uploading file:', error);
            messageElement.textContent = 'An error occurred while uploading the file.';
            messageElement.style.color = 'red';
        });
});

        function goBack() {
        window.history.back();
        }

    </script>
</body>
</html>
