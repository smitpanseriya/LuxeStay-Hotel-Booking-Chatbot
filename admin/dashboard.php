<?php
require_once '../includes/config.php';
startSecureSession();
if (!isLoggedIn() || currentUser()['role'] !== 'admin') {
    redirect(BASE_URL . 'auth/login.php');
}
$user = currentUser();
$db   = getDB();

// Stats
$stats = [];
$stats['hotels']   = $db->query("SELECT COUNT(*) FROM hotels WHERE is_active=1")->fetch_row()[0];
$stats['rooms']    = $db->query("SELECT COUNT(*) FROM rooms")->fetch_row()[0];
$stats['avail']    = $db->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetch_row()[0];
$stats['occupied'] = $db->query("SELECT COUNT(*) FROM rooms WHERE status='occupied'")->fetch_row()[0];
$stats['users']    = $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetch_row()[0];
$stats['bookings'] = $db->query("SELECT COUNT(*) FROM bookings")->fetch_row()[0];
$stats['revenue']  = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status='confirmed'")->fetch_row()[0];
$stats['today']    = $db->query("SELECT COUNT(*) FROM bookings WHERE DATE(booked_at)=CURDATE()")->fetch_row()[0];

// Recent bookings
$recent = $db->query("
  SELECT b.booking_ref, b.guest_name, b.checkin_date, b.checkout_date, b.total_amount, b.status, b.booked_at,
         h.name AS hotel_name, rt.type_name
  FROM bookings b
  JOIN hotels h ON h.id=b.hotel_id
  JOIN room_types rt ON rt.id=b.room_type_id
  ORDER BY b.booked_at DESC LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Room distribution by hotel
$roomDist = $db->query("
  SELECT h.name, h.city,
    SUM(CASE WHEN r.status='available'   THEN 1 ELSE 0 END) AS available,
    SUM(CASE WHEN r.status='occupied'    THEN 1 ELSE 0 END) AS occupied,
    SUM(CASE WHEN r.status='maintenance' THEN 1 ELSE 0 END) AS maintenance,
    COUNT(*) AS total
  FROM hotels h JOIN rooms r ON r.hotel_id=h.id
  GROUP BY h.id ORDER BY h.city, h.name
")->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard — LuxeStay</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../static/css/style.css">
<style>
body{overflow:auto}.shell{height:auto;min-height:100vh}.chat-main{overflow:auto;padding:0}
.admin-stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:28px}
.stat-card{background:var(--surf);border:1px solid var(--border);border-radius:12px;padding:18px}
.stat-card .sn{font-size:1.8em;font-weight:700;color:var(--gold)}
.stat-card .sl{font-size:.75em;color:var(--muted);margin-top:4px}
.stat-card.green .sn{color:var(--green)}
.stat-card.red   .sn{color:var(--red)}
.section-card{background:var(--surf);border:1px solid var(--border);border-radius:14px;margin-bottom:22px;overflow:hidden}
.section-card h3{padding:14px 18px;border-bottom:1px solid var(--border);font-family:'Playfair Display',serif;font-size:.95em;color:var(--gold)}
.adm-table{width:100%;border-collapse:collapse;font-size:.8em}
.adm-table th{padding:10px 14px;background:var(--surf2);color:var(--muted);font-weight:600;font-size:.75em;text-transform:uppercase;letter-spacing:.4px;text-align:left}
.adm-table td{padding:10px 14px;border-top:1px solid rgba(201,168,76,.08);vertical-align:middle}
.adm-table tr:hover td{background:rgba(201,168,76,.03)}
.dist-bar{height:10px;border-radius:99px;background:var(--surf2);overflow:hidden;display:flex;margin-top:4px;min-width:120px}
.dist-bar .seg-a{background:var(--green)}
.dist-bar .seg-o{background:var(--red)}
.dist-bar .seg-m{background:#fbbf24}
.adm-nav{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:22px}
.adm-nav-btn{padding:9px 16px;border-radius:9px;background:var(--surf);border:1px solid var(--border);color:var(--muted);text-decoration:none;font-size:.8em;transition:all .2s}
.adm-nav-btn:hover,.adm-nav-btn.active{background:var(--gold-dim);color:var(--gold);border-color:var(--gold)}
</style>
</head>
<body>
<div class="page-bg"></div>
<div class="shell">
  <aside class="sidebar">
    <div class="sb-brand"><span class="sb-logo">🏨</span><div><div class="sb-title">LuxeStay</div><div class="sb-sub">Admin Panel</div></div></div>
    <nav class="sb-nav">
      <a href="../index.php"           class="sb-link">💬 Chatbot</a>
      <a href="dashboard.php"          class="sb-link active">📊 Dashboard</a>
      <a href="hotels.php"             class="sb-link">🏨 Hotels</a>
      <a href="rooms.php"              class="sb-link">🛏️ Rooms</a>
      <a href="bookings.php"           class="sb-link">📋 Bookings</a>
      <a href="users.php"              class="sb-link">👥 Users</a>
    </nav>
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="sb-uinfo"><div class="sb-uname"><?= sanitize($user['name']) ?></div><div class="sb-uemail">Admin</div></div>
      <a href="../auth/logout.php" class="sb-logout" title="Logout">⏻</a>
    </div>
  </aside>

  <main class="chat-main">
    <div class="page-wrap">
      <h1 class="page-title">📊 Admin Dashboard</h1>
      <p class="page-sub">Overview of LuxeStay operations</p>

      <div class="admin-stats">
        <div class="stat-card"><div class="sn"><?= $stats['hotels'] ?></div><div class="sl">🏨 Hotels</div></div>
        <div class="stat-card"><div class="sn"><?= $stats['rooms'] ?></div><div class="sl">🚪 Total Rooms</div></div>
        <div class="stat-card green"><div class="sn"><?= $stats['avail'] ?></div><div class="sl">✅ Available</div></div>
        <div class="stat-card red"><div class="sn"><?= $stats['occupied'] ?></div><div class="sl">🔴 Occupied</div></div>
        <div class="stat-card"><div class="sn"><?= $stats['users'] ?></div><div class="sl">👥 Users</div></div>
        <div class="stat-card"><div class="sn"><?= $stats['bookings'] ?></div><div class="sl">📋 Bookings</div></div>
        <div class="stat-card"><div class="sn"><?= $stats['today'] ?></div><div class="sl">📅 Today</div></div>
        <div class="stat-card green"><div class="sn" style="font-size:1.2em">₹<?= number_format($stats['revenue']) ?></div><div class="sl">💰 Revenue</div></div>
      </div>

      <div class="adm-nav">
        <a href="hotels.php"   class="adm-nav-btn">🏨 Manage Hotels</a>
        <a href="rooms.php"    class="adm-nav-btn">🛏️ Manage Rooms</a>
        <a href="bookings.php" class="adm-nav-btn">📋 All Bookings</a>
        <a href="users.php"    class="adm-nav-btn">👥 All Users</a>
      </div>

      <!-- Room distribution -->
      <div class="section-card">
        <h3>🛏️ Room Distribution by Hotel</h3>
        <table class="adm-table">
          <tr><th>Hotel</th><th>City</th><th>Available</th><th>Occupied</th><th>Maintenance</th><th>Total</th><th>Occupancy</th></tr>
          <?php foreach ($roomDist as $r):
            $occ = $r['total'] > 0 ? round($r['occupied']/$r['total']*100) : 0;
          ?>
          <tr>
            <td style="font-weight:500"><?= sanitize($r['name']) ?></td>
            <td style="color:var(--muted)"><?= sanitize($r['city']) ?></td>
            <td style="color:var(--green)"><?= $r['available'] ?></td>
            <td style="color:var(--red)"><?= $r['occupied'] ?></td>
            <td style="color:#fbbf24"><?= $r['maintenance'] ?></td>
            <td><?= $r['total'] ?></td>
            <td style="min-width:140px">
              <div style="font-size:.75em;margin-bottom:3px"><?= $occ ?>%</div>
              <div class="dist-bar">
                <div class="seg-a" style="width:<?= $r['total']>0?round($r['available']/$r['total']*100):0 ?>%"></div>
                <div class="seg-o" style="width:<?= $r['total']>0?round($r['occupied']/$r['total']*100):0 ?>%"></div>
                <div class="seg-m" style="width:<?= $r['total']>0?round($r['maintenance']/$r['total']*100):0 ?>%"></div>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>

      <!-- Recent bookings -->
      <div class="section-card">
        <h3>📋 Recent Bookings</h3>
        <table class="adm-table">
          <tr><th>Ref</th><th>Guest</th><th>Hotel</th><th>Room Type</th><th>Check-in</th><th>Amount</th><th>Status</th></tr>
          <?php foreach ($recent as $b):
            $sc = ['confirmed'=>'confirmed','cancelled'=>'cancelled','checked_in'=>'checked_in','checked_out'=>'checked_out'];
            $cls = $sc[$b['status']] ?? 'confirmed';
          ?>
          <tr>
            <td><span style="font-family:'Playfair Display',serif;color:var(--gold);font-size:.88em"><?= sanitize($b['booking_ref']) ?></span></td>
            <td><?= sanitize($b['guest_name']) ?></td>
            <td style="font-size:.82em"><?= sanitize($b['hotel_name']) ?></td>
            <td style="color:var(--muted)"><?= sanitize($b['type_name']) ?></td>
            <td style="color:var(--muted)"><?= date('d M Y',strtotime($b['checkin_date'])) ?></td>
            <td style="color:var(--green);font-weight:600">₹<?= number_format($b['total_amount']) ?></td>
            <td><span class="status-badge <?= $cls ?>"><?= ucwords(str_replace('_',' ',$b['status'])) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </table>
        <div style="padding:12px 18px"><a href="bookings.php" style="color:var(--gold);font-size:.8em">View all bookings →</a></div>
      </div>
    </div>
  </main>
</div>
</body>
</html>
