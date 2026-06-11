<?php
session_start();
require_once 'db_connect.php';
require_once 'phpqrcode/qrlib.php';
require_once 'send_email.php'; // Email notification system

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$login_message = "";
$signup_message = "";
$admin_message = "";

/* ============================================================
   SECURITY: CSRF + RATE LIMITING FOR CONTACT FORM
============================================================ */
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['last_submit'])) {
    $_SESSION['last_submit'] = 0;
}

/* ============================================================
   CONTACT FORM HANDLING
============================================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['contact_submit'])) {

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Security verification failed.";
        header("Location: contactus.php");
        exit;
    }

    if (time() - $_SESSION['last_submit'] < 3) {
        $_SESSION['error'] = "Please wait a moment before sending another message.";
        header("Location: contactus.php");
        exit;
    }

    $_SESSION['last_submit'] = time();

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $subject = trim($_POST["subject"]);
    $message = trim($_POST["message"]);

    $errors = [];

    if (strlen($name) < 2) $errors[] = "Your name is too short.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email.";
    if (strlen($subject) < 3) $errors[] = "Subject is too short.";
    if (strlen($message) < 5) $errors[] = "Message is too short.";

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("INSERT INTO messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("ssss", $name, $email, $subject, $message);

            if ($stmt->execute()) {
                $_SESSION["success"] = "Your message has been sent successfully!";
            } else {
                $_SESSION["error"] = "Database error. Please try again.";
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("CONTACT FORM ERROR: " . $e->getMessage());
            $_SESSION["error"] = "Server error. Please try again later.";
        }
    } else {
        $_SESSION["error"] = implode("<br>", $errors);
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header("Location: contactus.php");
    exit;
}

// ==========================================
// BUSINESS OWNER LOGIN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $login_message = "Invalid email or password.";
    } else {
        try {
            $stmt = $conn->prepare("
                SELECT id, name, password, status, qr_code
                FROM business_owner
                WHERE email = ?
                LIMIT 1
            ");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            $login_message = "Invalid email or password.";

            if ($stmt->num_rows === 1) {
                $owner_id = 0;
                $business_name = '';
                $hashed_password = '';
                $status = '';
                $qr_code = '';

                $stmt->bind_result($owner_id, $business_name, $hashed_password, $status, $qr_code);
                $stmt->fetch();

                if ($status !== 'active') {
                    $login_message = "Your account is locked. Please contact support.";
                } elseif (password_verify($password, $hashed_password)) {
                    session_regenerate_id(true);

                    $_SESSION['provider_id'] = $owner_id;
                    $_SESSION['provider_name'] = $business_name;
                    $_SESSION['provider_email'] = $email;
                    $_SESSION['qr_code'] = $qr_code;

                    // Send login notification
                    sendLoginNotification($email, $business_name);

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $login_message = "Invalid email or password.";
                }
            }
            $stmt->close();

        } catch (Exception $e) {
            error_log("PROVIDER LOGIN ERROR: " . $e->getMessage());
            $login_message = "Server error. Please try again later.";
        }
    }

    // Redirect with error message
    header("Location: contactus.php?login_error=" . urlencode($login_message));
    exit;
}

// ==========================================
// BUSINESS OWNER SIGNUP
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {

    $business_name = trim($_POST['business_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($business_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $signup_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $signup_message = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $signup_message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $signup_message = "Password must be at least 8 characters.";
    } else {

        try {
            // Check if email exists
            $stmt = $conn->prepare("SELECT id FROM business_owner WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $signup_message = "Email is already registered.";
            } else {

                // Handle profile image upload
                $profile_image = null;

                if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
                    $file_name = basename($_FILES['profile_image']['name']);
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    if (!in_array($file_ext, $allowed_ext)) {
                        $signup_message = "Invalid image type. Allowed: JPG, JPEG, PNG, GIF.";
                    } else {
                        // MIME type validation
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime_type = finfo_file($finfo, $_FILES['profile_image']['tmp_name']);
                        finfo_close($finfo);

                        $allowed_mime = ['image/jpeg', 'image/png', 'image/gif'];

                        if (!in_array($mime_type, $allowed_mime)) {
                            $signup_message = "Invalid image format.";
                        } else {
                            $upload_dir = "uploads/owners/";
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0755, true);
                            }

                            $new_file = uniqid('profile_', true) . "." . $file_ext;
                            $target = $upload_dir . $new_file;

                            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
                                $profile_image = $new_file;
                            } else {
                                $signup_message = "Image upload failed.";
                            }
                        }
                    }
                }

                // Continue if no error
                if (empty($signup_message)) {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert business owner
                    $stmt2 = $conn->prepare("
                        INSERT INTO business_owner (name, email, password, profile_image, status)
                        VALUES (?, ?, ?, ?, 'active')
                    ");
                    $stmt2->bind_param("ssss", $business_name, $email, $hashed_password, $profile_image);

                    if ($stmt2->execute()) {
                        $owner_id = $stmt2->insert_id;

                        // Generate QR Code
                        $qr_dir = "uploads/qrcodes/";
                        if (!is_dir($qr_dir)) {
                            mkdir($qr_dir, 0755, true);
                        }

                        $qr_filename = "owner_" . $owner_id . "_" . uniqid() . ".png";
                        $qr_file_path = $qr_dir . $qr_filename;

                        $qr_content = "https://yourwebsite.com/profile.php?id=" . $owner_id;

                        QRcode::png($qr_content, $qr_file_path, QR_ECLEVEL_L, 5);

                        // Update QR code in database
                        $stmt3 = $conn->prepare("UPDATE business_owner SET qr_code = ? WHERE id = ?");
                        $stmt3->bind_param("si", $qr_file_path, $owner_id);
                        $stmt3->execute();

                        // Create session and redirect
                        session_regenerate_id(true);
                        $_SESSION['provider_id'] = $owner_id;
                        $_SESSION['provider_name'] = $business_name;
                        $_SESSION['provider_email'] = $email;
                        $_SESSION['qr_code'] = $qr_file_path;

                        // Send welcome email
                        sendWelcomeEmail($email, $business_name);

                        header("Location: dashboard.php");
                        exit;

                    } else {
                        $signup_message = "Registration error occurred.";
                    }
                }
            }
            $stmt->close();

        } catch (Exception $e) {
            error_log("SIGNUP ERROR: " . $e->getMessage());
            $signup_message = "Server error. Please try again later.";
        }
    }

    // Redirect with error message
    header("Location: contactus.php?signup_error=" . urlencode($signup_message));
    exit;
}

// ==========================================
// ADMIN LOGIN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $admin_message = "Please enter both email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $admin_message = "Please enter a valid email address.";
    } else {

        try {
            $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 1) {
                $id = 0;
                $name = "";
                $hashed_password = "";
                $role = "";

                $stmt->bind_result($id, $name, $hashed_password, $role);
                $stmt->fetch();

                if ($role !== 'admin') {
                    $admin_message = "Access denied. You are not an admin.";
                } elseif (password_verify($password, $hashed_password)) {
                    session_regenerate_id(true);

                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $id;
                    $_SESSION['admin_name'] = $name;

                    header("Location: admin/admin_dashboard.php");
                    exit;

                } else {
                    $admin_message = "Invalid email or password.";
                }

            } else {
                $admin_message = "Invalid email or password.";
            }

            $stmt->close();

        } catch (Exception $e) {
            error_log("ADMIN LOGIN ERROR: " . $e->getMessage());
            $admin_message = "Server error. Please try again later.";
        }
    }

    // Redirect with error message
    header("Location: contactus.php?admin_error=" . urlencode($admin_message));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Contact Us - Locanova</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />

<style>
/* -------------------------------------------------
   COLOR PALETTE
------------------------------------------------- */
:root {
  --black: #000;
  --black-soft: #111;
  --gray-dark: #1d1d1d;
  --gray-light: #e6e6e6;
  --white: #fff;
}

