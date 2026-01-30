<?php
include('db.php');
session_start();
if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $contact = isset($_POST['contact']) ? trim($_POST['contact']) : '';

    // Stop if fields are empty
    if (empty($name) || empty($contact)) {
        echo "Error: Name and contact are required.";
        //exit;
    }else if (!preg_match('/^\+60[0-9]{9,10}$/', $contact) &&
        !filter_var($contact, FILTER_VALIDATE_EMAIL) &&
        (!filter_var($contact, FILTER_VALIDATE_URL) && !preg_match('/^[a-zA-Z0-9-]+\.[a-zA-Z]{2,}$/', $contact))
    ) {
        echo "Invalid contact format!";
        exit;
    }else{
        $sql = "INSERT INTO contact_us (contact_type, contact_value) VALUES ('$name', '$contact')";
        if ($conn->query($sql) === TRUE) {
            echo "Contact added successfully!";
        } else {
            echo "Error: " . $conn->error;
        }
    }

    if (!preg_match('/^\+60[0-9]{9,10}$/', $contact) && !filter_var($contact, FILTER_VALIDATE_EMAIL)) {
    if (!preg_match('/^https?:\/\//', $contact)) {
        $contact = 'http://' . $contact;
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
    <title>Add Contact</title>
    <link rel="stylesheet" href="css/addContact.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <script defer src="js/addContact.js"></script>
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
                <h2>ADD CONTACT</h2>
            </div>
        </header>
        
    <div class="form-container">
     <form id="complaintForm" onsubmit="return false;">
    <div class="form-group">
        <label for="name">Name:</label>
        <input id="name" name="name" placeholder="Insert name" type="text" required>
    </div>
    <div class="form-group">
        <label for="contact">Contact:</label>
        <input 
            id="contact" 
            name="contact" 
            type="text" 
            placeholder="Phone, Email, or Website" 
            required 
            pattern="(\+60[0-9]{9,10})|(^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$)|(/^(https?:\/\/)?(www\.)?([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}(\/\S*)?$/"
            title="Please enter a valid phone number (+60XXXXXXXXX or +60XXXXXXXXXX), email address, or website URL (https://example.com)."
        >
    </div>
    <div class="form-actions">
        <button class="submit-btn" type="submit">Add</button>
        <button class="cancel-btn" type="button" onclick="goBack()">Cancel</button>
    </div>
</form>

    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <h3>Contact has been added !</h3>
            <p>Residents can now contact us via the contact that has been added if they have any queries.</p>
            <button onclick="window.location.href='addContact.php'">Continue</button>
        </div>
    </div>

    <script>

document.getElementById("complaintForm").addEventListener("submit", function (event) {
    event.preventDefault(); // Prevent the default form submission

    const contact = document.getElementById("contact").value;
    const name = document.getElementById("name").value;
    const phonePattern = /^\+60[0-9]{9,10}$/; // Matches Malaysian phone numbers
    const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/; // Matches emails
    const websitePattern = /^(https?:\/\/)?(www\.)?([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}(\/\S*)?$/;// Matches URLs

    // Perform client-side validation
    if (!name) {
        alert("Name is required!");
        return;
    }

    if (
        !phonePattern.test(contact) &&
        !emailPattern.test(contact) &&
        !websitePattern.test(contact)
    ) {
        alert("Invalid contact format! Please enter a valid phone number, email address, or website URL.");
        return;
    }

    // If client-side validation passes, proceed to submit the data via AJAX
    const formData = new FormData(this);
    fetch("addContact.php", {
        method: "POST",
        body: formData,
    })
        .then((response) => response.text())
        .then((data) => {
            if (data.includes("Contact added successfully!")) {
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
            document.getElementById("successModal").style.display = "flex";
        }

        // Function to go back
        function goBack() {
            window.history.back();
        }



    </script>

</body>
</html>
