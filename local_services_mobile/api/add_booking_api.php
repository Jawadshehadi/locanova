<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require_once "../db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ------------------------------
// READ MAIN ACTION
// ------------------------------
$action = $_POST["action"] ?? "add";

// ==========================================================
//  ACTION 1 : ADD BOOKING (PENDING)
// ==========================================================
if ($action === "add") {

    $user_id       = intval($_POST['user_id'] ?? 0);
    $owner_id      = intval($_POST['owner_id'] ?? 0);
    $service_id    = intval($_POST['service_id'] ?? 0);
    $booking_date  = $_POST['booking_date'] ?? date("Y-m-d H:i:s");
    $notes         = trim($_POST['notes'] ?? "");
    $apply_points  = intval($_POST['apply_points'] ?? 0);

    if (!$user_id || !$owner_id || !$service_id) {
        echo json_encode(["status"=>false, "message"=>"Missing required fields"]);
        exit;
    }

    try {

        // 1. GET PRICE
        $stmt = $conn->prepare("SELECT price FROM services WHERE id=? LIMIT 1");
        $stmt->bind_param("i", $service_id);
        $stmt->execute();
        $service = $stmt->get_result()->fetch_assoc();

        if (!$service) {
            echo json_encode(["status"=>false, "message"=>"Service not found"]);
            exit;
        }

        $original_price = floatval($service["price"]);

        // -----------------------------------------------------------
        // 2. DISCOUNT LOGIC (Based on POINTS)
        // -----------------------------------------------------------
        $discount_percent = 0;
        $discount_amount  = 0.0;
        $final_amount     = $original_price;
        $used_points      = 0;
        $discount_type    = "none";

        $POINTS_REQUIRED  = 100;
        $DISCOUNT_PERCENT = 10;

        if ($apply_points == 1) {
            $stmt = $conn->prepare("SELECT points FROM users WHERE id=? LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            if ($row && intval($row["points"]) >= $POINTS_REQUIRED) {

                $discount_percent = $DISCOUNT_PERCENT;
                $discount_amount  = ($original_price * $discount_percent) / 100;
                $final_amount     = $original_price - $discount_amount;
                $used_points      = $POINTS_REQUIRED;
                $discount_type    = "points";

                // Deduct points
                $stmt = $conn->prepare("UPDATE users SET points = points - ? WHERE id=?");
                $stmt->bind_param("ii", $used_points, $user_id);
                $stmt->execute();
            }
        }

        // -----------------------------------------------------------
        // 3. CREATE BOOKING (PENDING)
        // -----------------------------------------------------------
        $stmt = $conn->prepare(
            "INSERT INTO bookings (user_id, owner_id, service_id, booking_date, status, notes)
            VALUES (?, ?, ?, ?, 'pending', ?)"
        );
        $stmt->bind_param("iiiss", $user_id, $owner_id, $service_id, $booking_date, $notes);
        $stmt->execute();

        $booking_id = $stmt->insert_id;

        // -----------------------------------------------------------
        // 4. CREATE PAYMENT RECORD
        // -----------------------------------------------------------
        $payment_status = "pending";

        $stmt = $conn->prepare(
            "INSERT INTO payments (
                booking_id, original_amount, discount_amount, final_amount,
                discount_type, used_points, payment_status, payment_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->bind_param(
            "idddsis",
            $booking_id,
            $original_price,
            $discount_amount,
            $final_amount,
            $discount_type,
            $used_points,
            $payment_status
        );
        $stmt->execute();

        echo json_encode([
            "status" => true,
            "message" => "Booking created successfully",
            "booking_id" => $booking_id,
            "payment" => [
                "original_amount" => $original_price,
                "discount_amount" => $discount_amount,
                "final_amount"  => $final_amount,
                "used_points"   => $used_points,
                "discount_type" => $discount_type
            ]
        ]);

    } catch (Exception $e) {
        echo json_encode(["status"=>false, "message"=>"Error: ".$e->getMessage()]);
    }

    exit;
}

// ==========================================================
//  ACTION 2 : ACCEPT BOOKING + ADD POINTS + NOTIFY CUSTOMER
// ==========================================================
if ($action === "accept") {

    $booking_id = intval($_POST["booking_id"] ?? 0);
    $owner_id   = intval($_POST["owner_id"] ?? 0);

    if (!$booking_id || !$owner_id) {
        echo json_encode(["status"=>false, "message"=>"Missing parameters"]);
        exit;
    }

    try {

        // 1. Verify booking
        $stmt = $conn->prepare("SELECT user_id, status FROM bookings WHERE id=? AND owner_id=? LIMIT 1");
        $stmt->bind_param("ii", $booking_id, $owner_id);
        $stmt->execute();

        $booking = $stmt->get_result()->fetch_assoc();

        if (!$booking) {
            echo json_encode(["status" => false, "message" => "Booking not found"]);
            exit;
        }

        if ($booking["status"] === "accepted") {
            echo json_encode(["status" => false, "message" => "Already accepted"]);
            exit;
        }

        $user_id = intval($booking["user_id"]);

        // 2. Accept booking
        $stmt = $conn->prepare("UPDATE bookings SET status='accepted' WHERE id=?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();

        // 3. Add reward points
        $REWARD_POINTS = 10;

        $stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id=?");
        $stmt->bind_param("ii", $REWARD_POINTS, $user_id);
        $stmt->execute();

        // 4. SEND NOTIFICATION TO CUSTOMER
        $stmtN = $conn->prepare("
            INSERT INTO notifications (user_id, title, message, booking_id)
            SELECT user_id, 'Booking Accepted', 
                   'Your booking has been accepted by the provider.', 
                   id
            FROM bookings
            WHERE id = ?
        ");
        $stmtN->bind_param("i", $booking_id);
        $stmtN->execute();

        echo json_encode([
            "status" => true,
            "message" => "Booking accepted & points added",
            "reward_points" => $REWARD_POINTS
        ]);

    } catch (Exception $e) {
        echo json_encode(["status"=>false, "message"=>"Error: ".$e->getMessage()]);
    }
    
    exit;
}

// ==========================================================
//  ACTION 3 : CANCEL BOOKING (USER SIDE)
// ==========================================================
if ($action === "cancel") {

    $booking_id = intval($_POST["booking_id"] ?? 0);
    $user_id    = intval($_POST["user_id"] ?? 0);

    if (!$booking_id || !$user_id) {
        echo json_encode(["status"=>false, "message"=>"Missing parameters"]);
        exit;
    }

    try {

        // 1. Verify booking belongs to user
        $stmt = $conn->prepare("SELECT status FROM bookings WHERE id=? AND user_id=? LIMIT 1");
        $stmt->bind_param("ii", $booking_id, $user_id);
        $stmt->execute();

        $booking = $stmt->get_result()->fetch_assoc();

        if (!$booking) {
            echo json_encode(["status" => false, "message" => "Booking not found"]);
            exit;
        }

        if ($booking["status"] === "completed") {
            echo json_encode(["status" => false, "message" => "Cannot cancel completed booking"]);
            exit;
        }

        if ($booking["status"] === "cancelled") {
            echo json_encode(["status" => false, "message" => "Already cancelled"]);
            exit;
        }

        // 2. Get payment info to refund points if used
        $stmt = $conn->prepare("SELECT used_points FROM payments WHERE booking_id=? LIMIT 1");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();

        $used_points = $payment ? intval($payment["used_points"]) : 0;

        // 3. Cancel booking
        $stmt = $conn->prepare("UPDATE bookings SET status='cancelled' WHERE id=?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();

        // 4. Update payment status
        $stmt = $conn->prepare("UPDATE payments SET payment_status='refunded' WHERE booking_id=?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();

        // 5. Refund points if they were used
        if ($used_points > 0) {
            $stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id=?");
            $stmt->bind_param("ii", $used_points, $user_id);
            $stmt->execute();
        }

        echo json_encode([
            "status" => true,
            "message" => "Booking cancelled successfully",
            "refunded_points" => $used_points
        ]);

    } catch (Exception $e) {
        echo json_encode(["status"=>false, "message"=>"Error: ".$e->getMessage()]);
    }
    
    exit;
}

?>