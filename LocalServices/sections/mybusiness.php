<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid = (int)$_SESSION['provider_id'];
$stmt = $conn->prepare("SELECT id,name,email,profile_image FROM business_owner WHERE id=?");
$stmt->bind_param('i',$pid);
$stmt->execute();
$provider = $stmt->get_result()->fetch_assoc();
$stmt->close();

// QR generation (cached file) - CHANGED TO business_card.php
$qr_data = 'http://' . $_SERVER['HTTP_HOST'] . '/LocalServices/business_card.php?id=' . $provider['id'];
$qdir = __DIR__ . '/../uploads/qrcodes';
if (!is_dir($qdir)) mkdir($qdir,0775,true);
$qr_file_rel = 'uploads/qrcodes/provider_'.$provider['id'].'.png';
$qr_file_abs = __DIR__.'/../'.$qr_file_rel;
if (!file_exists($qr_file_abs)) {
    QRcode::png($qr_data, $qr_file_abs, QR_ECLEVEL_L, 5);
}
?>
<div class="section-card">
  <h4 class="mb-4"><i class="fas fa-building me-2"></i>My Business</h4>
  <div class="row g-4 align-items-start">
    <!-- Profile Image & Business Info Combined -->
    <div class="col-12 col-lg-7">
      <div class="row g-3 align-items-center">
        <div class="col-auto">
          <?php $img='uploads/owners/'.($provider['profile_image']??''); ?>
          <?php if(!empty($provider['profile_image']) && file_exists(__DIR__.'/../'.$img)): ?>
            <img src="<?=$img?>" class="rounded" style="width:100px;height:100px;object-fit:cover" alt="Profile">
          <?php else: ?>
            <div class="rounded d-flex align-items-center justify-content-center bg-secondary bg-opacity-10" style="width:100px;height:100px">
              <i class="fas fa-building fa-2x text-muted"></i>
            </div>
          <?php endif; ?>
        </div>
        <div class="col">
          <h5 class="mb-2"><?=h($provider['name'])?></h5>
          <div class="text-muted d-flex align-items-center">
            <i class="fas fa-envelope me-2"></i>
            <span class="text-break"><?=h($provider['email'])?></span>
          </div>
        </div>
      </div>
    </div>
    
    <!-- QR Code -->
    <div class="col-12 col-lg-5">
      <div class="text-center">
        <div class="text-muted small mb-3">Scan to share business info</div>
        <div class="d-inline-block">
          <img src="<?=$qr_file_rel?>" 
               style="width:100%;max-width:180px;height:auto" 
               class="rounded bg-white p-2 shadow-sm" 
               alt="QR Code">
        </div>
        <div class="mt-3">
          <a class="btn btn-sm btn-primary" href="<?=$qr_file_rel?>" download="business_qr_code.png">
            <i class="fas fa-download me-2"></i>Download QR
          </a>
        </div>
      </div>
    </div>
  </div>
</div>