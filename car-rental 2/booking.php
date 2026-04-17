<?php
$pageTitle = 'Book a Car';
// require_once 'includes/db.php';
require_once(__DIR__ . '/db.php');
require_once 'includes/functions.php';
requireLogin();
$db = getDB();

$carId     = isset($_GET['car_id'])    ? (int)$_GET['car_id']      : 0;
$startDate = isset($_GET['start_date']) ? clean($_GET['start_date']) : '';
$endDate   = isset($_GET['end_date'])   ? clean($_GET['end_date'])   : '';

if (!$carId) { header('Location: ' . SITE_URL . '/cars.php'); exit; }

$carStmt = $db->prepare("SELECT c.*, (SELECT image_path FROM car_images WHERE car_id=c.id AND is_primary=1 LIMIT 1) as image FROM cars c WHERE c.id=? AND c.status='available'");
$carStmt->execute([$carId]);
$car = $carStmt->fetch();
if (!$car) { setFlash('Car not available.', 'error'); header('Location: ' . SITE_URL . '/cars.php'); exit; }

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sDate       = clean($_POST['start_date']       ?? '');
    $eDate       = clean($_POST['end_date']         ?? '');
    $pickup      = clean($_POST['pickup_location']  ?? '');
    $dropoff     = clean($_POST['dropoff_location'] ?? $pickup);
    $driverName  = clean($_POST['driver_name']      ?? '');
    $driverPhone = clean($_POST['driver_phone']     ?? '');
    $driverLic   = clean($_POST['driver_license']   ?? '');
    $payMethod   = clean($_POST['payment_method']   ?? 'cash');
    $notes       = clean($_POST['notes']            ?? '');

    if (!$sDate || !$eDate)                                                    $errors[] = 'Please select valid dates.';
    elseif (new DateTime($sDate) >= new DateTime($eDate))                      $errors[] = 'Return date must be after pickup date.';
    if (!$pickup)                                                              $errors[] = 'Pickup location is required.';
    if (!$driverName)                                                          $errors[] = 'Driver name is required.';
    if (!$driverPhone || !preg_match('/^[6-9][0-9]{9}$/', $driverPhone))      $errors[] = 'Enter a valid 10-digit Indian mobile number.';
    if (!$driverLic)                                                           $errors[] = 'Driving license number is required.';

    if (empty($errors)) {
        // Check availability
        $avStmt = $db->prepare("SELECT COUNT(*) FROM bookings WHERE car_id=? AND status IN ('pending','confirmed','active') AND NOT (end_date <= ? OR start_date >= ?)");
        $avStmt->execute([$carId, $sDate, $eDate]);
        if ($avStmt->fetchColumn() > 0) {
            $errors[] = 'Car not available for selected dates. Please choose different dates.';
        }
    }

    if (empty($errors)) {
        $days  = daysDiff($sDate, $eDate);
        $total = $days * $car['price_per_day'];
        $code  = generateBookingCode();

        $bookStmt = $db->prepare("INSERT INTO bookings (booking_code,user_id,car_id,start_date,end_date,total_days,price_per_day,total_amount,pickup_location,dropoff_location,driver_name,driver_phone,driver_license,payment_method,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $bookStmt->execute([$code, $_SESSION['user_id'], $carId, $sDate, $eDate, $days, $car['price_per_day'], $total, $pickup, $dropoff, $driverName, $driverPhone, $driverLic, $payMethod, $notes]);
        $bookingId = $db->lastInsertId();

       $db->prepare("INSERT INTO payments (booking_id,amount,payment_method,status) VALUES (?,?,?,'pending')")->execute([$bookingId, $total, $payMethod]);

// UPI selected? → QR page pe bhejo
if ($payMethod === 'upi') {
    $carNameEnc = urlencode($car['name']);
    header("Location: " . SITE_URL . "/upi-payment.php?amount={$total}&booking_id={$bookingId}&car_name={$carNameEnc}&tax=0&base={$total}");
    exit;
}

// Other payment methods → normal confirm page
setFlash('Booking confirmed! Code: ' . $code, 'success');
header("Location: http://localhost/car-rental/includes/upi-payment.php?amount={$total}&booking_id={$bookingId}&car_name={$carNameEnc}");
exit;
    }

    $startDate = $sDate;
    $endDate   = $eDate;
}

