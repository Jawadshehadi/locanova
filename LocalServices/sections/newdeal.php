<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-plus-circle me-2"></i>Post Deal</h4>
  <form method="post" enctype="multipart/form-data" action="handlers/deals_handler.php" class="row g-3">
    <?=csrf_input()?>
    <input type="hidden" name="action" value="create">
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
      <label class="form-label">Image</label>
      <input type="file" name="image" class="form-control" accept="image/*">
    </div>
    <div class="col-12">
      <button class="btn btn-primary"><i class="fas fa-paper-plane me-2"></i>Publish</button>
    </div>
  </form>
</div>
