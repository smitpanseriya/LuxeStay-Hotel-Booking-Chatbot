<?php
require_once 'includes/config.php';
startSecureSession();

if (!isLoggedIn()) {
    redirect(BASE_URL . 'auth/login.php');
}

$user = currentUser();

// Reset chat session on fresh page load
$_SESSION['chat_state']  = 'start';
$_SESSION['chat_prefs']  = [];
$_SESSION['chat_hotels'] = [];
$_SESSION['chat_target'] = null;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>LuxeStay — Hotel Booking Assistant</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="static/css/style.css">
</head>
<body>
<div class="page-bg"></div>

<div class="shell">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sb-brand">
      <span class="sb-logo">🏨</span>
      <div>
        <div class="sb-title">LuxeStay</div>
        <div class="sb-sub">Hotel Assistant</div>
      </div>
    </div>
    <nav class="sb-nav">
      <a href="index.php" class="sb-link active">💬 Chatbot</a>
      <a href="bookings.php" class="sb-link">📋 My Bookings</a>
      <a href="hotels.php" class="sb-link">🏨 Browse Hotels</a>
      <?php if ($user['role']==='admin'): ?>
      <a href="admin/dashboard.php" class="sb-link">⚙️ Admin Panel</a>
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

  <!-- Chat area -->
  <main class="chat-main">
    <div class="chat-header">
      <div class="ch-left">
        <div class="ch-avatar">🤖</div>
        <div>
          <div class="ch-name">LuxeStay AI</div>
          <div class="ch-status"><span class="dot"></span> Online — Ready to help</div>
        </div>
      </div>
      <div class="ch-right">
        <button class="hdr-btn" id="rooms-btn" title="Room Availability">🛏️ Rooms</button>
        <button class="hdr-btn" id="reset-btn" title="New search">↺ New Search</button>
      </div>
    </div>

    <div class="chat-history" id="chat-history"></div>

    <div id="typing-wrap" style="display:none">
      <div class="typing-row">
        <div class="t-avatar">🤖</div>
        <div class="typing-bubble"><span></span><span></span><span></span></div>
      </div>
    </div>

    <div class="input-row">
      <input type="text" id="user-input" placeholder="Type a city, date, budget, or question…" autocomplete="off">
      <button id="send-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
        </svg>
      </button>
    </div>
  </main>

  <!-- Room availability panel (slide-in) -->
  <div class="rooms-panel" id="rooms-panel">
    <div class="rp-header">
      <h3>🛏️ Room Status</h3>
      <button onclick="document.getElementById('rooms-panel').classList.remove('open')">✕</button>
    </div>
    <div class="rp-filter">
      <select id="rp-hotel" onchange="loadRooms()"><option value="">— Select Hotel —</option></select>
      <select id="rp-type"  onchange="loadRooms()"><option value="">All Types</option></select>
    </div>
    <div id="rp-legend" class="rp-legend">
      <span class="leg available">Available</span>
      <span class="leg occupied">Occupied</span>
      <span class="leg maintenance">Maintenance</span>
    </div>
    <div id="rp-grid" class="rp-grid"></div>
  </div>
</div>

<script src="static/js/script.js"></script>
<script>
// Pass user data to JS
window.LUXE_USER = {
  name:  <?= json_encode($user['name']) ?>,
  email: <?= json_encode($user['email']) ?>,
};
window.BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>
</body>
</html>
