<?php
require_once '../includes/config.php';
startSecureSession();
if (!isLoggedIn() || currentUser()['role'] !== 'admin') redirect(BASE_URL . 'auth/login.php');
$user = currentUser();
$db   = getDB();

$msg = $err = '';

// Toggle active status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hid    = (int)($_POST['hotel_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($hid && $action === 'toggle') {
        $db->query("UPDATE hotels SET is_active = 1 - is_active WHERE id=$hid");
        $msg = "Hotel status updated.";
    }
}

$hotels = $db->query("
  SELECT h.*, 
    COUNT(DISTINCT rt.id)  AS room_types,
    COUNT(DISTINCT r.id)   AS total_rooms,
    SUM(r.status='available') AS avail_rooms,
    COUNT(DISTINCT b.id)   AS total_bookings,
    COALESCE(SUM(b.total_amount),0) AS revenue
  FROM hotels h
  LEFT JOIN room_types rt ON rt.hotel_id=h.id
  LEFT JOIN rooms r        ON r.hotel_id=h.id
  LEFT JOIN bookings b     ON b.hotel_id=h.id AND b.status='confirmed'
  GROUP BY h.id ORDER BY h.city,h.name
")->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hotels — LuxeStay Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../static/css/style.css">
<style>
body{overflow:auto}.shell{height:auto;min-height:100vh}.chat-main{overflow:auto;padding:0}
.hotel-adm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px}
.hac{background:var(--surf);border:1px solid var(--border);border-radius:14px;overflow:hidden;transition:border-color .2s}
.hac:hover{border-color:rgba(201,168,76,.4)}
.hac.inactive{opacity:.55}
.hac img{width:100%;height:140px;object-fit:cover}
.hac-body{padding:14px}
.hac-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.hac-name{font-weight:600;font-size:.9em}
.hac-city{font-size:.74em;color:var(--muted);margin:2px 0 8px}
.hac-stars{color:#c9a84c;font-size:.78em}
.hac-stats{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin:10px 0}
.hac-stat{background:var(--surf2);border-radius:8px;padding:8px;text-align:center}
.hac-stat .n{font-size:1.1em;font-weight:700;color:var(--gold)}
.hac-stat .l{font-size:.65em;color:var(--muted);margin-top:1px}
.hac-footer{display:flex;gap:8px;margin-top:10px}
.toggle-btn{flex:1;padding:7px;border-radius:8px;border:none;font-family:'DM Sans',sans-serif;font-size:.78em;font-weight:600;cursor:pointer}
.toggle-btn.deact{background:rgba(248,113,113,.12);color:var(--red);border:1px solid rgba(248,113,113,.3)}
.toggle-btn.act{background:rgba(74,222,128,.12);color:var(--green);border:1px solid rgba(74,222,128,.3)}
.active-badge{display:inline-block;padding:2px 8px;border-radius:99px;font-size:.68em;font-weight:600}
.active-badge.on{background:rgba(74,222,128,.12);color:var(--green)}
.active-badge.off{background:rgba(248,113,113,.12);color:var(--red)}
.alert{padding:10px 14px;border-radius:9px;font-size:.82em;margin-bottom:14px}
.alert-ok{background:rgba(74,222,128,.1);border:1px solid rgba(74,222,128,.3);color:#86efac}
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
      <a href="hotels.php"    class="sb-link active">🏨 Hotels</a>
      <a href="rooms.php"     class="sb-link">🛏️ Rooms</a>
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
      <h1 class="page-title">🏨 Hotel Management</h1>
      <p class="page-sub"><?= count($hotels) ?> properties in the system</p>
      <?php if ($msg): ?><div class="alert alert-ok">✅ <?= sanitize($msg) ?></div><?php endif; ?>
      <div class="hotel-adm-grid">
        <?php foreach ($hotels as $h):
          $stars = str_repeat('★',$h['stars']).str_repeat('☆',5-$h['stars']);
        ?>
        <div class="hac <?= $h['is_active']?'':'inactive' ?>">
          <img src="<?= sanitize($h['image_url']??'') ?>" onerror="this.src='https://images.unsplash.com/photo-1455587734955-081b22074882?w=400&q=60'" alt="">
          <div class="hac-body">
            <div class="hac-top">
              <div>
                <div class="hac-name"><?= sanitize($h['name']) ?></div>
                <div class="hac-city">📍 <?= sanitize($h['city'].', '.($h['state']??$h['country'])) ?></div>
                <div class="hac-stars"><?= $stars ?> <?= $h['rating'] ?>/5</div>
              </div>
              <div>
                <span class="active-badge <?= $h['is_active']?'on':'off' ?>"><?= $h['is_active']?'Active':'Inactive' ?></span>
              </div>
            </div>
            <div class="hac-stats">
              <div class="hac-stat"><div class="n"><?= $h['total_rooms'] ?></div><div class="l">Rooms</div></div>
              <div class="hac-stat"><div class="n" style="color:var(--green)"><?= $h['avail_rooms'] ?></div><div class="l">Available</div></div>
              <div class="hac-stat"><div class="n"><?= $h['total_bookings'] ?></div><div class="l">Bookings</div></div>
            </div>
            <div style="font-size:.78em;color:var(--gold);font-weight:600">Revenue: ₹<?= number_format($h['revenue']) ?></div>
            <div class="hac-footer">
              <form method="POST" style="flex:1">
                <input type="hidden" name="hotel_id" value="<?= $h['id'] ?>">
                <input type="hidden" name="action" value="toggle">
                <button type="submit" class="toggle-btn <?= $h['is_active']?'deact':'act' ?>">
                  <?= $h['is_active']?'🚫 Deactivate':'✅ Activate' ?>
                </button>
              </form>
              <a href="rooms.php?hotel=<?= $h['id'] ?>" style="flex:1;padding:7px;border-radius:8px;background:var(--gold-dim);border:1px solid var(--border);color:var(--gold);text-align:center;text-decoration:none;font-size:.78em;font-weight:600">🛏️ View Rooms</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>
</body>
</html>
