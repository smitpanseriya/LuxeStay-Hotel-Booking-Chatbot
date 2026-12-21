<?php
require_once 'includes/config.php';
startSecureSession();
if (!isLoggedIn()) redirect(BASE_URL . 'auth/login.php');
$user = currentUser();

$db   = getDB();
$msg  = '';
$err  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name  = trim($_POST['name']  ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (!$name) { $err = 'Name is required.'; }
        else {
            $stmt = $db->prepare("UPDATE users SET name=?, phone=? WHERE id=?");
            $stmt->bind_param("ssi", $name, $phone, $user['id']);
            $stmt->execute();
            $_SESSION['user_name'] = $name;
            $msg = 'Profile updated successfully!';
            $user = currentUser();
        }
    }

    if ($action === 'change_password') {
        $cur  = $_POST['current'] ?? '';
        $new  = $_POST['new']     ?? '';
        $conf = $_POST['confirm'] ?? '';
        $row  = $db->prepare("SELECT password FROM users WHERE id=?");
        $row->bind_param("i", $user['id']); $row->execute();
        $dbPw = $row->get_result()->fetch_assoc()['password'];
        if (!password_verify($cur, $dbPw)) { $err = 'Current password is incorrect.'; }
        elseif (strlen($new) < 6) { $err = 'New password must be at least 6 characters.'; }
        elseif ($new !== $conf)   { $err = 'New passwords do not match.'; }
        else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $upd  = $db->prepare("UPDATE users SET password=? WHERE id=?");
            $upd->bind_param("si", $hash, $user['id']); $upd->execute();
            $msg = 'Password changed successfully!';
        }
    }
}

// Reload user data
$row  = $db->prepare("SELECT * FROM users WHERE id=?");
$row->bind_param("i", $user['id']); $row->execute();
$uData = $row->get_result()->fetch_assoc();

