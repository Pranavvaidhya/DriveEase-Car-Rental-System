<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? clean($pageTitle) . ' — DriveEase Admin' : 'DriveEase Admin' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="<?= SITE_URL ?>/admin/assets/admin.css" rel="stylesheet">
</head>
<body>

<?php $cur = basename($_SERVER['PHP_SELF']); ?>
<!-- SIDEBAR -->
<aside class="admin-sidebar" id="adminSidebar">
  <div class="sidebar-logo">
    <a href="<?= SITE_URL ?>/admin/dashboard.php">
      <span class="brand-icon"><i class="fas fa-car-side"></i></span>
      Drive<span class="accent">Ease</span>
    </a>
    <div style="color:rgba(255,255,255,.35);font-size:.68rem;margin-top:4px;margin-left:44px;">Admin Panel</div>
  </div>

  <div class="sidebar-section">Main</div>
  <nav class="sidebar-nav">
    <a href="<?= SITE_URL ?>/admin/dashboard.php" class="<?= $cur==='dashboard.php'?'active':'' ?>"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
    <a href="<?= SITE_URL ?>/admin/cars.php" class="<?= $cur==='cars.php'?'active':'' ?>"><i class="fas fa-car"></i>My Cars</a>
    <a href="<?= SITE_URL ?>/admin/car-add.php" class="<?= $cur==='car-add.php'?'active':'' ?>"><i class="fas fa-plus-circle"></i>Add New Car</a>
    <a href="<?= SITE_URL ?>/admin/bookings.php" class="<?= $cur==='bookings.php'?'active':'' ?>"><i class="fas fa-calendar-check"></i>Bookings</a>
  </nav>

  <?php if ($_SESSION['role'] === 'superadmin'): ?>
  <div class="sidebar-section">Management</div>
  <nav class="sidebar-nav">
    <a href="<?= SITE_URL ?>/admin/all-cars.php" class="<?= $cur==='all-cars.php'?'active':'' ?>"><i class="fas fa-car-alt"></i>All Cars</a>
    <a href="<?= SITE_URL ?>/admin/all-bookings.php" class="<?= $cur==='all-bookings.php'?'active':'' ?>"><i class="fas fa-list"></i>All Bookings</a>
    <a href="<?= SITE_URL ?>/admin/users.php" class="<?= $cur==='users.php'?'active':'' ?>"><i class="fas fa-users"></i>Users</a>
    <a href="<?= SITE_URL ?>/admin/messages.php" class="<?= $cur==='messages.php'?'active':'' ?>"><i class="fas fa-envelope"></i>Messages</a>
  </nav>
  <?php endif; ?>

  <div class="sidebar-section">Account</div>
  <nav class="sidebar-nav">
    <a href="<?= SITE_URL ?>/admin/profile.php" class="<?= $cur==='profile.php'?'active':'' ?>"><i class="fas fa-user-cog"></i>My Profile</a>
    <a href="<?= SITE_URL ?>/"><i class="fas fa-external-link-alt"></i>View Website</a>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= SITE_URL ?>/logout.php"><i class="fas fa-sign-out-alt"></i>Logout (<?= clean($_SESSION['user_name']) ?>)</a>
  </div>
</aside>

<!-- MAIN -->
<div class="admin-main">
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
      <button onclick="document.getElementById('adminSidebar').classList.toggle('open')" class="d-lg-none btn btn-sm btn-outline-secondary border-0">
        <i class="fas fa-bars"></i>
      </button>
      <div class="topbar-title"><?= $pageTitle ?? 'Dashboard' ?></div>
    </div>
    <div class="d-flex align-items-center gap-3">
      <span style="color:#6b7280;font-size:.82rem;"><i class="fas fa-user-shield me-1" style="color:#16a34a;"></i><?= clean($_SESSION['user_name']) ?></span>
      <a href="<?= SITE_URL ?>/admin/car-add.php" class="btn-g sm"><i class="fas fa-plus"></i>Add Car</a>
    </div>
  </div>
  <div class="admin-body">
  <?php
  // Flash messages
  if (isset($_SESSION['flash'])) {
      $f = $_SESSION['flash']; unset($_SESSION['flash']);
      echo '<div class="alert-' . ($f['type']==='success'?'s':'e') . '">' . clean($f['msg']) . '</div>';
  }
  ?>
