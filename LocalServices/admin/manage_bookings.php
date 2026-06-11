<?php
session_start();
include '../db_connect.php'; // Database connection

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

$message = "";

// Handle update booking status
if (isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $booking_id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                      <i class='bi bi-check-circle me-2'></i>Booking status updated successfully!
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $message = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>
                      <i class='bi bi-exclamation-triangle me-2'></i>Error updating booking status.
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
    $stmt->close();
}

// Fetch all bookings with user, owner, and service names
$query = "
    SELECT b.id, b.user_id, b.owner_id, b.service_id, b.booking_date, b.status,
           u.name AS user_name, o.name AS owner_name, s.name AS service_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN users o ON b.owner_id = o.id
    LEFT JOIN services s ON b.service_id = s.id
    ORDER BY b.booking_date DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Manage Bookings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<style>
  body {
    background-color: #e2e8f0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    padding-bottom: 40px;
  }
  
  .navbar {
    margin-bottom: 30px;
    background-color: #1e293b !important;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  }
  
  .navbar-brand {
    font-weight: 600;
    transition: all 0.3s ease;
  }
  
  .navbar-brand:hover {
    transform: translateX(-5px);
  }
  
  .page-header {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
  }
  
  .page-header h2 {
    margin: 0;
    color: #334155;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  
  .stats-row {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
    flex-wrap: wrap;
  }
  
  .stat-card {
    flex: 1;
    min-width: 200px;
    background: white;
    border-radius: 12px;
    padding: 1.25rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
  }
  
  .stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
  }
  
  .stat-card .stat-icon {
    font-size: 2rem;
    margin-bottom: 0.5rem;
  }
  
  .stat-card .stat-number {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
  }
  
  .stat-card .stat-label {
    color: #64748b;
    font-size: 0.875rem;
    margin: 0;
  }
  
  .stat-pending { color: #f59e0b; }
  .stat-confirmed { color: #10b981; }
  .stat-canceled { color: #ef4444; }
  .stat-total { color: #3b82f6; }
  
  .table-container {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
  }
  
  .table-header {
    background: linear-gradient(135deg, #334155, #1e293b);
    color: white;
    padding: 1.25rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  
  .table {
    margin-bottom: 0;
  }
  
  .table thead {
    background: linear-gradient(135deg, #334155, #1e293b);
    color: #fff;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
  }
  
  .table thead th {
    border: none;
    padding: 1rem;
  }
  
  .table tbody tr {
    transition: all 0.3s ease;
  }
  
  .table tbody tr:hover {
    background-color: #f1f5f9;
    transform: scale(1.01);
  }
  
  .table tbody td {
    vertical-align: middle;
    padding: 1rem;
    border-bottom: 1px solid #e2e8f0;
  }
  
  .status-badge {
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.4em 0.85em;
    border-radius: 9999px;
    color: white;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    display: inline-block;
  }
  
  .status-badge.pending {
    background-color: #f59e0b;
  }
  
  .status-badge.confirmed {
    background-color: #10b981;
  }
  
  .status-badge.canceled {
    background-color: #ef4444;
  }
  
  .form-select {
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    transition: all 0.3s ease;
  }
  
  .form-select:focus {
    border-color: #334155;
    box-shadow: 0 0 0 0.25rem rgba(51, 65, 85, 0.1);
  }
  
  .btn {
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
    border: none;
  }
  
  .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
  }
  
  .btn-primary {
    background-color: #2563eb;
    color: white;
  }
  
  .btn-primary:hover {
    background-color: #1d4ed8;
  }
  
  .btn-sm {
    padding: 0.375rem 0.75rem;
    font-size: 0.8rem;
  }
  
  .alert {
    border-radius: 10px;
    border: none;
    padding: 1rem 1.25rem;
    margin-bottom: 1.5rem;
    animation: slideDown 0.3s ease;
  }
  
  @keyframes slideDown {
    from {
      opacity: 0;
      transform: translateY(-10px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
  
  .action-form {
    display: flex;
    gap: 0.5rem;
    align-items: center;
  }
  
  .date-badge {
    background-color: #f1f5f9;
    color: #475569;
    padding: 0.35rem 0.75rem;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 600;
  }
  
  @media (max-width: 768px) {
    .table {
      font-size: 0.875rem;
    }
    
    .action-form {
      flex-direction: column;
    }
    
    .action-form .form-select,
    .action-form .btn {
      width: 100%;
    }
    
    .stats-row {
      flex-direction: column;
    }
  }
</style>
</head>
<body>

<nav class="navbar navbar-dark">
  <div class="container-fluid">
    <a href="admin_dashboard.php" class="navbar-brand">
      <i class="bi bi-arrow-left-circle me-2"></i>Dashboard
    </a>
    <span class="navbar-text text-white">
      <i class="bi bi-calendar-check me-2"></i>Manage Bookings
    </span>
    <a href="logout.php" class="btn btn-outline-light btn-sm">
      <i class="bi bi-box-arrow-right me-1"></i>Logout
    </a>
  </div>
</nav>

<div class="container">
  <?= $message ?>

  <div class="page-header">
    <h2><i class="bi bi-calendar-check"></i>Manage Bookings</h2>
  </div>

  <?php
  // Calculate stats
  $stats = ['pending' => 0, 'confirmed' => 0, 'canceled' => 0, 'total' => 0];
  $result->data_seek(0);
  while($row = $result->fetch_assoc()) {
    $stats['total']++;
    if (isset($stats[$row['status']])) {
      $stats[$row['status']]++;
    }
  }
  $result->data_seek(0);
  ?>

  <div class="stats-row">
    <div class="stat-card">
      <i class="bi bi-calendar-event stat-icon stat-total"></i>
      <p class="stat-number stat-total"><?= $stats['total'] ?></p>
      <p class="stat-label">Total Bookings</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-clock-history stat-icon stat-pending"></i>
      <p class="stat-number stat-pending"><?= $stats['pending'] ?></p>
      <p class="stat-label">Pending</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-check-circle stat-icon stat-confirmed"></i>
      <p class="stat-number stat-confirmed"><?= $stats['confirmed'] ?></p>
      <p class="stat-label">accepted</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-x-circle stat-icon stat-canceled"></i>
      <p class="stat-number stat-canceled"><?= $stats['canceled'] ?></p>
      <p class="stat-label">Canceled</p>
    </div>
  </div>

  <div class="table-container">
    <div class="table-header">
      <i class="bi bi-list-ul"></i>
      <span>All Bookings</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>ID</th>
            <th>User</th>
            <th>Owner</th>
            <th>Service</th>
            <th>Booking Date</th>
            <th>Status</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="text-muted fw-bold"><?= $row['id'] ?></td>
                <td><strong><?= htmlspecialchars($row['user_name'] ?? 'Unknown') ?></strong></td>
                <td><?= htmlspecialchars($row['owner_name'] ?? 'Unknown') ?></td>
                <td><strong><?= htmlspecialchars($row['service_name'] ?? 'Unknown') ?></strong></td>
                <td>
                  <span class="date-badge">
                    <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y', strtotime($row['booking_date'])) ?>
                  </span>
                </td>
                <td>
                  <span class="status-badge <?= htmlspecialchars($row['status']) ?>">
                    <?= ucfirst(htmlspecialchars($row['status'])) ?>
                  </span>
                </td>
                <td>
                  <form method="post" class="action-form">
                    <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                    <select name="status" class="form-select form-select-sm" required>
                      <option value="">Change Status</option>
                      <option value="pending" <?= $row['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                      <option value="accepted" <?= $row['status'] === 'accepted' ? 'selected' : '' ?>>
  Accepted
</option>

                      <option value="canceled" <?= $row['status'] === 'canceled' ? 'selected' : '' ?>>Canceled</option>
                    </select>
                    <button type="submit" name="update_status" class="btn btn-primary btn-sm">
                      <i class="bi bi-check2"></i> Update
                    </button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                No bookings found.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>