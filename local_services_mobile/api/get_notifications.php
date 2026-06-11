<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require_once "../db_connect.php";

$user_id = intval($_GET["user_id"] ?? 0);

if ($user_id <= 0) {
    echo json_encode(["status" => false, "message" => "Missing user_id"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        n.id,
        n.title,
        n.message,
        n.booking_id,
        n.is_read,
        n.created_at,
        b.booking_date,
        b.status AS booking_status,
        b.notes AS booking_notes,
        s.id AS service_id,
        s.name AS service_name,
        s.description AS service_description,
        s.email AS service_email,
        s.phone AS service_phone,
        s.working_hours,
        s.profile_image,
        s.location_link,
        s.address AS service_address,
        s.category AS service_category,
        s.price AS service_price,
        u.name AS owner_name,
        u.phone AS owner_phone
    FROM notifications n
    JOIN bookings b ON n.booking_id = b.id
    JOIN services s ON b.service_id = s.id
    JOIN users u ON b.owner_id = u.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$notifications = [];

while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

echo json_encode([
    "status" => true,
    "data" => $notifications,
    "count" => count($notifications)
]);
?>