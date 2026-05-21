<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $code = strtoupper(clean_input($_POST['code'] ?? ''));
        $name = clean_input($_POST['name'] ?? '');
        $type = clean_input($_POST['type'] ?? 'product_discount');
        $valueType = clean_input($_POST['value_type'] ?? 'percent');
        $value = (float)($_POST['value'] ?? 0);
        $minVip = max(0, min(3, (int)($_POST['min_vip'] ?? 0)));
        $maxVip = max(0, min(99, (int)($_POST['max_vip'] ?? 99)));
        $maxUses = max(0, (int)($_POST['max_uses'] ?? 0));
        $maxPerUser = max(0, (int)($_POST['max_per_user'] ?? 1));
        $minPurchase = (float)($_POST['min_purchase'] ?? 0);
        $walletTarget = clean_input($_POST['wallet_target'] ?? 'bonus_balance');
        $expiresAt = clean_input($_POST['expires_at'] ?? '');
        if ($expiresAt) $expiresAt = date('Y-m-d H:i:s', strtotime($expiresAt));
        else $expiresAt = null;
        $status = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($id > 0) {
            db_execute(
                "UPDATE vouchers SET code=?, name=?, type=?, value_type=?, value=?, min_vip=?, max_vip=?, max_uses=?, max_per_user=?, min_purchase=?, wallet_target=?, expires_at=?, status=? WHERE id=?",
                'ssssdiiiidsssi',
                [$code, $name, $type, $valueType, $value, $minVip, $maxVip, $maxUses, $maxPerUser, $minPurchase, $walletTarget, $expiresAt, $status, $id]
            );
            admin_log((int)$admin['id'], 'edit_voucher', 'voucher', $id, 'Edit voucher ' . $code);
            $msg = 'Voucher diupdate';
        } else {
            $r = db_execute(
                "INSERT INTO vouchers (code, name, type, value_type, value, min_vip, max_vip, max_uses, max_per_user, min_purchase, wallet_target, expires_at, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                'ssssdiiiidsssi',
                [$code, $name, $type, $valueType, $value, $minVip, $maxVip, $maxUses, $maxPerUser, $minPurchase, $walletTarget, $expiresAt, $status, (int)$admin['id']]
            );
            admin_log((int)$admin['id'], 'create_voucher', 'voucher', $r['insert_id'], 'Voucher ' . $code);
            $msg = 'Voucher dibuat';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        db_execute("UPDATE vouchers SET status='inactive' WHERE id=?", 'i', [$id]);
        admin_log((int)$admin['id'], 'inactivate_voucher', 'voucher', $id, '');
        $msg = 'Voucher dinonaktifkan';
    }
}

$vouchers = db_fetch_all("SELECT * FROM vouchers ORDER BY id DESC LIMIT 200");
$editId = (int)($_GET['edit'] ?? 0);
$editV = $editId ? db_fetch("SELECT * FROM vouchers WHERE id = ?", 'i', [$editId]) : null;

