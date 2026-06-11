<?php
ob_clean(); // Prevents any unwanted output (VERY IMPORTANT)
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once "../db_connect.php";

$user_id = $_POST['user_id'] ?? '';
$service_id = $_POST['service_id'] ?? '';

if (empty($user_id) || empty($service_id)) {
    echo json_encode([
        "status" => false,
        "message" => "Missing user_id or service_id!"
    ]);
    exit;
}

// Prevent duplicate favorites
$check = $conn->prepare("SELECT id FROM favorites WHERE user_id=? AND service_id=? LIMIT 1");
$check->bind_param("ii", $user_id, $service_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => false,
        "message" => "Already in favorites"
    ]);
    exit;
}

// Insert Favorite
$stmt = $conn->prepare("INSERT INTO favorites (user_id, service_id, created_at) VALUES (?, ?, NOW())");
$stmt->bind_param("ii", $user_id, $service_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => true,
        "message" => "Added to favorites successfully!"
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Database error!"
    ]);
}

$stmt->close();
$conn->close();
