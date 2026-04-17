<?php
session_start();
require_once(__DIR__ . '/db.php');
//require_once 'includes/db.php';
//require_once 'includes/functions.php';
require_once(__DIR__ . '/functions.php');
// Parameters receive karo booking se
$amount     = isset($_GET['amount'])     ? floatval($_GET['amount'])        : 0;
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id'])      : 0;
$car_name   = isset($_GET['car_name'])   ? htmlspecialchars($_GET['car_name']) : 'Car Rental';
$tax        = isset($_GET['tax'])        ? floatval($_GET['tax'])           : 0;
$base       = isset($_GET['base'])       ? floatval($_GET['base'])          : 0;

// ⚠️ APNA UPI ID YAHAN DALO
$merchant_upi   = "yourupiid@upi";   // <-- Change this
$merchant_name  = "DriveEase";
$transaction_note = urlencode("DriveEase Booking #" . $booking_id . " - " . $car_name);

// UPI payment string
$upi_string = "upi://pay?pa={$merchant_upi}&pn=" . urlencode($merchant_name) . "&am={$amount}&cu=INR&tn={$transaction_note}";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>UPI Payment — DriveEase</title>
  <link rel="stylesheet" href="assets/css/style.css"/>
  <!-- QR Code library CDN -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; }

    .upi-wrapper {
      max-width: 480px;
      margin: 40px auto;
      padding: 0 16px;
    }

    .brand {
      display: flex; align-items: center; gap: 10px;
      margin-bottom: 24px;
    }
    .brand img { height: 40px; }
    .brand span { font-size: 22px; font-weight: 700; }
    .brand span em { color: #16a34a; font-style: normal; }

    .card {
      background: #fff;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 4px 24px rgba(0,0,0,0.09);
      text-align: center;
    }

    .card h2 {
      font-size: 18px;
      color: #1a1a1a;
      margin-bottom: 6px;
    }
    .card p.sub {
      color: #6b7280;
      font-size: 13px;
      margin-bottom: 20px;
    }

    /* Amount breakdown */
    .breakdown {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
      border-radius: 10px;
      padding: 14px 18px;
      margin-bottom: 22px;
      text-align: left;
    }
    .breakdown-row {
      display: flex;
      justify-content: space-between;
      font-size: 14px;
      color: #374151;
      padding: 4px 0;
    }
    .breakdown-row.total {
      border-top: 1px dashed #86efac;
      margin-top: 8px;
      padding-top: 8px;
      font-weight: 700;
      font-size: 16px;
      color: #15803d;
    }

    /* QR Code box */
    #qrcode {
      display: flex;
      justify-content: center;
      margin: 0 auto 16px;
    }
    #qrcode canvas, #qrcode img {
      border-radius: 10px;
      border: 3px solid #16a34a;
      padding: 8px;
    }

    .upi-id-badge {
      display: inline-block;
      background: #f0fdf4;
      border: 1px solid #86efac;
      border-radius: 20px;
      padding: 5px 16px;
      font-size: 13px;
      color: #15803d;
      margin-bottom: 18px;
      font-family: monospace;
    }

    .apps-row {
      display: flex;
      justify-content: center;
      gap: 16px;
      margin-bottom: 20px;
    }
    .app-chip {
      background: #f9fafb;
      border: 1px solid #e5e7eb;
      border-radius: 8px;
      padding: 6px 14px;
      font-size: 12px;
      color: #374151;
      font-weight: 500;
    }

    /* Timer */
    .timer-box {
      background: #fef9c3;
      border: 1px solid #fde047;
      border-radius: 8px;
      padding: 8px 14px;
      font-size: 13px;
      color: #92400e;
      margin-bottom: 20px;
    }
    #timer { font-weight: 700; }

    /* Status */
    .status-box {
      padding: 10px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 16px;
      display: none;
    }
    .status-box.pending  { background: #fef9c3; color: #854d0e; display:block; }
    .status-box.success  { background: #f0fdf4; color: #15803d; display:block; }
    .status-box.failed   { background: #fef2f2; color: #991b1b; display:block; }

    /* Buttons */
    .btn-confirm {
      width: 100%;
      background: #16a34a;
      color: white;
      border: none;
      padding: 14px;
      border-radius: 10px;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
    }
    .btn-confirm:hover { background: #15803d; }

    .btn-back {
      width: 100%;
      background: transparent;
      color: #6b7280;
      border: 1px solid #d1d5db;
      padding: 11px;
      border-radius: 10px;
      font-size: 14px;
      cursor: pointer;
      margin-top: 10px;
    }
    .btn-back:hover { background: #f9fafb; }

    .note {
      font-size: 12px;
      color: #9ca3af;
      margin-top: 16px;
      line-height: 1.6;
    }
  </style>
</head>
<body>

<div class="upi-wrapper">

  <!-- Brand -->
  <div class="brand">
    <img src="assets/images/logo.png" alt="DriveEase" onerror="this.style.display='none'"/>
    <span>Drive <em>Ease</em></span>
  </div>

  <div class="card">
    <h2>Scan & Pay via UPI</h2>
    <p class="sub">
      Booking #<?= str_pad($booking_id, 4, '0', STR_PAD_LEFT) ?> &mdash;
      <?= htmlspecialchars($car_name) ?>
    </p>

    <!-- Amount Breakdown -->
    <div class="breakdown">
      <div class="breakdown-row">
        <span>Base Rental</span>
        <span>₹<?= number_format($base, 2) ?></span>
      </div>
      <div class="breakdown-row">
        <span>GST / Tax</span>
        <span>₹<?= number_format($tax, 2) ?></span>
      </div>
      <div class="breakdown-row total">
        <span>Total Payable</span>
        <span>₹<?= number_format($amount, 2) ?></span>
      </div>
    </div>

    <!-- QR Code — generated by JS -->
    <div id="qrcode"></div>

    <!-- UPI ID badge -->
    <div class="upi-id-badge">📲 <?= htmlspecialchars($merchant_upi) ?></div>

    <!-- Supported Apps -->
    <div class="apps-row">
      <span class="app-chip">📱 Google Pay</span>
      <span class="app-chip">📱 PhonePe</span>
      <span class="app-chip">📱 Paytm</span>
      <span class="app-chip">📱 BHIM</span>
    </div>

    <!-- Timer -->
    <div class="timer-box">
      ⏳ QR expires in <span id="timer">10:00</span> — complete payment quickly
    </div>

    <!-- Status message -->
    <div class="status-box pending" id="statusBox">
      ⏳ Waiting for payment... Scan the QR code with your UPI app.
    </div>

    <!-- Confirm button (user clicks after paying) -->
    <button class="btn-confirm" onclick="confirmPayment()">
      ✅ I Have Completed the Payment
    </button>

    <button class="btn-back" onclick="history.back()">
      ← Go Back & Change Payment Method
    </button>

    <p class="note">
      ⚡ Open your UPI app → Scan QR → Enter ₹<?= number_format($amount, 2) ?> if not auto-filled → Pay<br/>
      Payment confirmation may take 1–2 minutes.
    </p>
  </div>

</div>

<script>
  // 1. Generate QR Code
  const upiString = "<?= addslashes($upi_string) ?>";
  new QRCode(document.getElementById("qrcode"), {
    text: upiString,
    width: 220,
    height: 220,
    colorDark: "#15803d",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.H
  });

  // 2. Countdown Timer (10 minutes)
  let timeLeft = 600;
  const timerEl = document.getElementById("timer");
  const interval = setInterval(() => {
    timeLeft--;
    const m = String(Math.floor(timeLeft / 60)).padStart(2, '0');
    const s = String(timeLeft % 60).padStart(2, '0');
    timerEl.textContent = `${m}:${s}`;
    if (timeLeft <= 0) {
      clearInterval(interval);
      timerEl.textContent = "EXPIRED";
      document.getElementById("statusBox").className = "status-box failed";
      document.getElementById("statusBox").textContent =
        "❌ QR Code expired. Please go back and try again.";
    }
  }, 1000);

  // 3. Confirm Payment — redirect to booking-confirm page
  function confirmPayment() {
    const statusBox = document.getElementById("statusBox");
    statusBox.className = "status-box pending";
    statusBox.textContent = "🔄 Verifying your payment...";

    // Simulate verification delay (2 sec), then redirect
    setTimeout(() => {
      // Redirect to booking confirmation page
      window.location.href =
        "booking-confirm.php?booking_id=<?= $booking_id ?>&payment=upi&status=success";
    }, 2000);
  }
</script>

</body>
</html>