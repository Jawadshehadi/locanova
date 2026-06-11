<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Local Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #ffffff;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(13, 110, 253, 0.03) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(25, 135, 84, 0.03) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .navbar {
            background: #0f172a !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            position: relative;
            z-index: 100;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            background: linear-gradient(135deg, #60a5fa, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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

        .container {
            position: relative;
            z-index: 1;
        }

        .alert-primary {
            background: linear-gradient(135deg, rgba(13, 110, 253, 0.1), rgba(99, 102, 241, 0.1));
            border: 2px solid rgba(13, 110, 253, 0.3);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(13, 110, 253, 0.15);
            backdrop-filter: blur(10px);
            color: #0f172a;
            position: relative;
            overflow: hidden;
        }

        .alert-primary::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(13, 110, 253, 0.1), transparent);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .alert-heading {
            font-weight: 700;
            font-size: 1.8rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .card {
            background: #ffffff;
            backdrop-filter: blur(20px);
            border: 2px solid;
            border-radius: 20px;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
            transition: left 0.6s;
        }

        .card:hover::before {
            left: 100%;
        }

        .card::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at center, transparent 0%, rgba(0, 0, 0, 0.05) 100%);
            opacity: 0;
            transition: opacity 0.5s;
        }

        .card:hover::after {
            opacity: 0.5;
        }

        .card.border-primary { 
            border-color: #0d6efd;
            box-shadow: 0 10px 40px rgba(13, 110, 253, 0.3);
        }
        .card.border-success { 
            border-color: #198754;
            box-shadow: 0 10px 40px rgba(25, 135, 84, 0.3);
        }
        .card.border-info { 
            border-color: #0dcaf0;
            box-shadow: 0 10px 40px rgba(13, 202, 240, 0.3);
        }
        .card.border-warning { 
            border-color: #ffc107;
            box-shadow: 0 10px 40px rgba(255, 193, 7, 0.3);
        }
        .card.border-danger { 
            border-color: #dc3545;
            box-shadow: 0 10px 40px rgba(220, 53, 69, 0.3);
        }
        .card.border-secondary { 
            border-color: #6c757d;
            box-shadow: 0 10px 40px rgba(108, 117, 125, 0.3);
        }
        .card.border-dark { 
            border-color: #94a3b8;
            box-shadow: 0 10px 40px rgba(148, 163, 184, 0.3);
        }
        .card.border-purple { 
            border-color: #6f42c1;
            box-shadow: 0 10px 40px rgba(111, 66, 193, 0.3);
        }

        .card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        }

        .card.border-primary:hover { box-shadow: 0 20px 60px rgba(13, 110, 253, 0.5); }
        .card.border-success:hover { box-shadow: 0 20px 60px rgba(25, 135, 84, 0.5); }
        .card.border-info:hover { box-shadow: 0 20px 60px rgba(13, 202, 240, 0.5); }
        .card.border-warning:hover { box-shadow: 0 20px 60px rgba(255, 193, 7, 0.5); }
        .card.border-danger:hover { box-shadow: 0 20px 60px rgba(220, 53, 69, 0.5); }
        .card.border-secondary:hover { box-shadow: 0 20px 60px rgba(108, 117, 125, 0.5); }
        .card.border-dark:hover { box-shadow: 0 20px 60px rgba(148, 163, 184, 0.5); }
        .card.border-purple:hover { box-shadow: 0 20px 60px rgba(111, 66, 193, 0.5); }

        .dashboard-icon {
            font-size: 4rem;
            transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            position: relative;
            z-index: 2;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.15));
        }

        .card.border-primary .dashboard-icon { color: #0d6efd; }
        .card.border-success .dashboard-icon { color: #198754; }
        .card.border-info .dashboard-icon { color: #0dcaf0; }
        .card.border-warning .dashboard-icon { color: #ffc107; }
        .card.border-danger .dashboard-icon { color: #dc3545; }
        .card.border-secondary .dashboard-icon { color: #6c757d; }
        .card.border-dark .dashboard-icon { color: #212529; }
        .card.border-purple .dashboard-icon { color: #6f42c1; }

        .card:hover .dashboard-icon {
            transform: scale(1.3) rotate(10deg);
            filter: drop-shadow(0 8px 16px rgba(0, 0, 0, 0.25));
        }

        .card-title {
            font-weight: 700;
            color: #0f172a;
            margin-top: 1.5rem;
            font-size: 1.3rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            z-index: 2;
        }

        .card-text {
            color: #64748b;
            font-weight: 500;
            position: relative;
            z-index: 2;
        }

        .card-body {
            padding: 2.5rem 1.5rem;
            position: relative;
        }

        a.text-decoration-none {
            text-decoration: none;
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

        .btn-close {
            filter: invert(0);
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
            .dashboard-icon {
                font-size: 3rem;
            }
            
            .card-body {
                padding: 2rem 1rem;
            }

            .alert-heading {
                font-size: 1.4rem;
            }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .card:hover .dashboard-icon {
            animation: float 2s ease-in-out infinite;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</a>
            <div class="d-flex">
                <button type="button" class="btn btn-outline-light btn-sm" data-bs-toggle="modal" data-bs-target="#logoutModal">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </button>
            </div>
        </div>
    </nav>

    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="logoutModalLabel"><i class="bi bi-question-circle me-2"></i>Confirm Logout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to logout?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="../index.php" class="btn btn-danger">Yes, Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-5 mb-5">
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-primary text-center" role="alert">
                    <h4 class="alert-heading"><i class="bi bi-shield-check me-2"></i>Welcome to the Admin Dashboard</h4>
                    <p class="mb-0">Manage your local services platform efficiently.</p>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-4 col-sm-6">
                <a href="manage_users.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-primary">
                        <div class="card-body">
                            <i class="bi bi-people dashboard-icon"></i>
                            <h5 class="card-title mt-3">Manage Users</h5>
                            <p class="card-text">View and manage user accounts.</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="manage_business_owners.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-success">
                        <div class="card-body">
                            <i class="bi bi-building dashboard-icon"></i>
                            <h5 class="card-title mt-3">Manage Business Owners</h5>
                            <p class="card-text">Oversee business owner profiles.</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="manage_services.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-info">
                        <div class="card-body">
                            <i class="bi bi-tools dashboard-icon"></i>
                            <h5 class="card-title mt-3">Manage Services</h5>
                            <p class="card-text">Add, edit, or remove services.</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="manage_bookings.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-warning">
                        <div class="card-body">
                            <i class="bi bi-calendar-check dashboard-icon"></i>
                            <h5 class="card-title mt-3">Manage Bookings</h5>
                            <p class="card-text">Handle service bookings.</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="manage_reviews.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-danger">
                        <div class="card-body">
                            <i class="bi bi-star dashboard-icon"></i>
                            <h5 class="card-title mt-3">Manage Reviews</h5>
                            <p class="card-text">Moderate user reviews.</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="manage_payments.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-secondary">
                        <div class="card-body">
                            <i class="bi bi-credit-card dashboard-icon"></i>
                            <h5 class="card-title mt-3">Manage Payments</h5>
                            <p class="card-text">Process and track payments.</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="manage_reports.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-dark">
                        <div class="card-body">
                            <i class="bi bi-bar-chart dashboard-icon"></i>
                            <h5 class="card-title mt-3">Manage Reports</h5>
                            <p class="card-text">View and generate reports.</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="charts.php" class="text-decoration-none">
                    <div class="card h-100 text-center border-purple">
                        <div class="card-body">
                            <i class="bi bi-graph-up-arrow dashboard-icon"></i>
                            <h5 class="card-title mt-3">Analytics & Charts</h5>
                            <p class="card-text">View data visualizations and trends.</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>