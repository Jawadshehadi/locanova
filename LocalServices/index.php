<?php
session_start();
require_once 'db_connect.php';
require_once 'phpqrcode/qrlib.php';
require_once 'send_email.php'; // Email notification system

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$login_message = "";
$signup_message = "";
$admin_message = "";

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
    header("Location: index.php?login_error=" . urlencode($login_message));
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
    header("Location: index.php?signup_error=" . urlencode($signup_message));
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
    header("Location: index.php?admin_error=" . urlencode($admin_message));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Locanova for Business Owners</title>
  <!-- Bootstrap CSS -->
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
    rel="stylesheet"
  />
  <!-- FontAwesome for icons -->
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
  />
  <style>
    body {
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f8f9fa;
      margin: 0;
      padding: 0;
    }
    /* Navbar styling */
    .navbar {
      background: rgba(0, 0, 0, 0.85);
      backdrop-filter: blur(50px);
    }
    /* Hero section */
    .hero {
      height: 100vh;
      background: 
        linear-gradient(135deg, rgba(102, 126, 234, 0.8), rgba(118, 75, 162, 0.8)),
        url('image1.png') center center / cover no-repeat;
      background-blend-mode: overlay;
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      position: relative;
      overflow: hidden;
    }
    .hero::before {
      content: "";
      position: absolute;
      inset: 0;
      background: rgba(0, 0, 0, 0.45);
      z-index: 1;
    }
    .hero .container {
      position: relative;
      z-index: 2;
      max-width: 700px;
      animation: fadeInUp 1.5s ease forwards;
    }
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    .hero h1 {
      font-size: 3.5rem;
      font-weight: 700;
      margin-bottom: 1rem;
      text-shadow: 2px 2px 10px rgba(0, 0, 0, 0.7);
    }
    .hero p {
      font-size: 1.4rem;
      margin-bottom: 2rem;
      text-shadow: 1px 1px 6px rgba(0, 0, 0, 0.6);
    }
    .hero .btn-primary {
      padding: 12px 36px;
      font-size: 1.25rem;
      border-radius: 30px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
      transition: all 0.3s ease-in-out;
    }
    .hero .btn-primary:hover {
      background-color: #4c5cd0;
      box-shadow: 0 8px 25px rgba(0,0,0,0.5);
      transform: translateY(-3px);
    }
    /* Why Join Us section */
    .section-padding {
      padding: 80px 15px;
    }
    .icon {
      font-size: 3.5rem;
      color: #667eea;
      margin-bottom: 20px;
    }
    .card {
      border: none;
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      padding: 30px 25px;
      background: white;
      border-radius: 12px;
      height: 100%;
    }
    .card:hover {
      box-shadow: 0 12px 25px rgba(102, 126, 234, 0.4);
      transform: translateY(-10px);
    }
    footer {
      background: #212529;
      color: white;
      padding: 20px 0;
      text-align: center;
      font-size: 0.9rem;
      user-select: none;
    }
    
    /* Blur Effect for Background */
    body.modal-open .hero,
    body.modal-open .section-padding,
    body.modal-open .navbar,
    body.modal-open footer {
      filter: blur(7px);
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
    .form-label {
      font-weight: 500;
      color: #333;
      margin-bottom: 8px;
    }
    .form-control {
      border-radius: 5px;
      padding: 12px 15px;
      border: 1px solid #ddd;
      transition: all 0.3s ease;
    }
    .form-control:focus {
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
    
    /* Responsive adjustments */
    @media (max-width: 576px) {
      .hero h1 {
        font-size: 2.4rem;
      }
      .hero p {
        font-size: 1.1rem;
      }
      .hero .btn-primary {
        font-size: 1rem;
        padding: 10px 28px;
      }
      .modal-body {
        padding: 25px;
      }
      .modal-header {
        padding: 20px;
      }
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php">Locanova</a>
      <button
        class="navbar-toggler"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#navbarNav"
        aria-controls="navbarNav"
        aria-expanded="false"
        aria-label="Toggle navigation"
      >
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-center">
          <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="aboutus.php">About Us</a></li>
          <li class="nav-item"><a class="nav-link" href="contactus.php">Contact Us</a></li>
          <li class="nav-item dropdown">
            <a
              class="nav-link dropdown-toggle"
              href="#"
              id="loginDropdown"
              role="button"
              data-bs-toggle="dropdown"
              aria-expanded="false"
              >My Account</a
            >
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

  <!-- Hero Section -->
  <section class="hero">
    <div class="container">
      <h1>Grow Your Local Service Business with Locanova</h1>
      <p>
        Connect with customers, manage bookings, and boost your visibility —
        all in one place.
      </p>
      <a href="#" class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#signupModal">Join as a Business</a>
    </div>
  </section>

  <!-- Why Join Us Section -->
  <section class="section-padding bg-light">
    <div class="container text-center">
      <h2>Why Partner with Us?</h2>
      <div class="row mt-5 gy-4">
        <div class="col-md-4">
          <div class="card h-100">
            <i class="fas fa-bullseye icon"></i>
            <h5>Get More Clients</h5>
            <p>Connect easily with local customers who need your services.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card h-100">
            <i class="fas fa-calendar-check icon"></i>
            <h5>Manage Bookings</h5>
            <p>Schedule and track your appointments efficiently through our platform.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card h-100">
            <i class="fas fa-chart-line icon"></i>
            <h5>Grow Your Revenue</h5>
            <p>Promote your business and increase your income steadily.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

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

          <form id="loginForm" method="POST" action="index.php" novalidate autocomplete="off">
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
            <p>Join Local Services Lebanon as a business owner</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="signupAlert" class="alert alert-warning alert-dismissible fade show d-none" role="alert">
            <i class="fas fa-exclamation-circle"></i> <span id="signupAlertMessage"></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>

          <form id="signupForm" method="POST" action="index.php" enctype="multipart/form-data" autocomplete="off">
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

          <form id="adminForm" method="POST" action="index.php" autocomplete="off">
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

  <!-- Footer -->
  <footer>
    <div class="container">
      <p class="mb-0">&copy; 2025 LocalServices. All rights reserved.</p>
    </div>
  </footer>

  <!-- Bootstrap JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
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