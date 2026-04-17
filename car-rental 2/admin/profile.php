<?php
$pageTitle = 'My Profile';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

$userId = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = clean($_POST['name']  ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $db->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $userId]);
    if (!empty($_POST['new_password'])) {
        if ($_POST['new_password'] === $_POST['confirm_password']) {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($_POST['new_password'], PASSWORD_DEFAULT), $userId]);
            setFlash('Password changed!', 'success');
        } else { setFlash('Passwords do not match.', 'error'); }
    }
    $_SESSION['user_name'] = $name;
    setFlash('Profile updated!', 'success');
    header('Location: profile.php'); exit;
}

$user = $db->prepare("SELECT * FROM users WHERE id=?"); $user->execute([$userId]); $user = $user->fetch();
require_once 'includes/header.php';
?>

<div style="max-width:580px;">
  <div class="form-card">
    <h6><i class="fas fa-user me-2"></i>My Profile</h6>
    <form method="POST">
      <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" required value="<?= clean($user['name']) ?>"></div>
      <div class="mb-3"><label class="form-label">Email (cannot change)</label><input type="email" class="form-control" value="<?= clean($user['email']) ?>" disabled style="opacity:.6;"></div>
      <div class="mb-4"><label class="form-label">WhatsApp / Phone <span style="color:#9ca3af;font-size:.75rem;">(shown to customers)</span></label><input type="tel" name="phone" class="form-control" value="<?= clean($user['phone'] ?? '') ?>"></div>
      <hr>
      <h6 style="margin:16px 0 14px;color:#374151;">Change Password <span style="font-weight:400;font-size:.75rem;color:#9ca3af;">(optional)</span></h6>
      <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current"></div>
      <div class="mb-4"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control"></div>
      <button type="submit" class="btn-g"><i class="fas fa-save me-2"></i>Save Changes</button>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
