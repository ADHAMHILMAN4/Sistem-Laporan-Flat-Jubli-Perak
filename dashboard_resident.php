<?php
// Include database connection and custom functions
include('db.php');
include('functions.php');

// Start the session
session_start();

// Check if the user is not logged in, redirect to no_permission.php
if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

// Initialize message variable
$message = '';

// Set the default page number to 1 if no page is specified
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Define the number of items per page
$items_per_page = 2;

// Calculate the offset for the SQL query
$offset = ($page - 1) * $items_per_page;

// Fetch the resident's unit from the session (e.g., '13-509')
$user_unit = $_SESSION['user_block']; // Assuming 'user_block' is stored in the session

// Extract the block number from the unit (e.g., '13' from '13-509')
$user_block = explode('-', $user_unit)[0]; // Split by '-' and take the first part (block)

// Query to get the total number of news items targeted to the user's block or all blocks
$sql_total_news = "SELECT COUNT(*) as total FROM news WHERE target_block = ? OR target_block = '0'";
$stmt_total_news = $conn->prepare($sql_total_news);
$stmt_total_news->bind_param("s", $user_block); // Bind the user block
$stmt_total_news->execute();
$result_total_news = $stmt_total_news->get_result();
$row = $result_total_news->fetch_assoc();
$total_items = $row['total'];

// Calculate the total number of pages
$total_pages = ceil($total_items / $items_per_page);

// Query to fetch the news items for the current page, based on the user's block
$sql_news = "SELECT * FROM news WHERE target_block = ? OR target_block = '0' LIMIT ? OFFSET ?";
$stmt_news = $conn->prepare($sql_news);
$stmt_news->bind_param("sii", $user_block, $items_per_page, $offset); // Bind user block, limit, and offset
$stmt_news->execute();
$news_result = $stmt_news->get_result();

// Fetch the news items as an associative array
$news_items = $news_result->fetch_all(MYSQLI_ASSOC);

// Handle form submission for adding a new user
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $role = $_POST['role'];
    $_SESSION['user_block'] = $user['block'];

    // Generate a 6-digit access code
    $access_code = rand(100000, 999999);

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
    } else {
        // Insert new user into the database
        if (insertNewUser($conn, $email, $role, $access_code)) {
            // Send the access code to the user's email
            if (sendAccessCodeEmail($email, $access_code)) {
                $message = "Access code sent to $email successfully!";
            } else {
                $message = "Failed to send access code.";
            }
        } else {
            $message = "Error: Unable to register user.";
        }
    }
}

// Default status to show is 'all'
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Prepare the SQL query based on the selected status
if ($status == 'all') {
    $sql_complaints = "SELECT c.*, r.unit FROM complaints c JOIN resident_details r ON c.user_id = r.user_id";
} else {
    $sql_complaints = "SELECT c.*, r.unit FROM complaints c JOIN resident_details r ON c.user_id = r.user_id WHERE c.status = '$status'";
}

$result_complaints = $conn->query($sql_complaints);

// Close database connection
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image">
    <title>Complaint Page</title>
    <title>Dashboard</title>

    <!-- External CSS and Fonts -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/dashboard.css">

    <!-- JavaScript -->
    <script defer src="js/sidebar.js"></script>
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .hero {
            background-image: url('imgdashboard.jpg');
            background-size: cover;
            background-position: center;
            height: 400px;
            display: flex;
            justify-content: flex-start; /* Align to the left */
            align-items: center;
            padding-left: 50px; /* Padding from the left */
            color: white;
        }

        .hero-text {
        text-align: left; /* Align text to the left */
        }

        .hero img {
             width: 100%; 
             height: 100%; 
             object-fit: cover; 
             object-position: center;  
        }
        .hero h2 {
             font-size: 55px; /* Make the "Welcome" text larger */
             font-weight: bold; 
        }

        .discover-button {
           background-color: #007bff;
           color: white;
           border: none;
           padding: 10px 20px;
           font-size: 18px; /* Make button text larger */
           cursor: pointer;
           margin-top: 20px;
           border-radius: 5px;
        }

       .hero button {
        background-color: #007bff;
        color: white;
        border: none;
        padding: 10px 20px;
        font-size: 16px;
        cursor: pointer;
        margin-top: 20px;
        }

        .section {
            padding: 50px 0;
            text-align: center;
            background-color: #f4f4f4;
        }

        .info-sections {
            margin-top: 50px;
            background-color: #fff;
            padding: 40px 0;
            text-align: center;

        }

        .info-sections p {
            font-size: 16px;
            color: #777;

        }

        .info-sections h2 {
            font-size: 36px;
            font-weight: bold;
            color: #007bff;

        }

        .card-section {
            padding: 40px 0;
            text-align: center;
            background-color: #f4f4f4;
        }
        .card-section h2 {
            font-size: 32px;
            font-weight: 700;

        }
        .card-section p {
            font-size: 16px;
            color: #777;
        }
        .card-types {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            gap: 20px;
            background-color: #f4f4f4;
        }
        .card-type {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 6px;
            box-shadow: 0 0 20px 0 rgba(112, 121, 138, .18);
            text-align: center;
            width: 160px;
        }
        .card-type i {
            font-size: 30px;
            margin-bottom: 10px;
        }
        .card-type h3 {
            font-size: 18px;
            font-weight: bold; 
            margin-top: 8px;
            margin-bottom: 6px;
            font-family: Poppins, sans-serif;

        }
        .card-type p {
            font-size: 14px;
            color: #777;
            font-family: Poppins, sans-serif;
        }

        .card-type:hover {
            background-color: #0a0a45;
            color: white;
        }