/* Global */
body {
  background: #f5f5f5;
  font-family: "Segoe UI", sans-serif;
}

/* Navbar */
.navbar {
  background: var(--black);
  box-shadow: 0 4px 10px rgba(0,0,0,.25);
  padding: 12px 0;
}

/* ================================
   HERO SECTION
================================ */
.hero {
  padding: 80px 20px;
  text-align: center;
  background: linear-gradient(to bottom right, var(--black), var(--gray-dark));
  color: var(--white);
  margin-bottom: 60px;
  border-bottom: 6px solid var(--black);
}

.hero h1 {
  font-size: 40px;
  font-weight: 800;
}

.hero p {
  opacity: 0.85;
}

/* ================================
   CONTACT FORM CARD
================================ */
.contact-card {
  background: var(--white);
  padding: 35px;
  border-radius: 16px;
  box-shadow: 0 6px 18px rgba(0,0,0,.15);
}

.contact-card h2 {
  text-align: center;
  margin-bottom: 25px;
  font-weight: 700;
}

.contact-card h2::after {
  content: "";
  width: 60px;
  height: 4px;
  background: var(--black);
  margin: 10px auto 0;
  display: block;
}

.form-control {
  border-radius: 10px;
  border: 2px solid #dcdcdc;
  padding: 14px;
}

