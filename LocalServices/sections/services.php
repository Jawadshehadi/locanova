<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid=(int)$_SESSION['provider_id'];
$stmt=$conn->prepare("SELECT * FROM services WHERE owner_id=? ORDER BY created_at DESC");
$stmt->bind_param('i',$pid);
$stmt->execute();
$services=$stmt->get_result();
$stmt->close();
?>
<div class="section-card">
  <h4 class="mb-4"><i class="fas fa-briefcase me-2"></i>My Services</h4>
  <?php if ($services->num_rows>0): ?>
  
  <!-- Desktop Table View -->
  <div class="table-responsive d-none d-lg-block">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>Image</th>
          <th>Name</th>
          <th>Category</th>
          <th>Price</th>
          <th>Phone</th>
          <th>Hours</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        $services->data_seek(0);
        while($svc=$services->fetch_assoc()): 
        ?>
        <tr>
          <td>
            <?php $img='uploads/services/'.($svc['profile_image']??''); ?>
            <?php if(!empty($svc['profile_image']) && file_exists(__DIR__.'/../'.$img)): ?>
              <img src="<?=$img?>" style="width:64px;height:64px;object-fit:cover" class="rounded">
            <?php else: ?>
              <div class="rounded bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center" 
                   style="width:64px;height:64px">
                <i class="fas fa-image text-muted"></i>
              </div>
            <?php endif; ?>
          </td>
          
          <td><strong><?=h($svc['name'])?></strong></td>
          <td><span class="badge bg-primary"><?=h($svc['category'])?></span></td>
          <td><strong>$<?=number_format((float)$svc['price'],2)?></strong></td>
          <td><?=h($svc['phone'])?></td>
          <td><?=h($svc['working_hours'])?></td>

          <td>
            <div class="d-flex gap-1">
              <!-- DELETE ONLY -->
              <form method="post" action="handlers/services_handler.php" 
                    onsubmit="return confirm('Delete this service?')" class="d-inline">
                <?=csrf_input()?>
                <input type="hidden" name="action" value="delete_service">
                <input type="hidden" name="service_id" value="<?=(int)$svc['id']?>">
                <button class="btn btn-sm btn-danger" title="Delete">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- Mobile Card View -->
  <div class="d-lg-none">
    <?php 
    $services->data_seek(0);
    while($svc=$services->fetch_assoc()): 
    ?>
    <div class="card mb-3 shadow-sm">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-auto">
            <?php $img='uploads/services/'.($svc['profile_image']??''); ?>
            <?php if(!empty($svc['profile_image']) && file_exists(__DIR__.'/../'.$img)): ?>
              <img src="<?=$img?>" style="width:80px;height:80px;object-fit:cover" class="rounded">
            <?php else: ?>
              <div class="rounded bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center" 
                   style="width:80px;height:80px">
                <i class="fas fa-image fa-2x text-muted"></i>
              </div>
            <?php endif; ?>
          </div>

          <div class="col">
            <h5 class="mb-2"><?=h($svc['name'])?></h5>
            <div class="mb-2">
              <span class="badge bg-primary"><?=h($svc['category'])?></span>
            </div>
            <div class="mb-1">
              <i class="fas fa-dollar-sign me-2 text-muted"></i>
              <strong>$<?=number_format((float)$svc['price'],2)?></strong>
            </div>
            <div class="mb-1 text-muted small">
              <i class="fas fa-phone me-2"></i><?=h($svc['phone'])?>
            </div>
            <div class="text-muted small">
              <i class="fas fa-clock me-2"></i><?=h($svc['working_hours'])?>
            </div>
          </div>
        </div>

        <!-- ACTIONS (DELETE ONLY) -->
        <div class="d-flex gap-2 mt-3">
          <form method="post" action="handlers/services_handler.php" 
                onsubmit="return confirm('Delete this service?')" class="flex-fill">
            <?=csrf_input()?>
            <input type="hidden" name="action" value="delete_service">
            <input type="hidden" name="service_id" value="<?=(int)$svc['id']?>">
            <button class="btn btn-sm btn-danger w-100">
              <i class="fas fa-trash me-1"></i> Delete
            </button>
          </form>
        </div>

      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <?php else: ?>
  <div class="alert alert-info mb-0">
    <i class="fas fa-info-circle me-2"></i>No services yet. Start by adding your first service!
  </div>
  <?php endif; ?>
</div>
