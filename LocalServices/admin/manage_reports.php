<?php
session_start();
include '../db_connect.php';
/*
// Check admin login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}
*/
$message = "";

/* ===========================================================
   LOCK BUSINESS OWNER
   =========================================================== */
if (isset($_GET['lock_id'])) {
    $owner_id = intval($_GET['lock_id']);

    $stmt = $conn->prepare("UPDATE business_owner SET status = 'locked' WHERE id = ?");
    $stmt->bind_param("i", $owner_id);

    if ($stmt->execute()) {
        $message = "<div class='alert alert-danger alert-dismissible fade show'>
                        <i class='bi bi-lock-fill me-2'></i>Business owner has been <strong>Locked</strong>.
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
    $stmt->close();
}

/* ===========================================================
   UNLOCK BUSINESS OWNER
   =========================================================== */
if (isset($_GET['unlock_id'])) {
    $owner_id = intval($_GET['unlock_id']);

    $stmt = $conn->prepare("UPDATE business_owner SET status = 'active' WHERE id = ?");
    $stmt->bind_param("i", $owner_id);

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success alert-dismissible fade show'>
                        <i class='bi bi-unlock-fill me-2'></i>Business owner has been <strong>Unlocked</strong>.
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
    $stmt->close();
}

/* ===========================================================
   FETCH REPORTS (JOIN business_owner)
   =========================================================== */
$query = "
    SELECT 
        r.id, r.user_id, r.owner_id, r.reason, r.description, r.report_date, r.status,
        u.name AS user_name,
        o.name AS owner_name,
        o.status AS owner_status
    FROM reports r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN business_owner o ON r.owner_id = o.id
    ORDER BY r.report_date DESC
";

$result = $conn->query($query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - User Reports</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

<style>
/* ------------------------------------------------------
   YOUR FULL ORIGINAL DESIGN (UNCHANGED)
------------------------------------------------------ */
body {
    background-color: #e2e8f0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    padding-bottom: 40px;
}

.navbar {
    margin-bottom: 30px;
    background-color: #1e293b !important;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.navbar-brand {
    font-weight: 600;
    transition: 0.3s;
}

.navbar-brand:hover { transform: translateX(-5px); }

.page-header {
    background: white; border-radius: 12px; padding: 1.5rem;
    margin-bottom: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.page-header h2 {
    margin: 0; color: #334155; font-weight: 700;
    display: flex; align-items: center; gap: 10px;
}

.table-container {
    background: white; border-radius: 12px;
    overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.table-header {
    background: linear-gradient(135deg, #334155, #1e293b);
    color: white; padding: 1.25rem; font-weight: 600;
    display: flex; align-items: center; gap: 10px;
}

.table thead {
    background: linear-gradient(135deg, #334155, #1e293b);
    color: white; text-transform: uppercase;
}

.reason-badge {
    background-color: #fee2e2; color: #991b1b;
    padding: 0.35rem 0.75rem; border-radius: 6px;
    font-weight: 600;
}

.status-badge {
    padding: 0.4em 0.85em; border-radius: 9999px;
    font-size: 0.75rem; font-weight: 600; color: #fff;
}

.status-badge.pending { background-color: #3b82f6; }
.status-badge.locked { background-color: #ef4444; }
.status-badge.active { background-color: #10b981; }

.btn {
    border-radius: 8px; font-weight: 600; border: none;
    transition: 0.3s;
}

.btn:hover { transform: translateY(-2px); }

.btn-danger { background-color: #ef4444; }
.btn-success { background-color: #10b981; }

.description-text {
    max-width: 300px; overflow: hidden;
    text-overflow: ellipsis; white-space: nowrap;
}

.description-text:hover { white-space: normal; }
</style>

</head>
<body>

<nav class="navbar navbar-dark">
    <div class="container-fluid">
        <a href="admin_dashboard.php" class="navbar-brand">
            <i class="bi bi-arrow-left-circle me-2"></i>Dashboard
        </a>
        <span class="navbar-text text-white"><i class="bi bi-flag me-2"></i>User Reports</span>
        <a href="logout.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
        </a>
    </div>
</nav>

<div class="container">
<?= $message ?>

<div class="page-header">
    <h2><i class="bi bi-flag-fill"></i>User Reports Management</h2>
</div>

<div class="table-container">
    <div class="table-header">
        <i class="bi bi-list-ul"></i><span>All Reports</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Reported By</th>
                    <th>Business Owner</th>
                    <th>Reason</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th>Owner Status</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>

                    <td><strong><?= htmlspecialchars($row['user_name']) ?></strong></td>

                    <td><?= htmlspecialchars($row['owner_name']) ?></td>

                    <td><span class="reason-badge"><?= htmlspecialchars($row['reason']) ?></span></td>

                    <td><div class="description-text"><?= htmlspecialchars($row['description']) ?></div></td>

                    <td><?= date('M d, Y', strtotime($row['report_date'])) ?></td>

                    <td>
                        <span class="status-badge <?= $row['owner_status'] ?>">
                            <?= ucfirst($row['owner_status']) ?>
                        </span>
                    </td>

                    <td class="text-center">
                        <?php if ($row['owner_status'] == 'locked'): ?>
                            <a href="?unlock_id=<?= $row['owner_id'] ?>" 
                               class="btn btn-success btn-sm"
                               onclick="return confirm('Unlock this business owner?')">
                               <i class="bi bi-unlock-fill"></i> Unlock
                            </a>
                        <?php else: ?>
                            <a href="?lock_id=<?= $row['owner_id'] ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Lock this business owner?')">
                               <i class="bi bi-lock-fill"></i> Lock
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        <i class="bi bi-inbox display-4 d-block mb-2"></i>No reports found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>

        </table>
    </div>
</div>

</div>

</body>
</html>
