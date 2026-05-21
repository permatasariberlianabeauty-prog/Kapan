<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (logged_in()) redirect('/pages/dashboard.php');
if ((string)setting('register_enabled', '1') !== '1') {
    flash_set('warning', 'Pendaftaran sedang ditutup', 'Info');
    redirect('/auth/login.php');
}

$error = null;
$refCode = strtoupper(clean_input($_GET['ref'] ?? ($_POST['ref_code'] ?? '')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    if (!captcha_check_post()) {
        $error = 'Captcha tidak valid. Geser slider dengan benar.';
    } else {
        $username = strtolower(clean_input($_POST['username'] ?? ''));
    $email    = strtolower(clean_input($_POST['email'] ?? ''));
    $phone    = only_digits($_POST['phone'] ?? '');
    $fullName = clean_input($_POST['full_name'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');
    $refCode = strtoupper(clean_input($_POST['ref_code'] ?? ''));
    $refRequired = (string)setting('referral_required_on_register', '0') === '1';

    if (!preg_match('/^[a-z0-9_]{4,20}$/', $username)) {
        $error = 'Username 4-20 karakter, huruf kecil/angka/underscore.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email tidak valid';
    } elseif (strlen($phone) < 8 || strlen($phone) > 15) {
        $error = 'Nomor HP tidak valid';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($password !== $password2) {
        $error = 'Konfirmasi password tidak cocok';
    } elseif ($refRequired && $refCode === '') {
        $error = 'Kode referral wajib diisi';
    } else {
        // Check duplicates
        $exists = db_fetch("SELECT id FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1",
            'sss', [$username, $email, $phone]);
        if ($exists) {
            $error = 'Username / email / no HP sudah terdaftar';
        } else {
            $referredBy = null;
            if ($refCode !== '') {
                $rb = db_fetch("SELECT id FROM users WHERE referral_code = ?", 's', [$refCode]);
                if ($rb) {
                    $referredBy = (int)$rb['id'];
                } else {
                    $error = 'Kode referral tidak valid';
                }
            }

            if (!$error) {
                // Generate unique referral code
                do {
                    $newRef = generate_referral_code(8);
                    $r = db_fetch("SELECT id FROM users WHERE referral_code = ?", 's', [$newRef]);
                } while ($r);

                $hash = password_hash_make($password);

                $db = DB::getInstance();
                $db->begin_transaction();
                try {
                    $r = db_execute(
                        "INSERT INTO users (username, email, phone, password, full_name, referral_code, referred_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        'ssssssi',
                        [$username, $email, $phone, $hash, $fullName, $newRef, $referredBy]
                    );
                    $userId = (int)$r['insert_id'];

                    db_execute("INSERT INTO user_wallets (user_id) VALUES (?)", 'i', [$userId]);

                    // Build referral chain
                    if ($referredBy) {
                        referral_save_chain($userId, $referredBy);
                    }

                    // Bonus registrasi
                    if ((string)setting('register_bonus_enabled', '1') === '1') {
                        $bonus = (float)setting('register_bonus_amount', 10000);
                        $wallet = (string)setting('register_bonus_wallet', 'bonus_balance');
                        if (in_array($wallet, ['balance','bonus_balance'], true) && $bonus > 0) {
                            wallet_credit($userId, $wallet, $bonus, TX_BONUS_REGISTER, [
                                'description' => 'Bonus registrasi member baru',
                            ]);
                            tx_record($userId, TX_BONUS_REGISTER, $bonus, null, null, 'Bonus registrasi member baru');
                        }
                    }

                    $db->commit();

                    flash_set('success', 'Pendaftaran berhasil. Silakan login.', 'Berhasil');
                    redirect('/auth/login.php');
                } catch (Throwable $e) {
                    $db->rollback();
                    $error = 'Pendaftaran gagal: ' . ($e->getMessage());
                }
            }
        }
    }
    } // close captcha else
}

$pageTitle = 'Daftar - ' . APP_NAME;
$hideMobileNav = true;
$bodyClass = 'auth-page';
$activePage = 'register';
include INCLUDES_PATH . '/header.php';
?>
<div class="container" style="max-width:420px;margin-top:12px;">
  <div class="text-center mb-16" data-anim="anim-fade-up">
    <h1 class="text-display" style="background:var(--gradient-primary);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;font-size:1.6rem;margin-bottom:4px;">Buat Akun NOXARA</h1>
    <p class="text-secondary f-14">Mulai investasi cerdas hari ini</p>
  </div>

  <div class="card" data-anim="anim-fade-up">
    <?php if ($error): ?>
      <div class="form-error" style="padding:10px;background:rgba(255,77,109,.1);border:1px solid rgba(255,77,109,.3);border-radius:10px;margin-bottom:12px;color:var(--danger);font-size:13px;"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('auth/register.php')) ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" required minlength="4" maxlength="20" pattern="[a-zA-Z0-9_]{4,20}" value="<?= e($_POST['username'] ?? '') ?>">
        <div class="form-hint">4-20 karakter, huruf/angka/underscore</div>
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">No. HP (WhatsApp)</label>
        <input type="tel" name="phone" class="form-control" required pattern="[0-9]{8,15}" value="<?= e($_POST['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Nama Lengkap</label>
        <input type="text" name="full_name" class="form-control" maxlength="100" value="<?= e($_POST['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required minlength="6">
      </div>
      <div class="form-group">
        <label class="form-label">Konfirmasi Password</label>
        <input type="password" name="password2" class="form-control" required minlength="6">
      </div>
      <div class="form-group">
        <label class="form-label">Kode Referral <span class="text-muted">(opsional)</span></label>
        <input type="text" name="ref_code" class="form-control" maxlength="20" value="<?= e($refCode) ?>" style="text-transform:uppercase;">
      </div>
      <?= captcha_render() ?>
      <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
    </form>
    <div class="text-center mt-16">
      <span class="text-secondary f-13">Sudah punya akun?</span>
      <a href="<?= e(url('auth/login.php')) ?>" style="font-weight:700;">Masuk</a>
    </div>
  </div>

  <p class="text-center f-12 text-muted mt-16">
    Dengan mendaftar, Anda menyetujui
    <a href="<?= e(url('pages/info.php?slug=terms')) ?>">Syarat &amp; Ketentuan</a> dan
    <a href="<?= e(url('pages/info.php?slug=privacy')) ?>">Kebijakan Privasi</a>.
  </p>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
