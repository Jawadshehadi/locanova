<?php
session_start();
include '../db_connect.php';

/*
---------------------------------------
FETCH ANALYTICS DATA
---------------------------------------
*/

// SUMMARY COUNTS
$totalUsers    = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0] ?? 0;
$totalOwners   = $conn->query("SELECT COUNT(*) FROM business_owner")->fetch_row()[0] ?? 0;
$totalServices = $conn->query("SELECT COUNT(*) FROM services")->fetch_row()[0] ?? 0;
$totalBookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetch_row()[0] ?? 0;

// BOOKINGS BY STATUS
$bookingStatusLabels = [];
$bookingStatusData   = [];
$res = $conn->query("SELECT status, COUNT(*) total FROM bookings GROUP BY status");
while ($row = $res->fetch_assoc()) {
    $bookingStatusLabels[] = ucfirst($row['status']);
    $bookingStatusData[]   = $row['total'];
}

// SERVICES BY CATEGORY
$categoryLabels = [];
$categoryData   = [];
$res = $conn->query("SELECT category, COUNT(*) total FROM services GROUP BY category");
while ($row = $res->fetch_assoc()) {
    $categoryLabels[] = $row['category'];
    $categoryData[]   = $row['total'];
}

// BOOKINGS PER MONTH
$monthLabels = [];
$monthData   = [];
$res = $conn->query("
    SELECT DATE_FORMAT(booking_date, '%b %Y') month, COUNT(*) total
    FROM bookings
    GROUP BY YEAR(booking_date), MONTH(booking_date)
    ORDER BY booking_date
");
while ($row = $res->fetch_assoc()) {
    $monthLabels[] = $row['month'];
    $monthData[]   = $row['total'];
}

// REPORTS BY TYPE
$reportLabels = [];
$reportData   = [];
$res = $conn->query("SELECT reason, COUNT(*) total FROM reports GROUP BY reason");
while ($row = $res->fetch_assoc()) {
    $reportLabels[] = ucfirst($row['reason']);
    $reportData[]   = $row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard | Analytics</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #f4f6f9;
    font-family: 'Segoe UI', sans-serif;
    min-height: 100vh;
}

/* Navbar Styling */
.navbar {
    background: #0f172a !important;
    backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
}

.navbar-brand {
    font-weight: 600;
    transition: all 0.3s ease;
  }
  

.btn-outline-light {
    border: 2px solid rgba(255, 255, 255, 0.3);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    padding: 0.5rem 1.5rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.btn-outline-light::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.btn-outline-light:hover::before {
    width: 300px;
    height: 300px;
}

.btn-outline-light:hover {
    border-color: rgba(255, 255, 255, 0.8);
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(255, 255, 255, 0.2);
}

.page-title {
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.page-title i {
    font-size: 2.5rem;
    background: linear-gradient(135deg, #6f42c1, #a855f7);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    background: white;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.card h6 {
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 1.5rem;
    font-size: 1.1rem;
}

.stat-card {
    text-align: center;
    padding: 30px 25px;
    background: linear-gradient(135deg, #ffffff, #f8f9fa);
    border-radius: 16px;
}

.stat-card p {
    color: #64748b;
    font-weight: 500;
    margin-bottom: 10px;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 1px;
}

.stat-card h3 {
    margin: 0;
    font-weight: bold;
    font-size: 2.8rem;
    background: linear-gradient(135deg, #6f42c1, #a855f7);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.modal-content {
    background: #ffffff;
    backdrop-filter: blur(20px);
    border: 2px solid rgba(0, 0, 0, 0.1);
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    color: #0f172a;
}

.modal-header {
    border-bottom: 1px solid rgba(0, 0, 0, 0.1);
}

.modal-footer {
    border-top: 1px solid rgba(0, 0, 0, 0.1);
}

.modal-title {
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.btn-secondary {
    background: rgba(108, 117, 125, 0.1);
    border: 2px solid #6c757d;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #6c757d;
}

.btn-danger {
    background: rgba(220, 53, 69, 0.1);
    border: 2px solid #dc3545;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #dc3545;
}

.btn-secondary:hover, .btn-danger:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
}

@media (max-width: 768px) {
    .page-title {
        font-size: 1.5rem;
    }
    
    .stat-card h3 {
        font-size: 2rem;
    }
}
</style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid px-4">
        <a href="admin_dashboard.php" class="navbar-brand">
      <i class="bi bi-arrow-left-circle me-2"></i>Dashboard
    </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link text-white active" href="analytics_charts.php">
                        <i class="bi bi-graph-up-arrow"></i>analiytic charts
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <button type="button" class="btn btn-outline-light btn-sm" data-bs-toggle="modal" data-bs-target="#logoutModal">
                        <i class="bi bi-box-arrow-right me-1"></i>Logout
                    </button>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Logout Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="logoutModalLabel">
                    <i class="bi bi-question-circle me-2"></i>Confirm Logout
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to logout?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="logout.php" class="btn btn-danger">Yes, Logout</a>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">

    <h2 class="page-title">
        <i class="bi bi-graph-up-arrow"></i>
        Analytics Dashboard
    </h2>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <p>Total Users</p>
                <h3><?= $totalUsers ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <p>Business Owners</p>
                <h3><?= $totalOwners ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <p>Services</p>
                <h3><?= $totalServices ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <p>Bookings</p>
                <h3><?= $totalBookings ?></h3>
            </div>
        </div>
    </div>

    <!-- CHARTS ROW 1 -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card p-4 shadow-sm">
                <h6><i class="bi bi-calendar-week me-2"></i>Bookings Over Time</h6>
                <canvas id="bookingsChart"></canvas>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card p-4 shadow-sm">
                <h6><i class="bi bi-tag me-2"></i>Services by Category</h6>
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- CHARTS ROW 2 -->
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card p-4 shadow-sm">
                <h6><i class="bi bi-pie-chart me-2"></i>Booking Status Distribution</h6>
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card p-4 shadow-sm">
                <h6><i class="bi bi-flag me-2"></i>Reports by Type</h6>
                <canvas id="reportChart"></canvas>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// BOOKINGS OVER TIME
new Chart(document.getElementById('bookingsChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($monthLabels) ?>,
        datasets: [{
            label: 'Bookings',
            data: <?= json_encode($monthData) ?>,
            borderWidth: 3,
            tension: 0.3
        }]
    }
});

// SERVICES BY CATEGORY
new Chart(document.getElementById('categoryChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($categoryLabels) ?>,
        datasets: [{
            label: 'Services',
            data: <?= json_encode($categoryData) ?>,
        }]
    }
});

// BOOKING STATUS
new Chart(document.getElementById('statusChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($bookingStatusLabels) ?>,
        datasets: [{
            data: <?= json_encode($bookingStatusData) ?>,
        }]
    }
});

// REPORTS
new Chart(document.getElementById('reportChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($reportLabels) ?>,
        datasets: [{
            data: <?= json_encode($reportData) ?>,
        }]
    }
});
</script>

</body>
</html>