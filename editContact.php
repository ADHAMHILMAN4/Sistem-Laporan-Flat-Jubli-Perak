<?php
session_start();
include 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

// Fetch contact data if contact_id is provided
if (isset($_GET['contact_id'])) {
    $contact_id = $_GET['contact_id'];

    // Fetch the current contact details from the database
    $sql = "SELECT * FROM emergency_contacts WHERE contact_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $contact_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $contact = $result->fetch_assoc();

    // Check if contact exists
    if (!$contact) {
        echo "Contact not found!";
        exit();
    }
}

// Handle form submission to update the contact
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $phone_number = trim($_POST['phone_number']);

    // Validate the input fields
    if (empty($name) || empty($phone_number)) {
        echo "Error: Name and Phone Number are required.";
    } elseif (!preg_match('/^\+60[0-9]{9,10}$/', $phone_number)) {
        echo "Invalid phone number format! It should start with +60 and have 9-10 digits.";
    } else {
        // Update the contact details in the database
        $update_sql = "UPDATE emergency_contacts SET name = ?, phone_number = ? WHERE contact_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssi", $name, $phone_number, $contact_id);

        if ($stmt->execute()) {
            $_SESSION['update_success'] = true;
            echo "Contact updated successfully!";
            header("Location: emergencyAdmin.php"); // Redirect to admin page after successful update
            exit();
        } else {
            $_SESSION['update_success'] = false;
            echo "Error updating contact: " . $stmt->error;
        }
    }
}
?>

        <form action="editContact.php?contact_id=<?php echo htmlspecialchars($contact['contact_id']); ?>" method="POST">
            <h2>Edit Emergency Contact</h2>

            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($contact['name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="phone_number">Phone Number:</label>
                <input type="text" name="phone_number" id="phone_number" value="<?php echo htmlspecialchars($contact['phone_number']); ?>" required>
                <small>Enter a valid phone number starting with +60 (9-10 digits).</small>
            </div>

            <button type="submit" class="submit-btn">Update Contact</button>
        </form>


</body>
</html>
