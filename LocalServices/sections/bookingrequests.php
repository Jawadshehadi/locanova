<?php
require_once __DIR__ . "/../auth_provider.php";
require_once __DIR__ . "/../db_connect.php";

$provider_id = (int)$_SESSION['provider_id'];

/* ==========================================================
   🟢 ACCEPT BOOKING REQUEST (API FIRST)
   ========================================================== */
if (isset($_POST['accept_booking_id'])) {

    $booking_id = (int)$_POST['accept_booking_id'];

    /* 1️⃣ CALL MOBILE API FIRST */
    $apiUrl = "http://10.203.227.232/local_services_mobile/api/add_booking_api.php";

    $postData = http_build_query([
        "action"     => "accept",
        "booking_id" => $booking_id,
        "owner_id"   => $provider_id
    ]);

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/x-www-form-urlencoded"
    ]);

    $apiResponse = curl_exec($ch);
    curl_close($ch);

    $json = json_decode($apiResponse, true);

    // If API failed → stop everything
    if (!isset($json["status"]) || $json["status"] !== true) {
        $_SESSION["error_message"] = "Booking accepted locally, but API failed to add points: " 
            . ($json["message"] ?? "Unknown error");
        echo "<script>window.location.href='dashboard.php?section=bookingrequests';</script>";
        exit;
    }

    /* 2️⃣ UPDATE LOCAL BOOKING STATUS AFTER API SUCCESS */
    $stmt = $conn->prepare("UPDATE bookings SET status='accepted' WHERE id=? AND owner_id=?");
    $stmt->bind_param("ii", $booking_id, $provider_id);
    $stmt->execute();

    /* 3️⃣ INSERT PAYMENT RECORD LOCALLY */
    $priceQuery = "
        SELECT s.price 
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.id = ?
    ";

    $stmt2 = $conn->prepare($priceQuery);
    $stmt2->bind_param("i", $booking_id);
    $stmt2->execute();
    $priceRow = $stmt2->get_result()->fetch_assoc();

    $amount = $priceRow ? $priceRow["price"] : 0;

    $insert = $conn->prepare("
        INSERT INTO payments (booking_id, amount, payment_status, payment_date)
        VALUES (?, ?, 'pending', NOW())
    ");
    $insert->bind_param("id", $booking_id, $amount);
    $insert->execute();

    $_SESSION["success_message"] = "Booking accepted & points added successfully!";

    echo "<script>window.location.href='dashboard.php?section=bookingrequests';</script>";
    exit;
}

/* ==========================================================
   🔴 REJECT BOOKING (LOCAL ONLY)
   ========================================================== */
if (isset($_POST['reject_booking_id'])) {

    $booking_id = (int)$_POST['reject_booking_id'];

    $stmt = $conn->prepare("UPDATE bookings SET status='rejected' WHERE id=? AND owner_id=?");
    $stmt->bind_param("ii", $booking_id, $provider_id);
    $stmt->execute();

    $_SESSION["success_message"] = "Booking rejected successfully.";

    echo "<script>window.location.href='dashboard.php?section=bookingrequests';</script>";
    exit;
}

/* ==========================================================
   📥 FETCH BOOKINGS
   ========================================================== */
$query = "
    SELECT b.id, b.booking_date, b.status, b.notes,
           u.name AS customer_name,
           s.name AS service_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN services s ON b.service_id = s.id
    WHERE b.owner_id = ?
    ORDER BY b.id DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="section-card">
  <h3><i class="fas fa-calendar"></i> Booking Requests</h3>

  <!-- Flash Messages -->
  <?php if (!empty($_SESSION['success_message'])): ?>
      <div class="alert alert-success">
          <?= htmlspecialchars($_SESSION['success_message']) ?>
      </div>
      <?php unset($_SESSION['success_message']); ?>
  <?php endif; ?>

  <?php if (!empty($_SESSION['error_message'])): ?>
      <div class="alert alert-danger">
          <?= htmlspecialchars($_SESSION['error_message']) ?>
      </div>
      <?php unset($_SESSION['error_message']); ?>
  <?php endif; ?>

  <?php if ($result->num_rows === 0): ?>

      <div class="empty-state">
          <i class="fas fa-calendar-times"></i>
          <p>No booking requests yet.</p>
      </div>

  <?php else: ?>

  <div class="table-responsive mt-3">
      <table class="table table-hover align-middle">
          <thead>
              <tr>
                  <th>ID</th>
                  <th>Customer</th>
                  <th>Service</th>
                  <th>Date</th>
                  <th>Notes</th>
                  <th>Status</th>
                  <th>Action</th>
              </tr>
          </thead>
          <tbody>

          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><strong><?= $row['id'] ?></strong></td>
                <td><?= htmlspecialchars($row['customer_name']) ?></td>
                <td><?= htmlspecialchars($row['service_name']) ?></td>
                <td><?= htmlspecialchars($row['booking_date']) ?></td>
                <td><?= $row['notes'] ? htmlspecialchars($row['notes']) : "<span class='text-muted'>None</span>" ?></td>

                <td>
                    <span class="badge 
                        <?= $row['status'] === 'pending'  ? 'badge-warning' :
                           ($row['status'] === 'accepted' ? 'badge-success' : 'badge-danger') ?>">
                        <?= ucfirst($row['status']) ?>
                    </span>
                </td>

                <td>
                  <?php if ($row['status'] === 'pending'): ?>

                    <!-- ACCEPT -->
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="accept_booking_id" value="<?= $row['id'] ?>">
                        <button class="btn btn-success btn-sm me-1">
                            <i class="fas fa-check"></i> Accept
                        </button>
                    </form>

                    <!-- REJECT -->
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="reject_booking_id" value="<?= $row['id'] ?>">
                        <button class="btn btn-danger btn-sm">
                            <i class="fas fa-times"></i> Reject
                        </button>
                    </form>

                  <?php elseif ($row['status'] === 'accepted'): ?>

                    <span class="text-success fw-bold">Accepted ✔</span>

                  <?php else: ?>

                    <span class="text-danger fw-bold">Rejected ✖</span>

                  <?php endif; ?>
                </td>
            </tr>
          <?php endwhile; ?>

          </tbody>
      </table>
  </div>

  <?php endif; ?>
</div>
