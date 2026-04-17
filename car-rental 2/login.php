<?php
$pageTitle = 'Login';
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) { header('Location: ' . SITE_URL . '/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitizeEmail($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND status='active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role']       = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: ' . SITE_URL . '/admin/dashboard.php'); exit;
            }
            $redirect = $_SESSION['redirect_after_login'] ?? SITE_URL . '/dashboard.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect); exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
require_once 'includes/header.php';
?>

<div class="auth-page">
  <div class="container">
    <div class="auth-box">
      <div class="auth-logo">
        <a href="<?= SITE_URL ?>/" class="navbar-brand" style="justify-content:center;font-size:1.5rem;">
          <span class="brand-icon"><i class="fas fa-car-side"></i></span>
          Drive<span class="accent">Ease</span>
        </a>
      </div>
      <h2 class="auth-title">Welcome Back!</h2>
      <p class="auth-sub">Sign in to manage your bookings</p>

      <?php if ($error): ?>
      <div style="background:#fef2f2;border:1px solid #fecaca;color:#dc2626;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-exclamation-circle"></i><?= $error ?>
      </div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-4">
          <label class="form-label">Email Address</label>
          <div class="position-relative">
            <input type="email" name="email" class="form-control" required placeholder="Enter your email" value="<?= clean($_POST['email'] ?? '') ?>" style="padding-left:42px;">
            <i class="fas fa-envelope" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:14px;pointer-events:none;"></i>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <div class="position-relative">
            <input type="password" name="password" id="pwInput" class="form-control" required placeholder="Enter your password" style="padding-left:42px;">
            <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:14px;pointer-events:none;"></i>
            <button type="button" onclick="var i=document.getElementById('pwInput');i.type=i.type==='password'?'text':'password';this.querySelector('i').className=i.type==='password'?'fas fa-eye':'fas fa-eye-slash';"
                    style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;color:#9ca3af;cursor:pointer;">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn-green w-100 justify-content-center" style="padding:13px;">
          <i class="fas fa-sign-in-alt me-2"></i>Sign In
        </button>
      </form>

      <div class="auth-switch mt-4">
        Don't have an account? <a href="<?= SITE_URL ?>/register.php">Create one free</a>
      </div>

      <div class="mt-4 p-3" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;font-size:.8rem;color:#6b7280;">
        <div style="color:#16a34a;font-weight:600;margin-bottom:6px;"><i class="fas fa-info-circle me-1"></i>Demo Credentials</div>
        <div>User: <code style="color:#374151;">rahul@example.com</code> / <code style="color:#374151;">password</code></div>
        <div class="mt-1">Admin: <code style="color:#374151;">admin@driveease.com</code> / <code style="color:#374151;">password</code></div>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
