<?php
session_start();
include '../db_connect.php';
require '../phpqrcode/qrlib.php'; // QR library for generating QR codes on add
/*
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}*/

$message = "";

// --- LOCK / UNLOCK ---
if (isset($_GET['toggle_status'])) {
    $id = intval($_GET['toggle_status']);
    $stmt = $conn->prepare("SELECT status FROM business_owner WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $new_status = ($res['status'] === 'active') ? 'locked' : 'active';
    $stmt = $conn->prepare("UPDATE business_owner SET status=? WHERE id=?");
    $stmt->bind_param("si", $new_status, $id);
    $stmt->execute();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// --- DELETE ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM business_owner WHERE id = $id");
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// --- ADD ---
if (isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Profile image
    $profile_image = "";
    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0755, true);
        $profile_image = time() . "_" . basename($_FILES["profile_image"]["name"]);
        move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_dir . $profile_image);
    }

    // Generate QR code (not displayed in table)
    $qr_dir = "../qrcodes/";
    if (!file_exists($qr_dir)) mkdir($qr_dir, 0755, true);
    $qr_code = 'qr_' . time() . '.png';
    QRcode::png("Business Owner: $name, Email: $email", $qr_dir . $qr_code);

    $stmt = $conn->prepare("INSERT INTO business_owner (name, email, password, profile_image, qr_code, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("sssss", $name, $email, $password, $profile_image, $qr_code);

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                      <i class='bi bi-check-circle me-2'></i>Business Owner added successfully!
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $message = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>
                      <i class='bi bi-exclamation-triangle me-2'></i>Error: Could not add owner.
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
}

// --- EDIT ---
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);

    $profile_image = $_POST['current_image'];
    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0755, true);
        $profile_image = time() . "_" . basename($_FILES["profile_image"]["name"]);
        move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_dir . $profile_image);
    }

    $stmt = $conn->prepare("UPDATE business_owner SET name=?, email=?, profile_image=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $email, $profile_image, $id);

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                      <i class='bi bi-check-circle me-2'></i>Business Owner updated successfully!
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $message = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>
                      <i class='bi bi-exclamation-triangle me-2'></i>Error updating owner.
                      <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
}

// --- Fetch all business owners ---
$result = $conn->query("SELECT * FROM business_owner ORDER BY id DESC");

