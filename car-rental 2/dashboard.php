<?php
$pageTitle = 'My Dashboard';
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();
$db = getDB();

$userId = $_SESSION['user_id'];
$tab    = isset($_GET['tab']) ? clean($_GET['tab']) : 'bookings';

// Profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name  = clean($_POST['name']  ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $db->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $userId]);
    $_SESSION['user_name'] = $name;
    setFlash('Profile updated!', 'success');
    header('Location: dashboard.php?tab=profile'); exit;
}

// Cancel booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $bId = (int)$_POST['booking_id'];
    $db->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'")->execute([$bId, $userId]);
    setFlash('Booking cancelled.', 'info');
    header('Location: dashboard.php'); exit;
}

// Submit review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $carId   = (int)$_POST['car_id'];
    $bkId    = (int)$_POST['booking_id'];
    $rating  = max(1, min(5, (int)$_POST['rating']));
    $comment = clean($_POST['comment'] ?? '');
    // Check already reviewed
    $already = $db->prepare("SELECT id FROM reviews WHERE user_id=? AND booking_id=?");
    $already->execute([$userId, $bkId]);
    if (!$already->fetch()) {
        $db->prepare("INSERT INTO reviews (car_id,user_id,booking_id,rating,comment) VALUES (?,?,?,?,?)")->execute([$carId, $userId, $bkId, $rating, $comment]);
        $db->prepare("UPDATE cars SET rating=ROUND((SELECT AVG(rating) FROM reviews WHERE car_id=?),2), total_reviews=(SELECT COUNT(*) FROM reviews WHERE car_id=?) WHERE id=?")->execute([$carId,$carId,$carId]);
        setFlash('Review submitted! Thank you.', 'success');
    } else {
        setFlash('You already reviewed this booking.', 'error');
    }
    header('Location: dashboard.php?tab=bookings'); exit;
}

$user     = $db->prepare("SELECT * FROM users WHERE id=?");
$user->execute([$userId]);
$user     = $user->fetch();

$bookings = $db->prepare("SELECT b.*, c.name as car_name, c.brand, c.id as car_id_val, (SELECT image_path FROM car_images WHERE car_id=c.id AND is_primary=1 LIMIT 1) as car_image, (SELECT id FROM reviews WHERE user_id=? AND booking_id=b.id LIMIT 1) as reviewed FROM bookings b JOIN cars c ON b.car_id=c.id WHERE b.user_id=? ORDER BY b.created_at DESC");
$bookings->execute([$userId, $userId]);
$bookings = $bookings->fetchAll();

$myReviews = $db->prepare("SELECT r.*, c.name as car_name FROM reviews r JOIN cars c ON r.car_id=c.id WHERE r.user_id=? ORDER BY r.created_at DESC");
$myReviews->execute([$userId]);
$myReviews = $myReviews->fetchAll();

$totalBookings  = count($bookings);
$completedTrips = count(array_filter($bookings, fn($b) => $b['status'] === 'completed'));
$totalSpent     = array_sum(array_column(array_filter($bookings, fn($b) => $b['status'] !== 'cancelled'), 'total_amount'));

require_once 'includes/header.php';
?>

