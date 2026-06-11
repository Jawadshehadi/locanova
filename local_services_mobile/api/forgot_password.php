<?php
require_once "../db_connect.php";
require_once "../vendor/phpmailer/phpmailer/src/PHPMailer.php";
require_once "../vendor/phpmailer/phpmailer/src/SMTP.php";
require_once "../vendor/phpmailer/phpmailer/src/Exception.php";

use PHPMailer\PHPMailer\PHPMailer;

header("Content-Type: application/json");

$email = trim($_POST['email'] ?? '');

if ($email == '') {
    echo json_encode(["status" => false, "message" => "Email required"]);
    exit;
}

// Check if email exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows == 0) {
    echo json_encode(["status" => false, "message" => "Email not found"]);
    exit;
}

// Create token
$token = bin2hex(random_bytes(32));
$expires = date("Y-m-d H:i:s", time() + 3600);

// Store token in DB
$insert = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
$insert->bind_param("sss", $email, $token, $expires);
$insert->execute();

$resetLink = "http:/10.203.227.232/local_services_mobile/api/reset_password.php?token=$token";

// SEND EMAIL
$mail = new PHPMailer();
$mail->isSMTP();
$mail->Host = "smtp.gmail.com";
$mail->SMTPAuth = true;
$mail->Username = "projectfinal042@gmail.com";
$mail->Password = "ihpoypwolvjqvtcy";
$mail->SMTPSecure = "tls";
$mail->Port = 587;

$mail->setFrom("projectfinal042@gmail.com", "Local Services");
$mail->addAddress($email);
$mail->Subject = "Password Reset Request";

$mail->Body = "Click this link to reset your password:\n$resetLink\n(valid for 1 hour)";

if ($mail->send()) {
    echo json_encode(["status" => true, "message" => "Reset link sent"]);
} else {
    echo json_encode(["status" => false, "message" => "Mail error"]);
}
