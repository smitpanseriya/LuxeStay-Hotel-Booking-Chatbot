<?php
require_once '../includes/config.php';
startSecureSession();

// Already logged in → redirect
if (isLoggedIn()) {
    redirect(BASE_URL . 'index.php');
}

$error = $success = '';
$tab = $_GET['tab'] ?? 'login';   // login | register

// ── HANDLE FORMS ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Email and password are required.';
        } else {
            $db   = getDB();
            $stmt = $db->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role']  = $user['role'];
                redirect(BASE_URL . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php'));
            } else {
                $error = 'Invalid email or password.';
            }
        }
        $tab = 'login';
    }

    if ($action === 'register') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm'] ?? '';

        if (!$name || !$email || !$password || !$confirm) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $db   = getDB();
            $chk  = $db->prepare("SELECT id FROM users WHERE email = ?");
            $chk->bind_param("s", $email);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $error = 'An account with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins  = $db->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?,'user')");
                $ins->bind_param("ssss", $name, $email, $phone, $hash);
                if ($ins->execute()) {
                    $success = 'Account created! You can now log in.';
                    $tab = 'login';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
        if ($error) $tab = 'register';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>LuxeStay — Sign In / Register</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;background:#0a0d14;color:#e8e4dc}
/* Left panel */
.panel-left{
  flex:1;background:linear-gradient(160deg,#0a0d14 0%,#12233a 50%,#0a0d14 100%);
  display:flex;flex-direction:column;justify-content:center;align-items:center;
  padding:60px 40px;position:relative;overflow:hidden;
}
.panel-left::before{
  content:'';position:absolute;inset:0;
  background:url('https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&q=60') center/cover no-repeat;
  opacity:.12;
}
.panel-left-inner{position:relative;z-index:1;text-align:center;max-width:380px}
.brand-logo{font-family:'Playfair Display',serif;font-size:2.4em;color:#c9a84c;line-height:1}
.brand-tagline{font-size:.9em;color:#8a8799;margin-top:8px;letter-spacing:.5px}
.feature-list{margin-top:40px;display:flex;flex-direction:column;gap:16px;text-align:left}
.feat{display:flex;gap:14px;align-items:flex-start}
.feat-icon{width:40px;height:40px;background:rgba(201,168,76,.12);border:1px solid rgba(201,168,76,.25);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.1em;flex-shrink:0}
.feat-txt h4{font-size:.88em;font-weight:600;color:#e8e4dc}
.feat-txt p{font-size:.78em;color:#8a8799;margin-top:2px}
/* Right panel — form */
.panel-right{
  width:480px;flex-shrink:0;background:#0f1219;display:flex;flex-direction:column;
  justify-content:center;padding:50px 48px;border-left:1px solid rgba(201,168,76,.15);
}
.tab-switcher{display:flex;background:#12161f;border-radius:12px;padding:4px;margin-bottom:32px;border:1px solid rgba(201,168,76,.15)}
.tab-btn{flex:1;padding:10px;border:none;background:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:.85em;font-weight:500;cursor:pointer;color:#8a8799;transition:all .2s}
.tab-btn.active{background:linear-gradient(135deg,#c9a84c,#a07830);color:#0a0d14;font-weight:600}
.form-title{font-family:'Playfair Display',serif;font-size:1.6em;color:#c9a84c;margin-bottom:6px}
.form-sub{font-size:.82em;color:#8a8799;margin-bottom:24px}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:.8em;font-weight:500;color:#c9a84c;margin-bottom:6px;letter-spacing:.3px}
.form-group input{
  width:100%;padding:11px 14px;background:#1a1f2e;
  border:1px solid rgba(201,168,76,.2);border-radius:9px;
  color:#e8e4dc;font-family:'DM Sans',sans-serif;font-size:.9em;outline:none;
  transition:border-color .2s;
}
.form-group input:focus{border-color:rgba(201,168,76,.6);box-shadow:0 0 0 3px rgba(201,168,76,.08)}
.form-group input::placeholder{color:#4a4f60}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.btn-primary{
  width:100%;padding:13px;background:linear-gradient(135deg,#c9a84c,#a07830);
  border:none;border-radius:10px;color:#0a0d14;font-family:'DM Sans',sans-serif;
  font-size:.95em;font-weight:700;cursor:pointer;letter-spacing:.3px;
  transition:opacity .2s,transform .1s;margin-top:4px;
}
.btn-primary:hover{opacity:.9;transform:translateY(-1px)}
.btn-primary:active{transform:translateY(0)}
.divider{display:flex;align-items:center;gap:12px;margin:18px 0;color:#4a4f60;font-size:.78em}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:rgba(201,168,76,.12)}
.demo-creds{background:#1a1f2e;border:1px solid rgba(201,168,76,.15);border-radius:10px;padding:12px 14px;font-size:.78em;color:#8a8799}
.demo-creds h4{color:#c9a84c;font-size:.82em;margin-bottom:5px}
.demo-creds p{margin:2px 0} .demo-creds span{color:#e8e4dc}
.alert{padding:10px 14px;border-radius:9px;font-size:.82em;margin-bottom:16px}
.alert-error{background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.3);color:#fca5a5}
.alert-success{background:rgba(74,222,128,.1);border:1px solid rgba(74,222,128,.3);color:#86efac}
.hidden{display:none}
@media(max-width:900px){
  .panel-left{display:none}
  .panel-right{width:100%;border-left:none;padding:40px 28px}
}
</style>
</head>
<body>

<div class="panel-left">
  <div class="panel-left-inner">
    <div class="brand-logo">🏨 LuxeStay</div>
    <div class="brand-tagline">Premium Hotel Booking Assistant</div>
    <div class="feature-list">
      <div class="feat"><div class="feat-icon">🤖</div><div class="feat-txt"><h4>AI-Powered Chatbot</h4><p>Natural conversation to find your perfect stay</p></div></div>
      <div class="feat"><div class="feat-icon">🏨</div><div class="feat-txt"><h4>12+ Premium Hotels</h4><p>Curated properties across India & Dubai</p></div></div>
      <div class="feat"><div class="feat-icon">🛏️</div><div class="feat-txt"><h4>Real-time Room Availability</h4><p>Live room status — know exactly what's free</p></div></div>
      <div class="feat"><div class="feat-icon">📋</div><div class="feat-txt"><h4>Instant Booking & Confirmation</h4><p>Book in minutes with detailed invoice</p></div></div>
    </div>
  </div>
</div>

<div class="panel-right">
  <div class="tab-switcher">
    <button class="tab-btn <?= $tab==='login'?'active':'' ?>" onclick="switchTab('login')">Sign In</button>
    <button class="tab-btn <?= $tab==='register'?'active':'' ?>" onclick="switchTab('register')">Create Account</button>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error">⚠️ <?= sanitize($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="alert alert-success">✅ <?= sanitize($success) ?></div>
  <?php endif; ?>

  <!-- LOGIN FORM -->
  <div id="tab-login" class="<?= $tab!=='login'?'hidden':'' ?>">
    <h2 class="form-title">Welcome back</h2>
    <p class="form-sub">Sign in to manage your bookings and preferences</p>
    <form method="POST">
      <input type="hidden" name="action" value="login">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required autocomplete="email">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn-primary">Sign In →</button>
    </form>
    <div class="divider">Demo credentials</div>
    <div class="demo-creds">
      <h4>🔑 Test Accounts</h4>
      <p>Admin: <span>admin@luxestay.com</span> / <span>Admin@123</span></p>
      <p>User: <span>rahul@example.com</span> / <span>User@123</span></p>
    </div>
  </div>

  <!-- REGISTER FORM -->
  <div id="tab-register" class="<?= $tab!=='register'?'hidden':'' ?>">
    <h2 class="form-title">Create account</h2>
    <p class="form-sub">Join LuxeStay and start booking premium hotels</p>
    <form method="POST">
      <input type="hidden" name="action" value="register">
      <div class="form-row">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" placeholder="Rahul Sharma" required>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="tel" name="phone" placeholder="+91 9900000000">
        </div>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Min 6 chars" required>
        </div>
        <div class="form-group">
          <label>Confirm</label>
          <input type="password" name="confirm" placeholder="Repeat password" required>
        </div>
      </div>
      <button type="submit" class="btn-primary">Create Account →</button>
    </form>
  </div>
</div>

<script>
function switchTab(tab) {
  document.getElementById('tab-login').classList.toggle('hidden', tab !== 'login');
  document.getElementById('tab-register').classList.toggle('hidden', tab !== 'register');
  document.querySelectorAll('.tab-btn').forEach((b,i)=> b.classList.toggle('active', (i===0&&tab==='login')||(i===1&&tab==='register')));
}
</script>
</body>
</html>
