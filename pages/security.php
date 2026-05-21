<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');

    if ($action === 'change_password') {
        $oldPass = (string)($_POST['old_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $newPass2 = (string)($_POST['new_password2'] ?? '');
        if (!password_verify_safe($oldPass, $user['password'])) {
            $err = 'Password lama salah';
        } elseif (strlen($newPass) < 6) {
            $err = 'Password baru minimal 6 karakter';
        } elseif ($newPass !== $newPass2) {
            $err = 'Konfirmasi password tidak cocok';
        } else {
            db_execute("UPDATE users SET password = ? WHERE id = ?", 'si', [password_hash_make($newPass), (int)$user['id']]);
            $msg = 'Password berhasil diubah';
        }
    } elseif ($action === 'change_pin') {
        $newPin = only_digits($_POST['new_pin'] ?? '');
        $newPin2 = only_digits($_POST['new_pin2'] ?? '');
        $oldPin = only_digits($_POST['old_pin'] ?? '');
        if (strlen($newPin) !== 6) {
            $err = 'PIN harus 6 digit angka';
        } elseif ($newPin !== $newPin2) {
            $err = 'Konfirmasi PIN tidak cocok';
        } elseif (!empty($user['pin'])) {
            // Sudah punya PIN -> verifikasi PIN lama
            if (!password_verify_safe($oldPin, $user['pin'])) {
                $err = 'PIN lama salah';
            } else {
                $lockHours = (int)setting('withdraw_pin_change_lock_hours', 24);
                $hash = password_hash_make($newPin);
                db_execute("UPDATE users SET pin = ?, withdraw_locked_until = DATE_ADD(NOW(), INTERVAL ? HOUR) WHERE id = ?",
                    'sii', [$hash, $lockHours, (int)$user['id']]);
                $msg = 'PIN berhasil diubah. Penarikan terkunci ' . $lockHours . ' jam untuk keamanan.';
            }
        } else {
            // Buat PIN baru
            db_execute("UPDATE users SET pin = ? WHERE id = ?", 'si', [password_hash_make($newPin), (int)$user['id']]);
            $msg = 'PIN berhasil dibuat';
        }
    }
}

// Reload user
$user = current_user();

$pageTitle = 'Keamanan - ' . APP_NAME;
$activePage = 'security';
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Keamanan &amp; PIN</h1>

  <?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);border-color:rgba(45,216,129,.3);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
  <?php if ($err): ?><div class="card" style="background:rgba(255,77,109,.08);border-color:rgba(255,77,129,.3);"><div class="text-danger"><?= e($err) ?></div></div><?php endif; ?>

  <div class="card">
    <h3 class="card-title">Ganti Password</h3>
    <form method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="form-group">
        <label class="form-label">Password Lama</label>
        <input type="password" name="old_password" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password Baru</label>
        <input type="password" name="new_password" class="form-control" required minlength="6">
      </div>
      <div class="form-group">
        <label class="form-label">Konfirmasi Password Baru</label>
        <input type="password" name="new_password2" class="form-control" required minlength="6">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Ganti Password</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card-title"><?= !empty($user['pin']) ? 'Ganti PIN Transaksi' : 'Buat PIN Transaksi' ?></h3>
    <p class="text-secondary f-13 mb-12">PIN 6 digit digunakan untuk konfirmasi pembelian dan penarikan.</p>
    <form method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_pin">
      <?php if (!empty($user['pin'])): ?>
      <div class="form-group">
        <label class="form-label">PIN Lama</label>
        <input type="password" name="old_pin" class="form-control" required pattern="[0-9]{6}" maxlength="6" inputmode="numeric">
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">PIN Baru (6 digit)</label>
        <input type="password" name="new_pin" class="form-control" required pattern="[0-9]{6}" maxlength="6" inputmode="numeric">
      </div>
      <div class="form-group">
        <label class="form-label">Konfirmasi PIN Baru</label>
        <input type="password" name="new_pin2" class="form-control" required pattern="[0-9]{6}" maxlength="6" inputmode="numeric">
      </div>
      <?php if (!empty($user['pin'])): ?>
        <div style="background:rgba(255,183,43,.08);border:1px solid rgba(255,183,43,.3);border-radius:10px;padding:10px;font-size:12px;color:var(--warning);margin-bottom:12px;">
          ⚠️ Setelah ganti PIN, fitur penarikan akan terkunci selama <?= (int)setting('withdraw_pin_change_lock_hours', 24) ?> jam untuk keamanan.
        </div>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary btn-block"><?= !empty($user['pin']) ? 'Ganti PIN' : 'Buat PIN' ?></button>
    </form>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
