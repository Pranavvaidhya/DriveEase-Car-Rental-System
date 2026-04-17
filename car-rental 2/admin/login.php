<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (isAdmin()) { header('Location: ' . SITE_URL . '/admin/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitizeEmail($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND role='admin' AND status='active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role']       = $user['role'];
            header('Location: ' . SITE_URL . '/admin/dashboard.php'); exit;
        } else {
            $error = 'Invalid admin credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Login — DriveEase</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#0f1f17 0%,#1a3d28 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
    .box{background:white;border-radius:16px;padding:44px 40px;width:100%;max-width:420px;box-shadow:0 25px 50px rgba(0,0,0,.3);}
    .logo{text-align:center;margin-bottom:28px;font-size:1.5rem;font-weight:800;color:#111827;display:flex;align-items:center;justify-content:center;gap:8px;}
    .logo .icon{width:40px;height:40px;background:#16a34a;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-size:1rem;}
    .logo .accent{color:#16a34a;}
    .title{font-size:1.4rem;font-weight:800;text-align:center;margin-bottom:6px;}
    .sub{color:#6b7280;font-size:.88rem;text-align:center;margin-bottom:26px;}
    .form-group{margin-bottom:16px;}
    label{display:block;font-weight:600;font-size:.82rem;color:#374151;margin-bottom:5px;}
    input{width:100%;border:1.5px solid #e5e7eb;border-radius:10px;padding:11px 14px;font-family:'Poppins',sans-serif;font-size:.9rem;color:#111827;transition:all .2s;}
    input:focus{border-color:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.1);outline:none;}
    .btn{width:100%;background:#16a34a;color:white;border:none;border-radius:10px;padding:13px;font-family:'Poppins',sans-serif;font-weight:700;font-size:.95rem;cursor:pointer;transition:background .2s;display:flex;align-items:center;justify-content:center;gap:8px;}
    .btn:hover{background:#15803d;}
    .error{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;padding:12px;border-radius:10px;font-size:.85rem;margin-bottom:16px;display:flex;align-items:center;gap:8px;}
    .back{text-align:center;margin-top:20px;font-size:.82rem;color:#6b7280;}
    .back a{color:#16a34a;font-weight:600;}
    .demo{margin-top:16px;padding:12px;background:#f9fafb;border-radius:10px;font-size:.78rem;color:#6b7280;}
    .demo strong{color:#16a34a;}
    code{background:#f3f4f6;padding:1px 5px;border-radius:4px;color:#374151;}
    .admin-badge{display:inline-flex;align-items:center;gap:6px;background:#f0fdf4;border:1px solid #bbf7d0;color:#16a34a;padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:700;margin-bottom:16px;}
  </style>
</head>
<body>
<div class="box">
  <div class="logo"><span class="icon"><i class="fas fa-car-side"></i></span>Drive<span class="accent">Ease</span></div>
  <div class="text-center"><span class="admin-badge"><i class="fas fa-shield-alt"></i>Admin Access Only</span></div>
  <div class="title">Admin Login</div>
  <div class="sub">Sign in to manage your cars & bookings</div>

  <?php if ($error): ?>
  <div class="error"><i class="fas fa-exclamation-circle"></i><?= $error ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label>Admin Email</label>
      <input type="email" name="email" required placeholder="admin@driveease.com" value="<?= clean($_POST['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" required placeholder="Your password">
    </div>
    <button type="submit" class="btn"><i class="fas fa-sign-in-alt"></i>Sign In as Admin</button>
  </form>

  <div class="back">
    Not an admin? <a href="<?= SITE_URL ?>/">Go to Website</a> |
    <a href="<?= SITE_URL ?>/admin/register.php">Register as Admin</a>
  </div>

  <div class="demo">
    <strong>Demo Admin:</strong><br>
    Email: <code>admin@driveease.com</code><br>
    Password: <code>password</code>
  </div>
</div>
</body>
</html>
