<?php
$pageTitle = 'Register';
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) { header('Location: ' . SITE_URL . '/dashboard.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = clean($_POST['name']     ?? '');
    $email    = sanitizeEmail($_POST['email'] ?? '');
    $phone    = clean($_POST['phone']    ?? '');
    $password = $_POST['password']  ?? '';
    $confirm  = $_POST['confirm']   ?? '';

    if (!$name)                             $errors[] = 'Name is required.';
    if (!$email)                            $errors[] = 'Valid email is required.';
    if (strlen($password) < 6)             $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)            $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db   = getDB();
        $chk  = $db->prepare("SELECT id FROM users WHERE email=?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $errors[] = 'This email is already registered. <a href="login.php">Login instead?</a>';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (name,email,phone,password,role) VALUES (?,?,?,?,'user')")->execute([$name, $email, $phone, $hash]);
            setFlash('Account created! Please login.', 'success');
            header('Location: ' . SITE_URL . '/login.php'); exit;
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
      <h2 class="auth-title">Create Account</h2>
      <p class="auth-sub">Join DriveEase — it's completely free!</p>

      <?php if (!empty($errors)): ?>
      <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px 16px;margin-bottom:18px;">
        <?php foreach ($errors as $e): ?><div style="color:#dc2626;font-size:.88rem;"><i class="fas fa-exclamation-circle me-1"></i><?= $e ?></div><?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" required placeholder="Rahul Sharma" value="<?= clean($_POST['name'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required placeholder="rahul@example.com" value="<?= clean($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Phone Number</label>
          <div class="input-group">
            <span class="input-group-text">+91</span>
            <input type="tel" name="phone" class="form-control" placeholder="10-digit mobile" maxlength="10" value="<?= clean($_POST['phone'] ?? '') ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="Minimum 6 characters">
        </div>
        <div class="mb-4">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm" class="form-control" required placeholder="Repeat password">
        </div>
        <button type="submit" class="btn-green w-100 justify-content-center" style="padding:13px;">
          <i class="fas fa-user-plus me-2"></i>Create Account
        </button>
      </form>

      <div class="auth-switch mt-4">
        Already have an account? <a href="<?= SITE_URL ?>/login.php">Sign in</a>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
