<?php
$pageTitle = 'My Cars';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

// Toggle status
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $carId = (int)$_GET['id'];
    $car   = $db->prepare("SELECT status, admin_id FROM cars WHERE id=?"); $car->execute([$carId]); $car = $car->fetch();
    if ($car && $car['admin_id'] == $_SESSION['user_id']) {
        $newStatus = $car['status'] === 'available' ? 'inactive' : 'available';
        $db->prepare("UPDATE cars SET status=? WHERE id=?")->execute([$newStatus, $carId]);
        setFlash('Car status updated.', 'success');
    }
    header('Location: cars.php'); exit;
}

// Delete car
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $carId = (int)$_GET['id'];
    $car   = $db->prepare("SELECT admin_id FROM cars WHERE id=?"); $car->execute([$carId]); $car = $car->fetch();
    if ($car && $car['admin_id'] == $_SESSION['user_id']) {
        // Delete images from disk
        $imgs = $db->prepare("SELECT image_path FROM car_images WHERE car_id=?"); $imgs->execute([$carId]); $imgs = $imgs->fetchAll();
        foreach ($imgs as $img) { @unlink(__DIR__ . '/../' . $img['image_path']); }
        $db->prepare("DELETE FROM cars WHERE id=?")->execute([$carId]);
        setFlash('Car deleted.', 'success');
    }
    header('Location: cars.php'); exit;
}

$search = clean($_GET['search'] ?? '');
$where  = ['c.admin_id = ?'];
$params = [$_SESSION['user_id']];
if ($search) { $where[] = "(c.name LIKE ? OR c.brand LIKE ? OR c.model LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }

$cars = $db->prepare("
    SELECT c.*, cat.name as cat_name,
           (SELECT image_path FROM car_images WHERE car_id=c.id AND is_primary=1 LIMIT 1) as img,
           (SELECT COUNT(*) FROM bookings WHERE car_id=c.id) as total_bk,
           (SELECT COUNT(*) FROM bookings WHERE car_id=c.id AND status IN ('pending','confirmed','active')) as active_bk
    FROM cars c
    LEFT JOIN categories cat ON c.category_id=cat.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY c.created_at DESC
");
$cars->execute($params);
$cars = $cars->fetchAll();

require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
  <div>
    <h5 style="font-weight:700;margin:0;">My Listed Cars</h5>
    <p style="color:#6b7280;font-size:.82rem;margin:0;"><?= count($cars) ?> car<?= count($cars)!=1?'s':'' ?> listed</p>
  </div>
  <div class="d-flex gap-2">
    <form method="GET" style="display:flex;gap:8px;">
      <input type="text" name="search" class="form-control" placeholder="Search cars..." value="<?= $search ?>" style="width:200px;">
      <button type="submit" class="btn-g sm"><i class="fas fa-search"></i></button>
    </form>
    <a href="car-add.php" class="btn-g"><i class="fas fa-plus me-1"></i>Add New Car</a>
  </div>
</div>

<?php if (empty($cars)): ?>
<div style="text-align:center;padding:60px;background:white;border-radius:14px;border:1px solid #e5e7eb;">
  <i class="fas fa-car" style="font-size:3rem;color:#16a34a;margin-bottom:16px;display:block;"></i>
  <h5 style="font-weight:700;margin-bottom:8px;">No Cars Listed Yet</h5>
  <p style="color:#6b7280;">Add your first car and start earning!</p>
  <a href="car-add.php" class="btn-g" style="margin-top:12px;display:inline-flex;"><i class="fas fa-plus me-2"></i>Add My First Car</a>
</div>
<?php else: ?>
<div class="admin-table-wrap">
  <div style="overflow-x:auto;">
    <table class="atbl">
      <thead>
        <tr>
          <th>Car</th>
          <th>Category</th>
          <th>Price/Day</th>
          <th>Bookings</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($cars as $car): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:12px;">
              <?php if ($car['img']): ?>
              <img src="<?= SITE_URL . '/' . ltrim($car['img'],'/') ?>" style="width:70px;height:50px;object-fit:cover;border-radius:8px;" onerror="this.style.display='none'">
              <?php else: ?>
              <div style="width:70px;height:50px;background:#f0fdf4;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#16a34a;"><i class="fas fa-car"></i></div>
              <?php endif; ?>
              <div>
                <div style="font-weight:700;font-size:.88rem;"><?= clean($car['name']) ?></div>
                <div style="color:#6b7280;font-size:.75rem;"><?= clean($car['brand']) ?> • <?= $car['year'] ?> • <?= clean($car['fuel_type']) ?></div>
                <div style="color:#6b7280;font-size:.72rem;"><?= clean($car['transmission']) ?> • <?= $car['seats'] ?> Seats</div>
              </div>
            </div>
          </td>
          <td style="font-size:.82rem;"><?= clean($car['cat_name']) ?></td>
          <td style="font-weight:700;color:#16a34a;"><?= formatCurrency($car['price_per_day']) ?></td>
          <td>
            <div style="font-weight:700;"><?= $car['total_bk'] ?> total</div>
            <?php if ($car['active_bk'] > 0): ?>
            <div style="color:#d97706;font-size:.75rem;"><?= $car['active_bk'] ?> active</div>
            <?php endif; ?>
          </td>
          <td><?= getStatusBadge($car['status']) ?></td>
          <td>
            <div style="display:flex;gap:5px;flex-wrap:wrap;">
              <a href="car-edit.php?id=<?= $car['id'] ?>" class="btn-g sm amber"><i class="fas fa-edit"></i></a>
              <a href="<?= SITE_URL ?>/car-detail.php?id=<?= $car['id'] ?>" target="_blank" class="btn-g sm blue"><i class="fas fa-eye"></i></a>
              <a href="cars.php?toggle=1&id=<?= $car['id'] ?>" class="btn-g sm" style="background:<?= $car['status']==='available'?'#6b7280':'#16a34a' ?>;" title="<?= $car['status']==='available'?'Deactivate':'Activate' ?>">
                <i class="fas fa-<?= $car['status']==='available'?'pause':'play' ?>"></i>
              </a>
              <?php if ($car['total_bk'] == 0): ?>
              <a href="cars.php?delete=1&id=<?= $car['id'] ?>" class="btn-g sm red" onclick="return confirm('Delete this car permanently?')"><i class="fas fa-trash"></i></a>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
