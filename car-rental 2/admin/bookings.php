<?php
$pageTitle = 'Bookings';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

// Handle status change
if (isset($_GET['action']) && isset($_GET['id'])) {
    $bId    = (int)$_GET['id'];
    $action = clean($_GET['action']);
    // Verify booking belongs to this admin's car
    $chk = $db->prepare("SELECT b.id FROM bookings b JOIN cars c ON b.car_id=c.id WHERE b.id=? AND c.admin_id=?");
    $chk->execute([$bId, $_SESSION['user_id']]);
    if ($chk->fetch()) {
        $statusMap = ['confirm'=>'confirmed','active'=>'active','complete'=>'completed','cancel'=>'cancelled'];
        if (isset($statusMap[$action])) {
            $db->prepare("UPDATE bookings SET status=? WHERE id=?")->execute([$statusMap[$action], $bId]);
            if ($action === 'confirm') {
                $db->prepare("UPDATE payments SET status='paid' WHERE booking_id=?")->execute([$bId]);
            }
            setFlash('Booking updated!', 'success');
        }
    }
    header('Location: bookings.php'); exit;
}

$filter = clean($_GET['filter'] ?? 'all');
$where  = ['c.admin_id = ?'];
$params = [$_SESSION['user_id']];
if ($filter !== 'all') { $where[] = "b.status = ?"; $params[] = $filter; }

$bookings = $db->prepare("
    SELECT b.*, c.name as car_name, c.brand, c.whatsapp_number, c.contact_phone,
           u.name as user_name, u.email as user_email, u.phone as user_phone,
           p.payment_method, p.status as pay_status
    FROM bookings b
    JOIN cars c ON b.car_id = c.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN payments p ON p.booking_id = b.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY b.created_at DESC
");
$bookings->execute($params);
$bookings = $bookings->fetchAll();

require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
  <div>
    <h5 style="font-weight:700;margin:0;">Bookings</h5>
    <p style="color:#6b7280;font-size:.82rem;margin:0;"><?= count($bookings) ?> booking<?= count($bookings)!=1?'s':'' ?></p>
  </div>
  <div style="display:flex;gap:6px;flex-wrap:wrap;">
    <?php foreach (['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','active'=>'Active','completed'=>'Completed','cancelled'=>'Cancelled'] as $k=>$v): ?>
    <a href="?filter=<?= $k ?>" class="btn-g sm <?= $filter===$k?'':'outline' ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php if (empty($bookings)): ?>
<div style="text-align:center;padding:60px;background:white;border-radius:14px;border:1px solid #e5e7eb;">
  <i class="fas fa-calendar-times" style="font-size:3rem;color:#9ca3af;margin-bottom:16px;display:block;"></i>
  <h5>No bookings found</h5>
</div>
<?php else: ?>
<div class="admin-table-wrap">
  <div style="overflow-x:auto;">
    <table class="atbl">
      <thead>
        <tr><th>Code</th><th>Car</th><th>Customer</th><th>Dates</th><th>Amount</th><th>Payment</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td style="font-weight:700;color:#16a34a;font-size:.82rem;"><?= clean($b['booking_code']) ?></td>
          <td style="font-weight:600;font-size:.85rem;"><?= clean($b['car_name']) ?><br><span style="color:#6b7280;font-size:.75rem;"><?= clean($b['brand']) ?></span></td>
          <td>
            <div style="font-weight:600;font-size:.85rem;"><?= clean($b['user_name']) ?></div>
            <div style="color:#6b7280;font-size:.75rem;"><?= clean($b['user_email']) ?></div>
            <div style="margin-top:5px;display:flex;gap:4px;">
              <?php $cPhone = $b['user_phone'] ?: $b['driver_phone']; ?>
              <?php if ($cPhone): ?>
              <a href="tel:<?= preg_replace('/[^0-9+]/','',$cPhone) ?>" class="btn-g sm blue" style="padding:3px 8px;" title="Call customer"><i class="fas fa-phone"></i></a>
              <a href="<?= whatsappUrl($cPhone, 'Hi ' . $b['user_name'] . '! Regarding your DriveEase booking ' . $b['booking_code'] . ' for ' . $b['car_name'] . '.') ?>" target="_blank" class="btn-g sm" style="padding:3px 8px;background:#25d366;" title="WhatsApp customer"><i class="fab fa-whatsapp"></i></a>
              <?php endif; ?>
            </div>
          </td>
          <td style="font-size:.8rem;">
            <div><i class="fas fa-calendar me-1" style="color:#16a34a;"></i><?= formatDate($b['start_date']) ?></div>
            <div><i class="fas fa-calendar-check me-1" style="color:#16a34a;"></i><?= formatDate($b['end_date']) ?></div>
            <div style="color:#6b7280;margin-top:2px;"><?= $b['total_days'] ?> day<?= $b['total_days']>1?'s':'' ?></div>
          </td>
          <td style="font-weight:700;color:#16a34a;"><?= formatCurrency($b['total_amount']) ?></td>
          <td><?= getStatusBadge($b['payment_method'] ?? 'cash') ?><br><span style="font-size:.72rem;color:#6b7280;"><?= getStatusBadge($b['pay_status'] ?? 'pending') ?></span></td>
          <td><?= getStatusBadge($b['status']) ?></td>
          <td>
            <div style="display:flex;gap:4px;flex-direction:column;">
              <?php if ($b['status'] === 'pending'): ?>
              <a href="?action=confirm&id=<?= $b['id'] ?>" class="btn-g sm" onclick="return confirm('Confirm this booking?')"><i class="fas fa-check me-1"></i>Confirm</a>
              <a href="?action=cancel&id=<?= $b['id'] ?>" class="btn-g sm red" onclick="return confirm('Cancel this booking?')"><i class="fas fa-times me-1"></i>Cancel</a>
              <?php elseif ($b['status'] === 'confirmed'): ?>
              <a href="?action=active&id=<?= $b['id'] ?>" class="btn-g sm blue">Mark Active</a>
              <?php elseif ($b['status'] === 'active'): ?>
              <a href="?action=complete&id=<?= $b['id'] ?>" class="btn-g sm amber" onclick="return confirm('Mark as completed?')">Complete</a>
              <?php endif; ?>
              <a href="<?= SITE_URL ?>/bill.php?id=<?= $b['id'] ?>" target="_blank" class="btn-g sm outline" style="font-size:.72rem;"><i class="fas fa-file-invoice me-1"></i>Bill</a>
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
