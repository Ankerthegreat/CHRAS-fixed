<?php
session_start();
require_once 'includes/config.php';
$user      = requireRole('admin');
$pageTitle = 'Manage Users';
$db        = db();

// ── Create new officer/admin account ─────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create_user') {
    $newName  = clean($_POST['new_name']     ?? '');
    $newEmail = clean($_POST['new_email']    ?? '');
    $newRole  = clean($_POST['new_role']     ?? 'officer');
    $newPass  = $_POST['new_password']       ?? '';

    // Force role to ONLY be officer or admin — never resident or anything else
    if (!in_array($newRole, ['officer','admin'])) $newRole = 'officer';

    if (!$newName || !$newEmail || !$newPass) {
        $_SESSION['toast'] = ['msg'=>'All fields are required.', 'error'=>true];
    } elseif (strlen($newPass) < 6) {
        $_SESSION['toast'] = ['msg'=>'Password must be at least 6 characters.', 'error'=>true];
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['toast'] = ['msg'=>'Enter a valid email address.', 'error'=>true];
    } else {
        $check = $db->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $check->bind_param('s', $newEmail);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $_SESSION['toast'] = ['msg'=>'That email already has an account.', 'error'=>true];
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $ins  = $db->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
            $ins->bind_param('ssss', $newName, $newEmail, $hash, $newRole);
            if ($ins->execute()) {
                // Email them their login credentials
                $body  = "Hello $newName,\n\n";
                $body .= "An account has been created for you on CHRAS — Kiambu County Health System.\n\n";
                $body .= "Your login details:\n";
                $body .= str_repeat('-', 35) . "\n";
                $body .= "Website  : http://{$_SERVER['HTTP_HOST']}/chras/\n";
                $body .= "Email    : $newEmail\n";
                $body .= "Password : $newPass\n";
                $body .= "Role     : " . strtoupper($newRole) . "\n";
                $body .= str_repeat('-', 35) . "\n\n";
                $body .= "Please log in and change your password immediately.\n\n";
                $body .= "Stay safe,\n" . SYSTEM_NAME;
                sendMail($newEmail, '[CHRAS] Your Account Has Been Created', $body);

                db_run($db, "INSERT INTO system_logs (user_id,action,detail) VALUES (?,?,?)",
                    [$user['id'], 'User created', strtoupper($newRole)." account created for $newEmail"]);

                $_SESSION['toast'] = ['msg' => "Account created for $newName. Login details emailed to $newEmail."];
            } else {
                $_SESSION['toast'] = ['msg'=>'Failed to create account. Try again.', 'error'=>true];
            }
        }
    }
    header('Location: users.php');
    exit;
}

// ── Delete user ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $uid = (int)$_POST['uid'];
    if ($uid !== $user['id']) {
        db_run($db, "DELETE FROM users WHERE id=?", [$uid]);
        db_run($db, "INSERT INTO system_logs (user_id,action,detail) VALUES (?,?,?)",
            [$user['id'], 'User deleted', "User ID #$uid"]);
        $_SESSION['toast'] = ['msg'=>"User #$uid deleted."];
        header('Location: users.php');
        exit;
    }
}

// ── Change role ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='change_role') {
    $uid  = (int)$_POST['uid'];
    $role = clean($_POST['role']);
    if (in_array($role, ['resident','officer','admin'])) {
        db_run($db, "UPDATE users SET role=? WHERE id=?", [$role, $uid]);
        db_run($db, "INSERT INTO system_logs (user_id,action,detail) VALUES (?,?,?)",
            [$user['id'], 'Role changed', "User #$uid changed to $role"]);
        $_SESSION['toast'] = ['msg'=>"User #$uid role changed to $role."];
        header('Location: users.php');
        exit;
    }
}

