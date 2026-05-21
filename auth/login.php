<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (logged_in()) redirect('/pages/dashboard.php');

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    if (!captcha_check_post()) {
        $error = 'Captcha tidak valid. Geser slider dengan benar.';
    } else {
        $username = clean_input($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi';
        } else {
            $locked = check_login_locked($username);
            if ($locked) {
                $error = $locked;
                db_execute(
                    "INSERT INTO user_login_logs (username, ip_address, user_agent, status) VALUES (?, ?, ?, 'locked')",
                    'sss',
                    [$username, client_ip(), user_agent()]
                );
            } else {
                $u = db_fetch(
                    "SELECT * FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1",
                    'sss', [$username, $username, $username]
                );
                if (!$u || !password_verify_safe($password, $u['password'])) {
                    if ($u) bump_failed_login((int)$u['id']);
                    db_execute(
                        "INSERT INTO user_login_logs (user_id, username, ip_address, user_agent, status) VALUES (?, ?, ?, ?, 'failed')",
                        'isss', [$u['id'] ?? null, $username, client_ip(), user_agent()]
                    );
                    $error = 'Username atau password salah';
                } elseif ($u['status'] === 'blocked') {
                    $error = 'Akun Anda diblokir. Hubungi admin.';
                } elseif (!empty($u['locked_until']) && strtotime($u['locked_until']) > time()) {
                    $error = 'Akun terkunci sementara. Coba lagi nanti.';
                } else {
                    login_user((int)$u['id']);
                    quest_progress((int)$u['id'], 'login_today', 1);
                    achievement_check((int)$u['id'], 'login_count', 1);
                    flash_set('success', 'Selamat datang kembali, ' . $u['username'] . '!', 'Login Berhasil');
                    redirect('/pages/dashboard.php');
                }
            }
        }
    }
}

$pageTitle = 'Login - ' . APP_NAME;
$activePage = 'login';
$hideMobileNav = true;
$bodyClass = 'auth-page';

include INCLUDES_PATH . '/header.php';
?>
<div class="container" style="max-width:420px;margin-top:20px;">
  <div class="text-center mb-16" data-anim="anim-fade-up">
    <div class="brand-logo" style="width:64px;height:64px;font-size:32px;margin:0 auto 12px;">N<span class="brand-dot"></span></div>
    <h1 class="text-display" style="background:var(--gradient-primary);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;font-size:1.8rem;">NOXARA</h1>
    <p class="text-secondary"><?= e(APP_TAGLINE) ?></p>
  </div>

  <div class="card" data-anim="anim-fade-up">
    <h2 style="font-size:1.2rem;margin-bottom:16px;">Masuk ke Akun</h2>
    <?php if ($error): ?>
      <div class="form-error" style="padding:10px;background:rgba(255,77,109,.1);border:1px solid rgba(255,77,109,.3);border-radius:10px;margin-bottom:12px;color:var(--danger);font-size:13px;"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('auth/login.php')) ?>" autocomplete="on">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Username / Email / No. HP</label>
        <input type="text" name="username" class="form-control" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <div style="position:relative;">
          <input type="password" name="password" id="loginPassword" class="form-control" required style="padding-right:46px;">
          <button type="button" class="icon-btn" id="togglePass" style="position:absolute;right:4px;top:4px;width:40px;height:40px;background:transparent;border:0;">
            <svg class="icon" width="20" height="20"><use href="<?= e(asset_url('assets/img/icons/icons.svg')) ?>#icon-eye"/></svg>
          </button>
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;font-size:13px;">
        <span></span>
        <a href="<?= e(url('auth/forgot_password.php')) ?>">Lupa password?</a>
      </div>
      <?= captcha_render() ?>
      <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
    <div class="text-center mt-16">
      <span class="text-secondary f-13">Belum punya akun?</span>
      <a href="<?= e(url('auth/register.php')) ?>" style="font-weight:700;">Daftar</a>
    </div>
  </div>

  <div class="text-center f-12 text-muted mt-16">
    &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; <a href="<?= e(url('/')) ?>" class="text-secondary">Kembali ke Beranda</a>
  </div>
</div>
<script>
document.getElementById('togglePass')?.addEventListener('click', function () {
  const inp = document.getElementById('loginPassword');
  inp.type = inp.type === 'password' ? 'text' : 'password';
});
</script>
<?php include INCLUDES_PATH . '/footer.php'; ?>
