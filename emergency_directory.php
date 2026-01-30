<?php
session_start();
include 'db.php'; 

if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}// Include your database connection file

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href = "logojubli2.svg" type = "image">
    <title>Emergency Directory</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <script defer src="js/emergency_directory.js"></script>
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

/* Main Content */
.main-content {
    margin-left: 0;
    padding: 20px;
    transition: margin-left 0.3s ease;
    min-height: 100vh;
    position: relative;
}

.tabs {
    display: flex;
}

.tabs a {
    text-decoration: none;
    color: #333;
    margin: 0 10px;
    padding: 10px 15px;
    border-bottom: 2px solid transparent;
}

.tabs a.active {
    border-bottom: 2px solid #192653;
    font-weight: bold;
}

.directory-list {
    margin-top: 20px;
}

.directory-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border: 1px solid #ddd;
    margin-bottom: 10px;
    border-radius: 5px;
}

.directory-item p {
    margin: 0;
}

.directory-item a {
    color: #192653;
    font-size: 1.2rem;
    text-decoration: none;
}


.dashboard-welcome-section {
     margin-bottom: 20px;
}


.content-wrapper {
    display: flex;
    justify-content: space-between;
    margin-top: 20px;
}

.tabs button {
    background: none;
    border: none;
    padding: 10px 15px;
    font-size: 1rem;
    cursor: pointer;
    color: #333;
}

.tabs button.active {
    border-bottom: 2px solid #192653;
    font-weight: bold;
    color: #192653;
}

/* Center-align directory items */
.directory-item {
    display: flex;
    align-items: center;
    padding: 15px;
    border: 1px solid #ddd;
    margin-bottom: 10px;
    border-radius: 5px;
}

.directory-item .name {
    flex: 1; /* Pushes the name to the left */
    text-align: left;
}

.directory-item .phone-number {
    flex: 1; /* Centers the phone number */
    text-align: center;
    font-size: 1.2rem;
}

.directory-item .call-icon {
    flex: 1; /* Aligns the icon to the right */
    text-align: right;
    font-size: 1.2rem;
}

.directory-item .call-icon i {
    cursor: pointer; /* Optional: make the icon clickable */
}

.emergency-directory-header {
    display: flex;
    flex-direction: column;
    gap: 10px; /* Adjust the gap to control the spacing */
    align-items: center;
    margin-bottom: 20px;
    position: relative;
}

.emergency-directory-header h2 {
    font-size: 1.8rem;
    color: #333;
    margin: 0;
}



.tabs {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 10px;
}

.tab {
    background-color: #0a0a45;
    color: white;
    border: none;
    padding: 10px 20px;
    font-size: 1rem;
    cursor: pointer;
    border-radius: 5px;
    transition: background-color 0.3s;
}

.tab:hover {
    background-color: #192653;
}

.tab.active {
    background-color: #192653;
    font-weight: bold;
}

</style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="hero">
        <h2>Emergency Directory Page</h2>
    </div>

<div class="main-content"> 
    <div class="tabs">
                <button onclick="showSection('emergency')" id="emergencyTab" class="active">Emergency</button>
                <button onclick="showSection('contact')">Contact Us</button>
            </div>

        <!-- Emergency Section -->
        <div id="emergency" class="directory-list">
            <div id="contactContainer">
                <!-- PHP Code to Fetch and Display Emergency Contacts from Database -->
                <?php
                    include 'db.php';
                    $sql = "SELECT name, phone_number, department FROM emergency_contacts";
                    $result = $conn->query($sql);

                    if ($result->num_rows > 0) {
                        while ($contact = $result->fetch_assoc()) {
                            echo '<div class="directory-item">';
                            echo '<p class="name">' . htmlspecialchars($contact['name']) . '</p>';
                            echo '<p class="phone-number">' . htmlspecialchars($contact['phone_number']) . '</p>';
                            echo '<a href="tel:' . htmlspecialchars($contact['phone_number']) . '" class="call-icon"><i class="fas fa-phone"></i></a>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p>No emergency contacts available.</p>';
                    }
                    $conn->close();
                ?>
            </div>
        </div>

        <!-- Contact Us Section -->
        <div id="contact" class="directory-list" style="display: none;">
            <div id="contactUsContainer">
                <!-- PHP Code to Fetch and Display Contact Us Information from Database -->
                <?php
                    include 'db.php';
                    $sql = "SELECT contact_type, contact_value FROM contact_us";
                    $result = $conn->query($sql);

                    if ($result->num_rows > 0) {
                        while ($contact = $result->fetch_assoc()) {
                            echo '<div class="directory-item">';
                            $type = htmlspecialchars($contact['contact_type']);
                            $value = htmlspecialchars($contact['contact_value']);
                            echo '<p>' . $type . '</p>';

                            if (strpos(strtolower($type), 'email') !== false) {
                                echo '<p><a href="mailto:' . $value . '">' . $value . '</a></p>';
                            } elseif (strpos(strtolower($type), 'website') !== false) {
                                echo '<p><a href="http://' . $value . '" target="_blank">' . $value . '</a></p>';
                            } else {
                                echo '<p><a href="tel:' . $value . '">' . $value . '</a></p>';
                            }

                            echo '</div>';
                        }
                    } else {
                        echo '<p>No contact information available.</p>';
                    }
                    $conn->close();
                ?>
            </div>
        </div>
    </div>


    <?php include('footer.php'); ?>

</body>
</html>