// ── Load all users ────────────────────────────────────
$users = $db->query(
    "SELECT u.*, (SELECT COUNT(*) FROM reports r WHERE r.user_id=u.id) AS report_cnt
     FROM users u ORDER BY u.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$totalResidents = count(array_filter($users, fn($u) => $u['role']==='resident'));
$totalOfficers  = count(array_filter($users, fn($u) => $u['role']==='officer'));
$totalAdmins    = count(array_filter($users, fn($u) => $u['role']==='admin'));

include 'includes/header.php';
?>

<div class="main-layout">

<aside class="sidebar">
  <div class="sidebar-section">
    <div class="sidebar-label">ADMIN</div>
    <a href="dashboard.php" class="sidebar-link"><span class="sidebar-icon">📊</span> Dashboard</a>
    <a href="reports.php"   class="sidebar-link"><span class="sidebar-icon">📋</span> All Reports</a>
    <a href="alerts.php"    class="sidebar-link"><span class="sidebar-icon">🚨</span> Alerts</a>
    <a href="users.php"     class="sidebar-link active"><span class="sidebar-icon">👥</span> Users</a>
    <a href="logs.php"      class="sidebar-link"><span class="sidebar-icon">🧾</span> Logs</a>
    <a href="admin.php"     class="sidebar-link"><span class="sidebar-icon">⚙️</span> Admin</a>
  </div>
  <div class="sidebar-section">
    <a href="logout.php" class="sidebar-link"><span class="sidebar-icon">🚪</span> Logout</a>
  </div>
</aside>

<main class="content">

  <div class="section-heading">
    <h1>User Management</h1>
    <p><?= count($users) ?> total users — <?= $totalResidents ?> residents &nbsp;|&nbsp; <?= $totalOfficers ?> officers &nbsp;|&nbsp; <?= $totalAdmins ?> admins</p>
  </div>

  <!-- CREATE OFFICER / ADMIN FORM -->
  <div class="card">
    <div class="card-title" style="margin-bottom:6px;">➕ Create Officer / Admin Account</div>
    <p style="font-size:0.83rem;color:var(--text-muted);margin-bottom:18px;line-height:1.6;">
      Officers and Admins <strong style="color:var(--red);">cannot self-register</strong> on the public login page —
      only you can create their accounts here.
      Their login credentials will be <strong style="color:var(--green);">emailed to them automatically</strong>.
    </p>

    <form method="POST">
      <input type="hidden" name="action" value="create_user">
      <div class="form-grid">

        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="new_name"
                 placeholder="e.g. Dr. Jane Muthoni" required>
        </div>

        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="new_email"
                 placeholder="e.g. officer@health.go.ke" required>
        </div>

        <div class="form-group">
          <label>Role to Assign</label>
          <select name="new_role">
            <option value="officer">🏥 Health Officer</option>
            <option value="admin">⚙️ Admin</option>
          </select>
        </div>

        <div class="form-group">
          <label>Temporary Password</label>
          <input type="text" name="new_password"
                 value="CHRAS<?= date('Y') ?>!"
                 placeholder="Min. 6 characters" required>
        </div>

      </div>

      <div style="display:flex;align-items:center;gap:14px;margin-top:18px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary">
          ➕ Create Account &amp; Send Login Email
        </button>
        <span style="font-size:0.78rem;color:var(--text-muted);">
          The new user receives their email and password instantly.
          Tell them to change their password after first login.
        </span>
      </div>
    </form>
  </div>

  <!-- ROLES EXPLANATION -->
  <div class="info-box" style="margin-bottom:20px;">
    <strong>Role permissions:</strong><br><br>
    👤 <strong>Resident</strong> — submits reports, views only their own reports and feedback. Self-registers on the login page.<br>
    🏥 <strong>Officer</strong> — views all reports, updates status, sends alerts, manages cases. Created by Admin only.<br>
    ⚙️ <strong>Admin</strong> — full access to everything including users, logs, and system settings. Created by Admin only.
  </div>

  <!-- ALL USERS TABLE -->
  <div class="card">
    <div class="card-title" style="margin-bottom:16px;">👥 All Registered Users</div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Reports</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td style="font-family:var(--font-mono);color:var(--text-muted);">#<?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td style="font-size:0.82rem;color:var(--text-muted);"><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <?php if ($u['id'] !== $user['id']): ?>
              <form method="POST" style="display:inline-flex;gap:6px;align-items:center;">
                <input type="hidden" name="action" value="change_role">
                <input type="hidden" name="uid"    value="<?= $u['id'] ?>">
                <select name="role"
                        onchange="if(confirm('Change role of <?= htmlspecialchars($u['name']) ?> to '+this.value+'?')) this.form.submit(); else this.value='<?= $u['role'] ?>';"
                        style="padding:4px 8px;font-size:0.75rem;background:var(--dark3);color:var(--text);border:1px solid var(--border);border-radius:6px;">
                  <option value="resident" <?= $u['role']==='resident'?'selected':'' ?>>👤 resident</option>
                  <option value="officer"  <?= $u['role']==='officer' ?'selected':'' ?>>🏥 officer</option>
                  <option value="admin"    <?= $u['role']==='admin'   ?'selected':'' ?>>⚙️ admin</option>
                </select>
              </form>
              <?php else: ?>
              <span class="badge badge-high">⚙️ admin (you)</span>
              <?php endif; ?>
            </td>
            <td style="font-family:var(--font-mono);color:var(--green);"><?= $u['report_cnt'] ?></td>
            <td style="font-size:0.75rem;color:var(--text-muted);font-family:var(--font-mono);"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['id'] !== $user['id']): ?>
              <form method="POST"
                    onsubmit="return confirm('Permanently delete <?= htmlspecialchars($u['name']) ?>? This cannot be undone.');"
                    style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="uid"    value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
              </form>
              <?php else: ?>
              <span style="color:var(--text-dim);font-size:0.75rem;">Cannot delete yourself</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>

          <?php if (empty($users)): ?>
          <tr>
            <td colspan="7" style="text-align:center;color:var(--text-dim);padding:24px;">No users registered yet.</td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>
</div>

<?php include 'includes/footer.php'; ?>
