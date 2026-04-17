<?php
$adminTitle = 'Payments';
require_once 'includes/header.php';
$db = getDB();

$search = clean($_GET['search'] ?? '');
$status = clean($_GET['status'] ?? '');
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage= 15;

$where = ['1=1']; $params = [];
if ($search) { $where[] = "(b.booking_code LIKE ? OR u.name LIKE ?)"; $params = array_merge($params,["%$search%","%$search%"]); }
if ($status) { $where[] = "p.status=?"; $params[] = $status; }
$whereStr = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM payments p JOIN bookings b ON p.booking_id=b.id JOIN users u ON b.user_id=u.id WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();

$offset = ($page-1)*$perPage;
$stmt = $db->prepare("
    SELECT p.*, b.booking_code, b.total_days, u.name as user_name, c.name as car_name
    FROM payments p
    JOIN bookings b ON p.booking_id=b.id
    JOIN users u ON b.user_id=u.id
    JOIN cars c ON b.car_id=c.id
    WHERE $whereStr
    ORDER BY p.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Totals summary
$summary = $db->query("SELECT payment_method, status, COUNT(*) as cnt, SUM(amount) as total FROM payments GROUP BY payment_method, status")->fetchAll();
$totalPaid    = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();
$totalPending = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='pending'")->fetchColumn();
?>

<div class="admin-page-header">
  <div>
    <h4><i class="fas fa-credit-card text-accent me-2"></i>Payments</h4>
    <p><?= $total ?> payment records</p>
  </div>
  <div class="ms-auto">
    <a href="?export=1" class="btn-admin btn-outline"><i class="fas fa-download"></i>Export CSV</a>
  </div>
</div>

<!-- Summary cards -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
      <div class="stat-value"><?= formatCurrency($totalPaid) ?></div>
      <div class="stat-label">Total Collected</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon gold"><i class="fas fa-clock"></i></div>
      <div class="stat-value"><?= formatCurrency($totalPending) ?></div>
      <div class="stat-label">Pending Collection</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-list"></i></div>
      <div class="stat-value"><?= $total ?></div>
      <div class="stat-label">Total Transactions</div>
    </div>
  </div>
</div>

<div class="admin-filter-bar">
  <input type="text" placeholder="🔍 Search booking code, customer..." class="form-control" style="max-width:280px;"
         value="<?= $search ?>" oninput="window.location='payments.php?search='+encodeURIComponent(this.value)+'&status=<?= $status ?>'">
  <select class="form-select" style="width:auto;" onchange="window.location='payments.php?status='+this.value+'&search=<?= urlencode($search) ?>'">
    <option value="">All Payments</option>
    <option value="paid" <?= $status==='paid'?'selected':'' ?>>Paid</option>
    <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
    <option value="failed" <?= $status==='failed'?'selected':'' ?>>Failed</option>
  </select>
</div>

<div class="admin-table-card">
  <div class="table-responsive">
    <table class="admin-table">
      <thead><tr>
        <th>Booking</th><th>Customer</th><th>Car</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th>
      </tr></thead>
      <tbody>
        <?php if(empty($payments)): ?>
        <tr><td colspan="7"><div class="admin-empty"><i class="fas fa-receipt"></i><h6>No payments found</h6></div></td></tr>
        <?php else: ?>
        <?php foreach($payments as $p): ?>
        <tr>
          <td><strong style="color:var(--accent);font-size:0.85rem;"><?= clean($p['booking_code']) ?></strong></td>
          <td><?= clean($p['user_name']) ?></td>
          <td><?= clean($p['car_name']) ?></td>
          <td>
            <?php $icons = ['cash'=>'fa-money-bill-wave','upi'=>'fa-mobile-alt','card'=>'fa-credit-card','online'=>'fa-globe']; ?>
            <i class="fas <?= $icons[$p['payment_method']] ?? 'fa-money-bill' ?> text-accent me-1"></i>
            <?= ucfirst($p['payment_method']) ?>
          </td>
          <td><strong style="color:var(--accent);"><?= formatCurrency($p['amount']) ?></strong></td>
          <td><?= getStatusBadge($p['status']) ?></td>
          <td style="font-size:0.8rem;"><?= $p['paid_at'] ? formatDateTime($p['paid_at']) : formatDate($p['created_at']) ?></td>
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
  <li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>"><?= $i ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
