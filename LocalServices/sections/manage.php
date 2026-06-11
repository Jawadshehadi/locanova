<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid = (int)$_SESSION['provider_id'];
$stmt = $conn->prepare("SELECT id, name, email, profile_image FROM business_owner WHERE id=?");
$stmt->bind_param('i', $pid);
$stmt->execute();
$provider = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-cog me-2"></i>Manage Info</h4>
  <form method="post" enctype="multipart/form-data" action="handlers/owner_handler.php" class="row g-3">
    <?= csrf_input() ?>
    <input type="hidden" name="action" value="update_profile">
    <div class="col-md-6">
      <label class="form-label">Business Name</label>
      <input type="text" name="name" class="form-control" value="<?= h($provider['name']) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?= h($provider['email']) ?>" required>
    </div>
    <div class="col-md-12">
      <label class="form-label">Profile Image</label>
      <input type="file" name="profile_image" class="form-control" accept="image/*">
      <?php if (!empty($provider['profile_image']) && file_exists(__DIR__.'/../uploads/owners/'.$provider['profile_image'])): ?>
        <img src="uploads/owners/<?= h($provider['profile_image']) ?>" class="mt-2 rounded" width="120">
      <?php endif; ?>
      <small class="text-muted d-block mt-1">Upload a new image to replace the current one</small>
    </div>
    <div class="col-12">
      <button class="btn btn-success"><i class="fas fa-save me-2"></i>Update Info</button>
    </div>
  </form>

  <hr class="my-4">

  <h5><i class="fas fa-lock me-2"></i>Change Password</h5>
  <form method="post" action="handlers/owner_handler.php" class="row g-3">
    <?= csrf_input() ?>
    <input type="hidden" name="action" value="change_password">

    <div class="col-md-4 position-relative">
      <label class="form-label">Current Password</label>
      <div class="input-group">
        <input type="password" name="current_password" class="form-control password-field" required>
        <button type="button" class="btn btn-outline-secondary toggle-password" type="button">
          <i class="fas fa-eye"></i>
        </button>
      </div>
    </div>

    <div class="col-md-4 position-relative">
      <label class="form-label">New Password</label>
      <div class="input-group">
        <input type="password" name="new_password" class="form-control password-field" required>
        <button type="button" class="btn btn-outline-secondary toggle-password">
          <i class="fas fa-eye"></i>
        </button>
      </div>
    </div>

    <div class="col-md-4 position-relative">
      <label class="form-label">Confirm New Password</label>
      <div class="input-group">
        <input type="password" name="confirm_password" class="form-control password-field" required>
        <button type="button" class="btn btn-outline-secondary toggle-password">
          <i class="fas fa-eye"></i>
        </button>
      </div>
    </div>

    <div class="col-12">
      <button class="btn btn-primary"><i class="fas fa-key me-2"></i>Update Password</button>
    </div>
  </form>
</div>

<script>
// 👁️ Toggle show/hide password fields
document.querySelectorAll('.toggle-password').forEach(button => {
  button.addEventListener('click', () => {
    const input = button.closest('.input-group').querySelector('.password-field');
    const icon = button.querySelector('i');
    const isVisible = input.type === 'text';
    input.type = isVisible ? 'password' : 'text';
    icon.classList.toggle('fa-eye', isVisible);
    icon.classList.toggle('fa-eye-slash', !isVisible);
  });
});
</script>
