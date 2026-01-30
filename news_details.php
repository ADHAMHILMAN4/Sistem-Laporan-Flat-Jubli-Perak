<?php
include('db.php'); 
session_start();

if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}// Include your database connection file


// Get news ID from query parameter
$news_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Fetch news item from the database
$stmt = $conn->prepare("SELECT title, content, author_id, created_at, image_path FROM news WHERE id = ? AND is_published = 1");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$stmt->bind_result($title, $content, $author_id, $created_at, $image_path);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEWS DETAILS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&amp;display=swap" rel="stylesheet"/>

</head>
<body>
   
        <div class="complaint-modal">
            <?php if ($image_path): ?>
                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="News Image" style="width:50%; height: auto; object-fit: cover;">
            <div class="complaint-cards">
            <?php endif; ?>
            <h3><?php echo htmlspecialchars($title); ?></h3>
            <p><strong>Description:</strong></p>
            <p><?php echo nl2br(htmlspecialchars($content)); ?></p>
            <h6>Admin - <?php echo date("F j, Y, g:i a", strtotime($created_at)); ?></h6>
        </div>
        </div>
    </div>
</body>
</html>
