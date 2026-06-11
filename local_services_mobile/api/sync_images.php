<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

/*
====================================================
  CORRECT PATHS
====================================================
*/

// Web project folder (where images are uploaded)
$sourcePath = "C:/xampp/htdocs/localservices/uploads/services/";

// Mobile project folder (Flutter backend folder)
$destinationPath = "C:/xampp/htdocs/local_services_mobile/uploads/services_pics/";


/*
====================================================
  MAKE DESTINATION FOLDER IF MISSING
====================================================
*/
if (!is_dir($destinationPath)) {
    mkdir($destinationPath, 0777, true);
}


/*
====================================================
  GET IMAGE NAMES FROM DATABASE
====================================================
*/
$sql = "SELECT profile_image FROM services";
$result = $conn->query($sql);

$copied = [];
$skipped = [];
$missing = [];

while ($row = $result->fetch_assoc()) {

    $imgName = trim($row['profile_image']);

    if ($imgName === "") continue;

    $src = $sourcePath . $imgName;
    $dst = $destinationPath . $imgName;

    // Image does NOT exist in web folder
    if (!file_exists($src)) {
        $missing[] = $imgName;
        continue;
    }

    // Already copied before
    if (file_exists($dst)) {
        $skipped[] = $imgName;
        continue;
    }

    // Copy now
    if (copy($src, $dst)) {
        $copied[] = $imgName;
    }
}


/*
====================================================
  SEND JSON RESPONSE
====================================================
*/
echo json_encode([
    "status" => true,
    "message" => "Auto-sync completed successfully",
    "new_images_copied" => $copied,
    "already_existing" => $skipped,
    "missing_in_web_folder" => $missing
]);

$conn->close();
?>