// Stats
$stats = $db->prepare("SELECT COUNT(*) as cnt, SUM(total_amount) as total, SUM(nights) as nights FROM bookings WHERE user_id=?");
$stats->bind_param("i", $user['id']); $stats->execute();
$uStats = $stats->get_result()->fetch_assoc();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Profile — LuxeStay</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="static/css/style.css">
<style>
body{overflow:auto}.shell{height:auto;min-height:100vh}.chat-main{overflow:auto;padding:0}
.prof-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
@media(max-width:680px){.prof-grid{grid-template-columns:1fr}}
.pcard{background:var(--surf);border:1px solid var(--border);border-radius:14px;padding:22px}
.pcard h3{font-family:'Playfair Display',serif;font-size:1em;color:var(--gold);margin-bottom:18px}
.form-group{margin-bottom:14px}
.form-group label{display:block;font-size:.78em;font-weight:600;color:var(--muted);margin-bottom:5px;text-transform:uppercase;letter-spacing:.4px}
.form-group input{width:100%;padding:10px 13px;background:var(--surf2);border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:.87em;outline:none;transition:border-color .2s}
.form-group input:focus{border-color:rgba(201,168,76,.5)}
.form-group input[readonly]{opacity:.5;cursor:default}
.btn-save{padding:10px 22px;background:linear-gradient(135deg,var(--gold),#a07830);border:none;border-radius:9px;color:#0a0d14;font-family:'DM Sans',sans-serif;font-size:.85em;font-weight:600;cursor:pointer;transition:opacity .2s}
.btn-save:hover{opacity:.88}
.alert{padding:10px 14px;border-radius:9px;font-size:.82em;margin-bottom:16px}
.alert-ok{background:rgba(74,222,128,.1);border:1px solid rgba(74,222,128,.3);color:#86efac}
.alert-err{background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.3);color:#fca5a5}
.prof-avatar{width:72px;height:72px;border-radius:16px;background:linear-gradient(135deg,var(--gold),#a07830);display:flex;align-items:center;justify-content:center;font-size:2em;font-weight:700;color:#0a0d14;margin-bottom:16px}
.prof-name{font-family:'Playfair Display',serif;font-size:1.3em;color:var(--gold-lt);margin-bottom:2px}
.prof-email{font-size:.8em;color:var(--muted)}
.prof-role{display:inline-block;padding:3px 10px;border-radius:99px;font-size:.72em;font-weight:600;margin-top:6px;background:var(--gold-dim);border:1px solid var(--border);color:var(--gold)}
.stats-mini{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:18px}
.sm{background:var(--surf2);border:1px solid var(--border);border-radius:10px;padding:12px;text-align:center}
.sm .n{font-size:1.4em;font-weight:700;color:var(--gold)}
.sm .l{font-size:.7em;color:var(--muted);margin-top:2px}
</style>
</head>
<body>
<div class="page-bg"></div>
<div class="shell">
  <aside class="sidebar">
    <div class="sb-brand"><span class="sb-logo">🏨</span><div><div class="sb-title">LuxeStay</div><div class="sb-sub">Hotel Assistant</div></div></div>
    <nav class="sb-nav">
      <a href="index.php"    class="sb-link">💬 Chatbot</a>
      <a href="bookings.php" class="sb-link">📋 My Bookings</a>
      <a href="hotels.php"   class="sb-link">🏨 Browse Hotels</a>
      <a href="profile.php"  class="sb-link active">👤 Profile</a>
      <?php if ($user['role']==='admin'): ?><a href="admin/dashboard.php" class="sb-link">⚙️ Admin</a><?php endif; ?>
    </nav>
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="sb-uinfo"><div class="sb-uname"><?= sanitize($user['name']) ?></div><div class="sb-uemail"><?= sanitize($user['email']) ?></div></div>
      <a href="auth/logout.php" class="sb-logout" title="Logout">⏻</a>
    </div>
  </aside>

  <main class="chat-main">
    <div class="page-wrap">
      <h1 class="page-title">👤 My Profile</h1>
      <p class="page-sub">Manage your account and preferences</p>

      <?php if ($msg): ?><div class="alert alert-ok">✅ <?= sanitize($msg) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-err">⚠️ <?= sanitize($err) ?></div><?php endif; ?>

      <div class="prof-grid">
        <!-- Left: Avatar + stats -->
        <div>
          <div class="pcard" style="margin-bottom:20px">
            <div class="prof-avatar"><?= strtoupper(substr($uData['name'],0,1)) ?></div>
            <div class="prof-name"><?= sanitize($uData['name']) ?></div>
            <div class="prof-email"><?= sanitize($uData['email']) ?></div>
            <div class="prof-role"><?= ucfirst($uData['role']) ?></div>
            <div class="stats-mini">
              <div class="sm"><div class="n"><?= (int)($uStats['cnt']??0) ?></div><div class="l">Bookings</div></div>
              <div class="sm"><div class="n"><?= (int)($uStats['nights']??0) ?></div><div class="l">Nights</div></div>
              <div class="sm"><div class="n">₹<?= number_format($uStats['total']??0) ?></div><div class="l">Spent</div></div>
            </div>
          </div>
          <!-- Change password -->
          <div class="pcard">
            <h3>🔐 Change Password</h3>
            <form method="POST">
              <input type="hidden" name="action" value="change_password">
              <div class="form-group"><label>Current Password</label><input type="password" name="current" required></div>
              <div class="form-group"><label>New Password</label><input type="password" name="new" required minlength="6"></div>
              <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm" required></div>
              <button type="submit" class="btn-save">Update Password</button>
            </form>
          </div>
        </div>

        <!-- Right: Edit profile -->
        <div class="pcard">
          <h3>✏️ Edit Profile</h3>
          <form method="POST">
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?= sanitize($uData['name']) ?>" required></div>
            <div class="form-group"><label>Email</label><input type="email" value="<?= sanitize($uData['email']) ?>" readonly></div>
            <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= sanitize($uData['phone']??'') ?>"></div>
            <div class="form-group"><label>Member Since</label><input type="text" value="<?= date('d M Y', strtotime($uData['created_at'])) ?>" readonly></div>
            <button type="submit" class="btn-save">Save Changes</button>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>
</body>
</html>
