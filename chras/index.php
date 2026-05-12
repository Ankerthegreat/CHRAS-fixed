<?php
session_start();
require_once 'includes/config.php';

if (currentUser()) {
    $role = $_SESSION['user']['role'];
    header('Location: ' . ($role === 'resident' ? 'report.php' : 'dashboard.php'));
    exit;
}

$error   = '';
$success = '';
$mode    = $_POST['mode'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $name     = clean($_POST['name'] ?? '');
    $role     = 'resident';
    $db       = db();

    if ($mode === 'login') {
        $stmt = $db->prepare("SELECT id,name,email,password,role FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row && password_verify($password, $row['password'])) {
            $_SESSION['user'] = ['id'=>$row['id'],'name'=>$row['name'],'email'=>$row['email'],'role'=>$row['role']];
            $uid = $row['id']; $ip = $_SERVER['REMOTE_ADDR'];
            db_run($db, "INSERT INTO system_logs (user_id,action,ip) VALUES (?,?,?)", [$uid, 'User logged in', $ip]);
            header('Location: ' . ($row['role'] === 'resident' ? 'report.php' : 'dashboard.php'));
            exit;
        } else {
            $error = 'Invalid email address or password. Please try again.';
        }

    } elseif ($mode === 'register') {
        $role = 'resident';
        if (!$name || !$email || !$password) {
            $error = 'All fields are required.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $check = $db->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $check->bind_param('s', $email);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $error = 'An account with this email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins  = $db->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
                $ins->bind_param('ssss', $name, $email, $hash, $role);
                if ($ins->execute()) {
                    $success = 'Account created successfully. You may now log in.';
                    $mode    = 'login';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CHRAS — Login | Kiambu County Health System</title>
<link rel="stylesheet" href="css/style.css">
<style>
  body { background: var(--white); }
  #bgCanvas {
    opacity: 0.35;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    z-index: 0;
    pointer-events: none;
  }
  .login-screen { position: relative; z-index: 1; }
  .login-left { position: relative; z-index: 1; }
  .login-right { position: relative; z-index: 1; }
</style>
</head>
<body>
<canvas id="bgCanvas"></canvas>

<div class="login-screen">

  <!-- LEFT PANEL -->
  <div class="login-left">
    <div class="login-left-content">
      <div class="login-divider" style="width:50px;height:3px;background:var(--gold);margin-bottom:28px;border-radius:2px;"></div>
      <h1 style="font-family:'Playfair Display',Georgia,serif;font-size:3.8rem;font-weight:700;color:#fff;letter-spacing:6px;line-height:1;margin-bottom:12px;text-shadow:0 2px 20px rgba(0,0,0,0.2);">CHRAS</h1>
      <div style="font-size:0.7rem;letter-spacing:3px;color:rgba(255,255,255,0.55);text-transform:uppercase;margin-bottom:20px;">Community Health Reporting &amp; Alert System</div>
      <div class="login-divider" style="width:50px;height:3px;background:var(--gold);margin-bottom:24px;border-radius:2px;"></div>
      <p style="color:rgba(255,255,255,0.7);font-size:0.88rem;line-height:1.8;max-width:280px;">
        Serving the residents and health<br>officers of Kiambu County
      </p>
      <div class="login-badge" style="margin-top:20px;">Kiambu County — <?= date('Y') ?></div>

      <div style="margin-top:40px;text-align:left;background:rgba(255,255,255,0.08);border-radius:10px;padding:20px;">
        <div style="color:rgba(255,255,255,0.5);font-size:0.65rem;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:14px;">System Features</div>
        <?php
        $features = [
          'Submit health reports instantly',
          'Real-time outbreak detection',
          'Automated alert notifications',
          'Live health data dashboard',
          'Secure role-based access',
        ];
        foreach ($features as $f): ?>
        <div style="color:rgba(255,255,255,0.75);font-size:0.82rem;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.08);">
          — <?= $f ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="login-right">
    <div class="login-form-wrap">

      <!-- Header -->
      <div style="margin-bottom:28px;">
        <div style="font-size:0.72rem;font-weight:700;color:var(--purple);letter-spacing:2px;text-transform:uppercase;margin-bottom:8px;">
          Kiambu County Ministry of Health
        </div>
        <div class="login-form-title">
          <?= $mode === 'register' ? 'Create Account' : 'Welcome Back' ?>
        </div>
        <div class="login-form-sub">
          <?= $mode === 'register'
            ? 'Register as a community resident to submit health reports.'
            : 'Sign in to access the health reporting system.' ?>
        </div>
      </div>

      <!-- Mode Toggle -->
      <div class="mode-toggle" style="margin-bottom:24px;">
        <button onclick="setMode('login')"    id="btn_login"    class="mode-btn <?= $mode==='login'?'active':'' ?>">Sign In</button>
        <button onclick="setMode('register')" id="btn_register" class="mode-btn <?= $mode==='register'?'active':'' ?>">Register</button>
      </div>

      <?php if ($error): ?>
      <div style="background:var(--red-pale);border:1px solid #e8a09a;border-left:4px solid var(--red);border-radius:6px;padding:12px 16px;font-size:0.84rem;color:var(--red);margin-bottom:18px;">
        ⚠ <?= $error ?>
      </div>
      <?php endif; ?>

      <?php if ($success): ?>
      <div style="background:var(--green-pale);border:1px solid #a3d4b8;border-left:4px solid var(--green);border-radius:6px;padding:12px 16px;font-size:0.84rem;color:var(--green);margin-bottom:18px;">
        ✅ <?= $success ?>
      </div>
      <?php endif; ?>

      <form method="POST" id="authForm">
        <input type="hidden" name="mode" id="modeInput" value="<?= $mode ?>">
        <input type="hidden" name="role" value="resident">

        <!-- Register fields -->
        <div id="registerFields" style="display:<?= $mode==='register'?'block':'none' ?>">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name"
                   value="<?= htmlspecialchars($_POST['name']??'') ?>"
                   placeholder="e.g. Jane Wanjiku">
          </div>
        </div>

        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email"
                 value="<?= htmlspecialchars($_POST['email']??'') ?>"
                 placeholder="you@email.com" required>
        </div>

        <div class="form-group">
          <label>Password</label>
          <div style="position:relative;">
            <input type="password" name="password" id="passwordInput"
                   placeholder="Min. 6 characters" required
                   style="padding-right:44px;">
            <button type="button" onclick="togglePassword()" id="eyeBtn"
              title="Show/hide password"
              style="position:absolute;right:12px;top:50%;transform:translateY(-50%);
                     background:none;border:none;cursor:pointer;
                     color:var(--text-dim);font-size:1rem;padding:4px;
                     transition:color .2s;line-height:1;">
              👁
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top:20px;padding:12px;">
          <?= $mode==='register' ? 'Create Account' : 'Sign In to CHRAS →' ?>
        </button>
      </form>

      <?php if ($mode === 'login'): ?>
      <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--gray-100);font-size:0.78rem;color:var(--text-dim);text-align:center;">
        Don't have an account?
        <a href="#" onclick="setMode('register')" style="color:var(--purple);font-weight:600;text-decoration:none;">Register here</a>
      </div>
      <?php endif; ?>

      <!-- Info box -->
      <div class="info-box" style="margin-top:24px;font-size:0.78rem;">
        <strong>Residents</strong> can self-register below.
        Health Officers and Admins are added by the system administrator only.
      </div>

      <!-- Footer -->
      <div style="margin-top:24px;font-size:0.72rem;color:var(--text-dim);text-align:center;line-height:1.8;">
        CHRAS — Community Health Reporting &amp; Alert System<br>
        Kiambu County Ministry of Health &copy; <?= date('Y') ?>
      </div>

    </div>
  </div>

</div>

<div id="toast"></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="js/background.js"></script>
<script>
function setMode(m) {
  document.getElementById('modeInput').value = m;
  document.getElementById('registerFields').style.display = m === 'register' ? 'block' : 'none';
  document.getElementById('btn_login').className    = 'mode-btn' + (m==='login'    ? ' active' : '');
  document.getElementById('btn_register').className = 'mode-btn' + (m==='register' ? ' active' : '');
  document.querySelector('[type=submit]').textContent = m === 'register' ? 'Create Account' : 'Sign In to CHRAS →';
}
function togglePassword() {
  const input = document.getElementById('passwordInput');
  const btn   = document.getElementById('eyeBtn');
  if (input.type === 'password') {
    input.type    = 'text';
    btn.textContent = '🙈';
    btn.style.color = 'var(--purple)';
  } else {
    input.type    = 'password';
    btn.textContent = '👁';
    btn.style.color = 'var(--text-dim)';
  }
}
function showToast(msg, isError=false) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'show' + (isError ? ' error' : '');
  clearTimeout(t._t);
  t._t = setTimeout(() => t.className='', 4000);
}
</script>
</body>
</html>