<div class="dashboard-page">
  <div class="container">
    <!-- Header -->
    <div class="dash-header">
      <div class="dash-avatar"><?= strtoupper($user['name'][0]) ?></div>
      <div class="flex-grow-1">
        <h4>Hello, <?= clean($user['name']) ?>! 👋</h4>
        <p><?= clean($user['email']) ?> • Member since <?= formatDate($user['created_at']) ?></p>
        <div class="d-flex gap-4 mt-3 flex-wrap">
          <div><span style="font-size:1.5rem;font-weight:800;display:block;"><?= $totalBookings ?></span><span style="font-size:.78rem;opacity:.7;">Total Bookings</span></div>
          <div><span style="font-size:1.5rem;font-weight:800;display:block;"><?= $completedTrips ?></span><span style="font-size:.78rem;opacity:.7;">Trips Done</span></div>
          <div><span style="font-size:1.5rem;font-weight:800;display:block;"><?= formatCurrency($totalSpent) ?></span><span style="font-size:.78rem;opacity:.7;">Total Spent</span></div>
        </div>
      </div>
      <a href="<?= SITE_URL ?>/cars.php" class="btn-white-outline d-none d-md-inline-flex" style="padding:10px 20px;">
        <i class="fas fa-plus me-2"></i>New Booking
      </a>
    </div>

    <!-- Tabs -->
    <ul class="nav dash-tabs mb-4">
      <li class="nav-item"><a class="nav-link <?= $tab==='bookings'?'active':'' ?>" href="?tab=bookings"><i class="fas fa-calendar-check me-1"></i>My Bookings</a></li>
      <li class="nav-item"><a class="nav-link <?= $tab==='profile'?'active':'' ?>" href="?tab=profile"><i class="fas fa-user me-1"></i>My Profile</a></li>
      <li class="nav-item"><a class="nav-link <?= $tab==='reviews'?'active':'' ?>" href="?tab=reviews"><i class="fas fa-star me-1"></i>My Reviews</a></li>
    </ul>

    <!-- BOOKINGS TAB -->
    <?php if ($tab === 'bookings'): ?>
    <?php if (empty($bookings)): ?>
    <div class="no-results card-white">
      <i class="fas fa-calendar-times"></i>
      <h5>No Bookings Yet</h5>
      <p>Start your journey by booking a car!</p>
      <a href="<?= SITE_URL ?>/cars.php" class="btn-green mt-3">Browse Cars</a>
    </div>
    <?php else: ?>
    <?php foreach ($bookings as $b): ?>
    <div class="booking-row">
      <?php if ($b['car_image']): ?>
      <img class="booking-row-img" src="<?= SITE_URL . '/' . ltrim($b['car_image'], '/') ?>" alt="<?= clean($b['car_name']) ?>" onerror="this.style.display='none'">
      <?php endif; ?>
      <div class="flex-grow-1">
        <div style="font-weight:700;font-size:1rem;"><?= clean($b['car_name']) ?></div>
        <div style="color:#6b7280;font-size:.82rem;"><?= clean($b['brand']) ?> • Code: <strong style="color:#16a34a;"><?= clean($b['booking_code']) ?></strong></div>
        <div style="color:#4b5563;font-size:.83rem;margin-top:4px;">
          <i class="fas fa-calendar me-1" style="color:#16a34a;"></i><?= formatDate($b['start_date']) ?> → <?= formatDate($b['end_date']) ?>
          <span class="ms-3"><i class="fas fa-clock me-1" style="color:#16a34a;"></i><?= $b['total_days'] ?> day<?= $b['total_days']>1?'s':'' ?></span>
        </div>
        <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
          <a href="<?= SITE_URL ?>/bill.php?id=<?= $b['id'] ?>" target="_blank" class="btn-green" style="font-size:.75rem;padding:5px 12px;background:#2563eb;"><i class="fas fa-file-invoice me-1"></i>View Bill</a>
          <?php if ($b['status'] === 'completed' && !$b['reviewed']): ?>
          <button onclick="document.getElementById('reviewModal<?= $b['id'] ?>').style.display='flex'" class="btn-green" style="font-size:.75rem;padding:5px 12px;background:#f59e0b;"><i class="fas fa-star me-1"></i>Write Review</button>
          <?php endif; ?>
        </div>
      </div>
      <div class="text-end">
        <div style="font-weight:800;color:#16a34a;font-size:1.05rem;"><?= formatCurrency($b['total_amount']) ?></div>
        <div class="mt-1"><?= getStatusBadge($b['status']) ?></div>
        <?php if ($b['status'] === 'pending'): ?>
        <form method="POST" class="mt-2" onsubmit="return confirm('Cancel this booking?')">
          <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
          <input type="hidden" name="cancel_booking" value="1">
          <button type="submit" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;border-radius:6px;font-size:.75rem;padding:4px 12px;cursor:pointer;">Cancel</button>
        </form>
        <?php endif; ?>
      </div>
    </div>

    <!-- Review Modal -->
    <?php if ($b['status'] === 'completed' && !$b['reviewed']): ?>
    <div id="reviewModal<?= $b['id'] ?>" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center;padding:20px;">
      <div style="background:white;border-radius:16px;padding:28px;max-width:440px;width:100%;">
        <h5 style="font-weight:700;margin-bottom:4px;">Review: <?= clean($b['car_name']) ?></h5>
        <p style="color:#6b7280;font-size:.85rem;margin-bottom:18px;">Share your experience</p>
        <form method="POST">
          <input type="hidden" name="submit_review" value="1">
          <input type="hidden" name="car_id" value="<?= $b['car_id_val'] ?>">
          <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
          <div class="mb-3">
            <label class="form-label">Rating</label>
            <select name="rating" class="form-select">
              <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
              <option value="4">⭐⭐⭐⭐ Good</option>
              <option value="3">⭐⭐⭐ Average</option>
              <option value="2">⭐⭐ Poor</option>
              <option value="1">⭐ Terrible</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Your Review</label>
            <textarea name="comment" class="form-control" rows="3" placeholder="Tell others about your experience..."></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn-green" style="flex:1;justify-content:center;"><i class="fas fa-paper-plane me-1"></i>Submit</button>
            <button type="button" onclick="document.getElementById('reviewModal<?= $b['id'] ?>').style.display='none'" class="btn-green-outline" style="padding:10px 18px;">Cancel</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- PROFILE TAB -->
    <?php elseif ($tab === 'profile'): ?>
    <div class="booking-card" style="max-width:580px;">
      <h5 style="font-weight:700;margin-bottom:22px;">Edit Profile</h5>
      <form method="POST">
        <input type="hidden" name="update_profile" value="1">
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?= clean($user['name']) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" class="form-control" value="<?= clean($user['email']) ?>" disabled style="opacity:.6;">
          <div style="color:#6b7280;font-size:.75rem;margin-top:4px;">Email cannot be changed</div>
        </div>
        <div class="mb-4">
          <label class="form-label">Phone Number</label>
          <div class="input-group">
            <span class="input-group-text">+91</span>
            <input type="tel" name="phone" class="form-control" value="<?= clean($user['phone'] ?? '') ?>" maxlength="10">
          </div>
        </div>
        <button type="submit" class="btn-green"><i class="fas fa-save me-2"></i>Save Changes</button>
      </form>
    </div>

    <!-- REVIEWS TAB -->
    <?php elseif ($tab === 'reviews'): ?>
    <?php if (empty($myReviews)): ?>
    <div class="no-results card-white"><i class="fas fa-star"></i><h5>No Reviews Yet</h5><p>Complete a trip and share your experience!</p></div>
    <?php else: ?>
    <?php foreach ($myReviews as $rev): ?>
    <div class="review-card" style="margin-bottom:12px;">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div style="font-weight:700;"><?= clean($rev['car_name']) ?></div>
          <div class="mt-1"><?= starRating($rev['rating']) ?></div>
        </div>
        <div style="color:#9ca3af;font-size:.8rem;"><?= formatDate($rev['created_at']) ?></div>
      </div>
      <p style="color:#4b5563;font-size:.88rem;margin-top:10px;margin-bottom:0;"><?= clean($rev['comment']) ?></p>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
