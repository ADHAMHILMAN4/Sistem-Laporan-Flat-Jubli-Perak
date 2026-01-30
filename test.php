<?php
include 'db.php';

$sql_staff = "SELECT user_id, name FROM users WHERE role = 'maintenance_staff'";
$result_staff = $conn->query($sql_staff);

if ($result_staff && $result_staff->num_rows > 0) {
    while ($staff = $result_staff->fetch_assoc()) {
        echo "User ID: " . $staff['user_id'] . " - Name: " . $staff['name'] . "<br>";
    }
} else {
    echo "No maintenance staff found. Query Error: " . $conn->error;
}

$conn->close();
?>
