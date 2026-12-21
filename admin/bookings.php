<?php
require_once '../includes/config.php';
startSecureSession();
if (!isLoggedIn() || currentUser()['role'] !== 'admin') redirect(BASE_URL . 'auth/login.php');
$user = currentUser();
$db   = getDB();

$status = $_GET['status'] ?? '';
$city   = $_GET['city']   ?? '';
$search = trim($_GET['q'] ?? '');

$where  = ["1=1"];
$params = []; $types = "";
if ($status) { $where[] = "b.status=?"; $params[]=$status; $types.="s"; }
if ($city)   { $where[] = "h.city=?";   $params[]=$city;   $types.="s"; }
if ($search) { $where[] = "(b.booking_ref LIKE ? OR b.guest_name LIKE ? OR b.guest_email LIKE ?)";
               $s="%$search%"; $params[]=$s;$params[]=$s;$params[]=$s; $types.="sss"; }

$sql = "SELECT b.*, h.name AS hotel_name, h.city, rt.type_name, r.room_number
        FROM bookings b JOIN hotels h ON h.id=b.hotel_id
        JOIN room_types rt ON rt.id=b.room_type_id JOIN rooms r ON r.id=b.room_id
        WHERE ".implode(' AND ',$where)." ORDER BY b.booked_at DESC";
