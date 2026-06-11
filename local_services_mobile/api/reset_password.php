<?php
error_reporting(E_ERROR | E_PARSE);          // avoid notices breaking layout
require "../db_connect.php";

$token = trim($_GET["token"] ?? "");
$error = "";

// If token is missing or too short → invalid
if ($token === "" || strlen($token) < 10) {
    die("<h2 style='color:red;text-align:center;font-family:sans-serif;'>Invalid reset link</h2>");
}

// Get email + expiry for this token
$stmt = $conn->prepare("
    SELECT email, expires_at 
    FROM password_resets 
    WHERE token = ? 
    LIMIT 1
");
$stmt->bind_param("s", $token);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    die("<h2 style='color:red;text-align:center;font-family:sans-serif;'>Invalid reset link</h2>");
}

$stmt->bind_result($email, $expires_at);
$stmt->fetch();

// SAFETY: handle null / invalid expires_at
$expires_ts = $expires_at ? strtotime($expires_at) : false;
if ($expires_ts === false || $expires_ts < time()) {
    die("<h2 style='color:red;text-align:center;font-family:sans-serif;'>Reset link expired</h2>");
}

// ---- PASSWORD UPDATE ----
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $newPassword      = trim($_POST["password"] ?? "");
    $confirmPassword  = trim($_POST["confirm"] ?? "");

    if ($newPassword === "" || $confirmPassword === "") {
        $error = "Please fill all fields.";
    } elseif (strlen($newPassword) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password in users table
        $update = $conn->prepare("UPDATE users SET password=? WHERE email=?");
        $update->bind_param("ss", $hashed, $email);
        $update->execute();

        // Delete token so it cannot be reused
        $delete = $conn->prepare("DELETE FROM password_resets WHERE token=?");
        $delete->bind_param("s", $token);
        $delete->execute();

        echo "
            <div style='
                font-family:sans-serif;
                max-width:400px;
                margin:100px auto;
                padding:30px;
                text-align:center;
                border-radius:15px;
                background:#e7f5ff;
                color:#1e40af;
                border:2px solid #3b82f6;
            '>
                <h2>Password Reset Successful 🎉</h2>
                <p>Your password has been updated.</p>
                <a href='../login.php' 
                   style='display:inline-block;
                          padding:12px 20px;
                          background:#3b82f6;
                          color:white;
                          text-decoration:none;
                          border-radius:10px;
                          font-weight:bold;
                          margin-top:10px;'>
                    Go to Login
                </a>
            </div>
        ";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password</title>
<style>
    body {
        background: #f5f7fa;
        font-family: "Segoe UI", sans-serif;
    }
    .container {
        max-width: 420px;
        margin: 90px auto;
        background: #fff;
        padding: 30px;
        border-radius: 16px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        border-top: 5px solid #3b82f6;
    }
    h2 {
        text-align: center;
        color: #1e3a8a;
        margin-bottom: 20px;
    }
    input {
        width: 100%;
        padding: 14px;
        margin-top: 10px;
        margin-bottom: 20px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        font-size: 16px;
    }
    button {
        width: 100%;
        padding: 14px;
        background: #3b82f6;
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 17px;
        font-weight: bold;
        cursor: pointer;
        transition: 0.2s;
    }
    button:hover { background: #1e40af; }
    .error {
        color: red;
        font-size: 14px;
        text-align:center;
        margin-bottom: 10px;
    }
</style>
</head>
<body>

<div class="container">
    <h2>Reset Your Password</h2>

    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
        <input type="password" name="password" placeholder="New Password" required>
        <input type="password" name="confirm" placeholder="Confirm Password" required>
        <button type="submit">Update Password</button>
    </form>
</div>

</body>
</html>
