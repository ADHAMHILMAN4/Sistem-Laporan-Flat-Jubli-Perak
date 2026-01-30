<?php
include('db.php');
session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    die("User not logged in.");
}

$user_id = $_SESSION['user_id'];

// Fetch the user's block from the database
$user_block_query = "SELECT unit FROM resident_details WHERE user_id = ?";
$stmt = $conn->prepare($user_block_query);

if (!$stmt) {
    die("Error preparing block query: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $user_block = $row['unit']; // Get the block

    // Pagination parameters
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = 2; // Number of items per page
    $offset = ($page - 1) * $limit;

    // Fetch news targeted to the user's block or for all blocks
    $news_query = "SELECT id, title, content, created_at FROM news WHERE target_block = ? OR target_block = '0' ORDER BY created_at DESC LIMIT ?, ?";
    $news_stmt = $conn->prepare($news_query);

    if (!$news_stmt) {
        die("Error preparing news query: " . $conn->error);
    }

    $news_stmt->bind_param("sii", $user_block, $offset, $limit);
    $news_stmt->execute();
    $news_result = $news_stmt->get_result();

    $newsArray = [];
    while ($news_row = $news_result->fetch_assoc()) {
        $newsArray[] = $news_row;
    }

    // Get total number of news items for pagination
    $total_news_query = "SELECT COUNT(*) AS total FROM news WHERE target_block = ? OR target_block = '0'";
    $total_news_stmt = $conn->prepare($total_news_query);
    $total_news_stmt->bind_param("s", $user_block);
    $total_news_stmt->execute();
    $total_news_result = $total_news_stmt->get_result();
    $total_news_row = $total_news_result->fetch_assoc();
    $total_news = $total_news_row['total'];

    // Send JSON response with news and pagination info
    $response = [
        'news' => $newsArray,
        'total_news' => $total_news,
        'total_pages' => ceil($total_news / $limit)
    ];

    header('Content-Type: application/json');
    echo json_encode($response);

    $news_stmt->close();
    $total_news_stmt->close();
} else {
    // No block found for user
    echo json_encode([]);
}

$stmt->close();
$conn->close();
?>
