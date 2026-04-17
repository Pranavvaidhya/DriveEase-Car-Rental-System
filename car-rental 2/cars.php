<?php
$pageTitle = 'Browse Cars';
require_once 'includes/db.php';
require_once 'includes/functions.php';
$db = getDB();

$category     = isset($_GET['category'])     ? (int)$_GET['category']         : 0;
$fuel         = isset($_GET['fuel'])         ? clean($_GET['fuel'])            : '';
$transmission = isset($_GET['transmission']) ? clean($_GET['transmission'])    : '';
$maxPrice     = isset($_GET['max_price'])    ? (int)$_GET['max_price']         : 10000;
$search       = isset($_GET['search'])       ? clean($_GET['search'])          : '';
$sort         = isset($_GET['sort'])         ? clean($_GET['sort'])            : 'rating';
$startDate    = isset($_GET['start_date'])   ? clean($_GET['start_date'])      : '';
$endDate      = isset($_GET['end_date'])     ? clean($_GET['end_date'])        : '';
$page         = max(1, isset($_GET['page'])  ? (int)$_GET['page']             : 1);
$perPage      = 9;

// Build query — BUG FIX: was "$params[] = $transmission" with comma instead of semicolon
$where  = ["c.status='available'"];
$params = [];

if ($category)     { $where[] = "c.category_id=?"; $params[] = $category; }
if ($fuel)         { $where[] = "c.fuel_type=?";   $params[] = $fuel; }
if ($transmission) { $where[] = "c.transmission=?"; $params[] = $transmission; } // FIXED comma → semicolon
if ($search) {
    $where[]  = "(c.name LIKE ? OR c.brand LIKE ? OR c.model LIKE ?)";
    $params   = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
$where[]  = "c.price_per_day <= ?";
$params[] = $maxPrice;

if ($startDate && $endDate) {
    $where[]  = "c.id NOT IN (SELECT car_id FROM bookings WHERE status IN ('pending','confirmed','active') AND NOT (end_date <= ? OR start_date >= ?))";
    $params[] = $startDate;
    $params[] = $endDate;
}

$whereStr = implode(' AND ', $where);
$orderMap = [
    'price_asc'  => 'c.price_per_day ASC',
    'price_desc' => 'c.price_per_day DESC',
    'rating'     => 'c.rating DESC',
    'newest'     => 'c.created_at DESC',
    'name'       => 'c.name ASC',
];
$orderBy = $orderMap[$sort] ?? 'c.rating DESC';

$countStmt = $db->prepare("SELECT COUNT(*) FROM cars c WHERE $whereStr");
$countStmt->execute($params);
$totalCars = $countStmt->fetchColumn();

$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("
    SELECT c.*, cat.name as category_name,
           (SELECT image_path FROM car_images WHERE car_id=c.id AND is_primary=1 LIMIT 1) as image
    FROM cars c
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE $whereStr
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$cars = $stmt->fetchAll();

$allCategories = $db->query("SELECT * FROM categories ORDER BY sort_order, name")->fetchAll();
$fuels = ['Petrol', 'Diesel', 'CNG', 'Electric', 'Hybrid'];

require_once 'includes/header.php';
?>
<meta name="site-url" content="<?= SITE_URL ?>">

<div class="page-hero">
  <div class="container position-relative">
    <div class="section-tag">Our Fleet</div>
    <h1 class="section-title">Browse All <span>Cars</span></h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Cars</li>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-5">
  <div class="row g-4">

    <!-- FILTER SIDEBAR -->
    <div class="col-lg-3">
      <div class="filter-sidebar">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h6 style="font-weight:700;margin:0;">Filters</h6>
          <a href="<?= SITE_URL ?>/cars.php" class="btn btn-sm" style="color:#6b7280;font-size:.78rem;border:1px solid #e5e7eb;border-radius:6px;padding:3px 10px;">Clear All</a>
        </div>
        <form method="GET" id="filterForm">
          <?php if($startDate): ?>
          <input type="hidden" name="start_date" value="<?= $startDate ?>">
          <input type="hidden" name="end_date"   value="<?= $endDate ?>">
          <?php endif; ?>

          <div class="filter-group">
            <label>Search</label>
            <input type="text" name="search" class="form-control" placeholder="Car name or brand..." value="<?= $search ?>">
          </div>

          <div class="filter-group">
            <label>Car Type</label>
            <div class="form-check mb-2">
              <input class="form-check-input filter-check" type="radio" name="category" id="catAll" value="" <?= !$category ? 'checked' : '' ?>>
              <label class="form-check-label" for="catAll">All Types</label>
            </div>
            <?php foreach ($allCategories as $cat): ?>
            <div class="form-check mb-2">
              <input class="form-check-input filter-check" type="radio" name="category" id="cat<?= $cat['id'] ?>" value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'checked' : '' ?>>
              <label class="form-check-label" for="cat<?= $cat['id'] ?>"><?= clean($cat['name']) ?></label>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="filter-group">
            <label>Fuel Type</label>
            <div class="form-check mb-2">
              <input class="form-check-input filter-check" type="radio" name="fuel" id="fuelAll" value="" <?= !$fuel ? 'checked' : '' ?>>
              <label class="form-check-label" for="fuelAll">All</label>
            </div>
            <?php foreach ($fuels as $f): ?>
            <div class="form-check mb-2">
              <input class="form-check-input filter-check" type="radio" name="fuel" id="fuel_<?= $f ?>" value="<?= $f ?>" <?= $fuel == $f ? 'checked' : '' ?>>
              <label class="form-check-label" for="fuel_<?= $f ?>"><?= $f ?></label>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="filter-group">
            <label>Transmission</label>
            <select name="transmission" class="form-select">
              <option value="">Any</option>
              <option value="Manual"    <?= $transmission == 'Manual'    ? 'selected' : '' ?>>Manual</option>
              <option value="Automatic" <?= $transmission == 'Automatic' ? 'selected' : '' ?>>Automatic</option>
            </select>
          </div>

          <div class="filter-group">
            <label>Max Price/Day: <strong id="priceDisplay" style="color:var(--green);">₹<?= number_format($maxPrice) ?></strong></label>
            <input type="range" id="priceRange" name="max_price" min="500" max="10000" step="100" value="<?= $maxPrice ?>" class="form-range w-100">
          </div>

          <input type="hidden" name="sort" value="<?= $sort ?>">
          <button type="submit" class="btn-green w-100 justify-content-center"><i class="fas fa-filter me-2"></i>Apply Filters</button>
        </form>
      </div>
    </div>

    <!-- MAIN -->
    <div class="col-lg-9">
      <?php if ($startDate && $endDate): ?>
      <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 16px;margin-bottom:20px;color:#15803d;font-size:.88rem;">
        <i class="fas fa-calendar-check me-2"></i>Showing available cars from <strong><?= formatDate($startDate) ?></strong> to <strong><?= formatDate($endDate) ?></strong>
        <a href="cars.php" class="ms-3" style="color:#15803d;text-decoration:underline;font-size:.8rem;">Clear dates</a>
      </div>
      <?php endif; ?>

      <div class="sort-bar">
        <div class="position-relative" style="flex:1;max-width:300px;">
          <input type="text" placeholder="Quick search..." class="form-control" style="padding-left:38px;"
                 value="<?= $search ?>"
                 onchange="window.location='cars.php?search='+encodeURIComponent(this.value)+'&sort=<?= $sort ?>'">
          <i class="fas fa-search" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:.85rem;"></i>
        </div>
        <select class="form-select" style="width:auto;"
                onchange="window.location='cars.php?sort='+this.value+'&category=<?= $category ?>&fuel=<?= $fuel ?>&max_price=<?= $maxPrice ?>&transmission=<?= $transmission ?>'">
          <option value="rating"     <?= $sort == 'rating'     ? 'selected' : '' ?>>Top Rated</option>
          <option value="price_asc"  <?= $sort == 'price_asc'  ? 'selected' : '' ?>>Price: Low → High</option>
          <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Price: High → Low</option>
          <option value="newest"     <?= $sort == 'newest'     ? 'selected' : '' ?>>Newest First</option>
          <option value="name"       <?= $sort == 'name'       ? 'selected' : '' ?>>Name A-Z</option>
        </select>
        <span class="result-count"><strong><?= $totalCars ?></strong> cars found</span>
      </div>

      <?php if (empty($cars)): ?>
      <div class="no-results">
        <i class="fas fa-car-crash"></i>
        <h5>No Cars Found</h5>
        <p>Try adjusting your filters or <a href="cars.php">clear all filters</a></p>
      </div>
      <?php else: ?>
      <div class="cars-grid">
        <?php foreach ($cars as $car): ?>
        <div class="car-card animate-on-scroll">
          <div class="car-img-wrap">
            <?php $img = $car['image'] ? SITE_URL . '/' . ltrim($car['image'], '/') : ''; ?>
            <?php if ($img): ?>
              <img src="<?= clean($img) ?>" alt="<?= clean($car['name']) ?>" loading="lazy"
                   onerror="this.parentNode.innerHTML='<div style=\'height:210px;display:flex;align-items:center;justify-content:center;background:#f0fdf4;color:#16a34a;font-size:3rem;\'><i class=\'fas fa-car\'></i></div>'">
            <?php else: ?>
              <div style="height:210px;display:flex;align-items:center;justify-content:center;background:#f0fdf4;color:#16a34a;font-size:3rem;"><i class="fas fa-car"></i></div>
            <?php endif; ?>
            <div class="car-badge-price"><?= formatCurrency($car['price_per_day']) ?>/day</div>
            <div class="car-badge-fuel"><i class="fas fa-gas-pump me-1"></i><?= clean($car['fuel_type']) ?></div>
          </div>
          <div class="car-body">
            <div class="car-brand"><?= clean($car['brand']) ?></div>
            <div class="car-name"><?= clean($car['name']) ?></div>
            <div class="car-specs">
              <span class="car-spec"><i class="fas fa-users"></i><?= $car['seats'] ?> Seats</span>
              <span class="car-spec"><i class="fas fa-cog"></i><?= clean($car['transmission']) ?></span>
              <span class="car-spec"><i class="fas fa-calendar-alt"></i><?= $car['year'] ?></span>
            </div>
            <div class="car-rating">
              <div><?= starRating($car['rating']) ?></div>
              <span class="count"><?= number_format($car['rating'], 1) ?> (<?= $car['total_reviews'] ?>)</span>
            </div>
            <a href="<?= SITE_URL ?>/car-detail.php?id=<?= $car['id'] ?><?= $startDate ? "&start_date=$startDate&end_date=$endDate" : '' ?>"
               class="btn-green" style="width:100%;justify-content:center;">
              Book Now <i class="fas fa-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php
      $totalPages = ceil($totalCars / $perPage);
      if ($totalPages > 1):
          $qp = $_GET; ?>
      <nav class="mt-5 d-flex justify-content-center">
        <ul class="pagination">
          <?php if ($page > 1): ?>
          <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($qp, ['page' => $page - 1])) ?>">‹ Prev</a></li>
          <?php endif; ?>
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <li class="page-item <?= $i == $page ? 'active' : '' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($qp, ['page' => $i])) ?>"><?= $i ?></a>
          </li>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?>
          <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($qp, ['page' => $page + 1])) ?>">Next ›</a></li>
          <?php endif; ?>
        </ul>
      </nav>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
