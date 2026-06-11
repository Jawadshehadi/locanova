<?php
require_once __DIR__ . '/../auth_provider.php';
require_once __DIR__ . '/../db_connect.php';
verify_csrf();

$pid = (int)$_SESSION['provider_id'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (!$name || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid name or email.');
        }

        // Get current image
        $q = $conn->prepare("SELECT profile_image FROM business_owner WHERE id=?");
        $q->bind_param('i', $pid);
        $q->execute();
        $old = $q->get_result()->fetch_assoc()['profile_image'] ?? null;
        $q->close();

        $img = $old;
        if (!empty($_FILES['profile_image']['name'])) {
            $new = safe_image_upload('profile_image', __DIR__.'/../uploads/owners');
            if ($new) {
                if ($old && file_exists(__DIR__.'/../uploads/owners/'.$old)) {
                    @unlink(__DIR__.'/../uploads/owners/'.$old);
                }
                $img = $new;
            }
        }

        $stmt = $conn->prepare("UPDATE business_owner SET name=?, email=?, profile_image=? WHERE id=?");
        $stmt->bind_param('sssi', $name, $email, $img, $pid);
        $stmt->execute();

        $_SESSION['provider_name'] = $name;
        $_SESSION['success_message'] = 'Business information updated successfully!';
        header('Location: ../dashboard.php?section=manage');
        exit;

    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!$current || !$new || !$confirm) {
            throw new RuntimeException('Please fill in all password fields.');
        }

        if ($new !== $confirm) {
            throw new RuntimeException('New passwords do not match.');
        }

        if (strlen($new) < 6) {
            throw new RuntimeException('Password must be at least 6 characters.');
        }

        // Fetch current hashed password
        $stmt = $conn->prepare("SELECT password FROM business_owner WHERE id=?");
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $hashed = $stmt->get_result()->fetch_assoc()['password'] ?? '';
        $stmt->close();

        if (!$hashed || !password_verify($current, $hashed)) {
            throw new RuntimeException('Current password is incorrect.');
        }

        $new_hashed = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE business_owner SET password=? WHERE id=?");
        $stmt->bind_param('si', $new_hashed, $pid);
        $stmt->execute();

        $_SESSION['success_message'] = 'Password changed successfully!';
        header('Location: ../dashboard.php?section=manage');
        exit;

    } else {
        throw new RuntimeException('Invalid action.');
    }

} catch (Throwable $e) {
    $_SESSION['error_message'] = 'Error: '.$e->getMessage();
    header('Location: ../dashboard.php?section=manage');
    exit;
}
