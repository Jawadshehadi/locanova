<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require_once "../db_connect.php";

$user_id = intval($_GET["user_id"] ?? 0);

if (!$user_id) {
    echo json_encode(["status" => false, "message" => "Missing user ID"]);
    exit;
}

$stmt = $conn->prepare("SELECT points FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode([
        "status" => true,
        "points" => intval($row["points"])
    ]);
} else {
    echo json_encode(["status" => false, "message" => "User not found"]);
}
