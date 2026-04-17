<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();
$db = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $db->prepare("
    SELECT b.*, c.name as car_name, c.brand, c.model, c.year, c.fuel_type, c.transmission,
           p.payment_method, p.status as pay_status,
           u.name as user_name, u.email as user_email, u.phone as user_phone
    FROM bookings b
    JOIN cars c ON b.car_id = c.id
    LEFT JOIN payments p ON p.booking_id = b.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id=? AND b.user_id=?
");
$stmt->execute([$id, $_SESSION['user_id']]);
$b = $stmt->fetch();
if (!$b) { header('Location: ' . SITE_URL . '/dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bill — <?= clean($b['booking_code']) ?> | DriveEase</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; font-size: 14px; }
    .bill-wrap { max-width: 700px; margin: 30px auto; background: white; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; }
    .bill-header { background: #16a34a; color: white; padding: 28px 32px; display: flex; justify-content: space-between; align-items: flex-start; }
    .bill-logo { font-size: 1.5rem; font-weight: 900; }
    .bill-logo span { color: #bbf7d0; }
    .bill-sub { font-size: .8rem; opacity: .85; margin-top: 4px; }
    .invoice-label { text-align: right; }
    .invoice-label h2 { font-size: 1.3rem; font-weight: 700; }
    .invoice-label p { font-size: .82rem; opacity: .85; margin-top: 4px; }
    .bill-body { padding: 32px; }
    .bill-meta { display: flex; justify-content: space-between; gap: 20px; margin-bottom: 28px; flex-wrap: wrap; }
    .meta-box h4 { font-size: .72rem; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; margin-bottom: 6px; }
    .meta-box p { font-size: .9rem; line-height: 1.6; color: #111827; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
    thead th { background: #16a34a; color: white; padding: 10px 14px; text-align: left; font-size: .82rem; }
    tbody td { padding: 10px 14px; border-bottom: 1px solid #f3f4f6; font-size: .88rem; }
    tbody tr:last-child td { border-bottom: none; }
    .total-box { border-top: 2px solid #16a34a; padding-top: 14px; }
    .total-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: .9rem; }
    .total-row.grand { font-weight: 700; font-size: 1.1rem; color: #16a34a; border-top: 1px dashed #e5e7eb; margin-top: 6px; padding-top: 10px; }
    .bill-footer { border-top: 1px solid #e5e7eb; padding: 20px 32px; display: flex; justify-content: space-between; align-items: center; flex-wrap: gap; font-size: .78rem; color: #6b7280; }
    .status-badge { display: inline-block; background: #d1fae5; color: #065f46; padding: 3px 10px; border-radius: 20px; font-size: .72rem; font-weight: 700; }
    .no-print { text-align: center; padding: 20px; background: #f9fafb; display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
    .btn { display: inline-flex; align-items: center; gap: 8px; background: #16a34a; color: white; padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; font-size: .88rem; font-weight: 600; text-decoration: none; }
    .btn.secondary { background: #2563eb; }
    .btn.outline { background: transparent; border: 2px solid #16a34a; color: #16a34a; }
    @media print {
      .no-print { display: none !important; }
      body { background: white; }
      .bill-wrap { border: none; border-radius: 0; margin: 0; box-shadow: none; }
    }
  </style>
</head>
<body>

<div class="no-print">
  <button class="btn" onclick="window.print()"><svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path d="M5 4v3H4a2 2 0 00-2 2v5a2 2 0 002 2h1v2a1 1 0 001 1h8a1 1 0 001-1v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a1 1 0 00-1-1H6a1 1 0 00-1 1zm2 0h6v3H7V4zm-1 9H6v-2h8v2h-1v2H7v-2z"/></svg>Print Bill</button>
  <a class="btn secondary" href="<?= SITE_URL ?>/booking-confirm.php?id=<?= $b['id'] ?>">← Back to Booking</a>
  <a class="btn outline" href="<?= SITE_URL ?>/dashboard.php">My Bookings</a>
</div>

<div class="bill-wrap">
  <div class="bill-header">
    <div>
      <div class="bill-logo">Drive<span>Ease</span></div>
      <div class="bill-sub"><?= getSetting('site_address','102 MG Road, Pune, Maharashtra') ?></div>
      <div class="bill-sub"><?= getSetting('site_phone','+91 98765 43210') ?> | <?= getSetting('site_email','info@driveease.com') ?></div>
    </div>
    <div class="invoice-label">
      <h2>INVOICE</h2>
      <p>Code: <strong><?= clean($b['booking_code']) ?></strong></p>
      <p>Date: <?= formatDate($b['created_at']) ?></p>
    </div>
  </div>

  <div class="bill-body">
    <div class="bill-meta">
      <div class="meta-box">
        <h4>Bill To</h4>
        <p><strong><?= clean($b['user_name']) ?></strong><br>
        <?= clean($b['user_email']) ?><br>
        <?= $b['user_phone'] ? '+91 ' . clean($b['user_phone']) : '' ?></p>
      </div>
      <div class="meta-box">
        <h4>Driver Details</h4>
        <p><?= clean($b['driver_name']) ?><br>
        +91 <?= clean($b['driver_phone']) ?><br>
        License: <?= clean($b['driver_license']) ?></p>
      </div>
      <div class="meta-box" style="text-align:right;">
        <h4>Status</h4>
        <span class="status-badge"><?= strtoupper($b['status']) ?></span><br>
        <span style="font-size:.78rem;color:#6b7280;margin-top:4px;display:block;"><?= ucfirst($b['payment_method']) ?> Payment</span>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Description</th>
          <th>Details</th>
          <th style="text-align:right;">Amount</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><strong><?= clean($b['car_name']) ?></strong><br><span style="color:#6b7280;font-size:.78rem;"><?= clean($b['brand']) ?> <?= clean($b['model']) ?> • <?= $b['year'] ?> • <?= clean($b['fuel_type']) ?> • <?= clean($b['transmission']) ?></span></td>
          <td>
            Pickup: <?= formatDate($b['start_date']) ?><br>
            Return: <?= formatDate($b['end_date']) ?><br>
            Location: <?= clean($b['pickup_location']) ?>
          </td>
          <td style="text-align:right;vertical-align:top;"><?= formatCurrency($b['price_per_day']) ?>/day</td>
        </tr>
        <tr>
          <td>Rental Duration</td>
          <td><?= $b['total_days'] ?> Day<?= $b['total_days'] > 1 ? 's' : '' ?></td>
          <td style="text-align:right;"><?= formatCurrency($b['price_per_day'] * $b['total_days']) ?></td>
        </tr>
        <tr>
          <td>GST & Taxes</td>
          <td>Inclusive</td>
          <td style="text-align:right;">Included</td>
        </tr>
      </tbody>
    </table>

    <div class="total-box">
      <div class="total-row"><span>Subtotal</span><span><?= formatCurrency($b['total_amount']) ?></span></div>
      <div class="total-row"><span>Discount</span><span>₹0</span></div>
      <div class="total-row grand"><span>TOTAL AMOUNT</span><span><?= formatCurrency($b['total_amount']) ?></span></div>
    </div>

    <?php if ($b['notes']): ?>
    <div style="margin-top:20px;padding:12px;background:#f9fafb;border-radius:6px;font-size:.82rem;color:#4b5563;">
      <strong>Notes:</strong> <?= clean($b['notes']) ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="bill-footer">
    <div>Thank you for choosing DriveEase! Drive safe. 🚗</div>
    <div>© <?= date('Y') ?> DriveEase — India's Trusted Car Rental</div>
  </div>
</div>

</body>
</html>
