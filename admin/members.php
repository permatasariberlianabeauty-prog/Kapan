<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    $userId = (int)($_POST['user_id'] ?? 0);
    $u = db_fetch("SELECT * FROM users WHERE id = ?", 'i', [$userId]);
    if ($u) {
        if ($action === 'block') {
            db_execute("UPDATE users SET status = 'blocked' WHERE id = ?", 'i', [$userId]);
            admin_log((int)$admin['id'], 'block_user', 'user', $userId, 'Block user ' . $u['username']);
            $msg = 'User diblokir';
        } elseif ($action === 'unblock') {
            db_execute("UPDATE users SET status = 'active' WHERE id = ?", 'i', [$userId]);
            admin_log((int)$admin['id'], 'unblock_user', 'user', $userId, 'Unblock user ' . $u['username']);
            $msg = 'User dibuka blokirnya';
        } elseif ($action === 'reset_password') {
            $newPass = generate_token(4); // 8 chars
            db_execute("UPDATE users SET password = ?, failed_login_count = 0, locked_until = NULL WHERE id = ?",
                'si', [password_hash_make($newPass), $userId]);
            admin_log((int)$admin['id'], 'reset_user_password', 'user', $userId, 'Reset password user ' . $u['username']);
            $msg = "Password baru: <strong>{$newPass}</strong> - Sampaikan ke user via WhatsApp.";
        } elseif ($action === 'reset_pin') {
            db_execute("UPDATE users SET pin = NULL, withdraw_locked_until = NULL WHERE id = ?", 'i', [$userId]);
            admin_log((int)$admin['id'], 'reset_user_pin', 'user', $userId, 'Reset PIN user ' . $u['username']);
            $msg = 'PIN user direset. User harus buat PIN baru.';
        } elseif ($action === 'set_vip') {
            $newVip = max(0, min(3, (int)($_POST['vip_level'] ?? 0)));
            db_execute("UPDATE users SET vip_level = ? WHERE id = ?", 'ii', [$newVip, $userId]);
            admin_log((int)$admin['id'], 'set_user_vip', 'user', $userId, 'Set VIP ' . $newVip . ' for ' . $u['username']);
            $msg = 'VIP user diubah ke ' . $newVip;
        }
    }
}

$search = clean_input($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;

if ($search !== '') {
    $like = '%' . $search . '%';
    $rows = db_fetch_all(
        "SELECT u.*, w.balance, w.bonus_balance FROM users u
         LEFT JOIN user_wallets w ON w.user_id = u.id
         WHERE u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?
         ORDER BY u.id DESC LIMIT ? OFFSET ?",
        'sssii', [$like, $like, $like, $perPage, ($page - 1) * $perPage]
    );
} else {
    $rows = db_fetch_all(
        "SELECT u.*, w.balance, w.bonus_balance FROM users u
         LEFT JOIN user_wallets w ON w.user_id = u.id
         ORDER BY u.id DESC LIMIT ? OFFSET ?",
        'ii', [$perPage, ($page - 1) * $perPage]
    );
}

admin_render_header('Member', 'members');
?>
<?php if ($msg): ?>
<div class="card" style="background:rgba(0,212,255,.08);border-color:rgba(0,212,255,.3);"><?= $msg /* allow HTML for password */ ?></div>
<?php endif; ?>

<form method="get" action="" class="card" style="display:flex;gap:8px;">
  <input type="text" name="search" class="form-control" placeholder="Cari username/email/phone..." value="<?= e($search) ?>">
  <button class="btn btn-primary btn-sm" style="width:auto;padding:0 18px;">Cari</button>
</form>

<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr>
      <th>ID</th><th>Username</th><th>Email/HP</th><th>Saldo</th><th>VIP</th><th>Status</th><th>Total Beli</th><th>Aksi</th>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $u): ?>
      <tr>
        <td><?= (int)$u['id'] ?></td>
        <td>
          <div class="fw-700"><?= e($u['username']) ?></div>
          <div class="text-muted f-12"><?= e($u['full_name'] ?? '') ?></div>
        </td>
        <td>
          <div class="f-12"><?= e($u['email'] ?? '') ?></div>
          <div class="text-muted f-12"><?= e($u['phone'] ?? '') ?></div>
        </td>
        <td>
          <div class="text-mono">B: <?= format_rp((float)$u['balance']) ?></div>
          <div class="text-mono text-muted">b: <?= format_rp((float)$u['bonus_balance']) ?></div>
        </td>
        <td><span class="vip-badge vip-<?= (int)$u['vip_level'] ?>">VIP <?= (int)$u['vip_level'] ?></span></td>
        <td>
          <span class="pill pill-<?= $u['status'] === 'active' ? 'success' : 'danger' ?>"><?= e($u['status']) ?></span>
        </td>
        <td class="text-mono"><?= format_rp((float)$u['total_purchase']) ?></td>
        <td class="col-actions">
          <details>
            <summary style="cursor:pointer;color:var(--accent-cyan);">Aksi</summary>
            <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px;min-width:180px;">
              <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/wallet_adjustments.php?user=' . (int)$u['id'])) ?>" style="width:auto;padding:0 12px;">Koreksi Saldo</a>
              <form method="post" action=""><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="set_vip"><div style="display:flex;gap:4px;align-items:center;"><select name="vip_level" class="form-control" style="min-height:32px;font-size:12px;padding:0 8px;"><option value="0" <?= $u['vip_level']==0?'selected':'' ?>>VIP 0</option><option value="1" <?= $u['vip_level']==1?'selected':'' ?>>VIP 1</option><option value="2" <?= $u['vip_level']==2?'selected':'' ?>>VIP 2</option><option value="3" <?= $u['vip_level']==3?'selected':'' ?>>VIP 3</option></select><button class="btn btn-outline btn-sm" style="width:auto;padding:0 10px;font-size:11px;">Set</button></div></form>
              <form method="post" action=""><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="reset_password"><button class="btn btn-outline btn-sm" data-confirm="Reset password user?" style="width:100%;padding:0 12px;font-size:12px;">Reset Password</button></form>
              <form method="post" action=""><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="reset_pin"><button class="btn btn-outline btn-sm" data-confirm="Reset PIN user?" style="width:100%;padding:0 12px;font-size:12px;">Reset PIN</button></form>
              <?php if ($u['status'] === 'active'): ?>
              <form method="post" action=""><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="block"><button class="btn btn-danger btn-sm" data-confirm="Blokir user?" style="width:100%;padding:0 12px;font-size:12px;">Blokir</button></form>
              <?php else: ?>
              <form method="post" action=""><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="unblock"><button class="btn btn-success btn-sm" style="width:100%;padding:0 12px;font-size:12px;">Buka Blokir</button></form>
              <?php endif; ?>
            </div>
          </details>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($rows)): ?><tr><td colspan="8" class="text-center text-secondary" style="padding:20px;">Tidak ada data</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php if (count($rows) === $perPage): ?>
<div class="text-center mt-12">
  <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="btn btn-outline">Halaman Berikutnya</a>
</div>
<?php endif; ?>

<?php admin_render_footer(); ?>
