<?php
include('db.php');
session_start();

if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}

$deletionSuccessful = false;

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];

    // Delete the news item from the database
    $delete_stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
    $delete_stmt->bind_param("i", $delete_id);
    if ($delete_stmt->execute()) {
        $deletionSuccessful = true;
    }
    $delete_stmt->close();
}

// Fetch unique years for the filter
$sql_years = "SELECT DISTINCT YEAR(created_at) as year FROM news ORDER BY year DESC";
$result_years = $conn->query($sql_years);
$years = [];
while ($row = $result_years->fetch_assoc()) {
    $years[] = $row['year'];
}

// Get selected month and year from query parameters
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Handle search query
$searchQuery = isset($_GET['search']) ? '%' . $_GET['search'] . '%' : '%';

// Handle pagination
$limit = 5; // Number of results per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Fetch total results for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM news 
                              WHERE is_published = 1 
                                AND MONTH(created_at) = ? 
                                AND YEAR(created_at) = ?
                                AND title LIKE ?");
$count_stmt->bind_param("iis", $selected_month, $selected_year, $searchQuery);
$count_stmt->execute();
$count_stmt->bind_result($totalResults);
$count_stmt->fetch();
$count_stmt->close();

// Calculate total pages
$totalPages = ceil($totalResults / $limit);

