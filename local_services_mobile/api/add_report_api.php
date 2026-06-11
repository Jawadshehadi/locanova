<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once "../db_connect.php";

$user_id = $_POST['user_id'] ?? '';
$owner_id = $_POST['owner_id'] ?? '';
$reason = $_POST['reason'] ?? '';
$description = $_POST['description'] ?? '';

if(!$user_id || !$owner_id || !$reason){
    echo json_encode(["status" => false, "message" => "Missing required fields"]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO reports (user_id, owner_id, reason, description, report_date, status) VALUES (?, ?, ?, ?, NOW(), 'pending')");
$stmt->bind_param("iiss", $user_id, $owner_id, $reason, $description);

if($stmt->execute()){
    echo json_encode(["status" => true, "message" => "Report submitted successfully!"]);
} else {
    echo json_encode(["status" => false, "message" => "Failed to submit report"]);
}

$stmt->close();
$conn->close();
?>
