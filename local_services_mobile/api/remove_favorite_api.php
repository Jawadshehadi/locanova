<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$user_id = intval($_GET['user_id'] ?? 0);
$service_id = intval($_GET['service_id'] ?? 0);

if ($user_id == 0 || $service_id == 0) {
    echo json_encode([
        "status" => false,
        "message" => "Missing user_id or service_id"
    ]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND service_id = ?");
$stmt->bind_param("ii", $user_id, $service_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => true,
        "message" => "Favorite removed successfully"
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Failed to remove favorite"
    ]);
}
?>
