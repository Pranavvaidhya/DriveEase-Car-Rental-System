<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
$db = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header('Location: ' . SITE_URL . '/cars.php'); exit; }

$carStmt = $db->prepare("SELECT c.*, cat.name as category_name FROM cars c LEFT JOIN categories cat ON c.category_id=cat.id WHERE c.id=?");
$carStmt->execute([$id]);
$car = $carStmt->fetch();
if (!$car) { header('Location: ' . SITE_URL . '/cars.php'); exit; }

$images   = getCarImages($id, $db);
$revStmt  = $db->prepare("SELECT r.*, u.name as user_name FROM reviews r JOIN users u ON r.user_id=u.id WHERE r.car_id=? ORDER BY r.created_at DESC LIMIT 5");
$revStmt->execute([$id]);
$reviews  = $revStmt->fetchAll();

$startDate = isset($_GET['start_date']) ? clean($_GET['start_date']) : '';
$endDate   = isset($_GET['end_date'])   ? clean($_GET['end_date'])   : '';
$features  = $car['features'] ? array_map('trim', explode(',', $car['features'])) : [];
$pageTitle = clean($car['name']);

require_once 'includes/header.php';
?>
<meta name="site-url" content="<?= SITE_URL ?>">

<div class="page-hero" style="padding:40px 0 30px;">
  <div class="container position-relative">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/cars.php">Cars</a></li>
        <li class="breadcrumb-item active"><?= clean($car['name']) ?></li>
      </ol>
    </nav>
  </div>
</div>

