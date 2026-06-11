<?php
require_once __DIR__ . '/../auth_provider.php';
require_once __DIR__ . '/../db_connect.php';

verify_csrf();

$pid    = (int) $_SESSION['provider_id'];
$action = $_POST['action'] ?? '';

try {

    if ($action !== 'update_status') {
        throw new RuntimeException('Invalid action.');
    }

    $payment_id = (int) ($_POST['payment_id'] ?? 0);
    $new        = strtolower(trim($_POST['new_status'] ?? ''));

    if (!$payment_id) {
        throw new RuntimeException('Invalid payment ID.');
    }

    // Allowed statuses (DB-safe)
    if (!in_array($new, ['pending', 'completed', 'failed'], true)) {
        throw new RuntimeException('Invalid status.');
    }

    /* ----------------------------------------------------
       VERIFY PAYMENT BELONGS TO THIS PROVIDER
    ---------------------------------------------------- */
    $q = $conn->prepare("
        SELECT 1
        FROM payments p
        JOIN bookings b ON p.booking_id = b.id
        WHERE p.id = ? AND b.owner_id = ?
        LIMIT 1
    ");
    $q->bind_param('ii', $payment_id, $pid);
    $q->execute();

    if (!$q->get_result()->fetch_row()) {
        throw new RuntimeException('Not allowed.');
    }
    $q->close();

    /* ----------------------------------------------------
       COMPLETED PAYMENT
    ---------------------------------------------------- */
    if ($new === 'completed') {

        // Get service price
        $q = $conn->prepare("
            SELECT s.price
            FROM payments p
            JOIN bookings b ON p.booking_id = b.id
            JOIN services s ON b.service_id = s.id
            WHERE p.id = ?
        ");
        $q->bind_param('i', $payment_id);
        $q->execute();

        $row = $q->get_result()->fetch_assoc();
        $q->close();

        if (!$row) {
            throw new RuntimeException('Service price not found.');
        }

        $price = (float) $row['price'];

        $stmt = $conn->prepare("
            UPDATE payments
            SET payment_status = 'completed',
                amount = ?,
                payment_date = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param('di', $price, $payment_id);
        $stmt->execute();
        $stmt->close();

    } 
    /* ----------------------------------------------------
       PENDING / FAILED
    ---------------------------------------------------- */
    else {

        $stmt = $conn->prepare("
            UPDATE payments
            SET payment_status = ?
            WHERE id = ?
        ");
        $stmt->bind_param('si', $new, $payment_id);
        $stmt->execute();
        $stmt->close();
    }

    $_SESSION['success_message'] = 'Payment updated successfully!';
    header('Location: ../dashboard.php?section=payments');
    exit;

} catch (Throwable $e) {

    $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
    header('Location: ../dashboard.php?section=payments');
    exit;
}
