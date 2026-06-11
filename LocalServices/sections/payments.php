<?php if (!defined('SECURE_DASHBOARD')) exit; ?>

<?php
$pid = (int) $_SESSION['provider_id'];

/* ----------------------------------------------------
   FETCH PAYMENTS
---------------------------------------------------- */
$stmt = $conn->prepare("
    SELECT p.id AS payment_id, p.amount, p.payment_status, p.payment_date,
           b.id AS booking_id, b.booking_date, b.status AS booking_status,
           s.name AS service_name, u.name AS customer_name
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    JOIN users u ON b.user_id = u.id
    JOIN services s ON b.service_id = s.id
    WHERE b.owner_id = ?
    ORDER BY p.payment_date DESC
");
$stmt->bind_param('i', $pid);
$stmt->execute();
$payments = $stmt->get_result();
$stmt->close();

/* ----------------------------------------------------
   TOTALS (LOWERCASE STATUS)
---------------------------------------------------- */
$total_completed = $conn->query("
    SELECT COALESCE(SUM(p.amount),0) t
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    WHERE b.owner_id = {$pid}
      AND p.payment_status = 'completed'
")->fetch_assoc()['t'];

$total_pending = $conn->query("
    SELECT COALESCE(SUM(p.amount),0) t
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    WHERE b.owner_id = {$pid}
      AND p.payment_status = 'pending'
")->fetch_assoc()['t'];
?>

<div class="section-card">
  <h4 class="mb-4">
    <i class="fas fa-credit-card me-2"></i>Payments
  </h4>

  <!-- Summary Cards -->
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
      <div class="card border-success shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2">
            <div class="text-muted">Completed Payments</div>
            <i class="fas fa-check-circle fa-2x text-success opacity-50"></i>
          </div>
          <div class="fs-2 fw-bold text-success">
            $<?= number_format((float)$total_completed, 2) ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6">
      <div class="card border-warning shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2">
            <div class="text-muted">Pending Payments</div>
            <i class="fas fa-clock fa-2x text-warning opacity-50"></i>
          </div>
          <div class="fs-2 fw-bold text-warning">
            $<?= number_format((float)$total_pending, 2) ?>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php if ($payments->num_rows > 0): ?>

<!-- Desktop Table -->
<div class="table-responsive d-none d-lg-block">
<table class="table table-hover align-middle">
<thead>
<tr>
  <th>ID</th>
  <th>Customer</th>
  <th>Service</th>
  <th>Booking Date</th>
  <th>Amount</th>
  <th>Status</th>
  <th>Payment Date</th>
  <th>Action</th>
</tr>
</thead>
<tbody>

<?php while ($p = $payments->fetch_assoc()): ?>
<?php $status = strtolower($p['payment_status']); ?>

<tr>
  <td>#<?= (int)$p['payment_id'] ?></td>
  <td><?= h($p['customer_name']) ?></td>
  <td><?= h($p['service_name']) ?></td>
  <td><?= date('M d, Y', strtotime($p['booking_date'])) ?></td>
  <td class="fw-bold text-primary">$<?= number_format($p['amount'],2) ?></td>

  <td>
    <span class="badge
      <?= $status==='completed' ? 'bg-success' : ($status==='pending' ? 'bg-warning text-dark' : 'bg-danger') ?>">
      <?= ucfirst($status) ?>
    </span>
  </td>

  <td><?= date('M d, Y h:i A', strtotime($p['payment_date'])) ?></td>

  <td>
    <form method="post" action="handlers/payments_handler.php" class="d-flex gap-2">
      <?= csrf_input() ?>
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="payment_id" value="<?= (int)$p['payment_id'] ?>">

      <select name="new_status" class="form-select form-select-sm">
        <?php foreach (['pending','completed','failed'] as $st): ?>
          <option value="<?= $st ?>" <?= $st===$status?'selected':'' ?>>
            <?= ucfirst($st) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button class="btn btn-sm btn-primary">
        <i class="fas fa-check"></i>
      </button>
    </form>
  </td>
</tr>

<?php endwhile; ?>
</tbody>
</table>
</div>

<?php else: ?>
<div class="alert alert-info">
  <i class="fas fa-info-circle me-2"></i>
  No payment records yet.
</div>
<?php endif; ?>
</div>
