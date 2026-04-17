<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (isAdmin()) { header('Location: ' . SITE_URL . '/admin/dashboard.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = clean($_POST['name']     ?? '');
    $email    = sanitizeEmail($_POST['email'] ?? '');
    $phone    = clean($_POST['phone']    ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (!$name)                $errors[] = 'Name is required.';
    if (!$email)               $errors[] = 'Valid email is required.';
    if (!$phone)               $errors[] = 'WhatsApp/phone number is required (shown to customers).';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db  = getDB();
        $chk = $db->prepare("SELECT id FROM users WHERE email=?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $errors[] = 'This email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (name,email,phone,password,role) VALUES (?,?,?,?,'admin')")->execute([$name, $email, $phone, $hash]);
            $userId = $db->lastInsertId();
            $_SESSION['user_id']    = $userId;
            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['role']       = 'admin';
            header('Location: ' . SITE_URL . '/admin/dashboard.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>List My Car — DriveEase</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#0f1f17 0%,#1a3d28 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
    .box{background:white;border-radius:16px;padding:40px;width:100%;max-width:480px;box-shadow:0 25px 50px rgba(0,0,0,.3);}
    .logo{text-align:center;margin-bottom:22px;font-size:1.4rem;font-weight:800;color:#111827;display:flex;align-items:center;justify-content:center;gap:8px;}
    .logo .icon{width:38px;height:38px;background:#16a34a;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;}
    .logo .accent{color:#16a34a;}
    .title{font-size:1.3rem;font-weight:800;text-align:center;margin-bottom:4px;}
    .sub{color:#6b7280;font-size:.85rem;text-align:center;margin-bottom:22px;}
    .form-group{margin-bottom:14px;}
    label{display:block;font-weight:600;font-size:.82rem;color:#374151;margin-bottom:4px;}
    label span{color:#dc2626;}
    input{width:100%;border:1.5px solid #e5e7eb;border-radius:10px;padding:10px 13px;font-family:'Poppins',sans-serif;font-size:.88rem;color:#111827;transition:all .2s;}
    input:focus{border-color:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.1);outline:none;}
    .hint{font-size:.72rem;color:#9ca3af;margin-top:3px;}
    .btn{width:100%;background:#16a34a;color:white;border:none;border-radius:10px;padding:13px;font-family:'Poppins',sans-serif;font-weight:700;font-size:.92rem;cursor:pointer;transition:background .2s;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:6px;}
    .btn:hover{background:#15803d;}
    .error{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;padding:12px;border-radius:10px;font-size:.82rem;margin-bottom:14px;}
    .back{text-align:center;margin-top:16px;font-size:.82rem;color:#6b7280;}
    .back a{color:#16a34a;font-weight:600;}
    .perks{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;margin-bottom:20px;}
    .perks ul{list-style:none;padding:0;}
    .perks ul li{font-size:.82rem;color:#15803d;padding:3px 0;display:flex;align-items:center;gap:6px;}
  </style>
</head>
<body>
<div class="box">
  <div class="logo"><span class="icon"><i class="fas fa-car-side"></i></span>Drive<span class="accent">Ease</span></div>
  <div class="title">List Your Car & Earn</div>
  <div class="sub">Register as a car owner. Add your cars, set prices, accept bookings.</div>

  <div class="perks">
    <ul>
      <li><i class="fas fa-check" style="color:#16a34a;"></i>Free to register — no listing fees</li>
      <li><i class="fas fa-check" style="color:#16a34a;"></i>Set your own daily rental price</li>
      <li><i class="fas fa-check" style="color:#16a34a;"></i>Customers can call/WhatsApp you directly</li>
      <li><i class="fas fa-check" style="color:#16a34a;"></i>Upload car photos via camera or gallery</li>
    </ul>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="error"><?php foreach ($errors as $e): ?><div>• <?= $e ?></div><?php endforeach; ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label>Your Full Name <span>*</span></label>
      <input type="text" name="name" required placeholder="Suresh Patel" value="<?= clean($_POST['name'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Email Address <span>*</span></label>
      <input type="email" name="email" required placeholder="suresh@gmail.com" value="<?= clean($_POST['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>WhatsApp / Phone Number <span>*</span></label>
      <input type="tel" name="phone" required placeholder="+91 98765 43210" value="<?= clean($_POST['phone'] ?? '') ?>">
      <div class="hint">This number will be shown to customers who book your car</div>
    </div>
    <div class="form-group">
      <label>Password <span>*</span></label>
      <input type="password" name="password" required placeholder="Minimum 6 characters">
    </div>
    <div class="form-group">
      <label>Confirm Password <span>*</span></label>
      <input type="password" name="confirm" required placeholder="Repeat password">
    </div>
    <button type="submit" class="btn"><i class="fas fa-car"></i>Register & Start Listing</button>
  </form>
  <div class="back">Already registered? <a href="<?= SITE_URL ?>/admin/login.php">Admin Login</a></div>
</div>
</body>
</html>