.pagination-controls {
    margin-top: 20px;
    text-align: center;
}

.pagination-controls a {
    margin: 0 5px;
    padding: 5px 10px;
    text-decoration: none;
    color: #007bff;
}

.pagination-controls a.active {
    font-weight: bold;
    color: #000000;
}

.pagination-controls a:hover {
    text-decoration: underline;
}

.for-your-info {
    background-color: #ffffff;
    /* Removed border-radius to eliminate rounded corners */
    margin-top: 20px; /* Added top margin to space it from cards section */
    padding: 15px;
}

#forYourInfoContainer {
    background-color: #ffffff;
    display: block; /* Ensure it is visible */
    visibility: visible; /* Ensure it's not hidden */
    opacity: 1; /* Ensure it is fully visible */
}

/* Individual news item styling */
.news-item {
    padding: 15px;
    margin-bottom: 10px;
     text-align: left;
}

/* Title styling */
.news-title {
    font-size: 28px;
    font-weight: bold;
    margin: 0 0 10px;
    color: #333;
    text-align: left; /* Align title to the left */
}

/* Date styling */
.news-date {
    color: #757575;
    font-size: 14px;
    margin: 0 0 20px;
    text-align: left; /* Align date to the left */
}

/* Content styling */
.news-content {
    color: #555;
    font-size: 16px;
    line-height: 1.6;
    margin: 0 0 20px;
    text-align: left; /* Align content to the left */
}

.read-more-btn {
    background-color: transparent;
    display: inline-block;
    color: #007bff;
    padding: 12px 20px;
    text-decoration: none;
    border: 2px solid #007bff;
    border-radius: 8px;
    margin-top: 20px; /* Space it from the content */
    text-align: center;
    font-weight: bold;

}


.read-more-btn:hover {
    background-color: #007bff;
    color: #fff;
}

.read-more-btn:focus {
    outline: none;
    border: 2px solid #0056b3;
}

.complaints-section {
    margin-top: 50px;
    background-color: #fff;
    padding: 40px 0;
    text-align: center;
}

.complaints-section p {
    font-size: 16px;
    color: #777;
}

.complaints-section h2 {
    font-size: 32px;
    font-weight: 700;

}
.complaints-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.complaints-header h2 {
    margin: 0;
    font-size: 24px;
}

.complaints-header .tabs {
    display: flex;
    margin-top: 10px;

}

.complaints-header .tabs button {
    background-color: #f5f5f5;
    border: none;
    padding: 10px 20px;
    cursor: pointer;
    margin-left: 10px;
}

.complaints-header .tabs button.active {
    background-color: #007bff;
    color: white;
}

.complaint {
    background-color: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    margin-top: 20px;
    text-align: left;
}

.complaint h3 {
    margin: 0;
    font-size: 18px;
    text-align: left;
}

.complaint p {
    color: #666;
    margin: 5px 0;
    text-align: left;
}

.complaint .status-approved {
    color: green;
    font-weight: bold;
}

.complaint .status-rejected {
    color: red;
    font-weight: bold;
}

.tab.active {
    background-color: blue;
    color: white;
}