admin_render_header('Voucher', 'vouchers');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title"><?= $editV ? 'Edit Voucher' : 'Tambah Voucher' ?></h3>
  <form method="post" action="" data-noajax>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editV['id'] ?? 0) ?>">
    <div class="admin-grid">
      <div class="form-group">
        <label class="form-label">Kode (unik)</label>
        <input type="text" name="code" class="form-control" required style="text-transform:uppercase;" value="<?= e($editV['code'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Nama Voucher</label>
        <input type="text" name="name" class="form-control" value="<?= e($editV['name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Jenis</label>
        <select name="type" class="form-control" required>
          <option value="product_discount" <?= ($editV['type'] ?? '') === 'product_discount' ? 'selected' : '' ?>>Diskon Beli Produk</option>
          <option value="topup_bonus" <?= ($editV['type'] ?? '') === 'topup_bonus' ? 'selected' : '' ?>>Bonus Isi Ulang</option>
          <option value="cash_redeem" <?= ($editV['type'] ?? '') === 'cash_redeem' ? 'selected' : '' ?>>Saldo Gratis (Redeem)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Tipe Nilai</label>
        <select name="value_type" class="form-control">
          <option value="percent" <?= ($editV['value_type'] ?? '') === 'percent' ? 'selected' : '' ?>>Persen (%)</option>
          <option value="fixed" <?= ($editV['value_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Nominal (Rp)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Nilai</label>
        <input type="number" name="value" class="form-control text-mono" required min="0" step="0.01" value="<?= (float)($editV['value'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Min Pembelian (untuk diskon produk)</label>
        <input type="number" name="min_purchase" class="form-control text-mono" min="0" step="1" value="<?= (float)($editV['min_purchase'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Min VIP</label>
        <select name="min_vip" class="form-control">
          <?php for ($v = 0; $v <= 3; $v++): ?>
            <option value="<?= $v ?>" <?= (int)($editV['min_vip'] ?? 0) === $v ? 'selected' : '' ?>>VIP <?= $v ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Max VIP</label>
        <input type="number" name="max_vip" class="form-control" min="0" max="99" value="<?= (int)($editV['max_vip'] ?? 99) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Max Pemakaian Total (0 = unlimited)</label>
        <input type="number" name="max_uses" class="form-control" min="0" value="<?= (int)($editV['max_uses'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Max Per User</label>
        <input type="number" name="max_per_user" class="form-control" min="0" value="<?= (int)($editV['max_per_user'] ?? 1) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Wallet Target (untuk redeem/bonus topup)</label>
        <select name="wallet_target" class="form-control">
          <option value="balance" <?= ($editV['wallet_target'] ?? '') === 'balance' ? 'selected' : '' ?>>Saldo Utama</option>
          <option value="bonus_balance" <?= ($editV['wallet_target'] ?? '') === 'bonus_balance' ? 'selected' : '' ?>>Saldo Bonus</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Expired (kosong = tidak expired)</label>
        <input type="datetime-local" name="expires_at" class="form-control" value="<?= $editV['expires_at'] ? date('Y-m-d\TH:i', strtotime($editV['expires_at'])) : '' ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
          <option value="active">Aktif</option>
          <option value="inactive" <?= ($editV['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>
    </div>
    <button class="btn btn-primary btn-block" type="submit"><?= $editV ? 'Simpan' : 'Tambah Voucher' ?></button>
    <?php if ($editV): ?><a href="?" class="btn btn-outline btn-block mt-8">Batal</a><?php endif; ?>
  </form>
</div>

<h3 class="mt-16">Daftar Voucher</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th>Nilai</th><th>VIP</th><th>Pakai</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($vouchers as $v): ?>
      <tr>
        <td class="text-mono fw-700 text-cyan"><?= e($v['code']) ?></td>
        <td><?= e($v['name']) ?></td>
        <td><span class="pill pill-info"><?= e($v['type']) ?></span></td>
        <td class="text-mono"><?= $v['value_type'] === 'percent' ? number_format((float)$v['value'], 0) . '%' : format_rp((float)$v['value']) ?></td>
        <td>VIP <?= (int)$v['min_vip'] ?>-<?= (int)$v['max_vip'] ?></td>
        <td><?= (int)$v['used_count'] ?> / <?= $v['max_uses'] ? (int)$v['max_uses'] : '∞' ?></td>
        <td><span class="pill pill-<?= $v['status']==='active'?'success':'muted' ?>"><?= e($v['status']) ?></span></td>
        <td class="col-actions">
          <a href="?edit=<?= (int)$v['id'] ?>" class="btn btn-outline btn-sm" style="width:auto;padding:0 12px;">Edit</a>
          <form method="post" action="" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
            <button class="btn btn-danger btn-sm" data-confirm="Nonaktifkan voucher?" style="width:auto;padding:0 12px;">×</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
