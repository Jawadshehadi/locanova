<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

/*  
====================================================
    IMPORTANT PATHS  
====================================================
*/

// Base URL used by Flutter to load images
$baseURL = "http:/10.203.227.232/local_services_mobile/uploads/services_pics/";

// Physical path on your Windows machine
$imagePath = __DIR__ . "/../uploads/services_pics";  // do NOT use realpath()


/*  
====================================================
    FETCH SERVICES
====================================================
*/

$sql = "SELECT id, owner_id, name, description, email, phone, working_hours,
        profile_image, location_link, address, category, price, created_at 
        FROM services ORDER BY id DESC";

$result = $conn->query($sql);

$services = [];

while ($row = $result->fetch_assoc()) {

    $img = trim($row['profile_image']);

    // ABSOLUTE FULL PATH OF THE IMAGE
    $fullImagePath = $imagePath . "/" . $img;

    // If image exists → return full URL
    if ($img !== "" && file_exists($fullImagePath)) {
        $row['profile_image'] = $baseURL . $img;
    } 
    else {
        // return default image if missing
        $row['profile_image'] = $baseURL . "default.png";
    }

    $services[] = $row;
}

echo json_encode([
    "status" => true,
    "data" => $services
]);

$conn->close();
?>
