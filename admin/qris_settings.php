<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_role([ROLE_SUPERADMIN]);
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $row = db_fetch("SELECT id FROM qris_settings ORDER BY id ASC LIMIT 1");
    $apiKey = clean_input($_POST['api_key'] ?? '');
    $qrisId = clean_input($_POST['qris_id'] ?? '');
    $packageIds = clean_input($_POST['package_ids'] ?? 'com.orderkuota.app');
    $minAmount = (float)($_POST['min_amount'] ?? 10000);
    $maxAmount = (float)($_POST['max_amount'] ?? 50000000);
    $lifetime = max(5, (int)($_POST['qr_lifetime_minutes'] ?? 15));
    $polling = max(3, (int)($_POST['polling_interval_seconds'] ?? 5));
    $useUnique = isset($_POST['use_unique_code']) ? 1 : 0;
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    $qrStyle = (int)($_POST['qr_style'] ?? 2);
    $qrColor = preg_replace('/[^0-9A-Fa-f]/', '', $_POST['qr_color'] ?? '00D4FF');
    if (strlen($qrColor) !== 6) $qrColor = '00D4FF';

    if ($row) {
        db_execute(
            "UPDATE qris_settings SET api_key=?, qris_id=?, package_ids=?, min_amount=?, max_amount=?, qr_lifetime_minutes=?, polling_interval_seconds=?, use_unique_code=?, enabled=?, qr_style=?, qr_color=? WHERE id=?",
            'sssddiiiiisi',
            [$apiKey, $qrisId, $packageIds, $minAmount, $maxAmount, $lifetime, $polling, $useUnique, $enabled, $qrStyle, $qrColor, (int)$row['id']]
        );
    } else {
        db_execute(
            "INSERT INTO qris_settings (api_key, qris_id, package_ids, min_amount, max_amount, qr_lifetime_minutes, polling_interval_seconds, use_unique_code, enabled, qr_style, qr_color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            'sssddiiiiis',
            [$apiKey, $qrisId, $packageIds, $minAmount, $maxAmount, $lifetime, $polling, $useUnique, $enabled, $qrStyle, $qrColor]
        );
    }
    admin_log((int)$admin['id'], 'update_qris_settings', 'qris_settings', null, '');
    $msg = 'Pengaturan QRIS disimpan';
}

$cfg = qris_settings_get();
admin_render_header('QRIS Settings', 'qris');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title">⚙️ Konfigurasi Cashify QRIS</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label">API Key (License Key)</label>
      <input type="text" name="api_key" class="form-control text-mono" value="<?= e($cfg['api_key']) ?>" required style="font-size:11px;">
      <div class="form-hint">Header `x-license-key` untuk auth ke Cashify</div>
    </div>
    <div class="form-group">
      <label class="form-label">QRIS ID (UUID dari Dashboard Cashify)</label>
      <input type="text" name="qris_id" class="form-control text-mono" value="<?= e($cfg['qris_id']) ?>" required>
    </div>
    <div class="form-group">
      <label class="form-label">Package IDs (comma-separated)</label>
      <input type="text" name="package_ids" class="form-control" value="<?= e($cfg['package_ids']) ?>" required>
      <div class="form-hint">Default: <code>com.orderkuota.app</code></div>
    </div>
    <div class="admin-grid">
      <div class="form-group"><label class="form-label">Min Topup (Rp)</label><input type="number" name="min_amount" class="form-control text-mono" value="<?= (int)$cfg['min_amount'] ?>" required></div>
      <div class="form-group"><label class="form-label">Max Topup (Rp)</label><input type="number" name="max_amount" class="form-control text-mono" value="<?= (int)$cfg['max_amount'] ?>" required></div>
      <div class="form-group"><label class="form-label">QR Lifetime (menit)</label><input type="number" name="qr_lifetime_minutes" class="form-control" value="<?= (int)$cfg['qr_lifetime_minutes'] ?>" min="5" max="60"></div>
      <div class="form-group"><label class="form-label">Polling Interval (detik)</label><input type="number" name="polling_interval_seconds" class="form-control" value="<?= (int)$cfg['polling_interval_seconds'] ?>" min="3" max="30"></div>
      <div class="form-group">
        <label class="form-label">QR Style</label>
        <select name="qr_style" class="form-control">
          <option value="1" <?= (int)$cfg['qr_style']===1?'selected':'' ?>>Style 1</option>
          <option value="2" <?= (int)$cfg['qr_style']===2?'selected':'' ?>>Style 2 (default)</option>
          <option value="3" <?= (int)$cfg['qr_style']===3?'selected':'' ?>>Style 3</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">QR Color (hex tanpa #)</label>
        <input type="text" name="qr_color" class="form-control text-mono" value="<?= e($cfg['qr_color']) ?>" maxlength="6">
      </div>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="use_unique_code" value="1" <?= (int)$cfg['use_unique_code']?'checked':'' ?>>Gunakan Unique Code (anti bentrok)</label>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="enabled" value="1" <?= (int)$cfg['enabled']?'checked':'' ?>>Topup Aktif</label>
    </div>
    <button class="btn btn-primary btn-block">Simpan</button>
  </form>
</div>

<?php admin_render_footer(); ?>
