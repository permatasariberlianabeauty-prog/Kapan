<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $levels = $_POST['vip'] ?? [];
    foreach ($levels as $level => $data) {
        $level = (int)$level;
        if ($level < 0 || $level > 3) continue;
        $minTopup = (float)($data['min_topup'] ?? 0);
        $minWd = (float)($data['min_withdraw'] ?? 0);
        $feePct = (float)($data['fee_percent'] ?? 0);
        $maxPerDay = (float)($data['max_per_day'] ?? 0);
        $name = clean_input($data['name'] ?? ('VIP ' . $level));
        $desc = clean_input($data['description'] ?? '');
        db_execute(
            "UPDATE vip_levels SET name=?, min_topup=?, min_withdraw=?, withdraw_fee_percent=?, max_withdraw_per_day=?, description=? WHERE level=?",
            'sddddsi',
            [$name, $minTopup, $minWd, $feePct, $maxPerDay, $desc, $level]
        );
    }
    admin_log((int)$admin['id'], 'update_vip_settings', 'vip_levels', null, 'Update VIP settings');
    $msg = 'Pengaturan VIP disimpan';
}

$levels = vip_levels_all();
admin_render_header('VIP Settings', 'vip');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
<form method="post" action="">
  <?= csrf_field() ?>
  <?php foreach ($levels as $lv): ?>
  <div class="card">
    <h3 class="card-title"><span class="vip-badge vip-<?= (int)$lv['level'] ?>">VIP <?= (int)$lv['level'] ?></span></h3>
    <div class="admin-grid">
      <div class="form-group">
        <label class="form-label">Nama</label>
        <input type="text" name="vip[<?= (int)$lv['level'] ?>][name]" class="form-control" value="<?= e($lv['name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Min Isi Ulang (Rp)</label>
        <input type="number" name="vip[<?= (int)$lv['level'] ?>][min_topup]" class="form-control text-mono" value="<?= (float)$lv['min_topup'] ?>" min="0" step="1" required>
      </div>
      <div class="form-group">
        <label class="form-label">Min Penarikan (Rp)</label>
        <input type="number" name="vip[<?= (int)$lv['level'] ?>][min_withdraw]" class="form-control text-mono" value="<?= (float)$lv['min_withdraw'] ?>" min="0" step="1" required>
      </div>
      <div class="form-group">
        <label class="form-label">Fee Admin (%)</label>
        <input type="number" name="vip[<?= (int)$lv['level'] ?>][fee_percent]" class="form-control text-mono" value="<?= (float)$lv['withdraw_fee_percent'] ?>" min="0" max="100" step="0.01" required>
      </div>
      <div class="form-group">
        <label class="form-label">Max Penarikan/hari (Rp, 0=unlimited)</label>
        <input type="number" name="vip[<?= (int)$lv['level'] ?>][max_per_day]" class="form-control text-mono" value="<?= (float)$lv['max_withdraw_per_day'] ?>" min="0" step="1">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Deskripsi</label>
      <textarea name="vip[<?= (int)$lv['level'] ?>][description]" class="form-control" rows="2"><?= e($lv['description']) ?></textarea>
    </div>
  </div>
  <?php endforeach; ?>
  <button type="submit" class="btn btn-primary btn-block">Simpan Semua</button>
</form>
<?php admin_render_footer(); ?>
