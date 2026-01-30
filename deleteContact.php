<?php
session_start();
include 'db.php';

if (isset($_POST['contact_id'])) {
    $contact_id = $_POST['contact_id'];

    // Ensure the contact_id is valid
    if (is_numeric($contact_id)) {
        // The table name can be different for "Contact Us" and "Emergency Contacts"
        $tableName = (isset($_POST['type']) && $_POST['type'] == 'contact_us') ? 'contact_us' : 'emergency_contacts';
        $sql = "DELETE FROM emergency_contacts WHERE contact_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $contact_id);

        if ($stmt->execute()) {
            // Return a success response in JSON format
            echo json_encode([
                'status' => 'success',
                'message' => 'Contact deleted successfully.'
            ]);
        } else {
            // Return an error response in JSON format
            echo json_encode([
                'status' => 'error',
                'message' => 'There was an error deleting the contact.'
            ]);
        }

        $stmt->close();
    }
}
?>