// --- Check if editing a specific owner ---
$edit_owner = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM business_owner WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_owner = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Business Owners - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 40px;
        }
        
        .navbar {
            background: rgba(0, 0, 0, 0.9) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .navbar-brand {
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .navbar-brand:hover {
            transform: translateX(-5px);
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            background: white;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            border-radius: 12px 12px 0 0 !important;
            padding: 1.25rem;
            font-weight: 600;
            border: none;
        }
        
        .form-label {
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.5rem;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            padding: 0.625rem 0.875rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.1);
        }
        
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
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
            background-color: #f8f9fa;
            transform: scale(1.01);
        }
        
        .table tbody td {
            vertical-align: middle;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .profile-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #e2e8f0;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .profile-img:hover {
            transform: scale(1.15);
            border-color: #667eea;
        }
        
        .profile-img-large {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .status-badge {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.4em 0.85em;
            border-radius: 9999px;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .status-badge.active {
            background-color: #198754;
        }
        
        .status-badge.locked {
            background-color: #dc3545;
        }
        
        .btn {
            border-radius: 8px;
            font-weight: 600;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        .btn-action {
            margin: 2px;
            font-size: 0.85rem;
            padding: 0.375rem 0.75rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            justify-content: center;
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
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .table {
                font-size: 0.875rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
            }
            
            .profile-img {
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a href="admin_dashboard.php" class="navbar-brand">
                <i class="bi bi-arrow-left-circle me-2"></i>Dashboard
            </a>
            <span class="navbar-text text-white">
                <i class="bi bi-building me-2"></i>Manage Business Owners
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </nav>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="row">
                <div class="col-12">
                    <?= $message ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">
                <?php if ($edit_owner): ?>
                    <!-- EDIT FORM -->
                    <div class="card form-section">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Business Owner</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="post" enctype="multipart/form-data">
                                <input type="hidden" name="id" value="<?= $edit_owner['id'] ?>">
                                <input type="hidden" name="current_image" value="<?= htmlspecialchars($edit_owner['profile_image']) ?>">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit-name" class="form-label">
                                            <i class="bi bi-person me-1"></i>Name
                                        </label>
                                        <input type="text" id="edit-name" name="name" value="<?= htmlspecialchars($edit_owner['name']) ?>" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit-email" class="form-label">
                                            <i class="bi bi-envelope me-1"></i>Email
                                        </label>
                                        <input type="email" id="edit-email" name="email" value="<?= htmlspecialchars($edit_owner['email']) ?>" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="edit-profile-image" class="form-label">
                                        <i class="bi bi-image me-1"></i>Profile Image
                                    </label>
                                    <?php if ($edit_owner['profile_image'] && file_exists('../uploads/' . $edit_owner['profile_image'])): ?>
                                        <div class="mb-3">
                                            <img src="../uploads/<?= htmlspecialchars($edit_owner['profile_image']) ?>" class="profile-img-large">
                                            <p class="text-muted small mt-2 mb-0">Current image</p>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" id="edit-profile-image" name="profile_image" class="form-control">
                                    <div class="form-text">Upload a new image to replace the current one</div>
                                </div>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="submit" name="update" class="btn btn-success">
                                        <i class="bi bi-check-circle me-1"></i>Update
                                    </button>
                                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- ADD FORM -->
                    <div class="card form-section">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Add New Business Owner</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="post" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="add-name" class="form-label">
                                            <i class="bi bi-person me-1"></i>Name
                                        </label>
                                        <input type="text" id="add-name" name="name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="add-email" class="form-label">
                                            <i class="bi bi-envelope me-1"></i>Email
                                        </label>
                                        <input type="email" id="add-email" name="email" class="form-control" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="add-password" class="form-label">
                                            <i class="bi bi-lock me-1"></i>Password
                                        </label>
                                        <input type="password" id="add-password" name="password" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="add-profile-image" class="form-label">
                                            <i class="bi bi-image me-1"></i>Profile Image
                                        </label>
                                        <input type="file" id="add-profile-image" name="profile_image" class="form-control">
                                    </div>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" name="add" class="btn btn-primary">
                                        <i class="bi bi-person-plus me-2"></i>Add Business Owner
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- LIST -->
                <div class="table-container">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Business Owners List</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Profile</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td class="text-muted fw-bold"><?= $row['id'] ?></td>
                                            <td>
                                                <?php 
                                                $img_path = '../uploads/owners/' . $row['profile_image'];
                                                if (!empty($row['profile_image']) && file_exists($img_path)): ?>
                                                    <img src="<?= $img_path ?>" class="profile-img" alt="Profile">
                                                <?php else: ?>
                                                    <img src="https://via.placeholder.com/50x50?text=No+Image" class="profile-img" alt="Default">
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                                            <td><?= htmlspecialchars($row['email']) ?></td>
                                            <td>
                                                <span class="badge status-badge <?= $row['status'] ?>">
                                                    <?= ucfirst($row['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="?edit=<?= $row['id'] ?>" class="btn btn-warning btn-action" title="Edit">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <a href="?toggle_status=<?= $row['id'] ?>" class="btn btn-<?= $row['status'] === 'active' ? 'secondary' : 'success' ?> btn-action" title="Toggle Status">
                                                        <i class="bi bi-<?= $row['status'] === 'active' ? 'lock' : 'unlock' ?>"></i> <?= $row['status'] === 'active' ? 'Lock' : 'Unlock' ?>
                                                    </a>
                                                    <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this business owner?')" class="btn btn-danger btn-action" title="Delete">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                            No business owners found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>