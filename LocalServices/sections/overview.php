<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
// Compute counts
$pid = (int)$_SESSION['provider_id'];

$services_cnt  = $conn->query("SELECT COUNT(*) c FROM services WHERE owner_id=$pid")->fetch_assoc()['c'] ?? 0;
$deals_cnt     = $conn->query("SELECT COUNT(*) c FROM deals WHERE owner_id=$pid")->fetch_assoc()['c'] ?? 0;
$discounts_cnt = $conn->query("SELECT COUNT(*) c FROM discounts WHERE owner_id=$pid")->fetch_assoc()['c'] ?? 0;
$reviews_cnt   = $conn->query("
  SELECT COUNT(*) c FROM reviews r 
  JOIN services s ON r.service_id=s.id WHERE s.owner_id=$pid
")->fetch_assoc()['c'] ?? 0;
?>
<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-tachometer-alt me-2"></i>Dashboard Overview</h4>
  <div class="row g-3">
    <!-- Total Services -->
    <div class="col-md-3">
      <div class="p-3 border rounded-3">
        <div class="d-flex align-items-center mb-2">
          <div class="rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px; background: rgba(79, 70, 229, 0.1);">
            <i class="fas fa-briefcase" style="color: var(--primary); font-size: 18px;"></i>
          </div>
          <div class="text-muted">Total Services</div>
        </div>
        <div class="fs-3 fw-bold"><?=$services_cnt?></div>
      </div>
    </div>
    
    <!-- Active Deals -->
    <div class="col-md-3">
      <div class="p-3 border rounded-3">
        <div class="d-flex align-items-center mb-2">
          <div class="rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px; background: rgba(16, 185, 129, 0.1);">
            <i class="fas fa-tags" style="color: var(--secondary); font-size: 18px;"></i>
          </div>
          <div class="text-muted">Active Deals</div>
        </div>
        <div class="fs-3 fw-bold"><?=$deals_cnt?></div>
      </div>
    </div>
    
    <!-- Active Discounts -->
    <div class="col-md-3">
      <div class="p-3 border rounded-3">
        <div class="d-flex align-items-center mb-2">
          <div class="rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px; background: rgba(245, 158, 11, 0.1);">
            <i class="fas fa-percent" style="color: var(--warning); font-size: 18px;"></i>
          </div>
          <div class="text-muted">Active Discounts</div>
        </div>
        <div class="fs-3 fw-bold"><?=$discounts_cnt?></div>
      </div>
    </div>
    
    <!-- Total Reviews -->
    <div class="col-md-3">
      <div class="p-3 border rounded-3">
        <div class="d-flex align-items-center mb-2">
          <div class="rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px; background: rgba(59, 130, 246, 0.1);">
            <i class="fas fa-star" style="color: #3B82F6; font-size: 18px;"></i>
          </div>
          <div class="text-muted">Total Reviews</div>
        </div>
        <div class="fs-3 fw-bold"><?=$reviews_cnt?></div>
      </div>
    </div>
  </div>
</div>