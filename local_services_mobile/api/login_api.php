<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once "../db_connect.php";
require_once "../send_email.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ====================================================
//   ALLOW ONLY POST
// ====================================================
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => false, "message" => "Invalid request"]);
    exit;
}

// ====================================================
//   INPUT VALIDATION
// ====================================================
$email = filter_var(trim($_POST["email"] ?? ""), FILTER_VALIDATE_EMAIL);
$password = trim($_POST["password"] ?? "");

if (!$email || $password === "") {
    echo json_encode(["status" => false, "message" => "Invalid email or password"]);
    exit;
}

try {

    // ====================================================
    //   FETCH USER SAFELY
    // ====================================================
    $stmt = $conn->prepare("
        SELECT 
            id,
            name,
            email,
            password,
            profile_pic,
            COALESCE(phone, '') AS phone,
            COALESCE(address, '') AS address,
            COALESCE(role, 'user') AS role,
            COALESCE(status, 'active') AS status,
            COALESCE(points, 0) AS points
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows !== 1) {
        echo json_encode(["status" => false, "message" => "Invalid email or password"]);
        exit;
    }

    $stmt->bind_result(
        $id,
        $name,
        $userEmail,
        $hashed_password,
        $profile_pic,
        $phone,
        $address,
        $role,
        $status,
        $points
    );
    $stmt->fetch();

    // ====================================================
    //   FIX NULL PASSWORD ERROR
    // ====================================================
    if (!$hashed_password || strlen($hashed_password) < 20) {  
        // If password in DB is NULL / empty / incorrect format
        echo json_encode(["status" => false, "message" => "Invalid email or password"]);
        exit;
    }

    // ====================================================
    //   ACCOUNT LOCKED?
    // ====================================================
    $status = strtolower((string)$status);

    if (in_array($status, ["locked", "disabled", "0"])) {
        echo json_encode(["status" => false, "message" => "Invalid email or password"]);
        exit;
    }

    // ====================================================
    //   VERIFY PASSWORD SECURELY
    // ====================================================
    if (!password_verify($password, $hashed_password)) {
        echo json_encode(["status" => false, "message" => "Invalid email or password"]);
        exit;
    }

    // ====================================================
    //   PROFILE PIC CHECK
    // ====================================================
    if (!empty($profile_pic)) {
        $imagePath = realpath(__DIR__ . "/../uploads/profile_pics/" . $profile_pic);

        if (!$imagePath || !file_exists($imagePath)) {
            $profile_pic = "";
        }
    } else {
        $profile_pic = "";
    }

    // ====================================================
    //   SEND LOGIN EMAIL
    // ====================================================
    sendLoginEmail($userEmail, $name);

    // ====================================================
    //   SUCCESS RESPONSE
    // ====================================================
    echo json_encode([
        "status" => true,
        "message" => "Login successful",
        "user" => [
            "id"          => (int)$id,
            "name"        => $name,
            "email"       => $userEmail,
            "role"        => $role,
            "phone"       => $phone,
            "address"     => $address,
            "profile_pic" => $profile_pic,
            "points"      => (int)$points,
            "status"      => $status
        ]
    ]);
    exit;

} catch (Exception $e) {
    error_log("LOGIN ERROR: " . $e->getMessage());
    echo json_encode(["status" => false, "message" => "Server error"]);
    exit;
}
?>
