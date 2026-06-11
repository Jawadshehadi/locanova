<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$owner_id = $_GET['owner_id'] ?? null;

if (!$owner_id) {
    echo json_encode([
        "status" => false,
        "message" => "owner_id required"
    ]);
    exit;
}

$stmt = $conn->prepare("
    SELECT id, available_from, available_to
    FROM availability
    WHERE owner_id = ?
    ORDER BY available_from
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "status" => true,
    "data" => $data
]);
