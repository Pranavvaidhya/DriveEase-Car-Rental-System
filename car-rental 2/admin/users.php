<?php
$adminTitle = 'Manage Users';
require_once 'includes/header.php';
$db = getDB();

// Handle block/unblock
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $uId = (int)$_GET['toggle'];
    $cur = $db->prepare("SELECT status FROM users WHERE id=? AND role='user'");
    $cur->execute([$uId]);
    $cur = $cur->fetchColumn();
    $new = $cur === 'active' ? 'inactive' : 'active';
    $db->prepare("UPDATE users SET status=? WHERE id=? AND role='user'")->execute([$new, $uId]);
    setFlash('User '.($new==='active'?'unblocked':'blocked').'.', 'success');
    header('Location: users.php'); exit;
}

$search = clean($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage= 15;

$where = ["role='user'"]; $params = [];
if ($search) { $where[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)"; $params = array_merge($params,["%$search%","%$search%","%$search%"]); }
$whereStr = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM users WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();

$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("
    SELECT u.*,
           COUNT(DISTINCT b.id) as total_bookings,
           COALESCE(SUM(CASE WHEN p.status='paid' THEN p.amount ELSE 0 END),0) as total_spent
    FROM users u
    LEFT JOIN bookings b ON b.user_id=u.id
    LEFT JOIN payments p ON p.booking_id=b.id
    WHERE $whereStr
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="admin-page-header">
  <div>
    <h4><i class="fas fa-users text-accent me-2"></i>Manage Users</h4>
    <p><?= $total ?> registered customers</p>
  </div>
</div>

<div class="admin-filter-bar">
  <input type="text" placeholder="🔍 Search by name, email, phone..." class="form-control" style="max-width:320px;"
         value="<?= $search ?>" oninput="window.location='users.php?search='+encodeURIComponent(this.value)">
  <span style="color:var(--text-muted);font-size:0.82rem;margin-left:auto;"><?= $total ?> users</span>
</div>

<div class="admin-table-card">
  <div class="table-responsive">
    <table class="admin-table">
      <thead><tr>
        <th>User</th><th>Contact</th><th>Bookings</th><th>Total Spent</th><th>Member Since</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
        <?php if(empty($users)): ?>
        <tr><td colspan="7"><div class="admin-empty"><i class="fas fa-users-slash"></i><h6>No users found</h6></div></td></tr>
        <?php else: ?>
        <?php foreach($users as $u): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px;">
              <div class="admin-avatar-sm"><?= strtoupper($u['name'][0]) ?></div>
              <div>
                <strong><?= clean($u['name']) ?></strong><br>
                <span style="color:var(--text-muted);font-size:0.75rem;">#<?= $u['id'] ?></span>
              </div>
            </div>
          </td>
          <td>
            <div><?= clean($u['email']) ?></div>
            <div style="color:var(--text-muted);font-size:0.8rem;"><?= clean($u['phone'] ?? '—') ?></div>
          </td>
          <td><span style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);"><?= $u['total_bookings'] ?></span></td>
          <td><strong><?= formatCurrency($u['total_spent']) ?></strong></td>
          <td style="font-size:0.82rem;"><?= formatDate($u['created_at']) ?></td>
          <td><?= getStatusBadge($u['status']) ?></td>
          <td>
            <div style="display:flex;gap:4px;">
              <a href="?toggle=<?= $u['id'] ?>" class="btn-action <?= $u['status']==='active'?'delete':'toggle' ?>"
                 title="<?= $u['status']==='active'?'Block':'Unblock' ?>"
                 onclick="return confirm('<?= $u['status']==='active'?'Block':'Unblock' ?> this user?')">
                <i class="fas fa-<?= $u['status']==='active'?'ban':'check' ?>"></i>
              </a>
              <a href="bookings.php?search=<?= urlencode($u['email']) ?>" class="btn-action view" title="View Bookings">
                <i class="fas fa-calendar-alt"></i>
              </a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if(ceil($total/$perPage) > 1): ?>
<nav class="d-flex justify-content-center mt-4"><ul class="pagination">
  <?php for($i=1;$i<=ceil($total/$perPage);$i++): ?>
  <li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
