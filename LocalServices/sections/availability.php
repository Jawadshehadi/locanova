<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid=(int)$_SESSION['provider_id'];
$stmt=$conn->prepare("SELECT * FROM availability WHERE owner_id=? ORDER BY available_from ASC");
$stmt->bind_param('i',$pid);
$stmt->execute();
$slots=$stmt->get_result();
$stmt->close();
?>
<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-calendar-check me-2"></i>Availability</h4>
  <form class="row g-2 align-items-end mb-3" method="post" action="handlers/availability_handler.php">
    <?=csrf_input()?>
    <input type="hidden" name="action" value="add">
    <div class="col-md-5">
      <label class="form-label">From</label>
      <input type="datetime-local" name="available_from" class="form-control" required>
    </div>
    <div class="col-md-5">
      <label class="form-label">To</label>
      <input type="datetime-local" name="available_to" class="form-control" required>
    </div>
    <div class="col-md-2">
      <button class="btn btn-primary w-100"><i class="fas fa-plus me-2"></i>Add</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>ID</th><th>From</th><th>To</th><th>Duration</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php while($slot=$slots->fetch_assoc()):
          $from=new DateTime($slot['available_from']); $to=new DateTime($slot['available_to']);
          $now=new DateTime(); $status='Expired';
          if ($from <= $now && $to >= $now) $status='Active';
          elseif ($from > $now) $status='Upcoming';
          $int=$from->diff($to); $dur=($int->d?' '.$int->d.'d':'').($int->h?' '.$int->h.'h':'').($int->i?' '.$int->i.'m':'');
        ?>
        <tr>
          <td>#<?= (int)$slot['id'] ?></td>
          <td><?= date('M d, Y h:i A', strtotime($slot['available_from'])) ?></td>
          <td><?= date('M d, Y h:i A', strtotime($slot['available_to'])) ?></td>
          <td><?= trim($dur) ?></td>
          <td><span class="badge <?=$status==='Active'?'bg-success':($status==='Upcoming'?'bg-primary':'bg-secondary')?>"><?=$status?></span></td>
          <td>
            <form method="post" action="handlers/availability_handler.php" onsubmit="return confirm('Delete this slot?')">
              <?=csrf_input()?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="availability_id" value="<?=(int)$slot['id']?>">
              <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
