<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$service_id = intval($_POST["service_id"] ?? 0);

$sql = "SELECT id, owner_id, name, description, email, phone, working_hours, 
               profile_image, location_link, address, category, price, created_at
        FROM services WHERE id = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $service_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode([
        "status" => true,
        "data" => $result->fetch_assoc()
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Service not found"
    ]);
}
