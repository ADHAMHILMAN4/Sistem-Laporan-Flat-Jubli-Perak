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
    $sql = "SELECT * FROM contact_us WHERE contact_id = ?";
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
    $contact_type = trim($_POST['contact_type']);
    $contact_value = trim($_POST['contact_value']);

    // Validate the input fields
    if (empty($contact_type) || empty($contact_value)) {
        echo "Error: Contact Type and Value are required.";
    } elseif (!preg_match('/^\+60[0-9]{9,10}$/', $contact_value) && 
              !filter_var($contact_value, FILTER_VALIDATE_EMAIL) &&
              !filter_var($contact_value, FILTER_VALIDATE_URL)) {
        echo "Invalid contact format! Must be a valid phone number, email, or URL.";
    } else {
        // Update the contact details in the database
        $update_sql = "UPDATE contact_us SET contact_type = ?, contact_value = ? WHERE contact_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssi", $contact_type, $contact_value, $contact_id);

        if ($stmt->execute()) {
            // Set session variable to trigger the success modal
            $_SESSION['update_success'] = true;
            header("Location: emergencyAdmin.php"); // Redirect to admin page after successful update
            exit();
        } else {
            echo "Error updating contact: " . $stmt->error;
        }
    }
}
?>

<form action="editContactUs.php?contact_id=<?php echo htmlspecialchars($contact['contact_id']); ?>" method="POST">
    <h2>Edit Contact Us Information</h2>

    <div class="form-group">
        <label for="contact_type">Contact Type:</label>
        <input type="text" name="contact_type" id="contact_type" value="<?php echo htmlspecialchars($contact['contact_type']); ?>" required>
    </div>

    <div class="form-group">
        <label for="contact_value">Contact Value:</label>
        <input type="text" name="contact_value" id="contact_value" value="<?php echo htmlspecialchars($contact['contact_value']); ?>" required>
        <small>Enter a valid phone number, email, or website URL.</small>
    </div>

    <button type="submit" class="submit-btn">Update Contact</button>
</form>

<?php if (isset($_SESSION['update_success']) && $_SESSION['update_success'] === true): ?>
    <script>
        window.onload = function() {
            openSuccessModal();
            <?php unset($_SESSION['update_success']); ?>
        };
    </script>
<?php endif; ?>
