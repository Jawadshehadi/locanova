<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$user_id = $_GET['user_id'] ?? '';

if (!$user_id) {
    echo json_encode(["status" => false, "message" => "User ID required"]);
    exit;
}

$sql = "SELECT f.id as favorite_id, s.*
        FROM favorites f
        INNER JOIN services s ON f.service_id = s.id
        WHERE f.user_id = ?
        ORDER BY f.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$baseURL = "http:/10.203.227.232/local_services_mobile/uploads/services_pics/";

$favorites = [];
while ($row = $result->fetch_assoc()) {
    if (!empty($row['profile_image'])) {
        $row['profile_image'] = $baseURL . $row['profile_image'];
    } else {
        $row['profile_image'] = $baseURL . "default.png";
    }
    $favorites[] = $row;
}

echo json_encode([
    "status" => true,
    "data" => $favorites
]);

$conn->close();
?>
