<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

require_once "../db_connect.php";

$response = [
    "status"  => false,
    "data"    => [],
    "message" => ""
];

try {
    // Today's date
    $today = date("Y-m-d");

    // ==============================
    // IMAGE PATHS (SAME AS SERVICES)
    // ==============================
    $baseURL   = "http:/10.203.227.232/local_services_mobile/uploads/services_pics/";
    $imagePath = __DIR__ . "/../uploads/services_pics"; // physical path

    // ==============================
    // FETCH ACTIVE DISCOUNTS
    // ==============================
    $sql = "
        SELECT 
            d.discount_id,
            d.service_id,
            d.owner_id,
            d.title,
            d.description,
            d.discount_percent,
            d.start_date,
            d.end_date,

            s.name AS service_name,
            s.category,
            s.profile_image

        FROM discounts d
        INNER JOIN services s 
            ON d.service_id = s.id

        WHERE d.start_date <= ?
          AND d.end_date >= ?

        ORDER BY d.discount_id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $today, $today);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $response["message"] = "No active discounts";
        echo json_encode($response);
        exit;
    }

    $discounts = [];

    while ($row = $result->fetch_assoc()) {

        // ==============================
        // FIX IMAGE (CHECK FILE EXISTS)
        // ==============================
        $img = trim($row["profile_image"] ?? "");
        $fullImagePath = $imagePath . "/" . $img;

        if ($img !== "" && file_exists($fullImagePath)) {
            $row["profile_image"] = $baseURL . $img;
        } else {
            $row["profile_image"] = $baseURL . "default.png";
        }

        $discounts[] = [
            "discount_id"      => (int)$row["discount_id"],
            "service_id"       => (int)$row["service_id"],
            "owner_id"         => (int)$row["owner_id"],
            "title"            => $row["title"],
            "description"      => $row["description"],
            "discount_percent" => (int)$row["discount_percent"],
            "start_date"       => $row["start_date"],
            "end_date"         => $row["end_date"],

            // service info
            "service_name"     => $row["service_name"],
            "category"         => $row["category"],
            "profile_image"    => $row["profile_image"]
        ];
    }

    $response["status"]  = true;
    $response["data"]    = $discounts;
    $response["message"] = "Active discounts loaded successfully";

} catch (Exception $e) {
    $response["message"] = "Server error";
}

echo json_encode($response);
$conn->close();