<div class="container pb-5 pt-3">
  <div class="row g-4">
    <!-- Gallery + Info -->
    <div class="col-lg-8">
      <!-- Gallery -->
      <div class="booking-card mb-4" style="padding:0;overflow:hidden;">
        <?php $firstImg = !empty($images) ? SITE_URL . '/' . ltrim($images[0]['image_path'], '/') : ''; ?>
        <img id="mainGalleryImg" src="<?= clean($firstImg) ?>" alt="<?= clean($car['name']) ?>"
             style="width:100%;height:380px;object-fit:cover;"
             onerror="this.src='https://via.placeholder.com/800x380/f0fdf4/16a34a?text=<?= urlencode($car['name']) ?>'">
        <?php if (count($images) > 1): ?>
        <div style="display:flex;gap:8px;padding:12px;overflow-x:auto;background:#f9fafb;">
          <?php foreach ($images as $i => $img): ?>
          <img class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>"
               src="<?= SITE_URL . '/' . ltrim($img['image_path'], '/') ?>"
               data-src="<?= SITE_URL . '/' . ltrim($img['image_path'], '/') ?>"
               alt="View <?= $i + 1 ?>"
               onerror="this.style.display='none'">
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="booking-card">
        <div class="d-flex flex-wrap align-items-start justify-content-between mb-3">
          <div>
            <?= getStatusBadge($car['status']) ?>
            <span style="display:inline-block;background:#f0fdf4;color:#16a34a;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;margin-left:6px;"><?= clean($car['category_name']) ?></span>
            <h1 style="font-size:1.7rem;font-weight:800;margin:8px 0 6px;"><?= clean($car['name']) ?></h1>
            <div style="display:flex;align-items:center;gap:8px;">
              <div><?= starRating($car['rating']) ?></div>
              <span style="color:#6b7280;font-size:.85rem;"><?= number_format($car['rating'], 1) ?> (<?= $car['total_reviews'] ?> reviews)</span>
            </div>
          </div>
          <div class="text-end">
            <div class="detail-price"><?= formatCurrency($car['price_per_day']) ?><small>/day</small></div>
          </div>
        </div>

        <div class="spec-grid">
          <div class="spec-item"><i class="fas fa-gas-pump"></i><div><span class="spec-label">Fuel Type</span><span class="spec-value"><?= clean($car['fuel_type']) ?></span></div></div>
          <div class="spec-item"><i class="fas fa-cog"></i><div><span class="spec-label">Transmission</span><span class="spec-value"><?= clean($car['transmission']) ?></span></div></div>
          <div class="spec-item"><i class="fas fa-users"></i><div><span class="spec-label">Seats</span><span class="spec-value"><?= $car['seats'] ?> Passengers</span></div></div>
          <div class="spec-item"><i class="fas fa-calendar-alt"></i><div><span class="spec-label">Year</span><span class="spec-value"><?= $car['year'] ?></span></div></div>
          <div class="spec-item"><i class="fas fa-palette"></i><div><span class="spec-label">Color</span><span class="spec-value"><?= clean($car['color'] ?? 'N/A') ?></span></div></div>
          <div class="spec-item"><i class="fas fa-tachometer-alt"></i><div><span class="spec-label">Mileage</span><span class="spec-value"><?= clean($car['mileage'] ?? 'N/A') ?></span></div></div>
        </div>

        <?php if ($car['description']): ?>
        <h5 style="font-weight:700;margin:20px 0 10px;">About This Car</h5>
        <p style="color:#4b5563;line-height:1.8;"><?= nl2br(clean($car['description'])) ?></p>
        <?php endif; ?>

        <?php if (!empty($features)): ?>
        <h5 style="font-weight:700;margin:20px 0 10px;">Key Features</h5>
        <div><?php foreach ($features as $f): ?><span class="feature-tag"><i class="fas fa-check"></i><?= clean(trim($f)) ?></span><?php endforeach; ?></div>
        <?php endif; ?>

        <!-- Owner Contact Info -->
        <?php if ($car['whatsapp_number'] || $car['contact_phone']): ?>
        <div style="margin-top:24px;padding:18px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:var(--radius-lg);">
          <h6 style="font-weight:700;color:#16a34a;margin-bottom:14px;"><i class="fas fa-headset me-2"></i>Contact Car Owner</h6>
          <div class="d-flex gap-3 flex-wrap">
            <?php if ($car['contact_phone']): ?>
            <a href="tel:<?= preg_replace('/[^0-9+]/','',$car['contact_phone']) ?>" class="btn-green" style="background:#2563eb;">
              <i class="fas fa-phone me-2"></i>Call Owner
            </a>
            <?php endif; ?>
            <?php if ($car['whatsapp_number']): ?>
            <?php $waMsg = urlencode("Hi! I'm interested in renting your " . $car['name'] . ". Please share availability and details."); ?>
            <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$car['whatsapp_number']) ?>?text=<?= $waMsg ?>"
               target="_blank" class="btn-green" style="background:#25d366;">
              <i class="fab fa-whatsapp me-2"></i>WhatsApp Owner
            </a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Reviews -->
      <div class="booking-card mt-4">
        <h5 style="font-weight:700;margin-bottom:20px;"><i class="fas fa-star" style="color:#f59e0b;margin-right:8px;"></i>Customer Reviews</h5>
        <?php if (empty($reviews)): ?>
          <p style="color:#9ca3af;">No reviews yet. Be the first to review!</p>
        <?php else: ?>
          <?php foreach ($reviews as $rev): ?>
          <div class="review-card">
            <div class="d-flex align-items-center gap-3 mb-2">
              <div class="reviewer-avatar"><?= strtoupper($rev['user_name'][0]) ?></div>
              <div>
                <div style="font-weight:600;"><?= clean($rev['user_name']) ?></div>
                <div style="color:#9ca3af;font-size:.78rem;"><?= formatDate($rev['created_at']) ?></div>
              </div>
              <div class="ms-auto"><?= starRating($rev['rating']) ?></div>
            </div>
            <p style="color:#4b5563;font-size:.88rem;margin:0;"><?= clean($rev['comment']) ?></p>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Booking Box -->
    <div class="col-lg-4">
      <div class="detail-info-box">
        <h5 style="font-weight:700;margin-bottom:18px;">Book This Car</h5>

        <?php if ($car['status'] !== 'available'): ?>
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#dc2626;border-radius:10px;padding:16px;">
          <i class="fas fa-times-circle me-2"></i>This car is currently unavailable.
        </div>
        <?php else: ?>

        <div class="mb-3">
          <label class="form-label"><i class="fas fa-calendar me-1 text-green"></i>Pickup Date</label>
          <input type="text" id="start_date" class="form-control" placeholder="Select date" value="<?= $startDate ?>">
        </div>
        <div class="mb-4">
          <label class="form-label"><i class="fas fa-calendar-check me-1 text-green"></i>Return Date</label>
          <input type="text" id="end_date" class="form-control" placeholder="Select date" value="<?= $endDate ?>">
        </div>

        <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:var(--radius);padding:16px;margin-bottom:18px;">
          <div class="d-flex justify-content-between mb-2" style="font-size:.88rem;color:#6b7280;">
            <span>Rate</span><span><?= formatCurrency($car['price_per_day']) ?>/day</span>
          </div>
          <div class="d-flex justify-content-between mb-2" style="font-size:.88rem;color:#6b7280;">
            <span>Duration</span><span id="summary_days">—</span>
          </div>
          <div class="d-flex justify-content-between" style="font-weight:700;font-size:1.05rem;padding-top:10px;border-top:1px solid #e5e7eb;color:#16a34a;">
            <span>Estimated Total</span><span id="total_calc">—</span>
          </div>
        </div>
        <input type="hidden" id="price_per_day" value="<?= $car['price_per_day'] ?>">

        <?php if (isLoggedIn()): ?>
        <a id="bookNowBtn" href="<?= SITE_URL ?>/booking.php?car_id=<?= $car['id'] ?>"
           data-base-url="<?= SITE_URL ?>/booking.php"
           data-car-id="<?= $car['id'] ?>"
           class="btn-green w-100 justify-content-center" style="padding:13px;">
          <i class="fas fa-car me-2"></i>Proceed to Book
        </a>
        <?php else: ?>
        <a href="<?= SITE_URL ?>/login.php" class="btn-green w-100 justify-content-center" style="padding:13px;">
          <i class="fas fa-sign-in-alt me-2"></i>Login to Book
        </a>
        <p class="text-center mt-2" style="color:#6b7280;font-size:.82rem;">
          New user? <a href="<?= SITE_URL ?>/register.php">Register free</a>
        </p>
        <?php endif; ?>

        <div class="mt-4 d-flex flex-column gap-2">
          <div style="color:#6b7280;font-size:.82rem;display:flex;align-items:center;gap:8px;"><i class="fas fa-shield-alt" style="color:#16a34a;"></i>Fully insured vehicle</div>
          <div style="color:#6b7280;font-size:.82rem;display:flex;align-items:center;gap:8px;"><i class="fas fa-undo" style="color:#16a34a;"></i>Free cancellation 24h before</div>
          <div style="color:#6b7280;font-size:.82rem;display:flex;align-items:center;gap:8px;"><i class="fas fa-headset" style="color:#16a34a;"></i>24/7 roadside assistance</div>
          <?php if ($car['pickup_city']): ?>
          <div style="color:#6b7280;font-size:.82rem;display:flex;align-items:center;gap:8px;"><i class="fas fa-map-marker-alt" style="color:#16a34a;"></i>Pickup: <?= clean($car['pickup_city']) ?></div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
