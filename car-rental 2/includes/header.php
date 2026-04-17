<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? clean($pageTitle) . ' — ' . SITE_NAME : SITE_NAME ?></title>
  <meta name="description" content="DriveEase — India's trusted car rental platform. Book Maruti Swift, Honda City, Hyundai Creta and more at affordable daily rates.">

  <!-- Poppins Font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

  <!-- Flatpickr Date Picker -->
  <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="<?= SITE_URL ?>/">
      <span class="brand-icon"><i class="fas fa-car-side"></i></span>
      Drive<span class="accent">Ease</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-expanded="false">
      <i class="fas fa-bars text-secondary"></i>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF'])=='index.php'?'active':'' ?>" href="<?= SITE_URL ?>/">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF'])=='cars.php'?'active':'' ?>" href="<?= SITE_URL ?>/cars.php">Browse Cars</a></li>
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF'])=='about.php'?'active':'' ?>" href="<?= SITE_URL ?>/about.php">About</a></li>
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF'])=='contact.php'?'active':'' ?>" href="<?= SITE_URL ?>/contact.php">Contact</a></li>
        <?php if(isLoggedIn()): ?>
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>" href="<?= SITE_URL ?>/dashboard.php"><i class="fas fa-user me-1"></i><?= clean($_SESSION['user_name']) ?></a></li>
        <?php if(isAdmin()): ?>
        <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/admin/dashboard.php" target="_blank"><i class="fas fa-shield-alt me-1" style="color:var(--green);"></i>Admin</a></li>
        <?php endif; ?>
        <li class="nav-item"><a class="nav-link btn-nav-login" href="<?= SITE_URL ?>/logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a></li>
        <?php else: ?>
        <li class="nav-item"><a class="nav-link btn-nav-login" href="<?= SITE_URL ?>/login.php">Login</a></li>
        <li class="nav-item"><a class="nav-link btn-nav-book" href="<?= SITE_URL ?>/register.php">Sign Up Free</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Flash Messages -->
<div class="container" style="padding-top:20px;">
  <?php showFlash(); ?>
</div>
