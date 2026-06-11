<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$user_id = intval($_POST['user_id']);
$old = $_POST['old_password'] ?? '';
$new = $_POST['new_password'] ?? '';

if (!$user_id || !$old || !$new) {
    echo json_encode(["status" => false, "message" => "Missing fields"]);
    exit;
}

$stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows == 0) {
    echo json_encode(["status" => false, "message" => "User not found"]);
    exit;
}

$stmt->bind_result($db_pass);
$stmt->fetch();

if (!password_verify($old, $db_pass)) {
    echo json_encode(["status" => false, "message" => "Old password is incorrect"]);
    exit;
}

$new_hashed = password_hash($new, PASSWORD_DEFAULT);

$update = $conn->prepare("UPDATE users SET password=? WHERE id=?");
$update->bind_param("si", $new_hashed, $user_id);

if ($update->execute()) {
    echo json_encode(["status" => true, "message" => "Password updated successfully"]);
} else {
    echo json_encode(["status" => false, "message" => "Failed to update password"]);
}

$stmt->close();
$conn->close();
?>
