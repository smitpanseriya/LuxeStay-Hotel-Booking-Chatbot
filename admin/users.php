<?php
require_once '../includes/config.php';
startSecureSession();
if (!isLoggedIn() || currentUser()['role'] !== 'admin') redirect(BASE_URL . 'auth/login.php');
$user = currentUser();
$db   = getDB();

$users = $db->query("
  SELECT u.*, 
    COUNT(b.id)               AS booking_count,
    COALESCE(SUM(b.total_amount),0) AS total_spent
  FROM users u
  LEFT JOIN bookings b ON b.user_id=u.id
  GROUP BY u.id ORDER BY u.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Users — LuxeStay Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../static/css/style.css">
<style>
body{overflow:auto}.shell{height:auto;min-height:100vh}.chat-main{overflow:auto;padding:0}
.bk-table-wrap{background:var(--surf);border:1px solid var(--border);border-radius:14px;overflow:auto}
.bk-table{width:100%;border-collapse:collapse;font-size:.82em;min-width:700px}
.bk-table th{padding:11px 14px;background:var(--surf2);color:var(--muted);font-weight:600;font-size:.75em;text-transform:uppercase;letter-spacing:.4px;text-align:left}
.bk-table td{padding:10px 14px;border-top:1px solid rgba(201,168,76,.08);vertical-align:middle}
.bk-table tr:hover td{background:rgba(201,168,76,.03)}
.u-avatar{width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,var(--gold),#a07830);color:#0a0d14;font-weight:700;display:flex;align-items:center;justify-content:center;font-size:.82em}
.role-badge{padding:3px 10px;border-radius:99px;font-size:.72em;font-weight:600}
.role-badge.admin{background:rgba(201,168,76,.15);color:var(--gold)}
.role-badge.user{background:var(--surf2);color:var(--muted)}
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
      <a href="bookings.php"  class="sb-link">📋 Bookings</a>
      <a href="users.php"     class="sb-link active">👥 Users</a>
    </nav>
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="sb-uinfo"><div class="sb-uname"><?= sanitize($user['name']) ?></div><div class="sb-uemail">Admin</div></div>
      <a href="../auth/logout.php" class="sb-logout">⏻</a>
    </div>
  </aside>
  <main class="chat-main">
    <div class="page-wrap">
      <h1 class="page-title">👥 User Management</h1>
      <p class="page-sub"><?= count($users) ?> registered users</p>
      <div class="bk-table-wrap">
        <table class="bk-table">
          <tr><th></th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Bookings</th><th>Total Spent</th><th>Joined</th></tr>
          <?php foreach ($users as $u): ?>
          <tr>
            <td><div class="u-avatar"><?= strtoupper(substr($u['name'],0,1)) ?></div></td>
            <td style="font-weight:500"><?= sanitize($u['name']) ?></td>
            <td style="color:var(--muted)"><?= sanitize($u['email']) ?></td>
            <td style="color:var(--muted)"><?= sanitize($u['phone']??'—') ?></td>
            <td><span class="role-badge <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
            <td style="text-align:center"><?= $u['booking_count'] ?></td>
            <td style="color:var(--green);font-weight:600">₹<?= number_format($u['total_spent']) ?></td>
            <td style="color:var(--muted)"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
  </main>
</div>
</body>
</html>
