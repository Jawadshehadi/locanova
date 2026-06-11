<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once "../db_connect.php";

$review_id = $_POST['review_id'] ?? '';

if (!$review_id) {
    echo json_encode(["status" => false, "message" => "Review ID Missing"]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
$stmt->bind_param("i", $review_id);

if ($stmt->execute()) {
    echo json_encode(["status" => true, "message" => "Review deleted successfully!"]);
} else {
    echo json_encode(["status" => false, "message" => "Failed to delete review"]);
}

$stmt->close();
$conn->close();
?>
