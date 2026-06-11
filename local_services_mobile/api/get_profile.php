<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: POST, GET");

require_once "../db_connect.php";

$user_id = intval($_GET['user_id'] ?? $_POST['user_id'] ?? 0);

if ($user_id <= 0) {
    echo json_encode(["status" => false, "message" => "Invalid User ID"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, name, email, phone, address, profile_pic 
                         FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    $profile_pic = trim($row['profile_pic'] ?? "");
    $baseURL = "http:/10.203.227.232/local_services_mobile/uploads/profile_pics/";

    if ($profile_pic !== "" && file_exists("../uploads/profile_pics/$profile_pic")) {
        $imageURL = $baseURL . $profile_pic;
    } else {
        $imageURL = $baseURL . "default.png";
    }

    echo json_encode([
        "status" => true,
        "user" => [
            "id" => $row['id'],
            "name" => $row['name'],
            "email" => $row['email'],
            "phone" => $row['phone'],
            "address" => $row['address'],
            "profile_image" => $imageURL
        ]
    ]);
} else {
    echo json_encode(["status" => false, "message" => "User not found"]);
}

$stmt->close();
$conn->close();
?>
