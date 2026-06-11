<?php
session_start();
include '../db_connect.php';
/*
/* ================= SECURITY ================= 
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}*/

$message = "";

/* ================= TOGGLE STATUS ================= */
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];

    $stmt = $conn->prepare("
        SELECT status 
        FROM users 
        WHERE id = ? AND LOWER(TRIM(role)) = 'customer'
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $new_status = ($row['status'] === 'active') ? 'locked' : 'active';
        $upd = $conn->prepare("UPDATE users SET status=? WHERE id=?");
        $upd->bind_param("si", $new_status, $id);
        $upd->execute();
        $upd->close();
    }
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= DELETE USER ================= */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("
        DELETE FROM users 
        WHERE id=? AND LOWER(TRIM(role))='customer'
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= ADD USER ================= */
if (isset($_POST['add_user'])) {

    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone    = trim($_POST['phone']);
    $address  = trim($_POST['address']);
    $status   = trim($_POST['status']);
    $role     = 'customer';

    // prevent duplicate email
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-danger alert-dismissible fade show'>
            <i class='bi bi-exclamation-triangle me-2'></i>Email already exists!
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO users 
            (name,email,password,role,phone,address,status,created_at)
            VALUES (?,?,?,?,?,?,?,NOW())
        ");
        $stmt->bind_param(
            "sssssss",
            $name,
            $email,
            $password,
            $role,
            $phone,
            $address,
            $status
        );
        $stmt->execute();
        $stmt->close();

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
    $check->close();
}

/* ================= UPDATE USER ================= */
if (isset($_POST['update_user'])) {

    $id      = (int)$_POST['id'];
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $status  = trim($_POST['status']);

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("
            UPDATE users 
            SET name=?, email=?, password=?, phone=?, address=?, status=?
            WHERE id=? AND LOWER(TRIM(role))='customer'
        ");
        $stmt->bind_param(
            "ssssssi",
            $name,
            $email,
            $password,
            $phone,
            $address,
            $status,
            $id
        );
    } else {
        $stmt = $conn->prepare("
            UPDATE users 
            SET name=?, email=?, phone=?, address=?, status=?
            WHERE id=? AND LOWER(TRIM(role))='customer'
        ");
        $stmt->bind_param(
            "sssssi",
            $name,
            $email,
            $phone,
            $address,
            $status,
            $id
        );
    }

    $stmt->execute();
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= FETCH USER FOR EDIT ================= */
$edit_user = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("
        SELECT * FROM users 
        WHERE id=? AND LOWER(TRIM(role))='customer'
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* ================= FETCH ALL CUSTOMERS ================= */
$users_result = $conn->query("
    SELECT * 
    FROM users 
    WHERE LOWER(TRIM(role)) = 'customer'
    ORDER BY created_at DESC, id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users - Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
    body {
        background-color: #edf2f7;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }

    /* Top navbar */
    .navbar {
        background: #0f172a;
        padding: 0.75rem 1.5rem;
        box-shadow: 0 2px 8px rgba(15,23,42,.35);
    }
    .navbar-brand {
        font-weight: 600;
        color: #fff !important;
    }
    .navbar-brand i {
        margin-right: .5rem;
    }

    /* Main container card (like screenshot) */
    .main-card {
        max-width: 1200px;
        margin: 32px auto;
        background: #ffffff;
        border-radius: 18px;
        padding: 24px 32px 28px;
        box-shadow: 0 10px 30px rgba(15,23,42,0.12);
    }

    .main-title {
        font-weight: 700;
        font-size: 22px;
        color: #111827;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .main-title i {
        font-size: 20px;
        color: #2563eb;
    }

    .form-label {
        font-weight: 500;
        color: #4b5563;
        margin-bottom: 4px;
    }

    .form-control,
    .form-select {
        border-radius: 10px;
        border: 1px solid #d1d5db;
        padding: 0.7rem 0.85rem;
        font-size: 0.95rem;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 1px rgba(37,99,235,0.15);
    }

    .btn-add-main {
        margin-top: 12px;
        border-radius: 9999px;
        background: #2563eb;
        border: none;
        color: #fff;
        padding: 0.7rem 1rem;
        font-size: 1rem;
        font-weight: 600;
        width: 100%;
        box-shadow: 0 4px 10px rgba(37,99,235,0.4);
    }
    .btn-add-main:hover {
        background: #1d4ed8;
    }

    /* Table container below card */
    .table-wrapper {
        max-width: 1200px;
        margin: 0 auto 40px;
        margin-top: 18px;
        background: #ffffff;
        border-radius: 18px;
        box-shadow: 0 10px 24px rgba(15,23,42,0.10);
        overflow: hidden;
    }

    .table thead {
        background: #0f172a;
        color: #e5e7eb;
    }
    .table thead th {
        font-size: 0.77rem;
        text-transform: uppercase;
        padding: 0.85rem;
        border: none;
        letter-spacing: .05em;
    }
    .table tbody td {
        padding: 0.85rem 0.9rem;
        vertical-align: middle;
        font-size: 0.9rem;
        border-top: 1px solid #e5e7eb;
    }
    .table tbody tr:hover {
        background-color: #f9fafb;
    }

    /* Role pill */
    .role-pill {
        border-radius: 9999px;
        padding: 0.25rem 0.75rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: #1a1ab7ff;
        display: inline-block;
    }
    .role-admin         { background: #5c6fa4ff; }
    .role-user          { background: #101110ff; }
    .role-business_owner{ background: #a855f7; }

    /* Status pill */
    .status-pill {
        border-radius: 9999px;
        padding: 0.22rem 0.75rem;
        font-size: 0.78rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .status-active {
        background: #bbf7d0;
        color: #166534;
    }
    .status-locked {
        background: #fee2e2;
        color: #991b1b;
    }

    /* Action buttons EXACTLY like screenshot */
    .action-btn {
        border-radius: 9999px;
        border: none;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 0.40rem 1.1rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: transform .08s ease, box-shadow .12s ease, opacity .12s ease;
        text-decoration: none;
    }
    .action-btn i {
        font-size: 0.85rem;
    }
    .action-edit {
        background: #facc15;
        color: #111827;
        box-shadow: 0 4px 8px rgba(250,204,21,0.5);
    }
    .action-lock {
        background: #fb923c;
        color: #111827;
        box-shadow: 0 4px 8px rgba(251,146,60,0.5);
    }
    .action-delete {
        background: #ef4444;
        color: #ffffff;
        box-shadow: 0 4px 8px rgba(239,68,68,0.5);
    }
    .action-btn:hover {
        transform: translateY(-1px);
        opacity: 0.95;
    }

    .actions-col {
        display: flex;
        gap: 0.55rem;
        flex-wrap: nowrap;
    }

    .alert {
        max-width: 1200px;
        margin: 16px auto 0;
        border-radius: 12px;
        border: none;
    }

    @media (max-width: 992px) {
        .main-card, .table-wrapper { margin: 16px; }
        .actions-col { flex-direction: column; }
        .action-btn { width: 100%; justify-content: center; }
    }
</style>
</head>
<body>

<nav class="navbar navbar-dark">
    <div class="container-fluid">
        <a href="admin_dashboard.php" class="navbar-brand">
            <i class="bi bi-arrow-left-circle"></i> Dashboard
        </a>
        <span class="navbar-text text-white">
            <i class="bi bi-shield-check me-1"></i>Admin Panel
        </span>
        <a href="logout.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
        </a>
    </div>
</nav>

<?php if (!empty($message)) echo $message; ?>

<!-- MAIN ADD / EDIT CARD -->
<div class="main-card">
    <h2 class="main-title">
        <i class="bi bi-person-plus"></i>
        <?= $edit_user ? 'Edit User' : 'Add User' ?>
    </h2>

    <form method="post">
        <?php if ($edit_user): ?>
            <input type="hidden" name="id" value="<?= (int)$edit_user['id']; ?>">
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name"
                       value="<?= $edit_user ? htmlspecialchars($edit_user['name']) : '' ?>"
                       class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email"
                       value="<?= $edit_user ? htmlspecialchars($edit_user['email']) : '' ?>"
                       class="form-control" required>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-12">
                <label class="form-label">
                    Password <?= $edit_user ? '<span class="text-muted small">(leave blank to keep current)</span>' : '' ?>
                </label>
                <input type="password" name="password" class="form-control" <?= $edit_user ? '' : 'required'; ?>>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Role</label>
                <select name="role" class="form-select" required>
                    <?php
                      $r = $edit_user['role'] ?? 'user';
                    ?>
                    
                    <option value="user" <?= $r=='user'?'selected':''; ?>>Customer</option>
                    
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input type="text" name="phone"
                       value="<?= $edit_user ? htmlspecialchars($edit_user['phone']) : '' ?>"
                       class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    <?php $s = $edit_user['status'] ?? 'active'; ?>
                    <option value="active" <?= $s=='active'?'selected':''; ?>>Active</option>
                    <option value="locked" <?= $s=='locked'?'selected':''; ?>>Locked</option>
                </select>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-12">
                <label class="form-label">Address</label>
                <input type="text" name="address"
                       value="<?= $edit_user ? htmlspecialchars($edit_user['address']) : '' ?>"
                       class="form-control">
            </div>
        </div>

        <button type="submit"
                name="<?= $edit_user ? 'update_user' : 'add_user' ?>"
                class="btn btn-add-main mt-3">
            <?= $edit_user ? 'Update User' : 'Add User' ?>
        </button>

        <?php if ($edit_user): ?>
            <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-link mt-2">
                Cancel edit
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- USERS TABLE -->
<div class="table-wrapper">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($users_result && $users_result->num_rows > 0): ?>
                <?php while ($u = $users_result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-muted"><?= (int)$u['id']; ?></td>
                        <td><strong><?= htmlspecialchars($u['name']); ?></strong></td>
                        <td><?= htmlspecialchars($u['email']); ?></td>
                        <td>
                            <?php
                              $roleClass = 'role-' . htmlspecialchars($u['role']);
                              $roleLabel = ucfirst(str_replace('_', ' ', $u['role']));
                            ?>
                            <span class="role-pill <?= $roleClass; ?>"><?= $roleLabel; ?></span>
                        </td>
                        <td><?= htmlspecialchars($u['phone']); ?></td>
                        <td><?= htmlspecialchars($u['address']); ?></td>
                        <td>
                            <?php $isActive = $u['status'] === 'active'; ?>
                            <span class="status-pill <?= $isActive ? 'status-active' : 'status-locked'; ?>">
                                <i class="bi bi-circle-fill" style="font-size:0.6rem;"></i>
                                <?= $isActive ? 'Active' : 'Locked'; ?>
                            </span>
                        </td>
                        <td class="text-muted" style="font-size:0.8rem;">
                            <?= htmlspecialchars($u['created_at']); ?>
                        </td>
                        <td>
                            <div class="actions-col">
                                <a href="?edit=<?= (int)$u['id']; ?>"
                                   class="action-btn action-edit" title="Edit User">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </a>

                                <a href="?toggle=<?= (int)$u['id']; ?>"
                                   class="action-btn action-lock" title="Lock / Unlock">
                                    <i class="bi bi-<?= $isActive ? 'lock' : 'unlock'; ?>"></i>
                                    <?= $isActive ? 'Lock' : 'Unlock'; ?>
                                </a>

                                <a href="?delete=<?= (int)$u['id']; ?>"
                                   onclick="return confirm('Delete this user?');"
                                   class="action-btn action-delete" title="Delete User">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        <i class="bi bi-inbox display-6 d-block mb-2"></i>
                        No users found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
