<?php 
include('db.php');
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: no_permission.php");
    exit();
}

// Get news ID from query parameter
$news_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($news_id <= 0) {
    echo "Invalid News ID.";
    exit();
}

// Fetch news details
$stmt = $conn->prepare("SELECT title, content, author_id, created_at, image_path FROM news WHERE id = ?");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$stmt->bind_result($title, $content, $author_id, $created_at, $image_path);
$stmt->fetch();
$stmt->close();

// Handle update request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updated_title = $_POST['title'];
    $updated_content = $_POST['content'];
    $image_updated = false;

    // Handle file upload
    if (!empty($_FILES['image']['name'])) {
        $target_dir = "news_image/";
        $target_file = $target_dir . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $target_file);
        $image_path = $target_file; // Update image path
        $image_updated = true;
    }

    // Update news in the database
    $update_query = "UPDATE news SET title = ?, content = ?, image_path = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sssi", $updated_title, $updated_content, $image_path, $news_id);

    if ($stmt->execute()) {
    $_SESSION['update_success'] = true; // Set session variable
    header("Location: edit_news.php?id=" . $news_id); // Redirect to the same page
    exit();
} else {
    echo "Failed to update news.";
}
    $stmt->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Edit News</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&amp;display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/newspage.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script defer src="js/sidebar.js"></script>
    <style>
        body {
           font-family: 'Arial', sans-serif;
           margin: 0;
           padding: 0;
           background-color: #eef1f6;
        }

        .main-content {
            padding: 40px;
            margin: auto;
            min-height: 800px;
        }
        .edit-form-container {
            padding: 30px;
            background-color: #fff;
            border-radius: 4px;
            margin-top: 10px;
            margin-bottom: 30px;
            border: 1px solid #e0e0e0;
            overflow-x: auto;
        }

        .edit-form-container h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .edit-form-container label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
        }

        .edit-form-container input[type="text"],
        .edit-form-container textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .edit-form-container textarea {
            height: 100px;
        }

        .edit-form-container img {
            display: block;
            max-width: 30%; /* Reduced size */
            height: auto;
            margin: 10px auto;
            padding: 5px;
        }

        .edit-form-container .form-buttons {
            text-align: center;
            margin-top: 20px;
        }

        .edit-form-container button {
            padding: 10px 20px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .edit-form-container .update-btn {
            background-color: #4CAF50;
            color: white;
        }

        .edit-form-container .cancel-btn {
            background-color: #FF7043; /* Light orange */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 16px;
            cursor: pointer;
            display: inline-block;
        }

        .edit-form-container .cancel-btn:hover {
            background-color: #FF5722; /* Darker orange on hover */
            text-decoration: none; /* Remove underline on hover */
            opacity: 0.9;
        }

        .edit-form-container button:hover {
            opacity: 0.9;
        }
        .custom-divider {
           border-top: 1px solid #ccc;
           margin: 30px 0;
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
        <header>
            <h2>Edit News</h2>
        </header>
        <div class="custom-divider"></div>
        <div class="edit-form-container">
            <form method="POST" enctype="multipart/form-data">
                <label for="title">Title:</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>

                <label for="content">Content:</label>
                <textarea id="content" name="content" required><?php echo htmlspecialchars($content); ?></textarea>

                <label for="image">Image:</label>
                <?php if ($image_path): ?>
                    <img src="<?php echo htmlspecialchars($image_path); ?>" alt="News Image">
                <?php endif; ?>
                <input type="file" id="image" name="image" accept="image/*">

                <div class="form-buttons">
                    <button type="submit" class="update-btn">Update News</button>
                    <a href="newspage_admin.php" class="cancel-btn">Cancel</a>
                </div>
            </form>
        </div>
<!-- Success Modal -->
<div id="successModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <p class="success-message">Successful!</p> <!-- Added success message -->
        <p>News updated successfully</p>
        <button onclick="closeModal()">Close</button>
    </div>
</div>
    </div>
 <?php include('footer_admin.php'); ?> 
<script>


// Move this outside window.onload to ensure it's defined globally
function closeModal() {
    document.getElementById("successModal").style.display = "none";

    // Redirect to newspage_admin.php after closing the modal
    window.location.href = "newspage_admin.php";
}

window.onload = function() {
    <?php if (isset($_SESSION['update_success'])): ?>
        // Show the modal when update is successful
        document.getElementById("successModal").style.display = "block";

        // Close the modal when the "X" button is clicked
        document.querySelector(".modal .close").addEventListener('click', closeModal);

        // Close the modal when clicking outside the modal content
        window.addEventListener('click', function(event) {
            if (event.target === document.getElementById("successModal")) {
                closeModal();
            }
        });

        <?php unset($_SESSION['update_success']); // Clear the session variable ?>
    <?php endif; ?>
};

</script>

</body>
</html>
