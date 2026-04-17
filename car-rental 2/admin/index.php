

<?php
require_once __DIR__ . '/includes/db.php'; 
require_once '../includes/functions.php';

if (isLoggedIn() && isAdmin()) {
    header('Location: ' . SITE_URL . '/admin/dashboard.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitizeEmail($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND role='admin' AND status='active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role']       = 'admin';
            header('Location: ' . SITE_URL . '/admin/dashboard.php'); exit;
        } else {
            $error = 'Invalid admin credentials.';
        }
    } else {
        $error = 'Please fill all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — DriveEase</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/admin/assets/css/admin.css">
</head>
<body>
<div class="auth-page" style="background:linear-gradient(135deg,#080b13 0%,#0d1520 100%);">
  <div class="container">
    <div class="auth-box" style="max-width:420px;">
      <div class="auth-logo">
        <a href="<?= SITE_URL ?>/" class="navbar-brand" style="justify-content:center;">
          <span class="brand-icon"><i class="fas fa-car-side"></i></span>
          Drive<span class="accent">Ease</span>
        </a>
      </div>
      <div class="text-center mb-4">
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);padding:8px 18px;border-radius:30px;font-size:0.82rem;color:var(--accent);">
          <i class="fas fa-shield-alt"></i> Admin Portal
        </div>
      </div>
      <h2 class="auth-title">Admin Login</h2>
      <p class="auth-sub">Authorized access only</p>

      <?php if($error): ?>
      <div style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#EF4444;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:0.9rem;">
        <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
      </div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Admin Email</label>
          <div class="position-relative">
            <input type="email" name="email" class="form-control" required placeholder="admin@driveease.com" style="padding-left:42px;">
            <i class="fas fa-user-shield" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:14px;"></i>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <div class="position-relative">
            <input type="password" name="password" class="form-control" required placeholder="Your password" style="padding-left:42px;">
            <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:14px;"></i>
          </div>
        </div>
        <button type="submit" class="btn btn-gold w-100 btn-lg">
          <i class="fas fa-sign-in-alt me-2"></i>Sign In to Admin
        </button>
      </form>
      <div class="text-center mt-4">
        <a href="<?= SITE_URL ?>/" style="color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-arrow-left me-1"></i>Back to Website</a>
      </div>

      <div class="mt-4 p-3" style="background:rgba(245,158,11,0.05);border:1px solid rgba(245,158,11,0.15);border-radius:10px;font-size:0.8rem;color:var(--text-muted);">
        <div style="color:var(--accent);font-weight:600;margin-bottom:4px;"><i class="fas fa-key me-1"></i>Demo Admin</div>
        <div>Email: <code style="color:var(--text-primary);">admin@carrental.com</code></div>
        <div>Password: <code style="color:var(--text-primary);">password</code></div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
