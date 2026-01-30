<?php
session_start();
include 'db.php'; 

if (!isset($_SESSION['role'])) { // Check if user is not logged in
    header("Location: no_permission.php"); // Redirect to no_permission.php
    exit(); // Stop further execution
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Emergency Directory</title>
    <link rel="stylesheet" href="css/emergency_directory.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <script defer src="js/emergencyAdmin.js"></script>
    <link rel="stylesheet" href="css/header.css"> 
    <link rel="stylesheet" href="css/sidebar.css"> 
    <script defer src="js/sidebar.js"></script>
    <style>
        /* General Body and Layout Styles */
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

        .tabs {
            display: flex;
            justify-content: left;
            margin-top: 10px;
            margin-bottom: 20px;
        }

        .tabs button {
            background: none;
            border: none;
            padding: 10px 15px;
            font-size: 1.2rem;
            cursor: pointer;
            color: #333;
        }

        .tabs button.active {
            border-bottom: 2px solid #192653;
            font-weight: bold;
            color: #192653;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
            word-wrap: break-word;
        }

        th {
            background-color: #f9fafb;
            font-weight: 500;
            text-transform: uppercase;
            color: #333;
        }

        /* Updated Actions Style */
        .actions {
            display: flex;
            gap: 10px; /* Space between buttons */
            align-items: center; /* Vertically align buttons */
        }

        /* Button Styles */
        .call-btn {
            background-color: #28a745; /* Green */
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .call-btn:hover {
            background-color: #218838; /* Darker green on hover */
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

        /* Styling for Add Contact Button */
        .add-contact-btn {
            margin-top: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #007bff; /* Blue background */
            color: #fff; /* White text */
            border: none;
            border-radius: 4px;
            padding: 10px 20px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-transform: uppercase;
            text-decoration: none;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        }

        .add-contact-btn i {
            margin-right: 8px; /* Space between icon and text */
            font-size: 18px;
        }

        .add-contact-btn:hover {
            background-color: #0056b3; /* Darker blue on hover */
            transform: translateY(-2px); /* Lift effect on hover */
        }

        .add-contact-btn:active {
            background-color: #003f7f; /* Even darker blue when clicked */
            transform: translateY(0); /* Reset lift effect */
        }

.modal {
    display: none; /* Hidden by default */
    position: fixed; /* Stay in place */
    z-index: 1; /* Sit on top */
    left: 0;
    top: 0;
    width: 100%; /* Full width */
    height: 100%; /* Full height */
    background-color: rgba(0, 0, 0, 0.4); /* Black with opacity */
    padding-top: 60px;
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 30px;
    border: 1px solid #888;
    width: 90%;
    max-width: 800px;
}

.close-btn {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close-btn:hover,
.close-btn:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}


        h2 {
            font-size: 24px;
            margin-bottom: 20px;
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            font-size: 16px;
            color: #555;
        }

        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 16px;
        }

        .submit-btn {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background-color: #0056b3;
        }

        /* Modal Styles for successModal */
#successModal {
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

#successModal .modal-content {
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

#successModal .modal-content .close {
    color: #555;
    font-size: 24px;
    font-weight: bold;
    position: absolute;
    top: 10px;
    right: 15px;
    cursor: pointer;
    transition: color 0.3s;
}

#successModal .modal-content .close:hover,
#successModal .modal-content .close:focus {
    color: #000;
}

#successModal .modal-content p {
    font-size: 1.2rem;
    color: #333;
    margin-top: 20px;
    margin-bottom: 20px; /* Added spacing between text and button */
    font-family: 'Roboto', sans-serif;
}

#successModal .modal-content .success-icon {
    font-size: 130px; /* Increased size for a bigger icon */
    color: #4CAF50; /* Ensure the color remains green */
    margin-bottom: 15px; /* Maintain spacing below the icon */
}

#successModal .modal-content button {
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

#successModal .modal-content button:hover {
    background-color: #0056b3;
}

#successModal .modal-content .success-message {
    font-size: 1.5rem; /* Slightly larger font for emphasis */
    font-weight: bold; /* Make it bold */
    color: #4CAF50 !important; /* Force green color */
    margin-top: 10px; /* Add spacing above the message */
    margin-bottom: 15px; /* Add spacing below the message */
    font-family: 'Roboto', sans-serif;
}

        /* Modal Styles for deleteModal */
#deleteModal {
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

#deleteModal .modal-content {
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

#delete .modal-content .close {
    color: #555;
    font-size: 24px;
    font-weight: bold;
    position: absolute;
    top: 10px;
    right: 15px;
    cursor: pointer;
    transition: color 0.3s;
}

#deleteModal .modal-content .close:hover,
#deleteModal .modal-content .close:focus {
    color: #000;
}

