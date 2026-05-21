<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_role([ROLE_SUPERADMIN]);
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'create') {
        $username = strtolower(clean_input($_POST['username'] ?? ''));
        $fullName = clean_input($_POST['full_name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $role = in_array(($_POST['role'] ?? 'cs'), [ROLE_SUPERADMIN, ROLE_CS, ROLE_FINANCE], true) ? $_POST['role'] : ROLE_CS;
        $pass = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[a-z0-9_]{4,20}$/', $username)) {
            $err = 'Username 4-20 huruf kecil/angka/_';
        } elseif (strlen($pass) < 8) {
            $err = 'Password minimal 8 karakter';
        } else {
            $exists = db_fetch("SELECT id FROM admin_users WHERE username = ?", 's', [$username]);
            if ($exists) {
                $err = 'Username sudah dipakai';
            } else {
                db_execute(
                    "INSERT INTO admin_users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)",
                    'sssss',
                    [$username, password_hash_make($pass), $fullName, $email, $role]
                );
                admin_log((int)$admin['id'], 'create_admin', 'admin', null, "Created admin {$username}");
                $msg = 'Admin user dibuat';
            }
        }
    } elseif ($action === 'reset_password') {
        $id = (int)$_POST['id'];
        $newPass = generate_token(4);
        db_execute("UPDATE admin_users SET password = ? WHERE id = ?", 'si', [password_hash_make($newPass), $id]);
        admin_log((int)$admin['id'], 'reset_admin_password', 'admin', $id, '');
        $msg = "Password baru: <strong>{$newPass}</strong>";
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        if ($id === (int)$admin['id']) {
            $err = 'Tidak bisa nonaktifkan diri sendiri';
        } else {
            db_execute("UPDATE admin_users SET status = IF(status='active','inactive','active') WHERE id = ?", 'i', [$id]);
            admin_log((int)$admin['id'], 'toggle_admin', 'admin', $id, '');
            $msg = 'Status admin diubah';
        }
    }
}

$admins = db_fetch_all("SELECT * FROM admin_users ORDER BY id ASC");
$logs = db_fetch_all("SELECT * FROM admin_security_logs ORDER BY id DESC LIMIT 30");

admin_render_header('Admin User', 'admin_sec');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= $msg /* allow safe HTML */ ?></div></div><?php endif; ?>
<?php if ($err): ?><div class="card" style="background:rgba(255,77,109,.08);"><div class="text-danger"><?= e($err) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title">Tambah Admin Baru</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div class="admin-grid">
      <div class="form-group"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required pattern="[a-z0-9_]{4,20}"></div>
      <div class="form-group"><label class="form-label">Password (min 8)</label><input type="text" name="password" class="form-control" required minlength="8"></div>
      <div class="form-group"><label class="form-label">Nama Lengkap</label><input type="text" name="full_name" class="form-control"></div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
      <div class="form-group">
        <label class="form-label">Role</label>
        <select name="role" class="form-control">
          <option value="cs">CS</option><option value="finance">Finance</option><option value="superadmin">Super Admin</option>
        </select>
      </div>
    </div>
    <button class="btn btn-primary btn-block">Tambah Admin</button>
  </form>
</div>

<h3 class="mt-16">Daftar Admin</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Username</th><th>Nama</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($admins as $a): ?>
      <tr>
        <td class="fw-700"><?= e($a['username']) ?></td>
        <td><?= e($a['full_name']) ?></td>
        <td><span class="pill pill-info"><?= e($a['role']) ?></span></td>
        <td><span class="pill pill-<?= $a['status']==='active'?'success':'muted' ?>"><?= e($a['status']) ?></span></td>
        <td class="f-12"><?= e(time_humanize($a['last_login_at'])) ?></td>
        <td class="col-actions">
          <form method="post" action="" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-outline btn-sm" data-confirm="Reset password admin?" style="width:auto;padding:0 10px;font-size:11px;">Reset Pass</button></form>
          <form method="post" action="" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-outline btn-sm" data-confirm="Ubah status?" style="width:auto;padding:0 10px;font-size:11px;">Toggle</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h3 class="mt-16">Log Keamanan Admin</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Waktu</th><th>Username</th><th>Event</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td class="f-12"><?= e(date_id($l['created_at'], true)) ?></td>
        <td><?= e($l['username']) ?></td>
        <td><span class="pill pill-info"><?= e($l['event']) ?></span></td>
        <td class="text-mono f-12"><?= e($l['ip_address']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
