<?php
session_start();
include '../db_connect.php';
/*
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}*/

$message = "";

/* -----------------------------------------
   DELETE SERVICE
-------------------------------------------- */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM services WHERE id = $id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* -----------------------------------------
   ADD SERVICE
-------------------------------------------- */
if (isset($_POST['add'])) {
    $owner_id = intval($_POST['owner_id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $working_hours = trim($_POST['working_hours']);
    $location_link = trim($_POST['location_link']);
    $address = trim($_POST['address']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);

    $profile_image = "";
    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "../uploads/services/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $profile_image = time() . "_" . basename($_FILES['profile_image']['name']);
        move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_dir . $profile_image);
    }

    $stmt = $conn->prepare("
        INSERT INTO services 
        (owner_id, name, description, email, phone, working_hours, profile_image, location_link, address, category, price, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("isssssssssd", $owner_id, $name, $description, $email, $phone, $working_hours, $profile_image, $location_link, $address, $category, $price);

    $message = $stmt->execute()
        ? "<div class='alert alert-success'>Service added successfully!</div>"
        : "<div class='alert alert-danger'>Failed to add service.</div>";
}

/* -----------------------------------------
   UPDATE SERVICE
-------------------------------------------- */
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $owner_id = intval($_POST['owner_id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $working_hours = trim($_POST['working_hours']);
    $location_link = trim($_POST['location_link']);
    $address = trim($_POST['address']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $profile_image = $_POST['current_image'];

    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "../uploads/services/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $profile_image = time() . "_" . basename($_FILES['profile_image']['name']);
        move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_dir . $profile_image);
    }

    $stmt = $conn->prepare("
        UPDATE services SET 
        owner_id=?, name=?, description=?, email=?, phone=?, working_hours=?, 
        profile_image=?, location_link=?, address=?, category=?, price=? 
        WHERE id=?
    ");
    $stmt->bind_param("isssssssssdi", $owner_id, $name, $description, $email, $phone, $working_hours, 
        $profile_image, $location_link, $address, $category, $price, $id);

    $message = $stmt->execute()
        ? "<div class='alert alert-success'>Service updated successfully!</div>"
        : "<div class='alert alert-danger'>Failed to update service.</div>";
}

/* -----------------------------------------
   FETCH SERVICES + OWNERS
-------------------------------------------- */
$services_result = $conn->query("
    SELECT s.*, b.name AS owner_name 
    FROM services s 
    LEFT JOIN business_owner b ON s.owner_id = b.id 
    ORDER BY s.id DESC
");

$owners_result = $conn->query("SELECT id, name FROM business_owner ORDER BY name ASC");

$edit_service = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM services WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_service = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Services</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
/* ---- Global Page ---- */
body {
    background: #eef2f7;
    font-family: "Segoe UI", sans-serif;
    padding: 20px 0 50px 0;
}

/* ---- Navbar ---- */
.navbar {
    background: #1e293b !important;
    padding: 15px;
    border-radius: 0;
    margin-bottom: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,.15);
}

.navbar-brand {
    font-weight: 600;
}

/* ---- Card Styling ---- */
.card {
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 4px 15px rgba(0,0,0,.08);
    border: none;
}

.card:hover {
    transform: translateY(-2px);
    transition: 0.2s;
}

/* ---- Form Labels ---- */
.form-label {
    font-weight: 600;
    color: #334155;
}

/* ---- Table Styling ---- */
.table-container {
    background: white;
    border-radius: 14px;
    padding: 0;
    margin-top: 20px;
    box-shadow: 0 6px 18px rgba(0,0,0,.08);
    overflow: hidden;
}

.table thead {
    background: linear-gradient(135deg,#334155,#1e293b);
    color: white;
}

.table tbody tr:hover {
    background: #f1f5f9;
    transition: 0.2s;
}

/* ---- Service Image ---- */
.service-img {
    width: 60px;
    height: 60px;
    border-radius: 10px;
    object-fit: cover;
    border: 2px solid #cbd5e1;
}

/* ---- Badges ---- */
.category-badge {
    background: #6366f1;
    color: white;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
}

.price-badge {
    background: #10b981;
    color: white;
    padding: 5px 12px;
    border-radius: 8px;
    font-weight: bold;
}

/* ---- Buttons ---- */
.btn-primary {
    background: #2563eb;
    border: none;
}

.btn-warning {
    background: #f59e0b;
    border: none;
}

.btn-danger {
    background: #ef4444;
    border: none;
}
</style>
</head>

<body>

<!-- NAVIGATION -->
<nav class="navbar navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="admin_dashboard.php"><i class="bi bi-arrow-left"></i> Dashboard</a>
    <span class="navbar-text text-white fw-semibold"><i class="bi bi-tools"></i> Manage Services</span>
    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
  </div>
</nav>

<div class="container">

<?= $message ?>

<!-- ===========================
     ADD / EDIT SERVICE FORM
============================ -->
<div class="card p-4">

<h4 class="mb-3">
  <i class="bi bi-<?= $edit_service ? 'pencil-square' : 'plus-circle' ?>"></i>
  <?= $edit_service ? "Edit Service" : "Add Service" ?>
</h4>

<form method="post" enctype="multipart/form-data">

<?php if ($edit_service): ?>
    <input type="hidden" name="id" value="<?= $edit_service['id'] ?>">
    <input type="hidden" name="current_image" value="<?= htmlspecialchars($edit_service['profile_image']) ?>">
<?php endif; ?>

<!-- OWNER & NAME -->
<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label">Business Owner</label>
    <select name="owner_id" class="form-select" required>
      <?php $owners_result->data_seek(0); while ($o = $owners_result->fetch_assoc()): ?>
      <option value="<?= $o['id'] ?>" <?= ($edit_service && $edit_service['owner_id']==$o['id'])?'selected':'' ?>>
        <?= htmlspecialchars($o['name']) ?>
      </option>
      <?php endwhile; ?>
    </select>
  </div>

  <div class="col-md-6 mb-3">
    <label class="form-label">Service Name</label>
    <input type="text" name="name" class="form-control" 
        value="<?= $edit_service ? htmlspecialchars($edit_service['name']):'' ?>" required>
  </div>
</div>

<!-- DESCRIPTION -->
<div class="mb-3">
  <label class="form-label">Description</label>
  <textarea name="description" class="form-control" rows="3"><?= $edit_service?htmlspecialchars($edit_service['description']):'' ?></textarea>
</div>

<!-- EMAIL + PHONE -->
<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control" 
        value="<?= $edit_service?htmlspecialchars($edit_service['email']):'' ?>">
  </div>

  <div class="col-md-6 mb-3">
    <label class="form-label">Phone</label>
    <input type="text" name="phone" class="form-control" 
        value="<?= $edit_service?htmlspecialchars($edit_service['phone']):'' ?>">
  </div>
</div>

<!-- HOURS + CATEGORY -->
<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label">Working Hours</label>
    <input type="text" name="working_hours" class="form-control" 
        placeholder="9AM - 5PM"
        value="<?= $edit_service?htmlspecialchars($edit_service['working_hours']):'' ?>">
  </div>

  <div class="col-md-6 mb-3">
    <label class="form-label">Category</label>
    <input type="text" name="category" class="form-control" 
        value="<?= $edit_service?htmlspecialchars($edit_service['category']):'' ?>">
  </div>
</div>

<!-- ADDRESS + PRICE -->
<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label">Address</label>
    <input type="text" name="address" class="form-control" 
        value="<?= $edit_service?htmlspecialchars($edit_service['address']):'' ?>">
  </div>

  <div class="col-md-6 mb-3">
    <label class="form-label">Price</label>
    <input type="number" step="0.01" name="price" class="form-control" 
        value="<?= $edit_service?$edit_service['price']:'' ?>">
  </div>
</div>

<!-- MAP LINK -->
<div class="mb-3">
  <label class="form-label">Location Link</label>
  <input type="text" name="location_link" class="form-control"
      value="<?= $edit_service?htmlspecialchars($edit_service['location_link']):'' ?>">
</div>

<!-- IMAGE -->
<div class="mb-3">
  <label class="form-label">Service Image</label>

  <?php if ($edit_service && $edit_service['profile_image']): ?>
    <br>
    <img src="../uploads/services/<?= $edit_service['profile_image'] ?>" class="service-img mb-3">
  <?php endif; ?>

  <input type="file" name="profile_image" class="form-control">
</div>

<!-- SUBMIT BUTTON -->
<button type="submit" 
    name="<?= $edit_service ? 'update':'add' ?>" 
    class="btn btn-primary w-100">
  <?= $edit_service ? "Update Service":"Add Service" ?>
</button>

<?php if ($edit_service): ?>
<button class="btn btn-secondary w-100 mt-2" 
    onclick="window.location='manage_services.php'; return false;">
  Cancel
</button>
<?php endif; ?>

</form>
</div>

<!-- ===========================
     SERVICES TABLE
============================ -->
<div class="table-container mt-4">
<table class="table table-hover table-striped align-middle mb-0">
<thead>
<tr>
  <th>ID</th>
  <th>Image</th>
  <th>Owner</th>
  <th>Name</th>
  <th>Category</th>
  <th>Email</th>
  <th>Phone</th>
  <th>Hours</th>
  <th>Address</th>
  <th>Price</th>
  <th class="text-center">Actions</th>
</tr>
</thead>

<tbody>
<?php if ($services_result->num_rows>0): ?>
<?php while($s = $services_result->fetch_assoc()): ?>
<tr>
  <td class="fw-bold text-muted"><?= $s['id'] ?></td>
  
  <td>
    <img src="../uploads/services/<?= htmlspecialchars($s['profile_image']) ?>" 
         class="service-img">
  </td>

  <td><strong><?= htmlspecialchars($s['owner_name']) ?></strong></td>
  <td><?= htmlspecialchars($s['name']) ?></td>

  <td>
    <span class="category-badge">
      <?= htmlspecialchars($s['category']) ?>
    </span>
  </td>

  <td class="text-muted"><?= htmlspecialchars($s['email']) ?></td>
  <td class="text-muted"><?= htmlspecialchars($s['phone']) ?></td>
  <td class="text-muted"><?= htmlspecialchars($s['working_hours']) ?></td>
  <td class="text-muted"><?= htmlspecialchars($s['address']) ?></td>

  <td>
    <span class="price-badge">$<?= number_format($s['price'],2) ?></span>
  </td>

  <td class="text-center">
    <a href="?edit=<?= $s['id'] ?>" class="btn btn-warning btn-sm">
      <i class="bi bi-pencil"></i>
    </a>
    <a href="?delete=<?= $s['id'] ?>" onclick="return confirm('Delete this service?')" 
       class="btn btn-danger btn-sm">
      <i class="bi bi-trash"></i>
    </a>
  </td>
</tr>
<?php endwhile; ?>

<?php else: ?>
<tr>
  <td colspan="11" class="text-center py-4 text-muted">
    <i class="bi bi-inbox display-6 d-block mb-2"></i>
    No services found.
  </td>
</tr>
<?php endif; ?>
</tbody>

</table>
</div>
</div>

</body>
</html>
