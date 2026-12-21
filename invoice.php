<?php
require_once 'includes/config.php';
startSecureSession();
if (!isLoggedIn()) redirect(BASE_URL . 'auth/login.php');
$user = currentUser();

$ref  = trim($_GET['ref'] ?? '');
if (!$ref) { echo "Invalid reference."; exit; }

$db   = getDB();
$stmt = $db->prepare("
  SELECT b.*, h.name AS hotel_name, h.city, h.state, h.country, h.address,
         h.stars, h.image_url, h.check_in_time, h.check_out_time,
         rt.type_name, rt.bed_type, rt.area_sqft,
         r.room_number, r.floor,
         u.name AS user_name, u.email AS user_email, u.phone AS user_phone
  FROM bookings b
  JOIN hotels    h  ON h.id  = b.hotel_id
  JOIN room_types rt ON rt.id = b.room_type_id
  JOIN rooms      r  ON r.id  = b.room_id
  JOIN users      u  ON u.id  = b.user_id
  WHERE b.booking_ref = ?
    AND (b.user_id = ? OR ? = 'admin')
  LIMIT 1
");
$stmt->bind_param("sis", $ref, $user['id'], $user['role']);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
if (!$b) { echo "Booking not found or access denied."; exit; }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Invoice <?= sanitize($b['booking_ref']) ?> — LuxeStay</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#f5f5f0;color:#1a1a2e;min-height:100vh;padding:30px 20px}
.invoice{max-width:720px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,.12)}
.inv-header{background:linear-gradient(135deg,#0a0d14,#12233a);color:#e8e4dc;padding:30px 36px;display:flex;justify-content:space-between;align-items:flex-start}
.inv-brand{font-family:Georgia,serif;font-size:1.5em;color:#c9a84c;font-weight:700}
.inv-brand small{display:block;font-family:'Segoe UI',sans-serif;font-size:.45em;color:#8a8799;margin-top:3px}
.inv-ref{text-align:right}
.inv-ref h2{font-size:1.1em;color:#c9a84c;font-family:Georgia,serif}
.inv-ref p{font-size:.75em;color:#8a8799;margin-top:4px}
.inv-body{padding:30px 36px}
.section{margin-bottom:24px}
.section-title{font-size:.72em;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#c9a84c;border-bottom:1px solid #e5e0d8;padding-bottom:6px;margin-bottom:12px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.field label{font-size:.7em;color:#8a8799;display:block;margin-bottom:2px;text-transform:uppercase;letter-spacing:.4px}
.field p{font-size:.88em;color:#1a1a2e;font-weight:500}
.hotel-banner{background:#f8f6f0;border-radius:10px;padding:14px;display:flex;gap:14px;align-items:center;margin-bottom:20px}
.hotel-banner img{width:70px;height:70px;border-radius:8px;object-fit:cover;flex-shrink:0}
.hotel-banner h3{font-size:.95em;font-weight:600;margin-bottom:3px}
.hotel-banner p{font-size:.76em;color:#8a8799}
.stars{color:#c9a84c;font-size:.82em}
table{width:100%;border-collapse:collapse;font-size:.83em}
th{background:#f8f6f0;padding:9px 12px;text-align:left;font-weight:600;font-size:.78em;text-transform:uppercase;letter-spacing:.4px;color:#8a8799}
td{padding:9px 12px;border-bottom:1px solid #f0ece4}
.total-row td{font-weight:700;font-size:.95em;color:#1a1a2e;border-bottom:none}
.grand-row td{font-size:1em;font-weight:700;color:#1a1a2e;border-top:2px solid #c9a84c;background:#fffdf7}
.badge{display:inline-block;padding:3px 10px;border-radius:99px;font-size:.72em;font-weight:600;background:#e8f5e9;color:#2e7d32}
.inv-footer{background:#f8f6f0;border-top:1px solid #e5e0d8;padding:18px 36px;display:flex;justify-content:space-between;align-items:center;flex-wrap:gap}
.inv-footer p{font-size:.72em;color:#8a8799}
.print-btn{padding:10px 22px;background:linear-gradient(135deg,#c9a84c,#a07830);border:none;border-radius:9px;color:#fff;font-size:.82em;font-weight:600;cursor:pointer}
@media print{.print-btn,.back-btn{display:none}body{background:#fff;padding:0}.invoice{box-shadow:none;border-radius:0}}
.back-btn{display:inline-block;margin-bottom:16px;padding:8px 16px;background:#1a1a2e;color:#c9a84c;border-radius:8px;text-decoration:none;font-size:.8em}
</style>
</head>
<body>
<a class="back-btn" href="bookings.php">← Back to Bookings</a>
<div class="invoice">
  <div class="inv-header">
    <div class="inv-brand">🏨 LuxeStay<small>Premium Hotel Booking</small></div>
    <div class="inv-ref">
      <h2><?= sanitize($b['booking_ref']) ?></h2>
      <p>Booked on <?= date('d M Y, H:i', strtotime($b['booked_at'])) ?></p>
      <p style="margin-top:4px"><span class="badge"><?= ucwords(str_replace('_',' ',$b['status'])) ?></span></p>
    </div>
  </div>
  <div class="inv-body">
    <!-- Hotel -->
    <div class="section">
      <div class="section-title">Hotel Details</div>
      <div class="hotel-banner">
        <img src="<?= sanitize($b['image_url']??'') ?>" onerror="this.src='https://images.unsplash.com/photo-1455587734955-081b22074882?w=200&q=60'" alt="">
        <div>
          <h3><?= sanitize($b['hotel_name']) ?></h3>
          <div class="stars"><?= str_repeat('★',$b['stars']).str_repeat('☆',5-$b['stars']) ?></div>
          <p><?= sanitize($b['address']??$b['city'].', '.$b['state']) ?></p>
        </div>
      </div>
    </div>
    <!-- Stay Details -->
    <div class="section">
      <div class="section-title">Stay Details</div>
      <div class="grid2">
        <div class="field"><label>Check-in</label><p><?= date('D, d M Y',$s=strtotime($b['checkin_date'])) ?> at <?= $b['check_in_time'] ?></p></div>
        <div class="field"><label>Check-out</label><p><?= date('D, d M Y',strtotime($b['checkout_date'])) ?> at <?= $b['check_out_time'] ?></p></div>
        <div class="field"><label>Duration</label><p><?= $b['nights'] ?> night<?= $b['nights']!=1?'s':'' ?> · <?= $b['guests'] ?> guest<?= $b['guests']!=1?'s':'' ?></p></div>
        <div class="field"><label>Room</label><p><?= sanitize($b['type_name']) ?> · Floor <?= $b['floor'] ?> · Room #<?= sanitize($b['room_number']) ?></p></div>
        <div class="field"><label>Bed Type</label><p><?= sanitize($b['bed_type']) ?></p></div>
        <div class="field"><label>Area</label><p><?= $b['area_sqft'] ?> sq.ft</p></div>
      </div>
    </div>
    <!-- Guest -->
    <div class="section">
      <div class="section-title">Guest Information</div>
      <div class="grid2">
        <div class="field"><label>Name</label><p><?= sanitize($b['guest_name']) ?></p></div>
        <div class="field"><label>Email</label><p><?= sanitize($b['guest_email']) ?></p></div>
        <?php if ($b['user_phone']??$b['guest_phone']??''): ?>
        <div class="field"><label>Phone</label><p><?= sanitize($b['user_phone']??$b['guest_phone']) ?></p></div>
        <?php endif; ?>
        <div class="field"><label>Payment</label><p><?= sanitize($b['payment_method']??'Pay at Hotel') ?></p></div>
      </div>
    </div>
    <!-- Charges -->
    <div class="section">
      <div class="section-title">Charges</div>
      <table>
        <tr><th>Description</th><th>Rate</th><th>Qty</th><th>Amount</th></tr>
        <tr>
          <td><?= sanitize($b['type_name']) ?> Room</td>
          <td>₹<?= number_format($b['price_per_night']) ?>/night</td>
          <td><?= $b['nights'] ?> night<?= $b['nights']!=1?'s':'' ?></td>
          <td>₹<?= number_format($b['subtotal']) ?></td>
        </tr>
        <tr><td colspan="3">GST (18%)</td><td>₹<?= number_format($b['taxes']) ?></td></tr>
        <tr class="grand-row">
          <td colspan="3"><strong>Total Amount Payable</strong></td>
          <td><strong>₹<?= number_format($b['total_amount']) ?></strong></td>
        </tr>
      </table>
    </div>
  </div>
  <div class="inv-footer">
    <p>Thank you for choosing LuxeStay. We hope you have a wonderful stay!</p>
    <button class="print-btn" onclick="window.print()">🖨️ Print Invoice</button>
  </div>
</div>
</body>
</html>
