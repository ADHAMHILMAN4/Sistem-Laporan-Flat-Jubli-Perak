<?php
// Include database connection and start the session
include('db.php');
session_start();

// Redirect if the user is not logged in
if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

// Fetch user ID from session
$user_id = $_SESSION['user_id'];

// Fetch unit from the resident_details table
$sql = "SELECT unit FROM resident_details WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($unit);
$stmt->fetch();
$stmt->close();

// Extract block from the unit (format assumed: block-level-room, e.g., 13-201)
$block = explode('-', $unit)[0];

// Set up pagination
$limit = 5; // Number of items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total news items
$count_sql = "SELECT COUNT(*) FROM news 
              WHERE is_published = 1 
                AND (target_block = ? OR target_block = '0') 
                AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("s", $block);
$count_stmt->execute();
$count_stmt->bind_result($total_items);
$count_stmt->fetch();
$count_stmt->close();

$total_pages = ceil($total_items / $limit);

// Fetch news items with pagination
$sql = "SELECT id, title, content, author_id, created_at, target_block 
        FROM news 
        WHERE is_published = 1 
          AND (target_block = ? OR target_block = '0') 
          AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH) 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sii", $block, $limit, $offset);
$stmt->execute();
$stmt->bind_result($id, $title, $content, $author_id, $created_at, $target_block);

$newsItems = [];
while ($stmt->fetch()) {
    $newsItems[] = [
        'id' => $id,
        'title' => $title,
        'content' => $content,
        'author_id' => $author_id,
        'created_at' => $created_at,
        'target_block' => $target_block,
    ];
}
$stmt->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>News Page</title>

    <!-- Styles and Fonts -->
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

        .main-content {
            padding: 20px;
            max-width: 1100px;
            margin: auto;
            min-height: 800px;
        }

        .complaint-card {
            background-color: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 10px;
        }

        .complaint-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .complaint-card h6 {
            font-size: 20px;
            font-weight: bold;
            margin: 0 0 10px 0;
        }

        .complaint-card p {
            font-size: 12px;
            color: #6c757d;
            margin: 0 0 10px 0;
        }

        .complaint-modal {
            padding: 20px;
            margin-bottom: 20px;
        }

        .complaint-cards {
            background-color: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 10px;
        }

        .complaint-cards h6 {
            font-size: 10px;
            font-weight: bold;
            margin-top: 16px;
        }
        .complaint-cards h3 {
            font-size: 18px;
            font-weight: bold;
            margin: 0 0 10px 0;
        }

        .complaint-cards p {
            font-size: 12px;
            color: #6c757d;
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
    background-color: rgba(0, 0, 0, 0.7);
    padding-top: 40px;
    transition: opacity 0.3s ease;
}

.modal-content {
    background-color: #fff;
    margin: auto;
    padding: 20px;
    width: 90%;
    max-width: 600px; /* Limit modal width */
    position: relative;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    animation: modal-animation 0.3s ease;
    max-height: 80vh; /* Set a maximum height for the modal */
    overflow-y: auto; /* Enable vertical scrolling */
}

.modal-title {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 15px;
}

.close-btn {
    color: #aaa;
    font-size: 30px;
    font-weight: bold;
    cursor: pointer;
    position: absolute;
    top: 10px;
    right: 15px;
}

.modal-body {
    padding: 15px;
    text-align: left; /* Center-align the content */
}

.modal-body h3 {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 10px;
}

.modal-body p {
    font-size: 16px;
    color: #555;
    line-height: 1.6;
}

.modal-body img {
    display: block;
    margin: 20px auto; /* Center the image */
    max-width: 200px; /* Set maximum width for the image */
    height: auto; /* Maintain aspect ratio */
    object-fit: cover;
}

@keyframes modal-animation {
    from {
        opacity: 0;
        transform: translateY(-50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Responsive styling */
@media (max-width: 768px) {
    .modal-content {
        width: 90%;
    }
}

.custom-divider {
    border-top: 1px solid #ccc;
    margin: 20px 0;
}



.detailsBtn {
    margin-top: 14px;
    background-color: #f0ad4e; /* Bootstrap warning color */
    color: white; /* Text color */
    font-size: 14px; /* Adjust font size */
    padding: 10px 20px; /* Add padding for more space */
    border: none; /* Remove default border */
    border-radius: 5px; /* Rounded corners */
    cursor: pointer; /* Add a pointer cursor on hover */
    transition: all 0.3s ease; /* Smooth transition for hover effects */
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Subtle shadow */
}

.detailsBtn:hover {
    background-color: #ec971f; /* Darker shade for hover */
    transform: translateY(-3px); /* Lift the button on hover */
    box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); /* Enhance shadow on hover */
}

.detailsBtn:focus {
    outline: none; /* Remove the focus outline */
    box-shadow: 0 0 5px rgba(255, 165, 0, 0.8); /* Custom focus outline */
}

.detailsBtn:active {
    transform: translateY(1px); /* Slightly depress the button when clicked */
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); /* Subtle shadow for active state */
}
.pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .custom-divider {
            border-top: 1px solid #ccc;
            margin: 30px 0;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }
        .pagination a {
            margin: 0 5px;
            padding: 8px 12px;
            background-color: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .pagination a.active {
            background-color: #2c5f9e;
        }
        .pagination a:hover {
            background-color: #3c77ba;
        }

    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="hero">
        <h2>Flat Jubli Perak News Page</h2>
    </div>

    <div class="main-content"> 
                    <div class="header-content">
                 <div class="custom-divider"></div>
            </div>
        <?php if (!empty($newsItems)): ?>
            <?php foreach ($newsItems as $news): ?>
                <div class="complaint-card">
                    <h6><?php echo htmlspecialchars($news['title']); ?></h6>
                    <p>Admin - <?php echo date("F j, Y, g:i a", strtotime($news['created_at'])); ?></p>
                    <button class="btn btn-warning btn-xs detailsBtn" data-id="<?php echo $news['id']; ?>">Details</button>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; color: #555; font-size: 18px;">No news articles available at the moment.</p>
        <?php endif; ?>
    </div>

    <!-- Pagination Links -->
    <div class="pagination">
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>" class="<?php echo ($i == $page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
        
    </div>


    <div id="productDetailsModal" class="modal" data-backdrop="static" data-keyboard="false">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <div class="modal-title">News Details</div>
            <div class="modal-body"></div>
        </div>
    </div>

    <?php include('footer.php'); ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).on('click', '.detailsBtn', function() {
            var newsId = $(this).data('id');

            $.ajax({
                url: 'news_details.php',
                type: 'GET',
                data: { id: newsId },
                success: function(response) {
                    $('#productDetailsModal .modal-body').html(response);
                    $('#productDetailsModal').css('display', 'block');
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                }
            });
        });

        $(document).on('click', '.close-btn', function() {
    $('#productDetailsModal').css('display', 'none');
        });

    </script>
</body>
</html>
