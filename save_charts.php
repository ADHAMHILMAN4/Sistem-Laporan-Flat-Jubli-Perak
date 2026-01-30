<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['complaintsByTypeImage']) && isset($_POST['complaintsByStatusImage'])) {
        // Get the base64 encoded image data
        $complaintsByTypeImageData = $_POST['complaintsByTypeImage'];
        $complaintsByStatusImageData = $_POST['complaintsByStatusImage'];

        // Clean the base64 data to remove the prefix (data:image/png;base64,)
        $complaintsByTypeImageData = str_replace('data:image/png;base64,', '', $complaintsByTypeImageData);
        $complaintsByStatusImageData = str_replace('data:image/png;base64,', '', $complaintsByStatusImageData);

        // Decode the base64 data into binary
        $complaintsByTypeImageBinary = base64_decode($complaintsByTypeImageData);
        $complaintsByStatusImageBinary = base64_decode($complaintsByStatusImageData);

        // Define file paths to save the images
        $complaintsByTypeFilePath = 'charts/complaints_by_type_' . time() . '.png';
        $complaintsByStatusFilePath = 'charts/complaints_by_status_' . time() . '.png';

        // Create the 'charts' directory if it doesn't exist
        if (!file_exists('charts')) {
            mkdir('charts', 0777, true);
        }

        // Save the images as PNG files
        file_put_contents($complaintsByTypeFilePath, $complaintsByTypeImageBinary);
        file_put_contents($complaintsByStatusFilePath, $complaintsByStatusImageBinary);

        // Return success response
        echo json_encode([
            'status' => 'success',
            'complaintsByTypeFilePath' => $complaintsByTypeFilePath,
            'complaintsByStatusFilePath' => $complaintsByStatusFilePath
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing chart data']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