#deleteModal .modal-content p {
    font-size: 1.2rem;
    color: #333;
    margin-top: 20px;
    margin-bottom: 20px; /* Added spacing between text and button */
    font-family: 'Roboto', sans-serif;
}

#deleteModal .modal-content .success-icon {
    font-size: 130px; /* Increased size for a bigger icon */
    color: #4CAF50; /* Ensure the color remains green */
    margin-bottom: 15px; /* Maintain spacing below the icon */
}

#deleteModal .modal-content button {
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

#deleteModal .modal-content button:hover {
    background-color: #0056b3;
}

#deleteModal .modal-content .success-message {
    font-size: 1.5rem; /* Slightly larger font for emphasis */
    font-weight: bold; /* Make it bold */
    color: #4CAF50 !important; /* Force green color */
    margin-top: 10px; /* Add spacing above the message */
    margin-bottom: 15px; /* Add spacing below the message */
    font-family: 'Roboto', sans-serif;
}

    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="main-content"> 
        <header>
            <h2>Emergency Directory List</h2>
        </header>
        <div class="custom-divider"></div>

        <div class="block-section">
            <div class="tabs">
                <button onclick="showSection('emergency')" id="emergencyTab" class="active">Emergency</button>
                <button onclick="showSection('contact')">Contact Us</button>
            </div>

            <div id="emergency" class="directory-list">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $sql = "SELECT contact_id, name, phone_number, department FROM emergency_contacts";
                            $result = $conn->query($sql);

                            if ($result->num_rows > 0) {
                                while ($contact = $result->fetch_assoc()) {
                                    echo '<tr>';
                                    echo '<td>' . htmlspecialchars($contact['name']) . '</td>';
                                    echo '<td>' . htmlspecialchars($contact['phone_number']) . '</td>';
                                    echo '<td class="actions">';
                                    echo '<a href="tel:' . htmlspecialchars($contact['phone_number']) . '" class="call-btn"><i class="fas fa-phone"></i> Call</a>';

                                    echo '<a href="javascript:void(0);" onclick="openModal(\'editContact.php?contact_id=' . htmlspecialchars($contact['contact_id']) . '\')" class="edit-btn"><i class="fas fa-edit"></i> Edit</a>';
                                    echo '<form action="deleteContact.php" method="POST" class="delete-form">';
                                    echo '<input type="hidden" name="contact_id" value="' . htmlspecialchars($contact['contact_id']) . '">';
                                    echo '<button type="submit" class="delete-btn" data-php-file="deleteContact.php"><i class="fas fa-trash"></i> Delete</button>';
                                    echo '</form>';
                                    echo '</td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3">No emergency contacts available.</td></tr>';
                            }
                        ?>
                    </tbody>
                </table>
                <form action="addNumber.php" method="post" class="form-actions">
                    <button type="submit" class="add-contact-btn">
                        <i class="fas fa-plus-circle"></i> Add Number
                    </button>
                </form>
            </div>

            <div id="contact" class="directory-list" style="display: none;">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $sql = "SELECT contact_id, contact_type, contact_value FROM contact_us";
                            $result = $conn->query($sql);

                            if ($result->num_rows > 0) {
                                while ($contact = $result->fetch_assoc()) {
                                    echo '<tr>';
                                    $type = htmlspecialchars($contact['contact_type']);
                                    $value = htmlspecialchars($contact['contact_value']);

                                    echo '<td>' . $type . '</td>';
                                    echo '<td>';
                                    if (strpos(strtolower($type), 'email') !== false) {
                                        echo '<a href="mailto:' . $value . '">' . $value . '</a>';
                                    } elseif (strpos(strtolower($type), 'website') !== false) {
                                        echo '<a href="http://' . $value . '" target="_blank">' . $value . '</a>';
                                    } else {
                                        echo '<a href="tel:' . $value . '">' . $value . '</a>';
                                    }
                                    echo '</td>';
                                    echo '<td class="actions">';
                                

                                    echo '<a href="javascript:void(0);" onclick="openModal(\'editContactUs.php?contact_id=' . htmlspecialchars($contact['contact_id']) . '\')" class="edit-btn"><i class="fas fa-edit"></i> Edit</a>';

                                    echo '<form action="deleteContactUs.php" method="POST">';
                                    echo '<input type="hidden" name="contact_id" value="' . htmlspecialchars($contact['contact_id']) . '">';
                                    echo '<button type="submit" class="delete-btn" data-php-file="deleteContactUs.php"><i class="fas fa-trash"></i> Delete</button>';
                                    echo '</form>';
                                    echo '</td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3">No contact information available.</td></tr>';
                            }
                        ?>
                    </tbody>
                </table>
                <form action="addContact.php" method="post" class="form-actions">
                    <button type="submit" class="add-contact-btn">
                        <i class="fas fa-plus-circle"></i> Add Contact
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Structure -->
<div id="editContactModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <div id="modal-body"></div> <!-- This will be dynamically filled with the form -->
    </div>
</div>

<!-- Success Modal -->
<div id="successModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <p class="success-message">Successful!</p> <!-- Dynamic success message will be here -->
        <p id="successMessageText">Contact updated successfully</p> <!-- Default text, will be updated dynamically -->
        <button onclick="closeSuccessModal()">Close</button>
    </div>
</div>

<!-- Success Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <p class="success-message">Successful!</p> <!-- Dynamic success message will be here -->
        <p id="successMessageText">Contact deleted successfully</p> <!-- Default text, will be updated dynamically -->
        <button onclick="closeDeleteModal()">Close</button>
    </div>
</div>



<?php include('footer_admin.php'); ?>

    <script>
        window.onload = function() {
            <?php if (isset($_SESSION['update_success']) && $_SESSION['update_success'] === true): ?>
                // Show the success modal if the update was successful
                openSuccessModal();

                // Unset the session variable after displaying the modal
                <?php unset($_SESSION['update_success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['delete_success']) && $_SESSION['delete_success'] === true): ?>
                openDeleteModal("Contact deleted successfully");
                <?php unset($_SESSION['delete_success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['delete_error']) && $_SESSION['delete_error'] === true): ?>
                openDeleteModal("There was an error deleting the contact.");
                <?php unset($_SESSION['delete_error']); ?>
            <?php endif; ?>
            };




        function openModal(url) {
            var modal = document.getElementById("editContactModal");
            var modalBody = document.getElementById("modal-body");
            fetch(url)
                .then(response => response.text())
                .then(html => {
                    modalBody.innerHTML = html; // Insert the form content into the modal
                    modal.style.display = "block"; // Show the modal
                });
        }

        function closeModal() {
            var modal = document.getElementById("editContactModal");
            modal.style.display = "none";
        }

        function openSuccessModal(message) {
            var successModal = document.getElementById("successModal");
            successModal.style.display = "block";
            document.querySelector("#successModal .success-message").textContent = message;
        }

        function closeSuccessModal() {
            var successModal = document.getElementById("successModal");
            successModal.style.display = "none";

            // Redirect to the same page after closing the modal
            window.location.href = "emergencyAdmin.php";
        }

        function openDeleteModal(message) {
            var deleteModal = document.getElementById("deleteModal");
            deleteModal.style.display = "block";
            document.querySelector("#deleteModal .success-message").textContent = message;
        }

        function closeDeleteModal() {
            var deleteModal = document.getElementById("deleteModal");
            deleteModal.style.display = "none";

            // Redirect to the same page after closing the modal
            window.location.href = "emergencyAdmin.php";
        }



        function showSection(sectionId) {
            document.getElementById('emergency').style.display = 'none';
            document.getElementById('contact').style.display = 'none';
            document.getElementById(sectionId).style.display = 'block';

            const tabs = document.querySelectorAll('.tabs button');
            tabs.forEach(tab => tab.classList.remove('active'));

            document.getElementById(sectionId + 'Tab').classList.add('active');
        }

        function handleDelete(event) {
                event.preventDefault(); // Prevent form submission
                var form = event.target;
                var contactId = form.querySelector('input[name="contact_id"]').value;
                
                // You can make an AJAX request here to delete the contact (optional)
                // For simplicity, we will just show the success modal immediately

                // Show the success modal
                openDeleteModal("Contact deleted successfully");

                // Optional: If you need to reload the page after showing the modal:
                setTimeout(function() {
                    window.location.reload(); // Reload the page after 2 seconds to reflect the change
                }, 2000);
        }

        
// Modify the form to use AJAX for deletion
document.querySelectorAll('.delete-btn').forEach(button => {
    button.addEventListener('click', function(event) {
        event.preventDefault();  // Prevent the form from submitting normally

        // Get the contact_id from the hidden input field
        const contactId = button.closest('form').querySelector('input[name="contact_id"]').value;

        console.log("Contact ID:", contactId); // Add this to check the contact ID

        // Get the PHP file to use (either deleteContact.php or deleteContactUs.php)
        const phpFile = button.getAttribute('data-php-file');

        console.log("PHP File:", phpFile); // Add this to check the PHP file

        // Perform the AJAX request
        fetch(phpFile, {
            method: 'POST',
            body: new URLSearchParams({
                'contact_id': contactId
            })
        })
        .then(response => response.json()) // Assuming the response is JSON
        .then(data => {
            console.log("Response Data:", data); // Add this to debug the response

            if (data.status === 'success') {
                // Show success modal
                openDeleteModal(data.message);

                // Reload the page after a short delay to reflect the changes
                setTimeout(function() {
                    window.location.reload(); // Reload the page after 2 seconds
                }, 2000);
            } else {
                alert(data.message); // Show error message if deletion failed
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('There was an error deleting the contact.');
        });
    });
});







    </script>
</body>
</html>
