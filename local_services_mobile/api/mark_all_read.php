<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");
require_once "../db_connect.php";

$user_id = intval($_POST["user_id"] ?? 0);

if ($user_id <= 0) {
    echo json_encode(["status" => false, "message" => "Missing user_id"]);
    exit;
}

$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

echo json_encode(["status" => true]);
?>
