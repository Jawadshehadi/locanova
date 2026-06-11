<?php
session_start();

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

require_once "../db_connect.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode(["status" => false, "message" => "Unauthorized"]);
    exit;
}

$user_id = (int)$_SESSION["user_id"];

try {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    echo json_encode(["status" => true]);

} catch (Exception $e) {
    error_log("MARK READ ERROR: " . $e->getMessage());
    echo json_encode(["status" => false, "message" => "Server error"]);
}
?>
