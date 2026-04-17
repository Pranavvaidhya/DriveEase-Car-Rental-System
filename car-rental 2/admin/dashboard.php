<?php
$pageTitle = 'Dashboard';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();
$db     = getDB();
$adminId = $_SESSION['user_id'];

// Stats for this admin's cars
$myCars     = $db->prepare("SELECT COUNT(*) FROM cars WHERE admin_id=?"); $myCars->execute([$adminId]); $myCars = $myCars->fetchColumn();
$myBookings = $db->prepare("SELECT COUNT(*) FROM bookings b JOIN cars c ON b.car_id=c.id WHERE c.admin_id=?"); $myBookings->execute([$adminId]); $myBookings = $myBookings->fetchColumn();
$myEarnings = $db->prepare("SELECT COALESCE(SUM(b.total_amount),0) FROM bookings b JOIN cars c ON b.car_id=c.id WHERE c.admin_id=? AND b.status IN ('confirmed','active','completed')"); $myEarnings->execute([$adminId]); $myEarnings = $myEarnings->fetchColumn();
$pendingBk  = $db->prepare("SELECT COUNT(*) FROM bookings b JOIN cars c ON b.car_id=c.id WHERE c.admin_id=? AND b.status='pending'"); $pendingBk->execute([$adminId]); $pendingBk = $pendingBk->fetchColumn();

// Recent bookings
$recentBk = $db->prepare("SELECT b.*, c.name as car_name, u.name as user_name, u.phone as user_phone FROM bookings b JOIN cars c ON b.car_id=c.id JOIN users u ON b.user_id=u.id WHERE c.admin_id=? ORDER BY b.created_at DESC LIMIT 8");
$recentBk->execute([$adminId]);
$recentBk = $recentBk->fetchAll();

// My cars
$carsList = $db->prepare("SELECT c.*, (SELECT image_path FROM car_images WHERE car_id=c.id AND is_primary=1 LIMIT 1) as img, (SELECT COUNT(*) FROM bookings WHERE car_id=c.id AND status IN ('pending','confirmed','active')) as active_bk FROM cars c WHERE c.admin_id=? ORDER BY c.created_at DESC LIMIT 5");
$carsList->execute([$adminId]);
$carsList = $carsList->fetchAll();

require_once 'includes/header.php';
?>

<div class="stat-cards">
  <div class="stat-card"><div class="value"><?= $myCars ?></div><div class="label">My Listed Cars</div><div class="icon"><i class="fas fa-car"></i></div></div>
  <div class="stat-card"><div class="value"><?= $myBookings ?></div><div class="label">Total Bookings</div><div class="icon"><i class="fas fa-calendar-check"></i></div></div>
  <div class="stat-card"><div class="value"><?= formatCurrency($myEarnings) ?></div><div class="label">Total Earnings</div><div class="icon"><i class="fas fa-rupee-sign"></i></div></div>
  <div class="stat-card"><div class="value" style="color:<?= $pendingBk > 0 ? '#d97706' : '#16a34a' ?>;"><?= $pendingBk ?></div><div class="label">Pending Bookings</div><div class="icon"><i class="fas fa-clock"></i></div></div>
</div>

