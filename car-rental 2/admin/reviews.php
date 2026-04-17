<?php
$adminTitle = 'Reviews';
require_once 'includes/header.php';
$db = getDB();

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM reviews WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('Review deleted.', 'success');
    header('Location: reviews.php'); exit;
}

$reviews = $db->query("
    SELECT r.*, u.name as user_name, c.name as car_name
    FROM reviews r
    JOIN users u ON r.user_id=u.id
    JOIN cars c ON r.car_id=c.id
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<div class="admin-page-header">
  <div>
    <h4><i class="fas fa-star text-accent me-2"></i>Customer Reviews</h4>
    <p><?= count($reviews) ?> reviews total</p>
  </div>
</div>

<div class="admin-table-card">
  <div class="table-responsive">
    <table class="admin-table">
      <thead><tr><th>Customer</th><th>Car</th><th>Rating</th><th>Review</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php if(empty($reviews)): ?>
        <tr><td colspan="6"><div class="admin-empty"><i class="fas fa-star-half-alt"></i><h6>No reviews yet</h6></div></td></tr>
        <?php else: ?>
        <?php foreach($reviews as $r): ?>
        <tr>
          <td><strong><?= clean($r['user_name']) ?></strong></td>
          <td><?= clean($r['car_name']) ?></td>
          <td><?= starRating($r['rating']) ?> <span style="color:var(--accent);font-weight:700;"><?= $r['rating'] ?>/5</span></td>
          <td style="max-width:300px;color:var(--text-secondary);font-size:0.85rem;font-style:italic;">
            "<?= clean(substr($r['comment'],0,120)) ?><?= strlen($r['comment'])>120?'...':'' ?>"
          </td>
          <td style="font-size:0.8rem;"><?= formatDate($r['created_at']) ?></td>
          <td>
            <a href="?delete=<?= $r['id'] ?>" class="btn-action delete"
               onclick="return confirm('Delete this review?')" title="Delete">
              <i class="fas fa-trash"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
