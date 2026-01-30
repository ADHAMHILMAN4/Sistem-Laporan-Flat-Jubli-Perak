<?php
include('db.php');
session_start();
if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = isset($_POST['name']) ? $conn->real_escape_string($_POST['name']) : '';
    $phone = isset($_POST['phone']) ? $conn->real_escape_string($_POST['phone']) : '';

    if (empty($name) || empty($phone)) {
        //echo "Error: Both name and phone number are required.";
        //exit;
    } elseif (!preg_match("/^\+60[0-9]{9,10}$/", $phone)) {
        echo "Invalid phone number format!";
        //exit;
    } else {
        $sql = "INSERT INTO emergency_contacts (name, phone_number, department) VALUES ('$name', '$phone', 'General')";
        if ($conn->query($sql) === TRUE) {
            echo "Number added successfully!";
        } else {
            echo "Error: " . $conn->error;
        }
    }
}
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Number</title>
    <link rel="stylesheet" href="css/addNumber.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <script defer src="js/addNumber.js"></script>
    <link rel="stylesheet" href="css/header.css"> 
    <link rel="stylesheet" href="css/sidebar.css"> 
    <script defer src="js/sidebar.js"></script>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>
    
    <div class="main-content" id="main-content">
        <header>
            <div class="header-content">
                <h2>Add Number</h2>
            </div>
        </header>
        
    <div class="form-container">
     <form action="addNumber.php" method="POST" id="complaintForm">
    <div class="form-group">
        <label for="name">Name:</label>
        <input id="name" name="name" placeholder="Name" type="text" required minlength="8" maxlength="50">
    </div>
    <div class="form-group">
        <label for="phone">Phone Number:</label>
        <input type="tel" id="phone" name="phone" placeholder="+60XXXXXXXXX / +60XXXXXXXXXX" pattern="\+60[0-9]{9,10}" title="Example: +60XXXXXXXXX / +60XXXXXXXXXX"required>
    </div>
      <div class="form-actions">
       <button class="submit-btn" type="submit">
        Add
       </button>
       <button class="cancel-btn" type="button" onclick="goBack()">
        Cancel
       </button>
      </div>
     </form>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <h3>Number has been added !</h3>
            <p>Residents can now contact the number added in case of emergency.</p>
            <button onclick="window.location.href='emergencyAdmin.php'">Continue</button>
        </div>
    </div>

    <script>

document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("complaintForm").addEventListener("submit", function (event) {
        event.preventDefault(); // Prevent default form submission

        const name = document.getElementById("name").value;
        const phone = document.getElementById("phone").value;
        const phonePattern = /^\+60[0-9]{9,10}$/; // Matches Malaysian phone numbers

        // Perform client-side validation
        if (!name) {
            alert("Name is required!");
            return;
        }

        if (!phonePattern.test(phone)) {
            alert("Invalid phone number format! Please enter a valid Malaysian phone number.");
            return;
        }

        // If client-side validation passes, proceed to submit the data via AJAX
        const formData = new FormData(this);
        fetch("addNumber.php", {
            method: "POST",
            body: formData,
        })
            .then((response) => response.text())
            .then((data) => {
                if (data.includes("Number added successfully!")) {
                    // Show success modal on server-side success
                    showSuccessModal();
                } else {
                    alert("Error: " + data); // Display error if the server reports any issues
                }
            })
            .catch((error) => console.error("Error:", error));
    });

    // Function to show the success modal
    function showSuccessModal() {
        document.getElementById("successModal").style.display = "flex"; // Set modal display to flex
    }
});





        function goBack() {
        window.history.back();
        }

    </script>

</body>
</html>