.form-control:focus {
  border-color: var(--black);
  box-shadow: 0 0 0 4px rgba(0,0,0,.1);
}

/* Button */
.btn-primary {
  background: var(--black);
  border: none;
  padding: 14px;
  font-size: 18px;
  border-radius: 10px;
}

.btn-primary:hover {
  background: #333;
}

/* ================================
   INFO CARDS
================================ */
.info-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 25px;
  margin-top: 40px;
}

.info-card {
  background: var(--white);
  padding: 25px;
  border-radius: 14px;
  text-align: center;
  box-shadow: 0 6px 15px rgba(0,0,0,.1);
  transition: 0.3s;
}

.info-card:hover {
  transform: translateY(-5px);
}

.info-card-icon {
  font-size: 40px;
  margin-bottom: 10px;
  color: var(--black);
}

/* Footer */
footer {
  background: var(--black);
  color: var(--white);
  padding: 22px;
  margin-top: 70px;
  text-align: center;
}

/* ================================
   MODAL STYLES
================================ */
/* Blur Effect for Background */
body.modal-open .hero,
body.modal-open .container,
body.modal-open .navbar,
body.modal-open footer {
  filter: blur(10px);
  transition: filter 0.3s ease;
}

.blur-background .hero,
.blur-background .container,
.blur-background .navbar,
.blur-background footer {
  filter: blur(10px);
  transition: filter 0.3s ease;
}

/* Modal Backdrop with Blur */
.modal-backdrop {
  backdrop-filter: blur(8px);
  background-color: rgba(0, 0, 0, 0.6);
}

/* Modal Styling */
.modal-content {
  border: none;
  border-radius: 10px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.3);
}

.modal-header {
  background-color: #54547A;
  border-bottom: none;
  padding: 30px;
  text-align: center;
  border-radius: 10px 10px 0 0;
  color: white;
}

.modal-header.admin-header {
   background-color: #54547A;
  color: white;
}

.modal-header.admin-header p {
  opacity: 0.8;
}

.modal-header h3 {
  margin: 0;
  font-weight: 600;
  color: white;
  width: 100%;
}

.modal-header.admin-header h3 {
  color: white;
}

.modal-header p {
  margin: 10px 0 0 0;
  color: rgba(255, 255, 255, 0.9);
  font-size: 0.95rem;
}

