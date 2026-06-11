<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid=(int)$_SESSION['provider_id'];
$stmt=$conn->prepare("SELECT * FROM deals WHERE owner_id=? ORDER BY start_date DESC");
$stmt->bind_param('i',$pid); 
$stmt->execute(); 
$deals=$stmt->get_result(); 
$stmt->close();
?>
<div class="section-card">
  <h4 class="mb-4"><i class="fas fa-tags me-2"></i>Active Deals</h4>
  
  <?php if($deals->num_rows > 0): ?>
  
  <!-- Desktop Table View -->
  <div class="table-responsive d-none d-lg-block">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>Image</th>
          <th>Title</th>
          <th>Description</th>
          <th>Start Date</th>
          <th>End Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        $deals->data_seek(0);
        while($d=$deals->fetch_assoc()): 
          $now = new DateTime();
          $end = new DateTime($d['end_date']);
          $isExpired = $end < $now;
        ?>
        <tr class="<?=$isExpired?'opacity-50':''?>">
          <td>
            <?php $img='uploads/deals/'.($d['image']??''); ?>
            <?php if(!empty($d['image']) && file_exists(__DIR__.'/../'.$img)): ?>
              <img src="<?=$img?>" style="width:64px;height:64px;object-fit:cover" class="rounded">
            <?php else: ?>
              <div class="rounded bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px">
                <i class="fas fa-image text-muted"></i>
              </div>
            <?php endif; ?>
          </td>
          <td><strong><?=h($d['title'])?></strong></td>
          <td><?=h($d['description'])?></td>
          <td><?=date('M d, Y', strtotime($d['start_date']))?></td>
          <td>
            <?=date('M d, Y', strtotime($d['end_date']))?>
            <?php if($isExpired): ?>
              <span class="badge bg-secondary ms-1">Expired</span>
            <?php endif; ?>
          </td>
          <td>
            <form method="post" action="handlers/deals_handler.php" onsubmit="return confirm('Delete this deal?')" class="d-inline">
              <?=csrf_input()?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="deal_id" value="<?=(int)$d['deal_id']?>">
              <button class="btn btn-sm btn-danger" title="Delete">
                <i class="fas fa-trash"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- Mobile Card View -->
  <div class="d-lg-none">
    <?php 
    $deals->data_seek(0);
    while($d=$deals->fetch_assoc()): 
      $now = new DateTime();
      $end = new DateTime($d['end_date']);
      $start = new DateTime($d['start_date']);
      $isExpired = $end < $now;
      $isActive = $start <= $now && $end >= $now;
      $isUpcoming = $start > $now;
    ?>
    <div class="card mb-3 shadow-sm <?=$isExpired?'opacity-75':''?>">
      <div class="card-body">
        <div class="row g-3">
          <!-- Image -->
          <div class="col-auto">
            <?php $img='uploads/deals/'.($d['image']??''); ?>
            <?php if(!empty($d['image']) && file_exists(__DIR__.'/../'.$img)): ?>
              <img src="<?=$img?>" style="width:80px;height:80px;object-fit:cover" class="rounded">
            <?php else: ?>
              <div class="rounded bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:80px;height:80px">
                <i class="fas fa-image fa-2x text-muted"></i>
              </div>
            <?php endif; ?>
          </div>
          
          <!-- Info -->
          <div class="col">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h5 class="mb-0"><?=h($d['title'])?></h5>
              <?php if($isExpired): ?>
                <span class="badge bg-secondary">Expired</span>
              <?php elseif($isActive): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-primary">Upcoming</span>
              <?php endif; ?>
            </div>
            
            <p class="text-muted mb-2"><?=h($d['description'])?></p>
            
            <div class="small">
              <div class="mb-1">
                <i class="fas fa-calendar-check me-2 text-success"></i>
                <strong>Start:</strong> <?=date('M d, Y', strtotime($d['start_date']))?>
              </div>
              <div>
                <i class="fas fa-calendar-times me-2 text-danger"></i>
                <strong>End:</strong> <?=date('M d, Y', strtotime($d['end_date']))?>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Action -->
        <div class="mt-3">
          <form method="post" action="handlers/deals_handler.php" onsubmit="return confirm('Delete this deal?')">
            <?=csrf_input()?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="deal_id" value="<?=(int)$d['deal_id']?>">
            <button class="btn btn-sm btn-danger w-100">
              <i class="fas fa-trash me-2"></i>Delete Deal
            </button>
          </form>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <?php else: ?>
  <div class="alert alert-info mb-0">
    <i class="fas fa-info-circle me-2"></i>No active deals yet. Create your first deal to attract more customers!
  </div>
  <?php endif; ?>
</div>