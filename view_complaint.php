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
    <title>Complaint Status</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&amp;display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="view_complaint.css">
    <script defer src="view_complaint.js"></script> 
</head>
<body>
     <div class="sidebar" id="sidebar">
        <div class="top-section">
            <h2>Home</h2>
        </div>
        <div class="logo-section">
            <img src="logojubli.png" alt="FLAT JUBLI PERAK Logo"/>
        </div>
        <nav class="nav-links" id="nav-links">
            <a href="#">
                <i class="fas fa-home"></i>
                Dashboard
            </a>
            <a href="#">
                <i class="fas fa-newspaper"></i>
                News
            </a>
            <a href="#">
                <i class="fas fa-user"></i>
                Profile
            </a>
        </nav>
    </div>
    
    <header class="header">
        <div class="menu-icon" id="menu-icon" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </div>
        <div class="profile-icon"></div>
    </header>
    <div class="main-content" id="main-content">
     <!-- Dashboard Section -->  
    <div class="dashboard-welcome-section">
      <h1 class="text-lg font-medium ml-4">VIEW COMPLAINT</h1>
    </div>

        <div class="form-container">
                <h2>Complaint Form Status</h2>
            <div class="form-group">
                <label>Type:</label>
                <span class="value">Public Complaint</span>
            </div>
            <div class="form-group">
                <label>Category:</label>
                <span class="value">Public Complaint</span>
            </div>
            <div class="form-group">
                <label>Title:</label>
                <span class="value">Complaint about street lights</span>
            </div>
            <div class="form-group">
                <label>Describe the issue:</label>
                <span class="value">
                    The street lights on 5th Avenue have been out for over a week. This is causing safety concerns for residents walking at night.
                </span>
            </div>
            <div class="form-group">
                <label>Evidence:</label>
                <div class="image-container">
                    <img src="imgdashboard.jpg" alt="Uploaded picture of the issue" width="600" height="400"/>
                </div>
            </div>
            <div class="form-group">
                <label>Status:</label>
                <span class="status in-progress">In Progress</span>
            </div>
        </div>
    </div>
    <script src="js/view_complaint.js"></script>
</body>
</html>