<?php
session_start();
include '../db_connect.php'; // Database connection
/*
// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}*/

$message = "";

// Handle update payment status
if (isset($_POST['update_status'])) {
    $payment_id = intval($_POST['payment_id']);
    $new_status = $_POST['payment_status'];

    $stmt = $conn->prepare("UPDATE payments SET payment_status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $payment_id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                      <i class='bi bi-check-circle me-2'></i>Payment status updated successfully!
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $message = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>
                      <i class='bi bi-exclamation-triangle me-2'></i>Error updating payment status.
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
    $stmt->close();
}

// Fetch all payments
$query = "
    SELECT p.id, p.booking_id, p.amount, p.payment_status, p.payment_date,
           b.user_id, b.owner_id
    FROM payments p
    LEFT JOIN bookings b ON p.booking_id = b.id
    ORDER BY p.payment_date DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Manage Payments</title>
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
  
  .stat-total { color: #3b82f6; }
  .stat-completed { color: #10b981; }
  .stat-pending { color: #f59e0b; }
  .stat-failed { color: #ef4444; }
  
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
  
  .status-badge.completed {
    background-color: #10b981;
  }
  
  .status-badge.failed {
    background-color: #ef4444;
  }
  
  .amount-badge {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: 1.1rem;
    display: inline-block;
  }
  
  .booking-id-badge {
    background-color: #e0e7ff;
    color: #3730a3;
    padding: 0.35rem 0.75rem;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.875rem;
  }
  
  .date-badge {
    background-color: #f1f5f9;
    color: #475569;
    padding: 0.35rem 0.75rem;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 600;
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
  
  .btn-success {
    background-color: #10b981;
    color: white;
  }
  
  .btn-success:hover {
    background-color: #059669;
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
  
  .completed-label {
    color: #10b981;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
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
      <i class="bi bi-credit-card me-2"></i>Manage Payments
    </span>
    <a href="logout.php" class="btn btn-outline-light btn-sm">
      <i class="bi bi-box-arrow-right me-1"></i>Logout
    </a>
  </div>
</nav>

<div class="container">
  <?= $message ?>

  <div class="page-header">
    <h2><i class="bi bi-credit-card-fill"></i>Manage Payments</h2>
  </div>

  <?php
  // Calculate stats
  $total_payments = 0;
  $total_amount = 0;
  $completed_count = 0;
  $completed_amount = 0;
  $pending_count = 0;
  $failed_count = 0;
  
  $result->data_seek(0);
  while($row = $result->fetch_assoc()) {
    $total_payments++;
    $total_amount += $row['amount'];
    if ($row['payment_status'] === 'completed') {
      $completed_count++;
      $completed_amount += $row['amount'];
    } elseif ($row['payment_status'] === 'pending') {
      $pending_count++;
    } elseif ($row['payment_status'] === 'failed') {
      $failed_count++;
    }
  }
  $result->data_seek(0);
  ?>

  <div class="stats-row">
    <div class="stat-card">
      <i class="bi bi-cash-stack stat-icon stat-total"></i>
      <p class="stat-number stat-total">$<?= number_format($total_amount, 2) ?></p>
      <p class="stat-label">Total Revenue</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-check-circle stat-icon stat-completed"></i>
      <p class="stat-number stat-completed">$<?= number_format($completed_amount, 2) ?></p>
      <p class="stat-label">Completed (<?= $completed_count ?>)</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-clock-history stat-icon stat-pending"></i>
      <p class="stat-number stat-pending"><?= $pending_count ?></p>
      <p class="stat-label">Pending Payments</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-x-circle stat-icon stat-failed"></i>
      <p class="stat-number stat-failed"><?= $failed_count ?></p>
      <p class="stat-label">Failed Payments</p>
    </div>
  </div>

  <div class="table-container">
    <div class="table-header">
      <i class="bi bi-list-ul"></i>
      <span>All Payments</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>ID</th>
            <th>Booking ID</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Payment Date</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="text-muted fw-bold"><?= $row['id'] ?></td>
                <td>
                  <span class="booking-id-badge">
                    <i class="bi bi-receipt me-1"></i>#<?= $row['booking_id'] ?>
                  </span>
                </td>
                <td>
                  <span class="amount-badge">
                    $<?= number_format($row['amount'], 2) ?>
                  </span>
                </td>
                <td>
                  <span class="status-badge <?= htmlspecialchars($row['payment_status']) ?>">
                    <?= ucfirst(htmlspecialchars($row['payment_status'])) ?>
                  </span>
                </td>
                <td>
                  <span class="date-badge">
                    <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y', strtotime($row['payment_date'])) ?>
                  </span>
                </td>
                <td>
                  <?php if ($row['payment_status'] !== 'completed'): ?>
                    <form method="post" class="action-form">
                      <input type="hidden" name="payment_id" value="<?= $row['id'] ?>">
                      <select name="payment_status" class="form-select form-select-sm" required>
                        <option value="">Change Status</option>
                        <option value="pending" <?= $row['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="completed" <?= $row['payment_status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="failed" <?= $row['payment_status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                      </select>
                      <button type="submit" name="update_status" class="btn btn-success btn-sm">
                        <i class="bi bi-check2"></i> Update
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="completed-label">
                      <i class="bi bi-check-circle-fill"></i>
                      Completed
                    </span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                No payments found.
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