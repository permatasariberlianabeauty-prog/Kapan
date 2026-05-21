<?php
require_once __DIR__ . '/../config/bootstrap.php';

$token = clean_input($_GET['token'] ?? ($_POST['token'] ?? ''));
$error = null;
$success = null;
$pr = null;

if ($token !== '') {
    $pr = db_fetch("SELECT * FROM password_resets WHERE token = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1",
        's', [$token]);
}

if (!$pr) {
    $error = 'Token reset password tidak valid atau sudah kedaluwarsa.';
}

if ($pr && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');
    if (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($password !== $password2) {
        $error = 'Konfirmasi password tidak cocok';
    } else {
        $hash = password_hash_make($password);
        db_execute("UPDATE users SET password = ?, failed_login_count = 0, locked_until = NULL WHERE id = ?",
            'si', [$hash, (int)$pr['user_id']]);
        db_execute("UPDATE password_resets SET used_at = NOW() WHERE id = ?", 'i', [(int)$pr['id']]);
        flash_set('success', 'Password berhasil diubah. Silakan login.', 'Berhasil');
        redirect('/auth/login.php');
    }
}

$pageTitle = 'Reset Password - ' . APP_NAME;
$hideMobileNav = true;
include INCLUDES_PATH . '/header.php';
?>
<div class="container" style="max-width:420px;margin-top:20px;">
  <div class="card" data-anim="anim-fade-up">
    <h1 style="font-size:1.4rem;">Reset Password</h1>
    <?php if ($error): ?>
      <div style="padding:10px;background:rgba(255,77,109,.1);border:1px solid rgba(255,77,109,.3);border-radius:10px;margin:12px 0;color:var(--danger);font-size:13px;"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($pr && !$success): ?>
    <form method="post" action="<?= e(url('auth/reset_password.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="form-group">
        <label class="form-label">Password Baru</label>
        <input type="password" name="password" class="form-control" required minlength="6">
      </div>
      <div class="form-group">
        <label class="form-label">Konfirmasi Password Baru</label>
        <input type="password" name="password2" class="form-control" required minlength="6">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
    </form>
    <?php endif; ?>
    <div class="text-center mt-16">
      <a href="<?= e(url('auth/login.php')) ?>">Kembali ke Login</a>
    </div>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
