<?php
$pageTitle = 'About Us';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';
?>

<div class="page-hero">
  <div class="container position-relative">
    <div class="section-tag">Who We Are</div>
    <h1 class="section-title">About <span>DriveEase</span></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li><li class="breadcrumb-item active">About</li></ol></nav>
  </div>
</div>

<section>
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div class="section-tag">Our Story</div>
        <h2 class="section-title">Making Car Rental <span>Simple for India</span></h2>
        <p style="color:#4b5563;line-height:1.8;margin-bottom:16px;">DriveEase was started with a simple idea — every Indian should be able to rent a quality car without hassle, hidden fees, or confusing processes. Whether it's a family trip to Shirdi, a business meeting in Mumbai, or a weekend getaway to Coorg, we want to be your trusted partner.</p>
        <p style="color:#4b5563;line-height:1.8;margin-bottom:24px;">We connect verified car owners with customers, ensuring quality, safety, and affordability at every step. Our platform supports Indian cars that real people can actually afford — from the trusty Maruti Swift to the beloved Hyundai Creta.</p>
        <div class="d-flex gap-3 flex-wrap">
          <a href="<?= SITE_URL ?>/cars.php" class="btn-green"><i class="fas fa-car me-2"></i>Browse Fleet</a>
          <a href="<?= SITE_URL ?>/contact.php" class="btn-green-outline"><i class="fas fa-envelope me-2"></i>Contact Us</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="row g-3">
          <?php $stats = [['num'=>'10+','label'=>'Indian Cars Available','icon'=>'fa-car'],['num'=>'500+','label'=>'Happy Customers','icon'=>'fa-smile'],['num'=>'5+','label'=>'Cities Covered','icon'=>'fa-map-marker-alt'],['num'=>'24/7','label'=>'Customer Support','icon'=>'fa-headset']]; foreach($stats as $s): ?>
          <div class="col-6">
            <div class="card-white text-center">
              <i class="fas <?= $s['icon'] ?>" style="font-size:1.8rem;color:#16a34a;margin-bottom:10px;display:block;"></i>
              <div style="font-size:1.8rem;font-weight:800;color:#16a34a;"><?= $s['num'] ?></div>
              <div style="color:#6b7280;font-size:.82rem;"><?= $s['label'] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-bg">
  <div class="container">
    <div class="text-center mb-5">
      <div class="section-tag">Our Values</div>
      <h2 class="section-title">What We <span>Stand For</span></h2>
    </div>
    <div class="row g-4">
      <?php $values = [
        ['icon'=>'fa-handshake','title'=>'Trust & Transparency','desc'=>'No hidden charges. Full details upfront. We believe honest dealing builds lasting relationships.'],
        ['icon'=>'fa-leaf','title'=>'Eco-Friendly Options','desc'=>'We actively promote CNG and Electric vehicles to help reduce India\'s carbon footprint.'],
        ['icon'=>'fa-shield-alt','title'=>'Safety First','desc'=>'Every car on our platform is verified, insured, and regularly maintained for your safety.'],
        ['icon'=>'fa-users','title'=>'Community Driven','desc'=>'We empower local car owners to earn income while serving their community. A win for everyone.'],
      ]; foreach($values as $v): ?>
      <div class="col-md-6 animate-on-scroll">
        <div class="why-card">
          <div class="why-icon"><i class="fas <?= $v['icon'] ?>"></i></div>
          <div class="why-title"><?= $v['title'] ?></div>
          <div class="why-text"><?= $v['desc'] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section style="background:linear-gradient(135deg,#0f2017 0%,#1a3d28 100%);padding:70px 0;">
  <div class="container text-center">
    <h2 style="font-size:1.8rem;font-weight:800;color:white;margin-bottom:10px;">Own a Car? <span style="color:#4ade80;">Earn With Us!</span></h2>
    <p style="color:rgba(255,255,255,.7);max-width:480px;margin:0 auto 28px;">List your car on DriveEase. Set your own price, accept bookings, and earn money from your idle vehicle.</p>
    <a href="<?= SITE_URL ?>/admin/register.php" class="btn-green" style="padding:14px 28px;font-size:1rem;"><i class="fas fa-car me-2"></i>List My Car — It's Free</a>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