.modal-header .btn-close {
  position: absolute;
  right: 20px;
  top: 20px;
  filter: invert(1);
}

.modal-header.admin-header .btn-close {
  filter: invert(1);
}

.modal-body {
  padding: 40px;
  background-color: #fff;
  max-height: 70vh;
  overflow-y: auto;
}

.modal-body .form-label {
  font-weight: 500;
  color: #333;
  margin-bottom: 8px;
}

.modal-body .form-control {
  border-radius: 5px;
  padding: 12px 15px;
  border: 1px solid #ddd;
  transition: all 0.3s ease;
}

.modal-body .form-control:focus {
  border-color: #0d6efd;
  box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
}

.btn-login, .btn-signup {
  background-color: #54547A;
  border: none;
  padding: 12px;
  font-weight: 600;
  border-radius: 5px;
  transition: all 0.2s ease;
  color: white;
}

.btn-login:hover, .btn-signup:hover {
  background-color: #43435f;
}

.btn-admin-login {
  background-color: #54547A;
  border: none;
  padding: 12px;
  font-weight: 600;
  border-radius: 5px;
  color: #fff !important;
  transition: all 0.2s ease;
}

.btn-admin-login:hover {
  background-color: #43435f;
}

.divider {
  text-align: center;
  margin: 25px 0;
  position: relative;
}

.divider::before {
  content: "";
  position: absolute;
  left: 0;
  top: 50%;
  width: 100%;
  height: 1px;
  background: #ddd;
}

.divider span {
  background: white;
  padding: 0 15px;
  position: relative;
  color: #666;
  font-size: 0.9rem;
}

.signup-link, .login-link {
  text-align: center;
  margin-top: 20px;
}

.signup-link a, .login-link a {
  color: #0d6efd;
  font-weight: 600;
  text-decoration: none;
}

.signup-link a:hover, .login-link a:hover {
  text-decoration: underline;
}

.password-toggle {
  position: absolute;
  right: 15px;
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
  color: #666;
}

.input-group-custom {
  position: relative;
}

.alert {
  border-radius: 5px;
}

.password-strength {
  height: 5px;
  border-radius: 3px;
  margin-top: 5px;
  transition: all 0.3s ease;
}

.file-upload-wrapper {
  position: relative;
  overflow: hidden;
  display: inline-block;
  width: 100%;
}

.file-upload-wrapper input[type=file] {
  position: absolute;
  left: -9999px;
}

.file-upload-label {
  display: block;
  padding: 12px 15px;
  border: 2px dashed #ddd;
  border-radius: 5px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
}

.file-upload-label:hover {
  border-color: #0d6efd;
  background-color: #f8f9fa;
}

.file-upload-label i {
  font-size: 2rem;
  color: #0d6efd;
  display: block;
  margin-bottom: 10px;
}

