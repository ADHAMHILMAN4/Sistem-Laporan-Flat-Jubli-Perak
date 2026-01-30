<?php
// upload_file.php
$uploadDirectory = 'news_image/';
$response = ['success' => false, 'message' => ''];

if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
    $fileName = $_FILES['file']['name'];
    $fileTmpName = $_FILES['file']['tmp_name'];
    $fileDestination = $uploadDirectory . basename($fileName);

    if (move_uploaded_file($fileTmpName, $fileDestination)) {
        $response['success'] = true;
        $response['message'] = "File uploaded successfully!";
    } else {
        $response['message'] = "Error uploading the file.";
    }
} else {
    $response['message'] = "No file uploaded or file upload error.";
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
