<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (logged_in()) redirect('/pages/dashboard.php');

$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    if (!captcha_check_post()) {
        $error = 'Captcha tidak valid. Geser slider dengan benar.';
    } else {
        $username = clean_input($_POST['username'] ?? '');
        if ($username === '') {
        $error = 'Masukkan username/email/no HP.';
    } else {
        $u = db_fetch("SELECT id, username FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1",
            'sss', [$username, $username, $username]);
        if (!$u) {
            // Tetap tampilkan sukses (untuk privacy), tapi tidak buat token
            $success = 'Jika data ditemukan, permintaan reset akan dikirim ke admin untuk diproses manual.';
        } else {
            // Cek apakah sudah ada permintaan aktif
            $exists = db_fetch("SELECT id FROM password_resets WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1",
                'i', [(int)$u['id']]);
            if (!$exists) {
                $token = generate_token(16);
                db_execute(
                    "INSERT INTO password_resets (user_id, token, expires_at, requested_by_admin) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), 0)",
                    'is', [(int)$u['id'], $token]
                );
                // Kirim notifikasi ke admin (broadcast)
                notif_broadcast(
                    'Permintaan Reset Password',
                    'User ' . $u['username'] . ' meminta reset password. Silakan proses dari panel admin > Members.',
                    'warning',
                    '/admin/members.php?search=' . urlencode($u['username'])
                );
            }
            $success = 'Permintaan reset password Anda telah diterima. Silakan hubungi admin via WhatsApp/Kontak untuk proses lebih lanjut.';
        }
    }
    } // close captcha else
}

$pageTitle = 'Lupa Password - ' . APP_NAME;
$hideMobileNav = true;
$activePage = 'forgot';
include INCLUDES_PATH . '/header.php';
?>
<div class="container" style="max-width:420px;margin-top:20px;">
  <div class="card" data-anim="anim-fade-up">
    <h1 style="font-size:1.4rem;margin-bottom:6px;">Lupa Password?</h1>
    <p class="text-secondary f-14">Kirim permintaan reset password ke admin. Admin akan menghubungi Anda untuk verifikasi.</p>
    <?php if ($success): ?>
      <div style="padding:10px;background:rgba(45,216,129,.1);border:1px solid rgba(45,216,129,.3);border-radius:10px;margin:12px 0;color:var(--success);font-size:13px;"><?= e($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div style="padding:10px;background:rgba(255,77,109,.1);border:1px solid rgba(255,77,109,.3);border-radius:10px;margin:12px 0;color:var(--danger);font-size:13px;"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('auth/forgot_password.php')) ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Username / Email / No. HP</label>
        <input type="text" name="username" class="form-control" required>
      </div>
      <?= captcha_render() ?>
      <button type="submit" class="btn btn-primary btn-block">Kirim Permintaan</button>
    </form>
    <div class="text-center mt-16">
      <a href="<?= e(url('auth/login.php')) ?>" style="font-weight:700;">Kembali ke Login</a>
    </div>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