$stmt = $db->prepare($sql);
if ($params) { $stmt->bind_param($types,...$params); }
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$cities = $db->query("SELECT DISTINCT city FROM hotels ORDER BY city")->fetch_all(MYSQLI_ASSOC);
$statusList = ['confirmed','checked_in','checked_out','cancelled','pending'];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>All Bookings — LuxeStay Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../static/css/style.css">
<style>
body{overflow:auto}.shell{height:auto;min-height:100vh}.chat-main{overflow:auto;padding:0}
.filter-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px}
.filter-bar input,.filter-bar select{padding:9px 12px;background:var(--surf2);border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:.82em;outline:none}
.filter-bar input{flex:1;min-width:160px}
.filter-bar button{padding:9px 16px;background:linear-gradient(135deg,var(--gold),#a07830);border:none;border-radius:9px;color:#0a0d14;font-size:.82em;font-weight:600;cursor:pointer}
.bk-table-wrap{background:var(--surf);border:1px solid var(--border);border-radius:14px;overflow:auto}
.bk-table{width:100%;border-collapse:collapse;font-size:.8em;min-width:800px}
.bk-table th{padding:11px 13px;background:var(--surf2);color:var(--muted);font-weight:600;font-size:.75em;text-transform:uppercase;letter-spacing:.4px;text-align:left;white-space:nowrap}
.bk-table td{padding:10px 13px;border-top:1px solid rgba(201,168,76,.08);vertical-align:middle}
.bk-table tr:hover td{background:rgba(201,168,76,.03)}
.act-btn{padding:4px 10px;border-radius:7px;font-size:.72em;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;font-weight:600}
.act-cancel{background:rgba(248,113,113,.12);color:var(--red);border:1px solid rgba(248,113,113,.3)}
.act-inv{background:var(--gold-dim);color:var(--gold);border:1px solid var(--border);text-decoration:none;display:inline-block}
.result-count{font-size:.8em;color:var(--muted);margin-bottom:12px}
</style>
</head>
<body>
<div class="page-bg"></div>
<div class="shell">
  <aside class="sidebar">
    <div class="sb-brand"><span class="sb-logo">🏨</span><div><div class="sb-title">LuxeStay</div><div class="sb-sub">Admin</div></div></div>
    <nav class="sb-nav">
      <a href="../index.php"  class="sb-link">💬 Chatbot</a>
      <a href="dashboard.php" class="sb-link">📊 Dashboard</a>
      <a href="hotels.php"    class="sb-link">🏨 Hotels</a>
      <a href="rooms.php"     class="sb-link">🛏️ Rooms</a>
      <a href="bookings.php"  class="sb-link active">📋 Bookings</a>
      <a href="users.php"     class="sb-link">👥 Users</a>
    </nav>
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="sb-uinfo"><div class="sb-uname"><?= sanitize($user['name']) ?></div><div class="sb-uemail">Admin</div></div>
      <a href="../auth/logout.php" class="sb-logout">⏻</a>
    </div>
  </aside>

  <main class="chat-main">
    <div class="page-wrap">
      <h1 class="page-title">📋 All Bookings</h1>
      <p class="page-sub">Manage and track all hotel reservations</p>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" placeholder="🔍 Search ref, guest, email…" value="<?= sanitize($search) ?>">
        <select name="city">
          <option value="">All Cities</option>
          <?php foreach ($cities as $c): ?>
          <option value="<?= sanitize($c['city']) ?>" <?= $city===$c['city']?'selected':'' ?>><?= sanitize($c['city']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status">
          <option value="">All Status</option>
          <?php foreach ($statusList as $s): ?>
          <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
        <?php if ($status||$city||$search): ?><a href="bookings.php" style="padding:9px 14px;background:var(--surf3);border:1px solid var(--border);border-radius:9px;color:var(--muted);font-size:.82em;text-decoration:none">✕ Clear</a><?php endif; ?>
      </form>

      <div class="result-count"><?= count($bookings) ?> booking<?= count($bookings)!=1?'s':'' ?> found</div>

      <div class="bk-table-wrap">
        <table class="bk-table">
          <tr>
            <th>Ref</th><th>Guest</th><th>Hotel</th><th>Room</th>
            <th>Check-in</th><th>Check-out</th><th>Nights</th>
            <th>Total</th><th>Status</th><th>Actions</th>
          </tr>
          <?php foreach ($bookings as $b):
            $sc = ['confirmed'=>'confirmed','cancelled'=>'cancelled','checked_in'=>'checked_in','checked_out'=>'checked_out'];
            $cls = $sc[$b['status']] ?? 'confirmed';
          ?>
          <tr>
            <td><span style="font-family:'Playfair Display',serif;color:var(--gold);font-size:.88em"><?= sanitize($b['booking_ref']) ?></span></td>
            <td>
              <div style="font-weight:500"><?= sanitize($b['guest_name']) ?></div>
              <div style="font-size:.74em;color:var(--muted)"><?= sanitize($b['guest_email']) ?></div>
            </td>
            <td>
              <div><?= sanitize($b['hotel_name']) ?></div>
              <div style="font-size:.74em;color:var(--muted)"><?= sanitize($b['city']) ?></div>
            </td>
            <td>
              <div><?= sanitize($b['type_name']) ?></div>
              <div style="font-size:.74em;color:var(--muted)">Room #<?= sanitize($b['room_number']) ?></div>
            </td>
            <td style="white-space:nowrap"><?= date('d M Y',strtotime($b['checkin_date'])) ?></td>
            <td style="white-space:nowrap"><?= date('d M Y',strtotime($b['checkout_date'])) ?></td>
            <td style="text-align:center"><?= $b['nights'] ?></td>
            <td style="color:var(--green);font-weight:600">₹<?= number_format($b['total_amount']) ?></td>
            <td><span class="status-badge <?= $cls ?>"><?= ucwords(str_replace('_',' ',$b['status'])) ?></span></td>
            <td>
              <div style="display:flex;gap:5px;flex-wrap:wrap">
                <a class="act-btn act-inv" href="../invoice.php?ref=<?= urlencode($b['booking_ref']) ?>" target="_blank">🖨️</a>
                <?php if (in_array($b['status'],['confirmed','pending']) && $b['checkin_date']>date('Y-m-d')): ?>
                <button class="act-btn act-cancel" onclick="cancelBk(<?= $b['id'] ?>,this)">✕</button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($bookings)): ?>
          <tr><td colspan="10" style="text-align:center;padding:30px;color:var(--muted)">No bookings found.</td></tr>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </main>
</div>
<script>
async function cancelBk(id, btn) {
  if (!confirm('Cancel this booking?')) return;
  const res  = await fetch('../api/bookings.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'cancel',id})});
  const data = await res.json();
  if (data.success) { location.reload(); }
  else alert('Error: '+(data.error||'Failed'));
}
</script>
</body>
</html>