// Fetch news based on the selected month, year, and search query
$stmt = $conn->prepare("SELECT id, title, content, author_id, created_at 
                        FROM news 
                        WHERE is_published = 1 
                          AND MONTH(created_at) = ? 
                          AND YEAR(created_at) = ?
                          AND title LIKE ?
                        ORDER BY created_at DESC
                        LIMIT ?, ?");
$stmt->bind_param("iisii", $selected_month, $selected_year, $searchQuery, $offset, $limit);
$stmt->execute();
$result = $stmt->get_result(); // Get the result of the query

$newsItems = [];
while ($row = $result->fetch_assoc()) {
    $newsItems[] = $row; // Fetch all rows into the $newsItems array
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>News</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&amp;display=swap" rel="stylesheet"/>
    <script defer src="js/newspage.js"></script>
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
        /* Floating button styling */
        .floating-button {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background-color: #536DFE; /* Blue color similar to the image */
            color: white;
            border-radius: 50%;
            text-align: center;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
            font-size: 30px;
            cursor: pointer;
            border: none;
            outline: none;
        }

        .floating-button i {
            line-height: 50px; /* Vertically center the icon */
        }

        .floating-button:hover {
            background-color: #3D5AFE; /* Slightly darker blue when hovered */
        }

        /* Delete button styling */
        .delete-btn {
            background-color: #FF7043; /* Orange color for delete button */
            color: white;
            border: none;
            padding: 8px 15px;
            cursor: pointer;
            border-radius: 5px;
            margin-left: 10px;
        }

        .delete-btn:hover {
            background-color: #FF5722; /* Slightly darker orange when hovered */
        }
        .filter-form {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .filter-form label {
            font-weight: bold;
        }
        .filter-form select, .filter-form button {
            padding: 5px 10px;
        }
        /* Edit button styling */
        .edit-btn {
            background-color: #4CAF50; /* Green color for edit button */
            color: white;
            border: none;
            padding: 8px 15px;
            cursor: pointer;
            border-radius: 5px;
            text-decoration: none; /* Remove underline */
            margin-left: 10px;
            display: inline-block;
        }

        .edit-btn:hover {
            background-color: #45A049; /* Slightly darker green when hovered */
        }

        .custom-divider {
           border-top: 1px solid #ccc;
           margin: 30px 0;
        }

        .block-section {
            padding: 30px;
            background-color: #fff;
            border-radius: 4px;
            margin-top: 10px;
            margin-bottom: 30px;
            border: 1px solid #e0e0e0;
            overflow-x: auto;
        }

        /* Updated Actions Style */
        .actions {
            display: flex;
            gap: 8px; /* Space between buttons */
            align-items: center; /* Vertically align buttons */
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

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
    word-wrap: break-word; /* Break long text to prevent overflow */
}

@media (max-width: 350px) {
    th, td {
        font-size: 14px; /* Adjust font size for smaller screens */
    }
    table {
        display: block; /* Makes the table behave like a block element */
    }
    thead {
        display: none; /* Hide table headers for small screens */
    }
    tbody tr {
        display: flex;
        flex-direction: column;
        margin-bottom: 10px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }
    tbody td {
        display: flex;
        justify-content: space-between;
        padding: 8px;
        border: none;
    }
    tbody td:before {
        content: attr(data-label); /* Add labels for accessibility */
        font-weight: bold;
        margin-right: 10px;
    }
}

        th {
            background-color: #f9fafb;
            font-weight: 500;
            text-transform: uppercase;
            color: #333;

        }
        td img {
            border-radius: 50%;
            width: 50px;
            height: 50px;
            border: 2px solid #ddd;
        }
        tr:hover {
            background-color: #f1f3f5;
        }

        .edit-btn {
            background-color: #ffc107; /* Yellow */
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .edit-btn:hover {
            background-color: #e0a800; /* Darker yellow on hover */
        }

        .delete-btn {
            background-color: #dc3545; /* Red */
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .delete-btn:hover {
            background-color: #c82333; /* Darker red on hover */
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

    <div class="main-content">
        <header>
            <h2>News</h2>
        </header>
        <div class = "custom-divider"> </div>  

            <div class="block-section">
            <!-- Filter Form -->
            <form method="GET" class="filter-form">
                <label for="month">Month:</label>
                <select id="month" name="month">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>" 
                                <?php echo $i == $selected_month ? 'selected' : ''; ?>>
                            <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                        </option>
                    <?php endfor; ?>
                </select>

                <label for="year">Year:</label>
                <select id="year" name="year">
                    <?php foreach ($years as $year): ?>
                        <option value="<?php echo $year; ?>" 
                                <?php echo $year == $selected_year ? 'selected' : ''; ?>>
                            <?php echo $year; ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Filter</button>
            </form>

            <!-- Search Form -->
            <form method="GET" action="" style="margin-bottom: 20px;">
                <input 
                    type="text" 
                    name="search" 
                    placeholder="Search News" 
                    value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>" 
                    style="padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 4px;"
                >
                <button 
                    type="submit" 
                    style="padding: 8px 16px; background-color: #4a90e2; color: #fff; border: none; border-radius: 4px; cursor: pointer;"
                >
                    Search
                </button>
            </form>


            <div id="task-container">
        <?php if (!empty($newsItems)): ?>
        <table>
            <thead>
                <tr style="background-color: #f2f2f2;">
                    <th>Title</th>
                    <th>Admin ID</th>
                    <th>Published Date</th>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($newsItems as $news): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($news['title']); ?></td>
                       
                        <td><?php echo htmlspecialchars($news['author_id']); ?></td>
                        <td><?php echo date("F j, Y, g:i a", strtotime($news['created_at'])); ?></td>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <td class="actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="delete_id" value="<?php echo $news['id']; ?>">

                                    <button type="submit" class="delete-btn" onclick="confirmDelete(event)"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                                <a href="edit_news.php?id=<?php echo $news['id']; ?>" class="edit-btn"><i class="fas fa-edit"></i> Edit</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No news available for the selected month and year.</p>
    <?php endif; ?>
</div>
</div>

    <!-- Pagination -->
<div class="pagination">
    <?php 
    // Preserve existing query parameters
    $queryParams = $_GET;
    for ($i = 1; $i <= $totalPages; $i++) {
        // Update the 'page' parameter for each link
        $queryParams['page'] = $i;
        $queryString = http_build_query($queryParams); // Build the query string
        $activeClass = ($i === $page) ? 'active' : '';
        echo "<a href=\"?{$queryString}\" class=\"{$activeClass}\">{$i}</a>";
    }
    ?>
</div>



    <!-- Floating Button for Adding Announcement -->
    <button class="floating-button" onclick="window.location.href='add_announcement.php'">
        <i class="fas fa-plus"></i>
    </button>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <p class="success-message">Successful!</p>
            <p>News deleted successfully</p>
            <button onclick="closeModal()">Close</button>
        </div>
    </div>

</div>

    <?php include('footer_admin.php'); ?>

    <script>
        <?php if ($deletionSuccessful): ?>
            // Show the modal when deletion is successful
            document.getElementById("successModal").style.display = "block";

            // Define closeModal function
            function closeModal() {
                document.getElementById("successModal").style.display = "none";
            }

            // Close the modal when the "X" button is clicked
            document.querySelector(".modal .close").addEventListener('click', closeModal);

            // Close the modal when clicking outside the modal content
            window.addEventListener('click', function(event) {
                if (event.target === document.getElementById("successModal")) {
                    closeModal();
                }
            });
        <?php endif; ?>


    </script>

</body>
</html>