<div class="row g-4">
  <!-- Recent Bookings -->
  <div class="col-lg-8">
    <div class="admin-table-wrap">
      <div class="admin-table-head">
        <h6><i class="fas fa-calendar-check me-2" style="color:#16a34a;"></i>Recent Bookings</h6>
        <a href="bookings.php" class="btn-g sm outline">View All</a>
      </div>
      <?php if (empty($recentBk)): ?>
      <div style="padding:40px;text-align:center;color:#9ca3af;"><i class="fas fa-calendar-times" style="font-size:2rem;display:block;margin-bottom:10px;"></i>No bookings yet. Share your cars!</div>
      <?php else: ?>
      <div style="overflow-x:auto;">
        <table class="atbl">
          <thead><tr><th>Car</th><th>Customer</th><th>Dates</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($recentBk as $b): ?>
            <tr>
              <td style="font-weight:600;"><?= clean($b['car_name']) ?></td>
              <td>
                <div style="font-weight:600;font-size:.82rem;"><?= clean($b['user_name']) ?></div>
                <?php if ($b['user_phone']): ?>
                <div style="display:flex;gap:5px;margin-top:4px;">
                  <a href="tel:<?= preg_replace('/[^0-9+]/','',$b['user_phone']) ?>" class="btn-g sm blue" style="padding:2px 8px;font-size:.7rem;"><i class="fas fa-phone"></i></a>
                  <a href="<?= whatsappUrl($b['user_phone'], 'Hi! Regarding your booking ' . $b['booking_code'] . ' for ' . $b['car_name']) ?>" target="_blank" class="btn-g sm" style="padding:2px 8px;font-size:.7rem;background:#25d366;"><i class="fab fa-whatsapp"></i></a>
                </div>
                <?php endif; ?>
              </td>
              <td style="font-size:.8rem;"><?= formatDate($b['start_date']) ?><br><?= formatDate($b['end_date']) ?></td>
              <td style="font-weight:700;color:#16a34a;"><?= formatCurrency($b['total_amount']) ?></td>
              <td><?= getStatusBadge($b['status']) ?></td>
              <td>
                <?php if ($b['status'] === 'pending'): ?>
                <a href="bookings.php?action=confirm&id=<?= $b['id'] ?>" class="btn-g sm" onclick="return confirm('Confirm this booking?')">Confirm</a>
                <?php elseif ($b['status'] === 'confirmed'): ?>
                <a href="bookings.php?action=complete&id=<?= $b['id'] ?>" class="btn-g sm amber" onclick="return confirm('Mark as completed?')">Complete</a>
                <?php else: ?>
                <span style="color:#9ca3af;font-size:.78rem;"><?= ucfirst($b['status']) ?></span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- My Cars Quick View -->
  <div class="col-lg-4">
    <div class="admin-table-wrap">
      <div class="admin-table-head">
        <h6><i class="fas fa-car me-2" style="color:#16a34a;"></i>My Cars</h6>
        <a href="car-add.php" class="btn-g sm"><i class="fas fa-plus"></i>Add Car</a>
      </div>
      <?php if (empty($carsList)): ?>
      <div style="padding:30px;text-align:center;color:#9ca3af;">
        <i class="fas fa-car" style="font-size:2rem;display:block;margin-bottom:10px;"></i>
        No cars listed yet.<br><a href="car-add.php" class="btn-g sm" style="margin-top:12px;display:inline-flex;">Add Your First Car</a>
      </div>
      <?php else: ?>
      <?php foreach ($carsList as $car): ?>
      <div style="padding:14px 18px;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:12px;">
        <?php if ($car['img']): ?>
        <img src="<?= SITE_URL . '/' . ltrim($car['img'], '/') ?>" style="width:60px;height:44px;object-fit:cover;border-radius:8px;" onerror="this.style.display='none'">
        <?php else: ?>
        <div style="width:60px;height:44px;background:#f0fdf4;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#16a34a;"><i class="fas fa-car"></i></div>
        <?php endif; ?>
        <div class="flex-grow-1">
          <div style="font-weight:700;font-size:.85rem;"><?= clean($car['name']) ?></div>
          <div style="font-size:.75rem;color:#6b7280;"><?= formatCurrency($car['price_per_day']) ?>/day • <?= $car['active_bk'] ?> booking<?= $car['active_bk']!=1?'s':'' ?></div>
        </div>
        <div><?= getStatusBadge($car['status']) ?></div>
      </div>
      <?php endforeach; ?>
      <div style="padding:14px 18px;"><a href="cars.php" class="btn-g sm outline" style="width:100%;justify-content:center;">View All My Cars</a></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
