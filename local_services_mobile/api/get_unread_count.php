<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require_once "../db_connect.php";

$user_id = intval($_GET["user_id"] ?? 0);

if ($user_id <= 0) {
    echo json_encode(["status" => false, "count" => 0]);
    exit;
}

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total 
    FROM notifications 
    WHERE user_id = ? AND is_read = 0
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

echo json_encode([
    "status" => true,
    "count" => $row["total"]
]);
?>
