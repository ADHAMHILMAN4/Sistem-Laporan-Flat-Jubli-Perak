<?php
// Include database connection
include('db.php');

// Check if an ID was passed in the GET request
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $info_id = $_GET['id'];

    // Query the database to fetch the information details by ID
    $query = "SELECT * FROM news WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$info_id]);

    // Fetch the result
    $info_item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($info_item) {
        // Return the full content of the information item
        echo "<h3>" . htmlspecialchars($info_item['title']) . "</h3>";
        echo "<p><strong>Published on:</strong> " . date('F j, Y', strtotime($info_item['created_at'])) . "</p>";
        echo "<p>" . nl2br(htmlspecialchars($info_item['content'])) . "</p>";
    } else {
        echo "<p>Information item not found.</p>";
    }
} else {
    echo "<p>Invalid request.</p>";
}
?>
