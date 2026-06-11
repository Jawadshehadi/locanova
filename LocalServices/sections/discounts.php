<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid=(int)$_SESSION['provider_id'];
$stmt=$conn->prepare("
  SELECT d.*, s.name AS service_name
  FROM discounts d JOIN services s ON d.service_id=s.id
  WHERE d.owner_id=? ORDER BY d.start_date DESC
");
$stmt->bind_param('i',$pid); $stmt->execute(); $discounts=$stmt->get_result(); $stmt->close();
?>
<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-percent me-2"></i>Active Discounts</h4>
  <?php if($discounts->num_rows): ?>
  <div class="table-responsive">
    <table class="table"><thead><tr><th>Service</th><th>Title</th><th>Description</th><th>Discount</th><th>Start</th><th>End</th><th>Action</th></tr></thead><tbody>
      <?php while($d=$discounts->fetch_assoc()): ?>
      <tr>
        <td><strong><?=h($d['service_name'])?></strong></td>
        <td><?=h($d['title'])?></td>
        <td><?=h($d['description'])?></td>
        <td><span class="badge bg-success"><?= (float)$d['discount_percent'] ?>% OFF</span></td>
        <td><?=date('M d, Y', strtotime($d['start_date']))?></td>
        <td><?=date('M d, Y', strtotime($d['end_date']))?></td>
        <td>
          <form method="post" action="handlers/discounts_handler.php" onsubmit="return confirm('Delete this discount?')">
            <?=csrf_input()?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="discount_id" value="<?=(int)$d['discount_id']?>">
            <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
          </form>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody></table>
  </div>
  <?php else: ?><div class="text-muted">No active discounts.</div><?php endif; ?>
</div>
