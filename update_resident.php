<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Assuming you have already validated the data
    $resident_id = $_POST['resident_id']; // Get the resident ID
    $new_name = $_POST['name'];           // Get the new name
    $new_block = $_POST['block'];         // Get the new block

    // Update the database with new information
    // Example database update code (adjust based on your structure)
    $query = "UPDATE residents SET name = '$new_name', block_id = '$new_block' WHERE id = '$resident_id'";
    $result = mysqli_query($conn, $query);

    if ($result) {
        // Return updated data as a JSON response
        echo json_encode([
            'status' => 'success',
            'updated_name' => $new_name,
            'updated_block' => $new_block
        ]);
    } else {
        echo json_encode(['status' => 'error']);
    }
}
?>