.file-name {
  margin-top: 10px;
  font-size: 0.9rem;
  color: #666;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">Locanova</a>

    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="aboutus.php">About Us</a></li>
        <li class="nav-item"><a class="nav-link active" href="contactus.php">Contact Us</a></li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="loginDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">My Account</a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="loginDropdown">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">Login</a></li>
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#signupModal">Sign Up</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#adminModal">Admin</a></li>
          </ul>
        </li>
      </ul>
    </div>

  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <h1>Contact Us</h1>
  <p>We're always ready to assist you.</p>
</section>

<!-- PAGE CONTENT -->
<div class="container" style="max-width:850px;">

  <!-- Alerts -->
  <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
  <?php endif; ?>

  <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
  <?php endif; ?>

  <!-- CONTACT FORM -->
  <div class="contact-card">
    <h2>Send Us a Message</h2>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">

      <div class="mb-3">
        <label class="form-label">Your Name *</label>
        <input type="text" name="name" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Subject *</label>
        <input type="text" name="subject" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Message *</label>
        <textarea name="message" rows="6" class="form-control" required></textarea>
      </div>

      <button type="submit" name="contact_submit" class="btn btn-primary w-100">Send Message</button>
    </form>
  </div>

  <!-- INFO BOXES -->
  <div class="info-cards">

    <div class="info-card">
      <div class="info-card-icon">📧</div>
      <h4>Email Us</h4>
      <p>support@locanova.com</p>
    </div>

    <div class="info-card">
      <div class="info-card-icon">📞</div>
      <h4>Call Us</h4>
      <p>+961 81 786 854</p>
    </div>

    <div class="info-card">
      <div class="info-card-icon">⏰</div>
      <h4>Business Hours</h4>
      <p>Mon - Fri: 9AM - 6PM</p>
    </div>

  </div>
</div>

<!-- Login Modal -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h3 id="loginModalLabel"><i class="fas fa-briefcase"></i> Business Owner Login</h3>
          <p>Access your service provider dashboard</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="loginAlert" class="alert alert-warning alert-dismissible fade show d-none" role="alert">
          <i class="fas fa-exclamation-circle"></i> <span id="loginAlertMessage"></span>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

        <form id="loginForm" method="POST" action="contactus.php" novalidate autocomplete="off">
          <div class="mb-3">
            <label for="login_email" class="form-label">
              <i class="fas fa-envelope"></i> Email Address
            </label>
            <input 
              type="email" 
              name="email" 
              class="form-control" 
              id="login_email" 
              placeholder="Enter your email"
              required 
            >
          </div>

          <div class="mb-3">
            <label for="login_password" class="form-label">
              <i class="fas fa-lock"></i> Password
            </label>
            <div class="input-group-custom">
              <input 
                type="password" 
                name="password" 
                class="form-control" 
                id="login_password" 
                placeholder="Enter your password" 
                required 
              >
              <i class="fas fa-eye password-toggle" id="toggleLoginPassword"></i>
            </div>
          </div>

          <button type="submit" name="login" class="btn btn-primary btn-login w-100">
            <i class="fas fa-sign-in-alt"></i> Login
          </button>
        </form>

        <div class="divider">
          <span>OR</span>
        </div>

        <div class="signup-link">
          <p class="mb-0">Don't have an account? <a href="#" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#signupModal">Create Account</a></p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Signup Modal -->
<div class="modal fade" id="signupModal" tabindex="-1" aria-labelledby="signupModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h3 id="signupModalLabel"><i class="fas fa-user-plus"></i> Create Your Account</h3>
          <p>Join Locanova as a business owner</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="signupAlert" class="alert alert-warning alert-dismissible fade show d-none" role="alert">
          <i class="fas fa-exclamation-circle"></i> <span id="signupAlertMessage"></span>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

        <form id="signupForm" method="POST" action="contactus.php" enctype="multipart/form-data" autocomplete="off">
          <div class="mb-3">
            <label class="form-label">
              <i class="fas fa-building"></i> Business Name
            </label>
            <input type="text" 
                   name="business_name" 
                   class="form-control" 
                   placeholder="Enter your business name"
                   required>
          </div>

          <div class="mb-3">
            <label class="form-label">
              <i class="fas fa-envelope"></i> Email Address
            </label>
            <input type="email" 
                   name="email" 
                   class="form-control" 
                   placeholder="Enter your email"
                   required>
          </div>

          <div class="mb-3">
            <label class="form-label">
              <i class="fas fa-lock"></i> Password
            </label>
            <div class="input-group-custom">
              <input type="password" 
                     name="password" 
                     class="form-control" 
                     id="signup_password"
                     placeholder="Create a strong password (min 8 characters)"
                     minlength="8" 
                     required>
              <i class="fas fa-eye password-toggle" id="toggleSignupPassword"></i>
            </div>
            <div class="password-strength" id="passwordStrength"></div>
            <small class="text-muted">Must be at least 8 characters long</small>
          </div>

          <div class="mb-3">
            <label class="form-label">
              <i class="fas fa-lock"></i> Confirm Password
            </label>
            <div class="input-group-custom">
              <input type="password" 
                     name="confirm_password" 
                     class="form-control" 
                     id="confirm_password"
                     placeholder="Re-enter your password"
                     required>
              <i class="fas fa-eye password-toggle" id="toggleConfirmPassword"></i>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">
              <i class="fas fa-image"></i> Profile Image (Optional)
            </label>
            <div class="file-upload-wrapper">
              <input type="file" 
                     name="profile_image" 
                     id="profile_image" 
                     accept="image/*">
              <label for="profile_image" class="file-upload-label">
                <i class="fas fa-cloud-upload-alt"></i>
                <div>Click to upload image</div>
                <small class="text-muted">JPG, PNG, GIF</small>
              </label>
              <div class="file-name" id="fileName"></div>
            </div>
          </div>

          <button type="submit" name="signup" class="btn btn-primary btn-signup w-100">
            <i class="fas fa-user-plus"></i> Create Account
          </button>
        </form>

        <div class="divider">
          <span>OR</span>
        </div>

        <div class="login-link">
          <p class="mb-0">Already have an account? <a href="#" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#loginModal">Login Here</a></p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Admin Login Modal -->
<div class="modal fade" id="adminModal" tabindex="-1" aria-labelledby="adminModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header admin-header">
        <div>
          <h3 id="adminModalLabel"><i class="fas fa-user-shield"></i> Admin Login</h3>
          <p>Access the administrative dashboard</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="adminAlert" class="alert alert-danger alert-dismissible fade show d-none" role="alert">
          <i class="fas fa-exclamation-triangle"></i> <span id="adminAlertMessage"></span>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

        <form id="adminForm" method="POST" action="contactus.php" autocomplete="off">
          <div class="mb-3">
            <label for="admin_email" class="form-label">
              <i class="fas fa-envelope"></i> Email Address
            </label>
            <input 
              type="email" 
              name="email" 
              class="form-control" 
              id="admin_email" 
              placeholder="Enter your email"
              required 
            >
          </div>

          <div class="mb-3">
            <label for="admin_password" class="form-label">
              <i class="fas fa-lock"></i> Password
            </label>
            <div class="input-group-custom">
              <input 
                type="password" 
                name="password" 
                class="form-control" 
                id="admin_password" 
                placeholder="Enter your password" 
                required 
              >
              <i class="fas fa-eye password-toggle" id="toggleAdminPassword"></i>
            </div>
          </div>

          <button type="submit" name="admin_login" class="btn btn-admin-login w-100">
            <i class="fas fa-sign-in-alt"></i> Login
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<footer>
  <p>&copy; 2025 Locanova. All rights reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Add blur effect when modals open
  const modals = document.querySelectorAll('.modal');
  modals.forEach(modal => {
    modal.addEventListener('show.bs.modal', function () {
      document.body.classList.add('blur-background');
    });
    modal.addEventListener('hidden.bs.modal', function () {
      document.body.classList.remove('blur-background');
    });
  });

  // Add blur effect when clicking dropdown items
  const dropdownItems = document.querySelectorAll('[data-bs-toggle="modal"]');
  dropdownItems.forEach(item => {
    item.addEventListener('click', function () {
      document.body.classList.add('blur-background');
    });
  });

  // Login Password toggle
  const toggleLoginPassword = document.getElementById('toggleLoginPassword');
  const loginPassword = document.getElementById('login_password');

  if (toggleLoginPassword && loginPassword) {
    toggleLoginPassword.addEventListener('click', function () {
      const type = loginPassword.getAttribute('type') === 'password' ? 'text' : 'password';
      loginPassword.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });
  }

  // Signup Password toggles
  const toggleSignupPassword = document.getElementById('toggleSignupPassword');
  const signupPassword = document.getElementById('signup_password');
  const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
  const confirmPassword = document.getElementById('confirm_password');

  if (toggleSignupPassword && signupPassword) {
    toggleSignupPassword.addEventListener('click', function () {
      const type = signupPassword.getAttribute('type') === 'password' ? 'text' : 'password';
      signupPassword.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });
  }

  if (toggleConfirmPassword && confirmPassword) {
    toggleConfirmPassword.addEventListener('click', function () {
      const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
      confirmPassword.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });
  }

  // Admin Password toggle
  const toggleAdminPassword = document.getElementById('toggleAdminPassword');
  const adminPassword = document.getElementById('admin_password');

  if (toggleAdminPassword && adminPassword) {
    toggleAdminPassword.addEventListener('click', function () {
      const type = adminPassword.getAttribute('type') === 'password' ? 'text' : 'password';
      adminPassword.setAttribute('type', type);
      this.classList.toggle('fa-eye');
      this.classList.toggle('fa-eye-slash');
    });
  }

  // Password strength indicator
  if (signupPassword) {
    signupPassword.addEventListener('input', function() {
      const val = this.value;
      const strengthBar = document.getElementById('passwordStrength');
      let strength = 0;

      if (val.length >= 8) strength++;
      if (/[a-z]/.test(val)) strength++;
      if (/[A-Z]/.test(val)) strength++;
      if (/[0-9]/.test(val)) strength++;
      if (/[^a-zA-Z0-9]/.test(val)) strength++;

      strengthBar.style.width = (strength * 20) + '%';
      
      if (strength <= 2) {
        strengthBar.style.backgroundColor = '#dc3545';
      } else if (strength <= 3) {
        strengthBar.style.backgroundColor = '#ffc107';
      } else {
        strengthBar.style.backgroundColor = '#28a745';
      }
    });
  }

  // File upload display
  const profileImageInput = document.getElementById('profile_image');
  if (profileImageInput) {
    profileImageInput.addEventListener('change', function() {
      const fileName = this.files[0] ? this.files[0].name : '';
      document.getElementById('fileName').textContent = fileName ? 'Selected: ' + fileName : '';
    });
  }

  // Check for error/success messages in URL
  const urlParams = new URLSearchParams(window.location.search);
  const loginError = urlParams.get('login_error');
  const signupError = urlParams.get('signup_error');
  const adminError = urlParams.get('admin_error');

  if (loginError) {
    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
    loginModal.show();
    
    const alertDiv = document.getElementById('loginAlert');
    const alertMessage = document.getElementById('loginAlertMessage');
    alertMessage.textContent = decodeURIComponent(loginError);
    alertDiv.classList.remove('d-none');
    
    setTimeout(() => {
      const bsAlert = new bootstrap.Alert(alertDiv);
      bsAlert.close();
    }, 5000);
  }

  if (signupError) {
    const signupModal = new bootstrap.Modal(document.getElementById('signupModal'));
    signupModal.show();
    
    const alertDiv = document.getElementById('signupAlert');
    const alertMessage = document.getElementById('signupAlertMessage');
    alertMessage.textContent = decodeURIComponent(signupError);
    alertDiv.classList.remove('d-none');
    
    setTimeout(() => {
      const bsAlert = new bootstrap.Alert(alertDiv);
      bsAlert.close();
    }, 5000);
  }

  if (adminError) {
    const adminModal = new bootstrap.Modal(document.getElementById('adminModal'));
    adminModal.show();
    
    const alertDiv = document.getElementById('adminAlert');
    const alertMessage = document.getElementById('adminAlertMessage');
    alertMessage.textContent = decodeURIComponent(adminError);
    alertDiv.classList.remove('d-none');
    
    setTimeout(() => {
      const bsAlert = new bootstrap.Alert(alertDiv);
      bsAlert.close();
    }, 5000);
  }
</script>
</body>
</html>