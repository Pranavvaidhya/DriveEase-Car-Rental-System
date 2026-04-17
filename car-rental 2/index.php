<?php
$pageTitle = 'Home';
require_once 'includes/db.php';
require_once 'includes/functions.php';
$db = getDB();

$featuredCars = $db->query("
    SELECT c.*, cat.name as category_name,
           (SELECT image_path FROM car_images WHERE car_id=c.id AND is_primary=1 LIMIT 1) as image
    FROM cars c LEFT JOIN categories cat ON c.category_id=cat.id
    WHERE c.status='available'
    ORDER BY c.rating DESC, c.total_reviews DESC LIMIT 6
")->fetchAll();

$categories = $db->query("
    SELECT cat.*, COUNT(c.id) as car_count
    FROM categories cat
    LEFT JOIN cars c ON c.category_id=cat.id AND c.status='available'
    GROUP BY cat.id ORDER BY car_count DESC LIMIT 6
")->fetchAll();

$totalCars     = $db->query("SELECT COUNT(*) FROM cars WHERE status='available'")->fetchColumn();
$totalBookings = $db->query("SELECT COUNT(*) FROM bookings WHERE status='completed'")->fetchColumn();

require_once 'includes/header.php';
?>
<meta name="site-url" content="<?= SITE_URL ?>">

<!-- HERO -->
<section class="hero">
  <div class="container position-relative">
    <div class="row align-items-center" style="min-height:90vh;padding:80px 0 40px;">
      <div class="col-lg-6 mb-5 mb-lg-0">
        <div class="hero-badge fade-up"><i class="fas fa-bolt me-1"></i>India's #1 Car Rental Platform</div>
        <h1 class="hero-title fade-up delay-1">Drive Your<br><span class="line2">Dream Car</span><br>Today</h1>
        <p class="hero-subtitle fade-up delay-2">Choose from <?= $totalCars ?>+ vehicles. Affordable daily rates, easy booking, doorstep service across major cities.</p>

        <div class="hero-search-box fade-up delay-3">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" style="color:#374151;"><i class="fas fa-calendar-alt me-1" style="color:#16a34a;"></i>Pickup Date</label>
              <input type="text" id="pickup_date" class="form-control" placeholder="Select date">
            </div>
            <div class="col-md-6">
              <label class="form-label" style="color:#374151;"><i class="fas fa-calendar-check me-1" style="color:#16a34a;"></i>Return Date</label>
              <input type="text" id="return_date" class="form-control" placeholder="Select date">
            </div>
            <div class="col-md-8">
              <label class="form-label" style="color:#374151;"><i class="fas fa-car me-1" style="color:#16a34a;"></i>Car Type</label>
              <select id="hero_category" class="form-select">
                <option value="">All Types</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= clean($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
              <button id="heroSearchBtn" class="btn-green w-100 justify-content-center" style="padding:11px;">
                <i class="fas fa-search me-1"></i>Find Cars
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="hero-car-visual fade-up delay-2">
          <img src="https://images.unsplash.com/photo-1590362891991-f776e747a588?w=800&q=80"
               alt="Hyundai Creta India"
               onerror="this.src='https://images.unsplash.com/photo-1494976388531-d1058494cdd8?w=800&q=80'">
          <div class="float-badge" style="top:20px;right:20px;text-align:center;">
            <div style="color:#16a34a;font-size:1.5rem;font-weight:800;"><?= $totalCars ?>+</div>
            <div style="color:#6b7280;font-size:.72rem;">Cars Available</div>
          </div>
          <div class="float-badge" style="bottom:20px;left:20px;display:flex;align-items:center;gap:10px;">
            <div style="width:34px;height:34px;background:#d1fae5;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#16a34a;"><i class="fas fa-shield-alt"></i></div>
            <div>
              <div style="font-weight:700;font-size:.85rem;color:#111827;">Fully Insured</div>
              <div style="font-size:.72rem;color:#6b7280;">All cars covered</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<div class="stats-bar">
  <div class="container">
    <div class="row text-center g-3">
      <div class="col-6 col-md-3"><div class="stat-item"><span class="stat-number counter" data-target="<?= $totalCars ?>" data-suffix="+">0+</span><span class="stat-label">Premium Cars</span></div></div>
      <div class="col-6 col-md-3"><div class="stat-item"><span class="stat-number counter" data-target="10000" data-suffix="+">0+</span><span class="stat-label">Happy Customers</span></div></div>
      <div class="col-6 col-md-3"><div class="stat-item"><span class="stat-number counter" data-target="50" data-suffix="+">0+</span><span class="stat-label">Pickup Locations</span></div></div>
      <div class="col-6 col-md-3"><div class="stat-item"><span class="stat-number">24/7</span><span class="stat-label">Support</span></div></div>
    </div>
  </div>
</div>

<!-- FEATURED CARS -->
<section>
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-5 flex-wrap gap-3">
      <div>
        <div class="section-tag">Our Fleet</div>
        <h2 class="section-title">Top-Rated <span>Vehicles</span></h2>
        <p class="section-subtitle">Hand-picked Indian cars, available for instant booking.</p>
      </div>
      <a href="<?= SITE_URL ?>/cars.php" class="btn-green-outline d-none d-md-inline-flex">View All Cars <i class="fas fa-arrow-right ms-2"></i></a>
    </div>
    <div class="cars-grid">
      <?php foreach ($featuredCars as $car): ?>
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
            <span class="car-spec"><i class="fas fa-tachometer-alt"></i><?= clean($car['mileage'] ?? 'N/A') ?></span>
          </div>
          <div class="car-rating">
            <div><?= starRating($car['rating']) ?></div>
            <span class="count"><?= number_format($car['rating'],1) ?> (<?= $car['total_reviews'] ?>)</span>
          </div>
          <a href="<?= SITE_URL ?>/car-detail.php?id=<?= $car['id'] ?>" class="btn-green" style="width:100%;justify-content:center;">Book Now <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4 d-md-none">
      <a href="<?= SITE_URL ?>/cars.php" class="btn-green-outline">View All Cars</a>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="section-bg">
  <div class="container">
    <div class="text-center mb-5">
      <div class="section-tag">Browse By Type</div>
      <h2 class="section-title">Find Your <span>Perfect Match</span></h2>
    </div>
    <div class="row g-4">
      <?php
      $catIcons = ['Hatchback'=>'fa-car','Sedan'=>'fa-car-side','SUV'=>'fa-truck-monster','MUV / MPV'=>'fa-van-shuttle','Luxury'=>'fa-gem','Electric'=>'fa-bolt'];
      foreach ($categories as $cat): ?>
      <div class="col-6 col-md-4 col-lg-2 animate-on-scroll">
        <a href="<?= SITE_URL ?>/cars.php?category=<?= $cat['id'] ?>" class="text-decoration-none">
          <div class="category-card">
            <div class="cat-icon"><i class="fas <?= $catIcons[$cat['name']] ?? 'fa-car' ?>"></i></div>
            <div class="cat-name"><?= clean($cat['name']) ?></div>
            <div class="cat-count"><?= $cat['car_count'] ?> car<?= $cat['car_count'] != 1 ? 's' : '' ?></div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- WHY US -->
<section>
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <div class="section-tag">Why DriveEase</div>
        <h2 class="section-title">The Smarter Way to <span>Rent a Car</span></h2>
        <p class="section-subtitle mb-4">Simple, affordable, and completely stress-free car rental across India.</p>
        <a href="<?= SITE_URL ?>/cars.php" class="btn-green" style="padding:14px 28px;">Explore Fleet <i class="fas fa-chevron-right ms-2"></i></a>
      </div>
      <div class="col-lg-7">
        <div class="row g-4">
          <?php $whyUs = [
            ['icon'=>'fa-rupee-sign','title'=>'Best Price Guarantee','desc'=>'Competitive rates, no hidden fees. What you see is what you pay.'],
            ['icon'=>'fa-shield-alt','title'=>'Fully Insured Fleet','desc'=>'Every car is insured and regularly inspected for your safety.'],
            ['icon'=>'fa-clock','title'=>'24/7 Support','desc'=>'Customer care available round the clock via call & WhatsApp.'],
            ['icon'=>'fa-car','title'=>'Latest Indian Models','desc'=>'Swift, Creta, Innova — drive the cars you know and love.'],
            ['icon'=>'fa-map-marker-alt','title'=>'Wide Coverage','desc'=>'Pickup and drop-off at major Indian cities and airports.'],
            ['icon'=>'fa-mobile-alt','title'=>'Easy Online Booking','desc'=>'Book in minutes. Instant confirmation, no waiting, no hassle.'],
          ]; foreach ($whyUs as $w): ?>
          <div class="col-md-6 animate-on-scroll"><div class="why-card">
            <div class="why-icon"><i class="fas <?= $w['icon'] ?>"></i></div>
            <div class="why-title"><?= $w['title'] ?></div>
            <div class="why-text"><?= $w['desc'] ?></div>
          </div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section-bg">
  <div class="container">
    <div class="text-center mb-5">
      <div class="section-tag">Process</div>
      <h2 class="section-title">Book in <span>3 Simple Steps</span></h2>
    </div>
    <div class="row g-4">
      <?php $steps = [
        ['icon'=>'fa-search','title'=>'Choose Your Car','desc'=>'Browse our fleet, filter by type & budget. Read reviews and pick your ideal car.'],
        ['icon'=>'fa-calendar-check','title'=>'Book & Confirm','desc'=>'Select dates, fill your details, confirm booking. Instant confirmation every time.'],
        ['icon'=>'fa-car-side','title'=>'Hit the Road!','desc'=>'Pick up your car at the agreed location. Return it and we handle the rest.'],
      ]; foreach ($steps as $i => $s): ?>
      <div class="col-md-4 animate-on-scroll text-center">
        <div style="width:70px;height:70px;background:#f0fdf4;border:2px solid #bbf7d0;border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:1.6rem;color:#16a34a;"><i class="fas <?= $s['icon'] ?>"></i></div>
        <div style="width:30px;height:30px;background:#16a34a;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;color:white;font-weight:800;"><?= $i+1 ?></div>
        <h5 style="font-weight:700;margin-bottom:8px;"><?= $s['title'] ?></h5>
        <p style="color:#4b5563;font-size:.88rem;"><?= $s['desc'] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section>
  <div class="container">
    <div class="text-center mb-5">
      <div class="section-tag">Reviews</div>
      <h2 class="section-title">What Our <span>Customers Say</span></h2>
    </div>
    <div class="row g-4">
      <?php $reviews = [
        ['name'=>'Arjun Mehta','city'=>'Mumbai','rating'=>5,'text'=>'Booked a Honda City for our Goa road trip. Excellent condition, smooth booking. DriveEase is our go-to for every trip!'],
        ['name'=>'Sneha Kapoor','city'=>'Pune','rating'=>5,'text'=>'Got Hyundai Creta at a great price. All features as listed. Sunroof on a highway drive — amazing experience!'],
        ['name'=>'Vikram Singh','city'=>'Delhi','rating'=>5,'text'=>'Used DriveEase for a family trip in Innova Crysta. 7 seats, clean car, very professional. Will definitely book again.'],
      ]; foreach ($reviews as $r): ?>
      <div class="col-md-4 animate-on-scroll">
        <div class="testimonial-card">
          <div class="mb-3"><?= starRating($r['rating']) ?></div>
          <p class="testimonial-text">"<?= $r['text'] ?>"</p>
          <div class="testimonial-author">
            <div class="author-avatar"><?= strtoupper($r['name'][0]) ?></div>
            <div>
              <div class="author-name"><?= $r['name'] ?></div>
              <div class="author-location"><i class="fas fa-map-marker-alt me-1"></i><?= $r['city'] ?></div>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section style="background:linear-gradient(135deg,#0f2017 0%,#1a3d28 100%);padding:70px 0;">
  <div class="container text-center">
    <h2 style="font-size:2rem;font-weight:800;color:white;margin-bottom:12px;">Ready to <span style="color:#4ade80;">Hit the Road?</span></h2>
    <p style="color:rgba(255,255,255,.7);max-width:460px;margin:0 auto 32px;">Join 10,000+ satisfied customers. Book your car now — instant confirmation guaranteed!</p>
    <a href="<?= SITE_URL ?>/cars.php" class="btn-green me-3" style="padding:14px 28px;font-size:1rem;"><i class="fas fa-car me-2"></i>Browse Cars</a>
    <a href="<?= SITE_URL ?>/contact.php" class="btn-white-outline" style="padding:14px 28px;font-size:1rem;"><i class="fas fa-headset me-2"></i>Contact Us</a>
  </div>
</section>

<!-- List Your Car CTA -->
<section style="padding:40px 0;background:#f0fdf4;border-top:1px solid #bbf7d0;">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-md-8">
        <h4 style="font-weight:800;color:#111827;margin-bottom:6px;">🚗 Own a Car? List It &amp; Earn Money!</h4>
        <p style="color:#4b5563;margin:0;">Register as an admin, list your car with details and photos, and start earning from your idle vehicle.</p>
      </div>
      <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="<?= SITE_URL ?>/admin/register.php" class="btn-green" style="padding:12px 24px;">List My Car <i class="fas fa-arrow-right ms-2"></i></a>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
