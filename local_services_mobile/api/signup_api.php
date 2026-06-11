<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

require_once "../db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // ================================
    // INPUT SANITIZATION
    // ================================
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        echo json_encode(["status"=>false,"message"=>"All required fields must be filled"]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status"=>false,"message"=>"Invalid email format"]);
        exit;
    }

    if (strlen($password) < 8) {
        echo json_encode(["status"=>false,"message"=>"Password must be at least 8 characters"]);
        exit;
    }

    // ================================
    // CHECK EMAIL EXISTS
    // ================================
    $check = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo json_encode(["status"=>false,"message"=>"Email already exists"]);
        exit;
    }

    // ================================
    // PROFILE PIC UPLOAD (SECURE)
    // ================================
    $profile_pic = null;

    if (!empty($_FILES['profile_pic']['name'])) {

        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($_FILES['profile_pic']['type'], $allowedTypes)) {
            echo json_encode(["status"=>false,"message"=>"Invalid image type"]);
            exit;
        }

        if ($_FILES['profile_pic']['size'] > $maxSize) {
            echo json_encode(["status"=>false,"message"=>"Image too large (max 2MB)"]);
            exit;
        }

        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $profile_pic = uniqid("profile_", true) . "." . $ext;

        $uploadDir = "../uploads/profile_pics/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $profile_pic);
    }

    // ================================
    // HASH PASSWORD
    // ================================
    $hashed_pw = password_hash($password, PASSWORD_DEFAULT);

    // ================================
    // INSERT USER
    // ================================
    $stmt = $conn->prepare("
        INSERT INTO users
        (name, email, password, profile_pic, phone, address, role, created_at, status)
        VALUES (?, ?, ?, ?, ?, ?, 'customer', NOW(), 'active')
    ");
    $stmt->bind_param("ssssss", $name, $email, $hashed_pw, $profile_pic, $phone, $address);
    $stmt->execute();

    echo json_encode(["status"=>true,"message"=>"Signup successful"]);

} catch (Exception $e) {
    error_log("SIGNUP ERROR: ".$e->getMessage());
    echo json_encode(["status"=>false,"message"=>"Server error"]);
}
?>
