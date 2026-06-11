    <?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid=(int)$_SESSION['provider_id'];
$stmt=$conn->prepare("SELECT id,name FROM services WHERE owner_id=?");
$stmt->bind_param('i',$pid); $stmt->execute(); $services=$stmt->get_result(); $stmt->close();
?>
<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-plus-square me-2"></i>Post Discount</h4>
  <form method="post" action="handlers/discounts_handler.php" class="row g-3">
    <?=csrf_input()?>
    <input type="hidden" name="action" value="create">
    <div class="col-md-6">
      <label class="form-label">Service</label>
      <select name="service_id" class="form-select" required>
        <option value="">Choose...</option>
        <?php while($s=$services->fetch_assoc()): ?>
          <option value="<?=(int)$s['id']?>"><?=h($s['name'])?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Discount %</label>
      <input type="number" name="discount_percent" min="0" max="100" step="0.01" class="form-control" required>
    </div>
    <div class="col-12">
      <label class="form-label">Title</label>
      <input type="text" name="title" class="form-control" required>
    </div>
    <div class="col-12">
      <label class="form-label">Description</label>
      <textarea name="description" class="form-control" rows="3" required></textarea>
    </div>
    <div class="col-md-6">
      <label class="form-label">Start Date</label>
      <input type="date" name="start_date" class="form-control" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">End Date</label>
      <input type="date" name="end_date" class="form-control" required>
    </div>
    <div class="col-12">
      <button class="btn btn-primary"><i class="fas fa-paper-plane me-2"></i>Publish</button>
    </div>
  </form>
</div>
