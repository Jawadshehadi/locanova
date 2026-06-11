<?php
// init.php
declare(strict_types=1);

// Security headers (adjust as needed)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-XSS-Protection: 0');
header("Content-Security-Policy: default-src 'self' https: data: blob: 'unsafe-inline' 'unsafe-eval'");

// Strong session settings
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
// Set cookie_secure if using HTTPS
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// App constants
define('SECURE_DASHBOARD', true);
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5MB default
define('SESSION_IDLE_LIMIT', 30 * 60);       // 30 minutes

// Session idle timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_IDLE_LIMIT)) {
    session_unset();
    session_destroy();
    header('Location: login.php?expired=1');
    exit;
}
$_SESSION['last_activity'] = time();

// CSRF token helpers
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_input(): string {
    return '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($_SESSION['csrf_token']).'">';
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(400);
            exit('Invalid CSRF token.');
        }
    }
}

// Sanitizers
function h(?string $v): string { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function s(?string $v): string { return trim((string)$v); }

// Auth helper (provider gate)
function require_provider(): void {
    if (!isset($_SESSION['provider_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Ownership guard (use in handlers)
function guard_owner_row(mysqli $conn, string $table, int $rowId, int $ownerId, string $idCol = 'id'): bool {
    $sql = "SELECT 1 FROM {$table} WHERE {$idCol}=? AND owner_id=? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $rowId, $ownerId);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_row();
}

// Safe upload (returns new filename or null)
function safe_image_upload(string $inputName, string $targetDir): ?string {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) return null;

    if ($_FILES[$inputName]['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('File too large.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES[$inputName]['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Invalid image type.');
    }

    if (!is_dir($targetDir)) mkdir($targetDir, 0775, true);
    $ext  = $allowed[$mime];
    $name = bin2hex(random_bytes(8)).'.'.$ext;
    $dest = rtrim($targetDir,'/').'/'.$name;

    if (!move_uploaded_file($_FILES[$inputName]['tmp_name'], $dest)) {
        throw new RuntimeException('Upload failed.');
    }
    return $name;
}
