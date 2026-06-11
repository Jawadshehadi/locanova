<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once "../db_connect.php";

$service_id     = (int)($_POST['service_id'] ?? 0);
$customer_name  = trim($_POST['customer_name'] ?? '');
$rating         = (int)($_POST['rating'] ?? 0);
$comment        = trim($_POST['comment'] ?? '');

if ($service_id <= 0 || $customer_name === '' || $rating <= 0) {
    echo json_encode([
        "status" => false,
        "message" => "Required fields missing"
    ]);
    exit;
}

/* ✅ STEP 1: Validate service */
$check = $conn->prepare("
    SELECT id 
    FROM services 
    WHERE id = ?
");
$check->bind_param("i", $service_id);
$check->execute();
$service = $check->get_result()->fetch_assoc();
$check->close();

if (!$service) {
    echo json_encode([
        "status" => false,
        "message" => "Invalid service"
    ]);
    exit;
}

/* ✅ STEP 2: Insert review */
$stmt = $conn->prepare("
    INSERT INTO reviews (service_id, customer_name, rating, comment, created_at)
    VALUES (?, ?, ?, ?, NOW())
");
$stmt->bind_param(
    "isis",
    $service_id,
    $customer_name,
    $rating,
    $comment
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => true,
        "message" => "Review added successfully"
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Failed to add review"
    ]);
}

$stmt->close();
$conn->close();
