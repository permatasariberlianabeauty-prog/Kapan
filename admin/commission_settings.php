<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $rows = $_POST['lvl'] ?? [];
    foreach ($rows as $level => $data) {
        $level = (int)$level;
        if ($level < 1 || $level > 3) continue;
        $percent = (float)($data['percent'] ?? 0);
        $enabled = isset($data['enabled']) ? 1 : 0;
        db_execute(
            "INSERT INTO commission_settings (level, percent, enabled) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE percent=VALUES(percent), enabled=VALUES(enabled)",
            'idi', [$level, $percent, $enabled]
        );
    }
    admin_log((int)$admin['id'], 'update_commission_settings', 'commission_settings', null, 'Update commission %');
    $msg = 'Pengaturan komisi disimpan';
}

$rows = db_fetch_all("SELECT * FROM commission_settings ORDER BY level ASC");
$byLevel = [];
foreach ($rows as $r) $byLevel[(int)$r['level']] = $r;

admin_render_header('Komisi Referral', 'commission');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
<div class="card">
  <h3 class="card-title">Persentase Komisi per Level</h3>
  <p class="text-secondary f-13 mb-12">Komisi dihitung dari nominal pembelian paket downline. Otomatis masuk ke Saldo Utama upline.</p>
  <form method="post" action="">
    <?= csrf_field() ?>
    <?php for ($lvl = 1; $lvl <= 3; $lvl++):
      $r = $byLevel[$lvl] ?? ['percent' => 0, 'enabled' => 1];
    ?>
    <div class="card" style="padding:14px;background:var(--bg-elev-2);">
      <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
        <div style="font-size:1.1rem;font-weight:800;min-width:80px;">Level <?= $lvl ?></div>
        <div class="form-group" style="flex:1;margin:0;min-width:140px;">
          <label class="form-label">Persen (%)</label>
          <input type="number" name="lvl[<?= $lvl ?>][percent]" class="form-control text-mono" min="0" max="100" step="0.001" value="<?= (float)$r['percent'] ?>" required>
        </div>
        <div class="form-group" style="margin:0;">
          <label style="display:flex;align-items:center;gap:8px;">
            <input type="checkbox" name="lvl[<?= $lvl ?>][enabled]" value="1" <?= (int)$r['enabled'] ? 'checked' : '' ?>>
            <span>Aktif</span>
          </label>
        </div>
      </div>
    </div>
    <?php endfor; ?>
    <button class="btn btn-primary btn-block">Simpan</button>
  </form>
</div>
<?php admin_render_footer(); ?>
