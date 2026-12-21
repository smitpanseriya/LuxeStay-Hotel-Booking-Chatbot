<?php
require_once 'includes/config.php';
startSecureSession();
if (!isLoggedIn()) redirect(BASE_URL . 'auth/login.php');
$user = currentUser();

$db     = getDB();
$city   = trim($_GET['city'] ?? '');
$stars  = (int)($_GET['stars'] ?? 0);
$search = trim($_GET['q'] ?? '');

$where  = ["h.is_active = 1"];
$params = [];
$types  = "";

if ($city)   { $where[] = "h.city = ?";          $params[] = $city;     $types .= "s"; }
if ($stars)  { $where[] = "h.stars = ?";          $params[] = $stars;    $types .= "i"; }
if ($search) { $where[] = "h.name LIKE ?";        $params[] = "%$search%"; $types .= "s"; }

$sql  = "SELECT h.*, 
    MIN(rt.price_per_night) AS min_price,
    COUNT(DISTINCT rt.id)   AS room_type_count,
    SUM(CASE WHEN r.status='available' THEN 1 ELSE 0 END) AS available_rooms
  FROM hotels h
  LEFT JOIN room_types rt ON rt.hotel_id = h.id AND rt.is_active=1
  LEFT JOIN rooms r        ON r.hotel_id  = h.id
  WHERE " . implode(' AND ', $where) . "
  GROUP BY h.id ORDER BY h.rating DESC, h.stars DESC";

$stmt = $db->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$hotels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// City list for filter
$cities = $db->query("SELECT DISTINCT city FROM hotels WHERE is_active=1 ORDER BY city")->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Browse Hotels — LuxeStay</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="static/css/style.css">
<style>
body{overflow:auto}
.shell{height:auto;min-height:100vh}
.chat-main{overflow:auto;padding:0}
.filter-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;align-items:center}
.filter-bar input,.filter-bar select{
  padding:9px 13px;background:var(--surf2);border:1px solid var(--border);
  border-radius:9px;color:var(--text);font-family:'DM Sans',sans-serif;
  font-size:.82em;outline:none;transition:border-color .2s
}
.filter-bar input:focus,.filter-bar select:focus{border-color:rgba(201,168,76,.5)}
.filter-bar input{flex:1;min-width:180px}
.filter-bar button{
  padding:9px 18px;background:linear-gradient(135deg,var(--gold),#a07830);
  border:none;border-radius:9px;color:#0a0d14;font-family:'DM Sans',sans-serif;
  font-size:.82em;font-weight:600;cursor:pointer
}
.hp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:16px}
.hp-card{background:var(--surf);border:1px solid var(--border);border-radius:14px;overflow:hidden;transition:border-color .2s,transform .2s;display:flex;flex-direction:column}
.hp-card:hover{border-color:rgba(201,168,76,.5);transform:translateY(-2px)}
.hp-card img{width:100%;height:170px;object-fit:cover}
.hp-card-body{padding:14px;flex:1;display:flex;flex-direction:column}
.hp-name{font-weight:600;font-size:.92em;margin-bottom:2px}
.hp-city{font-size:.75em;color:var(--muted);margin-bottom:8px}
.hp-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
.hp-stars{color:#c9a84c;font-size:.82em}
.hp-price{font-family:'Playfair Display',serif;font-size:.95em;color:var(--gold);font-weight:700}
.hp-avail{font-size:.72em;color:var(--green);margin-bottom:8px}
.hp-tags{display:flex;flex-wrap:wrap;gap:3px;margin-bottom:10px}
.hp-tag{font-size:.68em;padding:2px 7px;background:var(--gold-dim);border:1px solid rgba(201,168,76,.2);border-radius:99px;color:var(--gold-lt)}
.hp-btn{margin-top:auto;padding:9px;background:linear-gradient(135deg,var(--gold),#a07830);color:#0a0d14;border:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:.8em;font-weight:600;cursor:pointer;transition:opacity .2s;text-decoration:none;display:block;text-align:center}
.hp-btn:hover{opacity:.88}
.result-count{font-size:.82em;color:var(--muted);margin-bottom:14px}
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
      <a href="bookings.php" class="sb-link">📋 My Bookings</a>
      <a href="hotels.php"   class="sb-link active">🏨 Browse Hotels</a>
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

  <main class="chat-main">
    <div class="page-wrap">
      <h1 class="page-title">🏨 Browse Hotels</h1>
      <p class="page-sub">Explore our curated collection of premium properties</p>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" placeholder="🔍 Search hotel name…" value="<?= sanitize($search) ?>">
        <select name="city">
          <option value="">All Cities</option>
          <?php foreach ($cities as $c): ?>
          <option value="<?= sanitize($c['city']) ?>" <?= $city===$c['city']?'selected':'' ?>>
            <?= sanitize($c['city']) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <select name="stars">
          <option value="">All Stars</option>
          <?php for ($s=5;$s>=2;$s--): ?>
          <option value="<?= $s ?>" <?= $stars===$s?'selected':'' ?>><?= $s ?> ★</option>
          <?php endfor; ?>
        </select>
        <button type="submit">Search</button>
        <?php if ($city||$stars||$search): ?>
        <a href="hotels.php" style="padding:9px 14px;background:var(--surf3);border:1px solid var(--border);border-radius:9px;color:var(--muted);font-size:.82em;text-decoration:none">✕ Clear</a>
        <?php endif; ?>
      </form>

      <div class="result-count"><?= count($hotels) ?> hotel<?= count($hotels)!=1?'s':'' ?> found</div>

      <div class="hp-grid">
        <?php foreach ($hotels as $h):
          $amen = array_slice(explode(',', $h['amenities']??''), 0, 4);
          $stars_html = str_repeat('★', $h['stars']) . str_repeat('☆', 5-$h['stars']);
        ?>
        <div class="hp-card">
          <img src="<?= sanitize($h['image_url']??'') ?>"
               alt="<?= sanitize($h['name']) ?>"
               onerror="this.src='https://images.unsplash.com/photo-1455587734955-081b22074882?w=400&q=60'">
          <div class="hp-card-body">
            <div class="hp-name"><?= sanitize($h['name']) ?></div>
            <div class="hp-city">📍 <?= sanitize($h['city'].', '.($h['state']??$h['country'])) ?></div>
            <div class="hp-row">
              <div class="hp-stars"><?= $stars_html ?> <span style="color:#8a8799"><?= $h['rating'] ?>/5</span></div>
              <div class="hp-price">₹<?= number_format($h['min_price']??0) ?><span style="font-size:.7em;color:#8a8799">/night</span></div>
            </div>
            <?php if ($h['available_rooms']): ?>
            <div class="hp-avail">● <?= $h['available_rooms'] ?> room<?= $h['available_rooms']!=1?'s':'' ?> available</div>
            <?php else: ?>
            <div style="font-size:.72em;color:var(--red);margin-bottom:8px">○ Check availability via chatbot</div>
            <?php endif; ?>
            <div class="hp-tags">
              <?php foreach ($amen as $a): ?>
              <span class="hp-tag"><?= sanitize(trim($a)) ?></span>
              <?php endforeach; ?>
            </div>
            <a class="hp-btn" href="index.php?city=<?= urlencode($h['city']) ?>">Book via Chatbot →</a>
          </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($hotels)): ?>
        <div style="grid-column:1/-1;text-align:center;padding:50px;color:var(--muted)">
          <div style="font-size:2.5em;margin-bottom:12px">🔍</div>
          <p>No hotels match your search. <a href="hotels.php" style="color:var(--gold)">Clear filters</a></p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
</body>
</html>
