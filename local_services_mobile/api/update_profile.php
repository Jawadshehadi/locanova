<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$id = intval($_POST['id']);
$name = trim($_POST['name']);
$phone = trim($_POST['phone']);
$address = trim($_POST['address']);

if(isset($_FILES["profile_image"])) {

    $ext = strtolower(pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION));
    $fileName = time() . "_" . uniqid() . "." . $ext;
    $uploadPath = "../uploads/profile_pics/" . $fileName;

    move_uploaded_file($_FILES["profile_image"]["tmp_name"], $uploadPath);

    $query = "UPDATE users SET name=?, phone=?, address=?, profile_pic=? WHERE id=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssi", $name, $phone, $address, $fileName, $id);
} 
else {
    $query = "UPDATE users SET name=?, phone=?, address=? WHERE id=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssi", $name, $phone, $address, $id);
}

if($stmt->execute()) {

    $response = [
        "status" => true,
        "message" => "Profile Updated Successfully"
    ];

    if(isset($fileName)) {
        $response["profile_pic"] = $fileName;
    }

    echo json_encode($response);

} else {
    echo json_encode(["status" => false, "message" => "Failed to update"]);
}

$stmt->close();
$conn->close();
?>
