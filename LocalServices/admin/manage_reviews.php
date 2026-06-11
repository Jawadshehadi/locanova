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

// Handle delete action
if (isset($_GET['delete_id'])) {
    $review_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->bind_param("i", $review_id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                      <i class='bi bi-check-circle me-2'></i>Review deleted successfully!
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $message = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>
                      <i class='bi bi-exclamation-triangle me-2'></i>Error deleting review.
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
    $stmt->close();
}

// Fetch all reviews with service info
$query = "
    SELECT r.id, r.service_id, r.customer_name, r.rating, r.comment, r.created_at,
           s.name AS service_name
    FROM reviews r
    LEFT JOIN services s ON r.service_id = s.id
    ORDER BY r.created_at DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Manage Reviews</title>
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
  .stat-average { color: #f59e0b; }
  .stat-excellent { color: #10b981; }
  .stat-poor { color: #ef4444; }
  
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
  
  .rating-stars {
    color: #fbbf24;
    font-size: 1.1rem;
    white-space: nowrap;
  }
  
  .rating-stars .empty-star {
    color: #d1d5db;
  }
  
  .rating-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.85rem;
    border-radius: 9999px;
    font-weight: 600;
    font-size: 0.875rem;
  }
  
  .rating-excellent {
    background-color: #d1fae5;
    color: #065f46;
  }
  
  .rating-good {
    background-color: #dbeafe;
    color: #1e40af;
  }
  
  .rating-average {
    background-color: #fef3c7;
    color: #92400e;
  }
  
  .rating-poor {
    background-color: #fee2e2;
    color: #991b1b;
  }
  
  .comment-text {
    max-width: 300px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #475569;
  }
  
  .comment-text:hover {
    white-space: normal;
    overflow: visible;
  }
  
  .date-badge {
    background-color: #f1f5f9;
    color: #475569;
    padding: 0.35rem 0.75rem;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 600;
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
  
  .btn-danger {
    background-color: #ef4444;
    color: white;
  }
  
  .btn-danger:hover {
    background-color: #dc2626;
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
  
  @media (max-width: 768px) {
    .table {
      font-size: 0.875rem;
    }
    
    .stats-row {
      flex-direction: column;
    }
    
    .comment-text {
      max-width: 150px;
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
      <i class="bi bi-star me-2"></i>Manage Reviews
    </span>
    <a href="logout.php" class="btn btn-outline-light btn-sm">
      <i class="bi bi-box-arrow-right me-1"></i>Logout
    </a>
  </div>
</nav>

<div class="container">
  <?= $message ?>

  <div class="page-header">
    <h2><i class="bi bi-star-fill"></i>Manage Reviews</h2>
  </div>

  <?php
  // Calculate stats
  $total_reviews = 0;
  $total_rating = 0;
  $excellent_count = 0; // 4-5 stars
  $poor_count = 0; // 1-2 stars
  
  $result->data_seek(0);
  while($row = $result->fetch_assoc()) {
    $total_reviews++;
    $total_rating += $row['rating'];
    if ($row['rating'] >= 4) $excellent_count++;
    if ($row['rating'] <= 2) $poor_count++;
  }
  $average_rating = $total_reviews > 0 ? round($total_rating / $total_reviews, 1) : 0;
  $result->data_seek(0);
  ?>

  <div class="stats-row">
    <div class="stat-card">
      <i class="bi bi-chat-square-text stat-icon stat-total"></i>
      <p class="stat-number stat-total"><?= $total_reviews ?></p>
      <p class="stat-label">Total Reviews</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-star-half stat-icon stat-average"></i>
      <p class="stat-number stat-average"><?= $average_rating ?></p>
      <p class="stat-label">Average Rating</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-emoji-smile stat-icon stat-excellent"></i>
      <p class="stat-number stat-excellent"><?= $excellent_count ?></p>
      <p class="stat-label">Excellent Reviews</p>
    </div>
    <div class="stat-card">
      <i class="bi bi-emoji-frown stat-icon stat-poor"></i>
      <p class="stat-number stat-poor"><?= $poor_count ?></p>
      <p class="stat-label">Poor Reviews</p>
    </div>
  </div>

  <div class="table-container">
    <div class="table-header">
      <i class="bi bi-list-ul"></i>
      <span>All Reviews</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>ID</th>
            <th>Service</th>
            <th>Customer</th>
            <th>Rating</th>
            <th>Comment</th>
            <th>Date</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <?php
              $rating = intval($row['rating']);
              $rating_class = 'rating-average';
              if ($rating >= 4) $rating_class = 'rating-excellent';
              elseif ($rating <= 2) $rating_class = 'rating-poor';
              elseif ($rating == 3) $rating_class = 'rating-good';
              ?>
              <tr>
                <td class="text-muted fw-bold"><?= $row['id'] ?></td>
                <td><strong><?= htmlspecialchars($row['service_name'] ?? 'Unknown') ?></strong></td>
                <td><?= htmlspecialchars($row['customer_name']) ?></td>
                <td>
                  <div class="rating-badge <?= $rating_class ?>">
                    <span class="rating-stars">
                      <?php for($i = 1; $i <= 5; $i++): ?>
                        <?php if ($i <= $rating): ?>
                          <i class="bi bi-star-fill"></i>
                        <?php else: ?>
                          <i class="bi bi-star-fill empty-star"></i>
                        <?php endif; ?>
                      <?php endfor; ?>
                    </span>
                    <span><?= $rating ?>.0</span>
                  </div>
                </td>
                <td>
                  <div class="comment-text" title="<?= htmlspecialchars($row['comment']) ?>">
                    <?= htmlspecialchars($row['comment']) ?>
                  </div>
                </td>
                <td>
                  <span class="date-badge">
                    <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y', strtotime($row['created_at'])) ?>
                  </span>
                </td>
                <td class="text-center">
                  <a href="?delete_id=<?= $row['id'] ?>" 
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Are you sure you want to delete this review?')"
                     title="Delete Review">
                    <i class="bi bi-trash"></i> Delete
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                No reviews found.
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