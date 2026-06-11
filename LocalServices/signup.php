<?php
session_start();
include 'db_connect.php';
require 'phpqrcode/qrlib.php';

// OPTIONAL FOR EXTRA SECURITY IN PRODUCTION (requires HTTPS)
// ini_set('session.cookie_httponly', 1);
// ini_set('session.cookie_secure', 1);
// ini_set('session.cookie_samesite', 'Strict');

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {

    // Clean input
    $business_name = trim($_POST['business_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // --------------------- VALIDATION ---------------------
    if (empty($business_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {

        // --------------------- CHECK EMAIL ---------------------
        $stmt = $conn->prepare("SELECT id FROM business_owner WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Email is already registered.";
        } else {

            // --------------------- PROFILE IMAGE UPLOAD ---------------------
            $profile_image = null;

            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {

                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
                $file_name = basename($_FILES['profile_image']['name']);
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if (!in_array($file_ext, $allowed_ext)) {
                    $message = "Invalid image type. Allowed: JPG, JPEG, PNG, GIF.";
                } else {
                    // MIME type validation
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $_FILES['profile_image']['tmp_name']);
                    finfo_close($finfo);

                    $allowed_mime = ['image/jpeg', 'image/png', 'image/gif'];

                    if (!in_array($mime_type, $allowed_mime)) {
                        $message = "Invalid image format.";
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
                            $message = "Image upload failed.";
                        }
                    }
                }
            }

            // Continue if no error
            if (empty($message)) {

                // --------------------- INSERT INTO DB ---------------------
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt2 = $conn->prepare("
                    INSERT INTO business_owner (name, email, password, profile_image)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt2->bind_param("ssss", $business_name, $email, $hashed_password, $profile_image);

                if ($stmt2->execute()) {

                    $owner_id = $stmt2->insert_id;

                    // --------------------- QR CODE ---------------------
                    $qr_dir = "uploads/qrcodes/";
                    if (!is_dir($qr_dir)) {
                        mkdir($qr_dir, 0755, true);
                    }

                    $qr_filename = "owner_" . $owner_id . "_" . uniqid() . ".png";
                    $qr_file_path = $qr_dir . $qr_filename;

                    $qr_content = "https://yourwebsite.com/profile.php?id=" . $owner_id;

                    QRcode::png($qr_content, $qr_file_path, QR_ECLEVEL_L, 5);

                    // Save QR code to DB
                    $stmt3 = $conn->prepare("UPDATE business_owner SET qr_code = ? WHERE id = ?");
                    $stmt3->bind_param("si", $qr_file_path, $owner_id);
                    $stmt3->execute();

                    // --------------------- SESSION ---------------------
                    session_regenerate_id(true);
                    $_SESSION['provider_id'] = $owner_id;
                    $_SESSION['provider_name'] = $business_name;
                    $_SESSION['qr_code'] = $qr_file_path;

                    header("Location: dashboard.php");
                    exit;

                } else {
                    $message = "Registration error occurred.";
                }
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title>Business Owner Signup - Local Services Lebanon</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
    body {
        background-color: #f8f9fa;
        min-height: 100vh;
        display: flex;
        align-items: center;
        font-family: 'Segoe UI', sans-serif;
        padding: 20px 0;
    }
    .signup-container {
        max-width: 550px;
        margin: 0 auto;
        padding: 20px;
    }
    .card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .card-header {
        background-color: #fff;
        border-bottom: 2px solid #f0f0f0;
        padding: 30px;
        text-align: center;
        border-radius: 10px 10px 0 0 !important;
    }
    .card-header h3 {
        margin: 0;
        font-weight: 600;
        color: #333;
    }
    .card-header p {
        margin: 10px 0 0 0;
        color: #666;
        font-size: 0.95rem;
    }
    .card-body {
        padding: 40px;
        background-color: #fff;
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
    .btn-signup {
        background-color: #0d6efd;
        border: none;
        padding: 12px;
        font-weight: 600;
        border-radius: 5px;
        transition: all 0.2s ease;
    }
    .btn-signup:hover {
        background-color: #0b5ed7;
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
    .login-link {
        text-align: center;
        margin-top: 20px;
    }
    .login-link a {
        color: #0d6efd;
        font-weight: 600;
        text-decoration: none;
    }
    .login-link a:hover {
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
    .back-home {
        text-align: center;
        margin-top: 20px;
    }
    .back-home a {
        color: #333;
        text-decoration: none;
        font-weight: 500;
    }
    .back-home a:hover {
        text-decoration: underline;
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

<div class="container">
    <div class="signup-container">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user-plus"></i> Create Your Account</h3>
                <p>Join Local Services Lebanon as a business owner</p>
            </div>
            <div class="card-body">
                <?php if (!empty($message)) { ?>
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php } ?>

                <form method="POST" enctype="multipart/form-data" autocomplete="off">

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
                                   id="password"
                                   placeholder="Create a strong password (min 8 characters)"
                                   minlength="8" 
                                   required>
                            <i class="fas fa-eye password-toggle" id="togglePassword"></i>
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
                    <p class="mb-0">Already have an account? <a href="login.php">Login Here</a></p>
                </div>
            </div>
        </div>
        
        <div class="back-home">
            <a href="index.php"><i class="fas fa-home"></i> Back to Home</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Password toggle visibility
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const confirmPassword = document.getElementById('confirm_password');

    togglePassword.addEventListener('click', function () {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });

    toggleConfirmPassword.addEventListener('click', function () {
        const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
        confirmPassword.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });

    // Password strength indicator
    password.addEventListener('input', function() {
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

    // File upload display
    document.getElementById('profile_image').addEventListener('change', function() {
        const fileName = this.files[0] ? this.files[0].name : '';
        document.getElementById('fileName').textContent = fileName ? 'Selected: ' + fileName : '';
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alert = document.querySelector('.alert');
        if (alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }
    }, 5000);
</script>

</body>
</html>