.tab:hover {
    background-color: lightgray;
}

        .call-section {
            background-color: #007aff;
            text-align: center;
            padding: 50px 20px;
        }
        .call-section h1 {
            font-size: 36px;
            margin: 0;
        }
        .call-section p {
            font-size: 18px;
            margin: 10px 0 0;
        }
        .contact-button {
            display: inline-block;
            margin-top: 20px;
            padding: 15px 30px;
            background-color: #fff;
            color: #007aff;
            border-radius: 50px;
            font-size: 18px;
            text-decoration: none;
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

.detailsBtn {
    background-color: white;
    color: #007bff; /* Light blue font color */
    border: 2px solid #007bff; /* Light blue border */
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 8px;
    margin-top: 20px; /* Space it from the content */
    text-align: center;
    font-weight: bold;
}

.detailsBtn:hover {
    background-color: #ADD8E6; /* Light blue background on hover */
    color: white; /* White text color on hover */
}

.detailsBtn:focus {
    outline: none;
    border: 2px solid #5F9EA0; /* Darker blue border when focused */
}


</style>
</head>
<body>
    <!-- Include header and sidebar -->
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>
    
    <div class="hero">
       <div class="hero-text">
        <h2>Welcome to Flat Jubli Perak Seksyen 4 Community!</h2>
        <button class="discover-button" onclick="scrollToSection()">DISCOVER MORE</button>
    </div>
    </div>
    <div class="card-section" id="card-section">
        <h2>Feature</h2>
        <p>DISCOVER MORE</p>

         <!-- RESIDENT -->
         <?php if ($_SESSION['role'] === 'resident'): ?>
         <div class="card-types">
            <div class="card-type" onclick="window.location.href='add_complaint.php'">
                <img src="complains.png" alt="Complaints Icon" class="card-icon">
                <h3>Complaints</h3>
                <p>Make a complaint</p>
            </div>
    <?php endif; ?>
    <?php if ($_SESSION['role'] === 'resident'): ?>
         <div class="card-type" onclick="window.location.href='complaint_main.php'">
            <img src="reportstatus.png" alt="Report Status Icon" class="card-icon">
            <h3>Report Status</h3>
            <p>See status of report</p>
        </div>
    <?php endif; ?>
    <?php if ($_SESSION['role'] === 'resident'): ?>
         <div class="card-type" onclick="window.location.href='newspage.php'">
            <img src="news.png" alt="News Icon" class="card-icon">
            <h3>News</h3>
            <p>Announcement</p>
        </div>
    <?php endif; ?>
    <?php if ($_SESSION['role'] === 'resident'): ?>
         <div class="card-type" onclick="window.location.href='emergency_directory.php'">
            <img src="emergency.png" alt="Emergency Directory Icon" class="card-icon">
            <h3>Emergency Directory</h3>
            <p>Make a call</p>
        </div>
    <?php endif; ?>
    <?php if ($_SESSION['role'] === 'resident'): ?>
            <div class="card-type" onclick="window.location.href='editprofile.php'">
            <img src="profile.png" alt="Profile Icon" class="card-icon">
            <h3>Profile</h3>
            <p>Edit your profile</p>
        </div>


    <?php endif; ?>

</div>
</div>
</div>

<div>
    <?php if ($_SESSION['role'] === 'resident'): ?>
        <!-- FOR-YOUR-INFORMATION -->
            <div class="info-sections">
             <h2>For Your Info</h2>
             <p>DISCOVER NEWS</p>
            <div id="forYourInfoContainer" class="for-your-info">
                  <?php
                        if (!empty($news_items)) {
                            foreach ($news_items as $news_item) {
                                $date = date('F j, Y', strtotime($news_item['created_at']));
                                $read_more_link = "news_details.php?id=" . $news_item['id'];
                                ?>
                                <div class="news-item">
                                    <h3 class="news-title"><?php echo htmlspecialchars($news_item['title']); ?></h3>
                                    <p class="news-date"><?php echo $date; ?></p>
                                    <p class="news-content"><?php echo substr($news_item['content'], 0, 100); ?>...</p>
                                    <button class="detailsBtn" data-id="<?php echo $news_item['id']; ?>">Read More</button>
                                </div>
                                <?php
                            }
                        } else {
                            echo "<p>No news available at the moment.</p>";
                        }
                        ?>
            </div>
            <!-- Pagination controls -->
        <div id="paginationControls" class="pagination-controls">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" <?php if ($i == $page) echo 'class="active"'; ?>><?php echo $i; ?></a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Next</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
                           </div>
                       </div>
                  </div>
             </div>
        </div>  
    </div>
</div>
<div class="call-section">
        <h1>Do You Have Questions?</h1>
        <p>We'll help you.</p>
        <a class="contact-button" href="emergency_directory.php">Contact Us Today</a>
</div>

    <div id="infoDetailsModal" class="modal" data-backdrop="static" data-keyboard="false">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <div class="modal-title">News Details</div>
            <div class="modal-body"></div>
        </div>
    </div>
<?php include 'footer.php'; ?>
<!-- Footer -->
    <script>
        const totalItems = <?php echo $total_items; ?>;
        const currentPage = <?php echo $page; ?>;

        // This part is crucial for initializing the news and pagination logic
        document.addEventListener('DOMContentLoaded', function () {
            fetchNews(currentPage);
        });

            // Open modal on clicking Read More button
        $(document).on('click', '.detailsBtn', function() {
            var newsId = $(this).data('id');

            $.ajax({
                url: 'news_details.php',
                type: 'GET',
                data: { id: newsId },
                success: function(response) {
                    $('#infoDetailsModal .modal-body').html(response);
                    $('#infoDetailsModal').css('display', 'block');
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                }
            });
        });

        $(document).on('click', '.close-btn', function() {
    $('#infoDetailsModal').css('display', 'none');
        });
    </script>
    <script src="js/pagination.js"></script>
    <script src="js/dashboard.js"></script>





</body>
</html>
