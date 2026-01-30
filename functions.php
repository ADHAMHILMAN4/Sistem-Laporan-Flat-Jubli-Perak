<?php
// functions.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';

// Function to send the access code email
function sendAccessCodeEmail($email, $access_code) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'adhamhilman26@gmail.com'; // Change to your email
        $mail->Password = 'wnds okgp avbd eufm'; // Change to your password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('adhamhilman26@gmail.com', 'Flat Jubli Perak System');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Access Code for Registration';
        $mail->Body = "Your access code is: <strong>$access_code</strong>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Function to insert new user into the database
function insertNewUser($conn, $email, $role, $access_code) {
    $stmt = $conn->prepare("INSERT INTO users (email, role, verification_code, is_verified) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("ssi", $email, $role, $access_code);

    return $stmt->execute();
}
?>