$days  = ($startDate && $endDate) ? daysDiff($startDate, $endDate) : 1;
$total = $days * $car['price_per_day'];

require_once 'includes/header.php';
?>

<div class="container py-5">
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/cars.php">Cars</a></li>
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/car-detail.php?id=<?= $carId ?>"><?= clean($car['name']) ?></a></li>
      <li class="breadcrumb-item active">Book</li>
    </ol>
  </nav>

  <h1 style="font-size:1.8rem;font-weight:800;margin-bottom:28px;">Complete Your <span style="color:var(--green);">Booking</span></h1>

  <?php if (!empty($errors)): ?>
  <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:16px;margin-bottom:22px;">
    <?php foreach ($errors as $err): ?>
    <div style="color:#dc2626;font-size:.88rem;margin-bottom:3px;"><i class="fas fa-exclamation-circle me-1"></i><?= $err ?></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <form method="POST">
    <div class="row g-4">
      <div class="col-lg-8">

        <div class="booking-card">
          <h6 style="font-weight:700;margin-bottom:18px;color:var(--green);"><span style="background:var(--green);color:white;width:24px;height:24px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;margin-right:8px;">1</span>Dates & Location</h6>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Pickup Date <span style="color:#dc2626;">*</span></label>
              <input type="text" id="start_date" name="start_date" class="form-control" required value="<?= $startDate ?>" placeholder="YYYY-MM-DD">
            </div>
            <div class="col-md-6">
              <label class="form-label">Return Date <span style="color:#dc2626;">*</span></label>
              <input type="text" id="end_date" name="end_date" class="form-control" required value="<?= $endDate ?>" placeholder="YYYY-MM-DD">
            </div>
            <div class="col-md-6">
              <label class="form-label">Pickup Location <span style="color:#dc2626;">*</span></label>
              <input type="text" name="pickup_location" class="form-control" required placeholder="e.g., Pune Airport, FC Road">
            </div>
            <div class="col-md-6">
              <label class="form-label">Drop-off Location</label>
              <input type="text" name="dropoff_location" class="form-control" placeholder="Same as pickup (default)">
            </div>
          </div>
        </div>

        <div class="booking-card">
          <h6 style="font-weight:700;margin-bottom:18px;color:var(--green);"><span style="background:var(--green);color:white;width:24px;height:24px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;margin-right:8px;">2</span>Driver Details</h6>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Driver Full Name <span style="color:#dc2626;">*</span></label>
              <input type="text" name="driver_name" class="form-control" required value="<?= clean($_SESSION['user_name']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Driver Phone <span style="color:#dc2626;">*</span></label>
              <div class="input-group">
                <span class="input-group-text">+91</span>
                <input type="tel" name="driver_phone" class="form-control" required placeholder="10-digit mobile" maxlength="10" pattern="[6-9][0-9]{9}">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Driving License No. <span style="color:#dc2626;">*</span></label>
              <input type="text" name="driver_license" class="form-control" required placeholder="e.g., MH12DL12345">
            </div>
            <div class="col-md-6">
              <label class="form-label">Additional Notes</label>
              <input type="text" name="notes" class="form-control" placeholder="Any special requests...">
            </div>
          </div>
        </div>

        <div class="booking-card">
          <h6 style="font-weight:700;margin-bottom:18px;color:var(--green);"><span style="background:var(--green);color:white;width:24px;height:24px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;margin-right:8px;">3</span>Payment Method</h6>
          <div class="row g-3">
            <?php
            $payMethods = [
              'cash'       => ['icon' => 'fa-money-bill-wave', 'label' => 'Cash on Pickup',   'desc' => 'Pay in cash when you collect the car'],
              'upi'        => ['icon' => 'fa-mobile-alt',      'label' => 'UPI Payment',       'desc' => 'Google Pay, PhonePe, Paytm, etc.'],
              'card'       => ['icon' => 'fa-credit-card',     'label' => 'Credit/Debit Card', 'desc' => 'Visa, Mastercard, RuPay'],
              'netbanking' => ['icon' => 'fa-university',      'label' => 'Net Banking',       'desc' => 'All major Indian banks'],
            ];
            foreach ($payMethods as $key => $pm): ?>
            <div class="col-md-6">
              <label style="cursor:pointer;display:block;">
                <input type="radio" name="payment_method" value="<?= $key ?>" <?= $key === 'cash' ? 'checked' : '' ?> class="d-none pay-radio">
                <div class="pay-option" style="background:#f9fafb;border:2px solid #e5e7eb;border-radius:var(--radius);padding:14px;display:flex;align-items:center;gap:12px;transition:var(--transition);">
                  <div style="width:40px;height:40px;background:#f0fdf4;border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--green);font-size:1rem;">
                    <i class="fas <?= $pm['icon'] ?>"></i>
                  </div>
                  <div>
                    <div style="font-weight:600;font-size:.88rem;"><?= $pm['label'] ?></div>
                    <div style="color:#6b7280;font-size:.75rem;"><?= $pm['desc'] ?></div>
                  </div>
                </div>
              </label>
            </div>
            <?php endforeach; ?>
          </div>
          <div style="margin-top:14px;padding:12px;background:#f0fdf4;border-radius:8px;font-size:.8rem;color:#15803d;">
            <i class="fas fa-info-circle me-1"></i><strong>Online payment gateway</strong> will be integrated soon. Currently select your preferred mode.
          </div>
        </div>

        <button type="submit" class="btn-green w-100 justify-content-center" style="padding:14px;font-size:1rem;" data-submit-btn>
          <i class="fas fa-check-circle me-2"></i>Confirm Booking — <?= formatCurrency($total) ?>
        </button>
      </div>

      <!-- Summary -->
      <div class="col-lg-4">
        <div class="booking-card" style="position:sticky;top:80px;">
          <h6 style="font-weight:700;margin-bottom:16px;">Order Summary</h6>
          <?php $img = $car['image'] ? SITE_URL . '/' . ltrim($car['image'], '/') : ''; ?>
          <?php if ($img): ?>
          <img src="<?= clean($img) ?>" alt="<?= clean($car['name']) ?>" style="width:100%;height:130px;object-fit:cover;border-radius:var(--radius);margin-bottom:14px;" onerror="this.style.display='none'">
          <?php endif; ?>
          <div style="font-weight:700;font-size:1rem;"><?= clean($car['name']) ?></div>
          <div style="color:#6b7280;font-size:.82rem;margin-bottom:14px;"><?= clean($car['brand']) ?> • <?= $car['year'] ?> • <?= clean($car['transmission']) ?></div>

          <div>
            <div class="booking-summary-row"><span>Price/Day</span><span style="font-weight:600;"><?= formatCurrency($car['price_per_day']) ?></span></div>
            <div class="booking-summary-row"><span>Duration</span><span id="summary_days"><?= $days ?> day<?= $days > 1 ? 's' : '' ?></span></div>
            <div class="booking-summary-row"><span>Pickup</span><span id="s_pickup"><?= $startDate ? formatDate($startDate) : '—' ?></span></div>
            <div class="booking-summary-row"><span>Return</span><span id="s_return"><?= $endDate ? formatDate($endDate) : '—' ?></span></div>
            <div class="booking-summary-row"><span>Total Amount</span><span id="total_calc" style="color:var(--green);font-weight:800;"><?= formatCurrency($total) ?></span></div>
          </div>
          <input type="hidden" id="price_per_day" value="<?= $car['price_per_day'] ?>">
          <input type="hidden" id="total_amount_hidden" value="<?= $total ?>">

          <div style="margin-top:14px;padding:12px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;font-size:.78rem;">
            <div style="color:#16a34a;font-weight:600;"><i class="fas fa-shield-alt me-1"></i>Booking Protection</div>
            <div style="color:#4b5563;margin-top:3px;">Free cancellation up to 24 hours before pickup</div>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<?php require_once 'includes/footer.php'; ?>
