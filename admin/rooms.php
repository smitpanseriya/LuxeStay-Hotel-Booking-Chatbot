<?php
require_once '../includes/config.php';
startSecureSession();
if (!isLoggedIn() || currentUser()['role'] !== 'admin') redirect(BASE_URL . 'auth/login.php');
$user = currentUser();
$db   = getDB();

$msg = $err = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rid    = (int)($_POST['room_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $valid  = ['available','occupied','maintenance','reserved'];
    if ($rid && in_array($status, $valid)) {
        $db->query("UPDATE rooms SET status='$status' WHERE id=$rid");
        $msg = "Room status updated successfully.";
    }
}

$hotelId = (int)($_GET['hotel'] ?? 0);
$hotels  = $db->query("SELECT id,name,city FROM hotels WHERE is_active=1 ORDER BY city,name")->fetch_all(MYSQLI_ASSOC);

$rooms = [];
if ($hotelId) {
    $stmt = $db->prepare("
      SELECT r.*, rt.type_name, rt.price_per_night, rt.bed_type, rt.max_guests
      FROM rooms r JOIN room_types rt ON rt.id=r.room_type_id
      WHERE r.hotel_id=? ORDER BY r.floor, r.room_number
    ");
    $stmt->bind_param("i", $hotelId); $stmt->execute();
    $rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$statusOpts = ['available'=>'✅ Available','occupied'=>'🔴 Occupied','maintenance'=>'🔧 Maintenance','reserved'=>'📌 Reserved'];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Room Management — LuxeStay Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../static/css/style.css">
<style>
body{overflow:auto}.shell{height:auto;min-height:100vh}.chat-main{overflow:auto;padding:0}
.filter-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px;align-items:center}
.filter-bar select,.filter-bar input{padding:9px 13px;background:var(--surf2);border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:.82em;outline:none}
.filter-bar button{padding:9px 18px;background:linear-gradient(135deg,var(--gold),#a07830);border:none;border-radius:9px;color:#0a0d14;font-size:.82em;font-weight:600;cursor:pointer}
.room-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;margin-bottom:20px}
.room-block{background:var(--surf);border:1px solid var(--border);border-radius:11px;padding:13px;transition:border-color .2s}
.room-block.available  {border-left:3px solid var(--green)}
.room-block.occupied   {border-left:3px solid var(--red)}
.room-block.maintenance{border-left:3px solid #fbbf24}
.room-block.reserved   {border-left:3px solid var(--blue)}
.rb-num{font-size:1.2em;font-weight:700;color:var(--text)}
.rb-type{font-size:.72em;color:var(--muted);margin:2px 0}
.rb-floor{font-size:.7em;color:var(--muted)}
.rb-price{font-size:.76em;color:var(--gold);margin:4px 0}
.rb-status{font-size:.7em;font-weight:600;margin-top:6px}
.rb-status.available  {color:var(--green)}.rb-status.occupied{color:var(--red)}.rb-status.maintenance{color:#fbbf24}.rb-status.reserved{color:var(--blue)}
.rb-select{width:100%;margin-top:8px;padding:5px 6px;background:var(--surf2);border:1px solid var(--border);border-radius:7px;color:var(--text);font-size:.72em;outline:none}
.rb-upd{width:100%;margin-top:5px;padding:5px;background:var(--gold);border:none;border-radius:7px;color:#0a0d14;font-size:.72em;font-weight:600;cursor:pointer}
.floor-title{font-size:.78em;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.6px;margin:16px 0 8px;padding-bottom:5px;border-bottom:1px solid var(--border)}
.summary-row{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px}
.sum-pill{padding:7px 14px;border-radius:9px;font-size:.78em;font-weight:600}
.sum-pill.a{background:rgba(74,222,128,.12);color:var(--green)}
.sum-pill.o{background:rgba(248,113,113,.12);color:var(--red)}
.sum-pill.m{background:rgba(251,191,36,.12);color:#fbbf24}
.sum-pill.t{background:var(--surf2);color:var(--muted)}
.alert{padding:10px 14px;border-radius:9px;font-size:.82em;margin-bottom:14px}
.alert-ok{background:rgba(74,222,128,.1);border:1px solid rgba(74,222,128,.3);color:#86efac}
</style>
</head>
<body>
<div class="page-bg"></div>
<div class="shell">
  <aside class="sidebar">
    <div class="sb-brand"><span class="sb-logo">🏨</span><div><div class="sb-title">LuxeStay</div><div class="sb-sub">Admin Panel</div></div></div>
    <nav class="sb-nav">
      <a href="../index.php"  class="sb-link">💬 Chatbot</a>
      <a href="dashboard.php" class="sb-link">📊 Dashboard</a>
      <a href="hotels.php"    class="sb-link">🏨 Hotels</a>
      <a href="rooms.php"     class="sb-link active">🛏️ Rooms</a>
      <a href="bookings.php"  class="sb-link">📋 Bookings</a>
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
      <h1 class="page-title">🛏️ Room Management</h1>
      <p class="page-sub">View and update room status across all hotels</p>

      <?php if ($msg): ?><div class="alert alert-ok">✅ <?= sanitize($msg) ?></div><?php endif; ?>

      <form method="GET" class="filter-bar">
        <select name="hotel" onchange="this.form.submit()">
          <option value="">— Select Hotel —</option>
          <?php foreach ($hotels as $h): ?>
          <option value="<?= $h['id'] ?>" <?= $hotelId===$h['id']?'selected':'' ?>><?= sanitize($h['name']) ?> (<?= sanitize($h['city']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </form>

      <?php if ($rooms):
        $floors = [];
        foreach ($rooms as $r) $floors[$r['floor']][] = $r;
        $avail = count(array_filter($rooms, fn($r)=>$r['status']==='available'));
        $occ   = count(array_filter($rooms, fn($r)=>$r['status']==='occupied'));
        $maint = count(array_filter($rooms, fn($r)=>$r['status']==='maintenance'));
      ?>
      <div class="summary-row">
        <span class="sum-pill t">Total: <?= count($rooms) ?></span>
        <span class="sum-pill a">✅ Available: <?= $avail ?></span>
        <span class="sum-pill o">🔴 Occupied: <?= $occ ?></span>
        <span class="sum-pill m">🔧 Maintenance: <?= $maint ?></span>
        <span style="font-size:.8em;color:var(--muted);align-self:center">Occupancy: <?= count($rooms)>0?round($occ/count($rooms)*100):0 ?>%</span>
      </div>

      <?php foreach ($floors as $floor => $fRooms): ?>
      <div class="floor-title">Floor <?= $floor ?> &mdash; <?= count($fRooms) ?> rooms</div>
      <div class="room-grid">
        <?php foreach ($fRooms as $r): ?>
        <div class="room-block <?= $r['status'] ?>">
          <div class="rb-num">Room <?= sanitize($r['room_number']) ?></div>
          <div class="rb-type"><?= sanitize($r['type_name']) ?></div>
          <div class="rb-floor">Floor <?= $r['floor'] ?> · <?= sanitize($r['bed_type']) ?></div>
          <div class="rb-price">₹<?= number_format($r['price_per_night']) ?>/night</div>
          <div class="rb-status <?= $r['status'] ?>"><?= $statusOpts[$r['status']] ?? $r['status'] ?></div>
          <form method="POST" style="margin-top:8px">
            <input type="hidden" name="hotel" value="<?= $hotelId ?>">
            <input type="hidden" name="room_id" value="<?= $r['id'] ?>">
            <select name="status" class="rb-select">
              <?php foreach ($statusOpts as $v=>$l): ?>
              <option value="<?= $v ?>" <?= $r['status']===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="rb-upd">Update</button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>

      <?php elseif ($hotelId): ?>
      <p style="color:var(--muted)">No rooms found for this hotel.</p>
      <?php else: ?>
      <div style="text-align:center;padding:50px;color:var(--muted)">
        <div style="font-size:2.5em;margin-bottom:12px">🏨</div>
        <p>Select a hotel above to view and manage its rooms.</p>
      </div>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>
