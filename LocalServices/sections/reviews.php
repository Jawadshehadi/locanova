<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
$pid=(int)$_SESSION['provider_id'];
$q=$conn->prepare("
  SELECT r.customer_name, r.rating, r.comment, s.name AS service_name
  FROM reviews r JOIN services s ON r.service_id=s.id
  WHERE s.owner_id=? ORDER BY r.id DESC
");
$q->bind_param('i',$pid); $q->execute(); $reviews=$q->get_result(); $q->close();
?>
<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-star me-2"></i>Reviews</h4>
  <?php if($reviews->num_rows): ?>
  <div class="table-responsive">
    <table class="table"><thead><tr><th>Service</th><th>Customer</th><th>Rating</th><th>Comment</th></tr></thead><tbody>
      <?php while($r=$reviews->fetch_assoc()): ?>
      <tr>
        <td><strong><?=h($r['service_name'])?></strong></td>
        <td><?=h($r['customer_name'])?></td>
        <td><span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i><?= (int)$r['rating'] ?>/5</span></td>
        <td><?=h($r['comment'])?></td>
      </tr>
      <?php endwhile; ?>
    </tbody></table>
  </div>
  <?php else: ?><div class="text-muted">No reviews yet.</div><?php endif; ?>
</div>
