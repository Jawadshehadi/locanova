<?php
session_start();
include 'db_connect.php';

// Security check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';

// Handle booking request
if (isset($_POST['book_service'])) {
    $provider_id = intval($_POST['provider_id']);
    $service_id = intval($_POST['service_id']);
    $booking_date = $_POST['booking_date'];

    $stmt = $conn->prepare("INSERT INTO bookings (customer_id, provider_id, service_id, booking_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $user_id, $provider_id, $service_id, $booking_date);

    if ($stmt->execute()) {
        $success = "Booking created successfully!";
    } else {
        $success = "Error creating booking: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Browse Services</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">Service Portal</a>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link active" href="browse_services.php">Browse Services</a></li>
        <li class="nav-item"><a class="nav-link" href="my_bookings.php">My Bookings</a></li>
        <li class="nav-item"><a class="nav-link" href="messages.php">Messages</a></li>
        <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
        <li class="nav-item"><a class="nav-link text-danger" href="../logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container py-4">
    <h3 class="mb-4">Browse Services</h3>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php
    // Fetch all services
    $services = $conn->query("SELECT * FROM services");
    if ($services->num_rows > 0) {
        while ($service = $services->fetch_assoc()) {
            echo "<div class='card mb-3 shadow-sm'>
                    <div class='card-body'>
                        <h5 class='card-title'>{$service['service_name']}</h5>
                        <p class='card-text'>{$service['description']}</p>";

            // Fetch providers for this service
            $service_id = $service['service_id'];
            $providers = $conn->query("
                SELECT p.provider_id, u.full_name, u.phone 
                FROM providers p 
                JOIN users u ON p.user_id = u.user_id
                WHERE p.service_id = $service_id
            ");

            if ($providers->num_rows > 0) {
                echo "<h6>Providers:</h6>";
                echo "<div class='list-group'>";
                while ($provider = $providers->fetch_assoc()) {
                    echo "<div class='list-group-item d-flex justify-content-between align-items-center'>
                            <div>
                                <strong>{$provider['full_name']}</strong> - {$provider['phone']}
                            </div>
                            <button class='btn btn-sm btn-primary' data-bs-toggle='modal' data-bs-target='#bookModal{$provider['provider_id']}'>Book</button>
                          </div>";

                    // Booking modal
                    echo "
                    <div class='modal fade' id='bookModal{$provider['provider_id']}' tabindex='-1'>
                      <div class='modal-dialog'>
                        <div class='modal-content'>
                          <form method='POST'>
                          <div class='modal-header'>
                            <h5 class='modal-title'>Book {$provider['full_name']}</h5>
                            <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                          </div>
                          <div class='modal-body'>
                            <input type='hidden' name='provider_id' value='{$provider['provider_id']}'>
                            <input type='hidden' name='service_id' value='{$service_id}'>
                            <div class='mb-3'>
                                <label class='form-label'>Booking Date & Time</label>
                                <input type='datetime-local' name='booking_date' class='form-control' required>
                            </div>
                          </div>
                          <div class='modal-footer'>
                            <button type='submit' name='book_service' class='btn btn-primary'>Confirm Booking</button>
                            <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Cancel</button>
                          </div>
                          </form>
                        </div>
                      </div>
                    </div>
                    ";
                }
                echo "</div>";
            } else {
                echo "<p class='text-muted'>No providers available for this service yet.</p>";
            }

            echo "</div></div>";
        }
    } else {
        echo "<p class='text-muted'>No services found.</p>";
    }
    ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
