<?php
require_once 'includes/config.php';
startSecureSession();
if (!isLoggedIn()) redirect(BASE_URL . 'auth/login.php');
$user = currentUser();

$db   = getDB();
$stmt = $db->prepare("
    SELECT b.*, h.name AS hotel_name, h.city, h.state, h.image_url, h.stars,
           rt.type_name, rt.bed_type, rt.area_sqft,
           r.room_number, r.floor
    FROM bookings b
    JOIN hotels h    ON h.id = b.hotel_id
    JOIN room_types rt ON rt.id = b.room_type_id
    JOIN rooms r     ON r.id  = b.room_id
    WHERE b.user_id = ?
    ORDER BY b.booked_at DESC
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

function statusBadge(string $s): string {
    $map = [
        'confirmed'   => 'confirmed',
        'checked_in'  => 'checked_in',
        'checked_out' => 'checked_out',
        'cancelled'   => 'cancelled',
        'pending'     => 'pending',
    ];
    $cls = $map[$s] ?? 'confirmed';
    $lbl = ucwords(str_replace('_',' ',$s));
    return "<span class=\"status-badge {$cls}\">{$lbl}</span>";
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Bookings — LuxeStay</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="static/css/style.css">
<style>
.bk-card{background:var(--surf);border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:16px;transition:border-color .2s}
.bk-card:hover{border-color:rgba(201,168,76,.4)}
.bk-card-top{display:flex;gap:0;align-items:stretch}
.bk-hotel-img{width:140px;height:140px;object-fit:cover;flex-shrink:0}
.bk-card-info{flex:1;padding:14px 16px;display:flex;flex-direction:column;gap:4px}
.bk-card-ref{font-family:'Playfair Display',serif;font-size:1em;color:var(--gold);font-weight:700;letter-spacing:.5px}
.bk-card-hotel{font-size:.95em;font-weight:600;margin-top:2px}
.bk-card-meta{font-size:.78em;color:var(--muted);margin-top:2px}
.bk-card-dates{display:flex;gap:16px;flex-wrap:wrap;margin-top:6px}
.bk-date-block{font-size:.76em}
.bk-date-label{color:var(--muted);font-size:.9em}
.bk-date-val{color:var(--text);font-weight:600;margin-top:1px}
.bk-card-footer{display:flex;justify-content:space-between;align-items:center;padding:10px 16px;background:var(--surf2);border-top:1px solid var(--border);flex-wrap:wrap;gap:8px}
.bk-total{font-family:'Playfair Display',serif;font-size:1em;color:var(--green);font-weight:700}
.bk-total small{font-family:'DM Sans',sans-serif;font-size:.7em;color:var(--muted);font-weight:400}
.cancel-btn{padding:6px 14px;border-radius:8px;background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.3);color:var(--red);font-family:'DM Sans',sans-serif;font-size:.76em;cursor:pointer;transition:all .2s}
.cancel-btn:hover{background:rgba(248,113,113,.2)}
.print-btn{padding:6px 14px;border-radius:8px;background:var(--gold-dim);border:1px solid var(--border);color:var(--gold);font-family:'DM Sans',sans-serif;font-size:.76em;cursor:pointer;transition:all .2s;text-decoration:none;display:inline-block}
.print-btn:hover{background:rgba(201,168,76,.25)}
.empty-box{text-align:center;padding:60px 20px;background:var(--surf);border:1px solid var(--border);border-radius:14px}
.empty-icon{font-size:3em;margin-bottom:14px}
.empty-box h3{font-family:'Playfair Display',serif;color:var(--gold);margin-bottom:8px}
.empty-box p{color:var(--muted);font-size:.85em;margin-bottom:20px}
.empty-box a{display:inline-block;padding:11px 22px;background:linear-gradient(135deg,var(--gold),#a07830);color:#0a0d14;border-radius:10px;text-decoration:none;font-weight:600;font-size:.88em}
.page-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:24px;flex-wrap:wrap;gap:12px}
.stats-row{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px}
.mini-stat{background:var(--surf);border:1px solid var(--border);border-radius:10px;padding:12px 16px;flex:1;min-width:110px}
.mini-stat .mn{font-size:1.4em;font-weight:700;color:var(--gold)}
.mini-stat .ml{font-size:.72em;color:var(--muted);margin-top:2px}
/* override for page scroll */
body{overflow:auto}
.shell{height:auto;min-height:100vh}
.chat-main{overflow:auto}
</style>
</head>
<body>
<div class="page-bg"></div>
<div class="shell">
  <aside class="sidebar">
    <div class="sb-brand">
      <span class="sb-logo">🏨</span>
      <div><div class="sb-title">LuxeStay</div><div class="sb-sub">Hotel Assistant</div></div>
    </div>
    <nav class="sb-nav">
      <a href="index.php"    class="sb-link">💬 Chatbot</a>
      <a href="bookings.php" class="sb-link active">📋 My Bookings</a>
      <a href="hotels.php"   class="sb-link">🏨 Browse Hotels</a>
      <a href="profile.php"  class="sb-link">👤 Profile</a>
      <?php if ($user['role']==='admin'): ?>
      <a href="admin/dashboard.php" class="sb-link">⚙️ Admin</a>
      <?php endif; ?>
    </nav>
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="sb-uinfo">
        <div class="sb-uname"><?= sanitize($user['name']) ?></div>
        <div class="sb-uemail"><?= sanitize($user['email']) ?></div>
      </div>
      <a href="auth/logout.php" class="sb-logout" title="Logout">⏻</a>
    </div>
  </aside>

  <main class="chat-main" style="overflow:auto;padding:0">
    <div class="page-wrap">
      <div class="page-header">
        <div>
          <h1 class="page-title">📋 My Bookings</h1>
          <p class="page-sub">All your hotel reservations in one place</p>
        </div>
        <a href="index.php" style="display:inline-block;padding:10px 18px;background:linear-gradient(135deg,var(--gold),#a07830);color:#0a0d14;border-radius:10px;text-decoration:none;font-size:.82em;font-weight:600">+ New Booking</a>
      </div>

      <?php
      $total_spent  = array_sum(array_column($bookings,'total_amount'));
      $total_nights = array_sum(array_column($bookings,'nights'));
      $confirmed    = count(array_filter($bookings, fn($b) => $b['status']==='confirmed'));
      ?>
      <div class="stats-row">
        <div class="mini-stat"><div class="mn"><?= count($bookings) ?></div><div class="ml">Total Bookings</div></div>
        <div class="mini-stat"><div class="mn"><?= $confirmed ?></div><div class="ml">Confirmed</div></div>
        <div class="mini-stat"><div class="mn"><?= $total_nights ?></div><div class="ml">Nights Stayed</div></div>
        <div class="mini-stat"><div class="mn">₹<?= number_format($total_spent) ?></div><div class="ml">Total Spent</div></div>
      </div>

      <?php if (empty($bookings)): ?>
      <div class="empty-box">
        <div class="empty-icon">🏨</div>
        <h3>No bookings yet</h3>
        <p>Start chatting with our AI assistant to find and book your perfect hotel stay.</p>
        <a href="index.php">Start Booking Now →</a>
      </div>
      <?php else: ?>
        <?php foreach ($bookings as $b): ?>
        <div class="bk-card" id="bk-<?= $b['id'] ?>">
          <div class="bk-card-top">
            <img class="bk-hotel-img"
                 src="<?= sanitize($b['image_url']??'') ?>"
                 alt="<?= sanitize($b['hotel_name']) ?>"
                 onerror="this.src='https://images.unsplash.com/photo-1455587734955-081b22074882?w=300&q=60'">
            <div class="bk-card-info">
              <div class="bk-card-ref"><?= sanitize($b['booking_ref']) ?></div>
              <div class="bk-card-hotel"><?= sanitize($b['hotel_name']) ?></div>
              <div class="bk-card-meta">
                📍 <?= sanitize($b['city'].', '.$b['state']) ?> · 
                <?= '★'.repeat($b['stars']).'☆'.repeat(5-$b['stars']) ?> ·
                🛏️ <?= sanitize($b['type_name']) ?> · Room #<?= sanitize($b['room_number']) ?> · Floor <?= (int)$b['floor'] ?>
              </div>
              <div class="bk-card-dates">
                <div class="bk-date-block">
                  <div class="bk-date-label">Check-in</div>
                  <div class="bk-date-val"><?= date('D, d M Y', strtotime($b['checkin_date'])) ?></div>
                </div>
                <div class="bk-date-block">
                  <div class="bk-date-label">Check-out</div>
                  <div class="bk-date-val"><?= date('D, d M Y', strtotime($b['checkout_date'])) ?></div>
                </div>
                <div class="bk-date-block">
                  <div class="bk-date-label">Duration</div>
                  <div class="bk-date-val"><?= $b['nights'] ?> night<?= $b['nights']!=1?'s':'' ?> · <?= $b['guests'] ?> guest<?= $b['guests']!=1?'s':'' ?></div>
                </div>
              </div>
              <div style="margin-top:6px"><?= statusBadge($b['status']) ?></div>
            </div>
          </div>
          <div class="bk-card-footer">
            <div>
              <div class="bk-total">
                ₹<?= number_format($b['total_amount']) ?>
                <small>  (₹<?= number_format($b['subtotal']) ?> + GST ₹<?= number_format($b['taxes']) ?>)</small>
              </div>
              <div style="font-size:.72em;color:var(--muted);margin-top:2px">
                ₹<?= number_format($b['price_per_night']) ?>/night · Booked <?= date('d M Y, H:i', strtotime($b['booked_at'])) ?>
              </div>
            </div>
            <div style="display:flex;gap:8px">
              <a class="print-btn" href="invoice.php?ref=<?= urlencode($b['booking_ref']) ?>" target="_blank">🖨️ Invoice</a>
              <?php if (in_array($b['status'],['confirmed','pending']) && $b['checkin_date'] > date('Y-m-d')): ?>
              <button class="cancel-btn" onclick="cancelBooking(<?= $b['id'] ?>, '<?= sanitize($b['booking_ref']) ?>')">✕ Cancel</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </main>
</div>

<script>
async function cancelBooking(id, ref) {
  if (!confirm(`Cancel booking ${ref}?\nThis action cannot be undone.`)) return;
  const res  = await fetch('api/bookings.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({action:'cancel', id})
  });
  const data = await res.json();
  if (data.success) {
    const card = document.getElementById('bk-'+id);
    card.querySelector('.status-badge').textContent = 'Cancelled';
    card.querySelector('.status-badge').className = 'status-badge cancelled';
    card.querySelector('.cancel-btn')?.remove();
    alert('Booking cancelled successfully.');
  } else {
    alert('Error: ' + (data.error||'Could not cancel.'));
  }
}
</script>
</body>
</html>
