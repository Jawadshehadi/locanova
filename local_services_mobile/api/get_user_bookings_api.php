<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require_once "../db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = intval($_GET['user_id'] ?? 0);

if (!$user_id) {
    echo json_encode(["status" => false, "message" => "User ID required"]);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT 
            b.id,
            b.service_id,
            b.booking_date,
            b.status,
            b.notes,
            s.name as service_name,
            s.price,
            u.name as owner_name,
            p.original_amount,
            p.discount_amount,
            p.final_amount,
            p.used_points,
            p.discount_type,
            p.payment_status
        FROM bookings b
        LEFT JOIN services s ON b.service_id = s.id
        LEFT JOIN users u ON b.owner_id = u.id
        LEFT JOIN payments p ON b.id = p.booking_id
        WHERE b.user_id = ?
        ORDER BY b.booking_date DESC
    ");
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $bookings = [];
    
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
    
    echo json_encode([
        "status" => true,
        "data" => $bookings,
        "count" => count($bookings)
    ]);

} catch (Exception $e) {
    echo json_encode([
        "status" => false,
        "message" => "Error: " . $e->getMessage()
    ]);
}
?>