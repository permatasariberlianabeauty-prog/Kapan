<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (admin_logged_in()) redirect('/admin/index.php');

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $username = clean_input($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib';
    } else {
        $a = db_fetch("SELECT * FROM admin_users WHERE username = ? LIMIT 1", 's', [$username]);
        if (!$a || !password_verify_safe($password, $a['password']) || $a['status'] !== 'active') {
            $error = 'Username atau password salah';
            db_execute(
                "INSERT INTO admin_security_logs (admin_id, username, event, ip_address, user_agent) VALUES (?, ?, 'login_failed', ?, ?)",
                'isss', [$a['id'] ?? null, $username, client_ip(), user_agent()]
            );
        } else {
            login_admin((int)$a['id']);
            redirect('/admin/index.php');
        }
    }
}

$pageTitle = 'Admin Login - ' . APP_NAME;
$hideMobileNav = true;
include INCLUDES_PATH . '/header.php';
?>
<div class="container" style="max-width:420px;margin-top:30px;">
  <div class="text-center mb-16">
    <div class="brand-logo" style="width:64px;height:64px;font-size:32px;margin:0 auto 12px;">N<span class="brand-dot"></span></div>
    <h1 class="text-display" style="background:var(--gradient-primary);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">Admin Panel</h1>
    <p class="text-secondary">Login khusus admin</p>
  </div>
  <div class="card" data-anim="anim-pop">
    <?php if ($error): ?>
      <div style="padding:10px;background:rgba(255,77,109,.1);border:1px solid rgba(255,77,109,.3);border-radius:10px;margin-bottom:12px;color:var(--danger);font-size:13px;"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Username Admin</label>
        <input type="text" name="username" class="form-control" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
  </div>
  <div class="text-center mt-16 f-12 text-muted">
    <a href="<?= e(url('/')) ?>">&larr; Kembali ke Beranda</a>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
