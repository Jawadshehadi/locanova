<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$service_id = $_GET['service_id'] ?? '';

if (!$service_id) {
    echo json_encode(["status" => false, "message" => "Service ID Missing"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, customer_name, rating, comment FROM reviews WHERE service_id = ?");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$result = $stmt->get_result();

$reviews = [];
while($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}

echo json_encode(["status" => true, "data" => $reviews]);
$conn->close();
?>
