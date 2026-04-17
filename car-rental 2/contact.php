<?php
$pageTitle = 'Contact Us';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$success = false;
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = clean($_POST['name']    ?? '');
    $email   = sanitizeEmail($_POST['email'] ?? '');
    $phone   = clean($_POST['phone']   ?? '');
    $subject = clean($_POST['subject'] ?? '');
    $message = clean($_POST['message'] ?? '');

    if (!$name)    $errors[] = 'Name is required.';
    if (!$email)   $errors[] = 'Valid email is required.';
    if (!$message) $errors[] = 'Message is required.';

    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare("INSERT INTO contact_messages (name,email,phone,subject,message) VALUES (?,?,?,?,?)");
        $stmt->execute([$name, $email, $phone, $subject, $message]);
        $success = true;
    }
}
require_once 'includes/header.php';
?>

<div class="page-hero">
  <div class="container position-relative">
    <div class="section-tag">Get In Touch</div>
    <h1 class="section-title">Contact <span>Us</span></h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Contact</li>
      </ol>
    </nav>
  </div>
</div>

<section>
  <div class="container">
    <div class="row g-5">
      <!-- Info Cards -->
      <div class="col-lg-4">
        <div class="row g-4">
          <?php
          // BUG FIX: 'lines'> was wrong syntax — changed to 'lines'=>
          $contacts = [
            ['icon' => 'fa-map-marker-alt', 'title' => 'Our Office',     'lines' => ['102 MG Road, Pune', 'Maharashtra 411001, India']],
            ['icon' => 'fa-phone',          'title' => 'Call Us',        'lines' => ['+91 98765 43210', '+91 87654 32109']],
            ['icon' => 'fa-envelope',       'title' => 'Email Us',       'lines' => ['info@driveease.com', 'support@driveease.com']],
            ['icon' => 'fa-clock',          'title' => 'Working Hours',  'lines' => ['Mon-Sun: 7AM – 10PM', 'Emergency: 24/7']],
          ];
          foreach ($contacts as $c): ?>
          <div class="col-12 animate-on-scroll">
            <div class="contact-info-card">
              <div class="contact-icon"><i class="fas <?= $c['icon'] ?>"></i></div>
              <h6 style="font-weight:700;margin-bottom:8px;"><?= $c['title'] ?></h6>
              <?php foreach ($c['lines'] as $l): ?>
              <p style="color:#4b5563;font-size:.88rem;margin:0;"><?= clean($l) ?></p>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- WhatsApp Direct -->
        <div class="mt-4 p-4" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:var(--radius-lg);text-align:center;">
          <i class="fab fa-whatsapp" style="font-size:2rem;color:#16a34a;margin-bottom:10px;display:block;"></i>
          <div style="font-weight:700;margin-bottom:6px;">Chat on WhatsApp</div>
          <div style="color:#4b5563;font-size:.85rem;margin-bottom:12px;">Get instant replies</div>
          <a href="https://wa.me/<?= getSetting('site_whatsapp','919876543210') ?>?text=Hi+DriveEase+I+have+a+query"
             target="_blank" class="btn-green" style="width:100%;justify-content:center;">
            <i class="fab fa-whatsapp me-2"></i>WhatsApp Us
          </a>
        </div>
      </div>

      <!-- Contact Form -->
      <div class="col-lg-8">
        <div class="booking-card">
          <h4 style="font-weight:700;margin-bottom:6px;">Send Us a Message</h4>
          <p style="color:#4b5563;margin-bottom:24px;">We'll get back to you within 24 hours.</p>

          <?php if ($success): ?>
          <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:28px;text-align:center;">
            <i class="fas fa-check-circle" style="color:#16a34a;font-size:2.5rem;margin-bottom:14px;display:block;"></i>
            <h5 style="color:#16a34a;">Message Sent!</h5>
            <p style="color:#4b5563;margin:0;">Thank you! We'll respond within 24 hours.</p>
          </div>
          <?php else: ?>

          <?php if (!empty($errors)): ?>
          <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px 16px;margin-bottom:18px;">
            <?php foreach ($errors as $e): ?><div style="color:#dc2626;font-size:.88rem;"><i class="fas fa-exclamation-circle me-1"></i><?= $e ?></div><?php endforeach; ?>
          </div>
          <?php endif; ?>

          <form method="POST" novalidate>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Full Name <span style="color:#dc2626;">*</span></label>
                <input type="text" name="name" class="form-control" required value="<?= clean($_POST['name'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Email Address <span style="color:#dc2626;">*</span></label>
                <input type="email" name="email" class="form-control" required value="<?= clean($_POST['email'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone" class="form-control" value="<?= clean($_POST['phone'] ?? '') ?>" placeholder="+91 XXXXX XXXXX">
              </div>
              <div class="col-md-6">
                <label class="form-label">Subject</label>
                <select name="subject" class="form-select">
                  <option>General Inquiry</option>
                  <option>Booking Help</option>
                  <option>Car Availability</option>
                  <option>Payment Issue</option>
                  <option>Complaint</option>
                  <option>List My Car</option>
                  <option>Other</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Your Message <span style="color:#dc2626;">*</span></label>
                <textarea name="message" class="form-control" rows="5" required placeholder="Tell us how we can help..."><?= clean($_POST['message'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <button type="submit" class="btn-green btn-lg">
                  <i class="fas fa-paper-plane me-2"></i>Send Message
                </button>
              </div>
            </div>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
