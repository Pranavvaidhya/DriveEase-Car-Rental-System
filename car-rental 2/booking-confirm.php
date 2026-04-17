<?php
$pageTitle = 'Booking Confirmed';
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();
$db = getDB();

$bookingId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $db->prepare("
    SELECT b.*, c.name as car_name, c.brand, c.transmission, c.fuel_type, c.seats, c.year,
           c.whatsapp_number, c.contact_phone,
           (SELECT image_path FROM car_images WHERE car_id=c.id AND is_primary=1 LIMIT 1) as car_image,
           p.payment_method, p.status as payment_status,
           u.name as user_name, u.email as user_email, u.phone as user_phone
    FROM bookings b
    JOIN cars c ON b.car_id = c.id
    LEFT JOIN payments p ON p.booking_id = b.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id=? AND b.user_id=?
");
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$b = $stmt->fetch();
if (!$b) { header('Location: ' . SITE_URL . '/dashboard.php'); exit; }

require_once 'includes/header.php';
?>

<div class="container py-5">
  <div style="max-width:720px;margin:0 auto;">

    <div class="text-center mb-5">
      <div class="confirm-icon"><i class="fas fa-check"></i></div>
      <h1 style="font-size:2rem;font-weight:800;margin-bottom:8px;">Booking <span style="color:var(--green);">Confirmed!</span></h1>
      <p style="color:#4b5563;">Your car rental has been successfully booked. We'll confirm within 2 hours.</p>
      <div class="booking-code"><?= clean($b['booking_code']) ?></div>
      <div style="color:#9ca3af;font-size:.82rem;margin-top:4px;">Save this booking code for reference</div>
    </div>

    <!-- Car Card -->
    <div class="booking-card mb-4">
      <div class="row g-0">
        <?php if ($b['car_image']): ?>
        <div class="col-md-4">
          <img src="<?= SITE_URL . '/' . ltrim($b['car_image'], '/') ?>" alt="<?= clean($b['car_name']) ?>"
               style="width:100%;height:150px;object-fit:cover;border-radius:var(--radius-lg) 0 0 var(--radius-lg);"
               onerror="this.style.display='none'">
        </div>
        <?php endif; ?>
        <div class="col-md-8 p-3">
          <h5 style="font-weight:700;"><?= clean($b['car_name']) ?></h5>
          <p style="color:#6b7280;font-size:.85rem;margin:0;"><?= clean($b['brand']) ?> • <?= clean($b['fuel_type']) ?> • <?= clean($b['transmission']) ?></p>
          <div class="mt-3 d-flex gap-2 flex-wrap">
            <?= getStatusBadge($b['status']) ?>
            <?= getStatusBadge($b['payment_method']) ?>
          </div>

          <!-- Contact Owner Buttons -->
          <div class="d-flex gap-2 mt-3 flex-wrap">
            <?php if ($b['contact_phone']): ?>
            <a href="tel:<?= preg_replace('/[^0-9+]/','',$b['contact_phone']) ?>" class="btn-green" style="background:#2563eb;font-size:.8rem;padding:7px 14px;">
              <i class="fas fa-phone me-1"></i>Call Owner
            </a>
            <?php endif; ?>
            <?php if ($b['whatsapp_number']): ?>
            <?php $waMsg = urlencode("Hi! I booked your " . $b['car_name'] . ". My booking code is " . $b['booking_code'] . ". Please confirm details."); ?>
            <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$b['whatsapp_number']) ?>?text=<?= $waMsg ?>"
               target="_blank" class="btn-green" style="background:#25d366;font-size:.8rem;padding:7px 14px;">
              <i class="fab fa-whatsapp me-1"></i>WhatsApp Owner
            </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="booking-card mb-4">
      <h6 style="font-weight:700;margin-bottom:18px;color:var(--green);"><i class="fas fa-calendar me-2"></i>Trip Details</h6>
      <div class="row g-3">
        <?php $details = [
          ['label'=>'Pickup Date',      'value'=>formatDate($b['start_date'])],
          ['label'=>'Return Date',      'value'=>formatDate($b['end_date'])],
          ['label'=>'Duration',         'value'=>$b['total_days'].' Day'.($b['total_days']>1?'s':'')],
          ['label'=>'Pickup Location',  'value'=>$b['pickup_location']],
          ['label'=>'Driver Name',      'value'=>$b['driver_name']],
          ['label'=>'Driver Phone',     'value'=>'+91 '.$b['driver_phone']],
          ['label'=>'Driver License',   'value'=>$b['driver_license']],
          ['label'=>'Booked By',        'value'=>$b['user_name'].' ('.$b['user_email'].')'],
        ]; foreach($details as $d): ?>
        <div class="col-6">
          <div style="color:#9ca3af;font-size:.72rem;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;"><?= $d['label'] ?></div>
          <div style="font-weight:600;font-size:.9rem;"><?= clean($d['value']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="booking-card mb-4">
      <h6 style="font-weight:700;margin-bottom:16px;color:var(--green);"><i class="fas fa-rupee-sign me-2"></i>Payment Summary</h6>
      <div>
        <div class="booking-summary-row"><span>Price per Day</span><span><?= formatCurrency($b['price_per_day']) ?></span></div>
        <div class="booking-summary-row"><span>Number of Days</span><span><?= $b['total_days'] ?></span></div>
        <div class="booking-summary-row"><span>Payment Method</span><span><?= ucfirst($b['payment_method']) ?></span></div>
        <div class="booking-summary-row"><span>Total Amount</span><span style="color:var(--green);font-size:1.1rem;"><?= formatCurrency($b['total_amount']) ?></span></div>
      </div>
    </div>

    <!-- Actions -->
    <div class="d-flex gap-3 justify-content-center flex-wrap">
      <a href="<?= SITE_URL ?>/dashboard.php" class="btn-green"><i class="fas fa-user-circle me-2"></i>My Bookings</a>
      <a href="<?= SITE_URL ?>/bill.php?id=<?= $b['id'] ?>" target="_blank" class="btn-green" style="background:#2563eb;"><i class="fas fa-file-invoice me-2"></i>View Bill</a>
      <a href="<?= SITE_URL ?>/cars.php" class="btn-green-outline"><i class="fas fa-car me-2"></i>Browse More Cars</a>
    </div>

    <div class="text-center mt-4 p-4" style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;">
      <i class="fas fa-info-circle" style="color:#2563eb;margin-right:8px;"></i>
      <span style="color:#1e40af;font-size:.88rem;">Our team will contact you within 2 hours. Urgent? Call <strong><?= getSetting('site_phone','+91 98765 43210') ?></strong></span>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
