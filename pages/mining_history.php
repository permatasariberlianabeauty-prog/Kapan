<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$packageId = (int)($_GET['package'] ?? 0);
$logs = mining_history_for_user((int)$user['id'], $packageId ?: null, 100);
$packages = db_fetch_all("SELECT id, product_name FROM user_products WHERE user_id = ? ORDER BY id DESC", 'i', [(int)$user['id']]);

$pageTitle = 'Riwayat Mining - ' . APP_NAME;
$activePage = 'mining_history';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1>📅 Riwayat Mining</h1>
  <p class="text-secondary f-13 mb-12">Lihat status mining harian Anda per paket.</p>

  <form method="get" class="card" style="margin-bottom:14px;">
    <select name="package" class="form-control" onchange="this.form.submit()">
      <option value="0">Semua Paket</option>
      <?php foreach ($packages as $p): ?>
        <option value="<?= (int)$p['id'] ?>" <?= $packageId === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['product_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <div class="card">
    <?php if (empty($logs)): ?>
      <div class="text-center text-secondary" style="padding:30px 0;">Belum ada riwayat mining</div>
    <?php endif; ?>
    <?php foreach ($logs as $log):
      $statusBadge = match ($log['status']) {
        'done'   => ['pill-success', '✅ Done'],
        'mining' => ['pill-info', '⏳ Mining'],
        'missed' => ['pill-danger', '❌ Missed'],
        default  => ['pill-muted', $log['status']],
      };
    ?>
    <div class="list-item">
      <div class="li-thumb"><svg class="icon text-cyan" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-mining"/></svg></div>
      <div class="li-body">
        <div class="li-title"><?= e($log['product_name'] ?? 'Paket') ?></div>
        <div class="li-sub"><?= e(date_id($log['claim_date'])) ?></div>
      </div>
      <div style="text-align:right;">
        <span class="pill <?= $statusBadge[0] ?>"><?= $statusBadge[1] ?></span>
        <?php if ((float)$log['amount'] > 0 && $log['status'] === 'done'): ?>
          <div class="text-mono text-success fw-700 mt-4">+<?= format_rp((float)$log['amount']) ?></div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
