<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'edit') {
        $fullName = clean_input($_POST['full_name'] ?? '');
        $email = strtolower(clean_input($_POST['email'] ?? ''));
        $phone = only_digits($_POST['phone'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Email tidak valid';
        } else {
            $exists = db_fetch("SELECT id FROM users WHERE (email = ? OR phone = ?) AND id <> ? LIMIT 1",
                'ssi', [$email, $phone, (int)$user['id']]);
            if ($exists) {
                $err = 'Email/HP sudah dipakai user lain';
            } else {
                db_execute("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?",
                    'sssi', [$fullName, $email, $phone, (int)$user['id']]);
                $msg = 'Profil berhasil diupdate';
            }
        }
    } elseif ($action === 'avatar' && isset($_FILES['avatar'])) {
        $up = upload_save($_FILES['avatar'], 'avatars');
        if ($up['ok']) {
            db_execute("UPDATE users SET avatar = ? WHERE id = ?", 'si', [$up['path'], (int)$user['id']]);
            $msg = 'Foto profil diperbarui';
        } else {
            $err = $up['message'];
        }
    }
    $user = current_user();
}

$wallet = wallet_get((int)$user['id']);

$pageTitle = 'Profil - ' . APP_NAME;
$activePage = 'profile';
$iconUrl = asset_url('assets/img/icons/icons.svg');
$avatarUrl = !empty($user['avatar']) ? url($user['avatar']) : asset_url('assets/img/illustrations/avatar-default.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <div class="card text-center" data-anim="anim-fade-up">
    <form method="post" action="" enctype="multipart/form-data" id="avatarForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="avatar">
      <label for="avatarInput" style="cursor:pointer;display:inline-block;position:relative;">
        <img src="<?= e($avatarUrl) ?>" alt="avatar" style="width:96px;height:96px;border-radius:50%;border:3px solid var(--accent-cyan);object-fit:cover;background:var(--bg-elev-2);">
        <span style="position:absolute;bottom:0;right:0;width:32px;height:32px;border-radius:50%;background:var(--gradient-primary);display:grid;place-items:center;color:#fff;border:3px solid var(--bg-elev-1);">
          <svg class="icon" width="16" height="16"><use href="<?= e($iconUrl) ?>#icon-edit"/></svg>
        </span>
      </label>
      <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;" onchange="document.getElementById('avatarForm').submit();">
    </form>
    <div class="mt-12">
      <div class="fw-800" style="font-size:1.3rem;"><?= e($user['username']) ?></div>
      <span class="vip-badge vip-<?= (int)$user['vip_level'] ?>"><svg class="icon" width="11" height="11"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg> VIP <?= (int)$user['vip_level'] ?></span>
    </div>
  </div>

  <?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);border-color:rgba(45,216,129,.3);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
  <?php if ($err): ?><div class="card" style="background:rgba(255,77,109,.08);border-color:rgba(255,77,109,.3);"><div class="text-danger"><?= e($err) ?></div></div><?php endif; ?>

  <div class="stat-grid stat-grid-3">
    <div class="stat-card cyan">
      <div class="stat-label">Total Profit</div>
      <div class="stat-value"><?= format_rp((float)$wallet['total_profit']) ?></div>
    </div>
    <div class="stat-card purple">
      <div class="stat-label">Total Investasi</div>
      <div class="stat-value"><?= format_rp((float)$wallet['total_investment']) ?></div>
    </div>
    <div class="stat-card gold">
      <div class="stat-label">Total Komisi</div>
      <div class="stat-value"><?= format_rp((float)$wallet['total_referral']) ?></div>
    </div>
  </div>

  <div class="card">
    <h3 class="card-title">Edit Profil</h3>
    <form method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="edit">
      <div class="form-group">
        <label class="form-label">Username</label>
        <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled>
      </div>
      <div class="form-group">
        <label class="form-label">Nama Lengkap</label>
        <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name'] ?? '') ?>" maxlength="100">
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">No. HP</label>
        <input type="tel" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" pattern="[0-9]{8,15}">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Simpan</button>
    </form>
  </div>

  <div class="card">
    <a href="<?= e(url('pages/security.php')) ?>" class="list-item" style="text-decoration:none;border:0;">
      <div class="li-thumb"><svg class="icon text-cyan" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-shield"/></svg></div>
      <div class="li-body"><div class="li-title">Keamanan &amp; PIN</div><div class="li-sub">Ganti password dan PIN</div></div>
      <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-right"/></svg>
    </a>
    <a href="<?= e(url('pages/bank_account.php')) ?>" class="list-item" style="text-decoration:none;">
      <div class="li-thumb"><svg class="icon text-cyan" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-card"/></svg></div>
      <div class="li-body"><div class="li-title">Rekening Bank</div><div class="li-sub">Kelola bank/e-wallet</div></div>
      <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-right"/></svg>
    </a>
    <a href="<?= e(url('pages/contact.php')) ?>" class="list-item" style="text-decoration:none;">
      <div class="li-thumb"><svg class="icon text-cyan" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-phone"/></svg></div>
      <div class="li-body"><div class="li-title">Bantuan</div><div class="li-sub">Hubungi customer service</div></div>
      <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-right"/></svg>
    </a>
    <a href="<?= e(url('auth/logout.php')) ?>" class="list-item text-danger" style="text-decoration:none;border:0;" data-confirm="Yakin keluar dari akun?">
      <div class="li-thumb"><svg class="icon text-danger" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-logout"/></svg></div>
      <div class="li-body"><div class="li-title text-danger">Keluar</div></div>
    </a>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
