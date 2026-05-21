<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$status = clean_input($_GET['status'] ?? 'active');
$status = in_array($status, ['active', 'completed', 'cancelled'], true) ? $status : 'active';

$packages = db_fetch_all(
    "SELECT * FROM user_products WHERE user_id = ? AND status = ? ORDER BY id DESC",
    'is', [(int)$user['id'], $status]
);

$pageTitle = 'Paket Saya - ' . APP_NAME;
$activePage = 'my_packages';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Paket Saya</h1>

  <div class="tabs">
    <a href="?status=active" class="tab <?= $status === 'active' ? 'active' : '' ?>">Aktif</a>
    <a href="?status=completed" class="tab <?= $status === 'completed' ? 'active' : '' ?>">Selesai</a>
    <a href="?status=cancelled" class="tab <?= $status === 'cancelled' ? 'active' : '' ?>">Dibatalkan</a>
  </div>

  <?php if (empty($packages)): ?>
    <div class="card text-center" style="padding:30px 16px;">
      <svg class="icon text-muted" width="48" height="48"><use href="<?= e($iconUrl) ?>#icon-briefcase"/></svg>
      <p class="text-secondary mt-12">Tidak ada paket dengan status ini.</p>
      <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-primary btn-block mt-12">Beli Paket Sekarang</a>
    </div>
  <?php endif; ?>

  <?php foreach ($packages as $up):
    $progress = $up['duration_days'] > 0 ? round(((int)$up['days_claimed'] / (int)$up['duration_days']) * 100, 0) : 0;
    $canClaim = $status === 'active' && (empty($up['next_claim_at']) || strtotime($up['next_claim_at']) <= time());
  ?>
  <div class="card" data-anim="anim-fade-up">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:10px;">
      <div>
        <div class="fw-800" style="font-size:1.05rem;"><?= e($up['product_name']) ?></div>
        <div class="text-muted f-12">Mulai: <?= date_id($up['start_date']) ?> &middot; Berakhir: <?= date_id($up['end_date']) ?></div>
      </div>
      <span class="pill pill-<?= $status === 'active' ? 'info' : ($status === 'completed' ? 'success' : 'muted') ?>"><?= e($status) ?></span>
    </div>

    <div class="stat-grid stat-grid-3" style="margin-bottom:10px;">
      <div class="stat-card">
        <div class="stat-label">Profit/hari</div>
        <div class="stat-value text-cyan"><?= format_rp((float)$up['daily_profit']) ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Hari Klaim</div>
        <div class="stat-value"><?= (int)$up['days_claimed'] ?>/<?= (int)$up['duration_days'] ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Earned</div>
        <div class="stat-value text-cyan"><?= format_rp((float)$up['total_earned']) ?></div>
      </div>
    </div>

    <div class="progress-bar" style="margin-bottom:10px;"><i style="width: <?= $progress ?>%"></i></div>

    <?php if ($status === 'active'): ?>
      <?php if ($canClaim): ?>
        <button class="btn btn-claim" data-claim="<?= (int)$up['id'] ?>">
          <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-coin"/></svg>
          Klaim <?= format_rp((float)$up['daily_profit']) ?>
        </button>
      <?php else: ?>
        <div class="text-center text-muted f-13">
          Klaim berikutnya:
          <span class="text-cyan text-mono fw-700" data-countdown="<?= e($up['next_claim_at']) ?>" data-finished-text="Siap diklaim!" data-on-done="reload">--:--:--</span>
        </div>
      <?php endif; ?>
    <?php elseif ($status === 'completed'): ?>
      <div class="text-center text-success f-13">✓ Paket selesai. Modal &amp; profit total telah dikembalikan.</div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<script>
document.querySelectorAll('[data-claim]').forEach(btn => {
  btn.addEventListener('click', async function () {
    const id = this.dataset.claim;
    this.disabled = true;
    this.innerHTML = '<span class="anim-spin" style="width:16px;height:16px;border-radius:50%;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;display:inline-block;"></span> Mengklaim...';
    try {
      const res = await NOXARA.api('/api/mining.php?action=claim_one', { body: { user_product_id: id } });
      if (res.ok) {
        await NOXARA.success(res.message);
        location.reload();
      } else {
        NOXARA.error(res.message || 'Gagal');
        this.disabled = false;
        this.innerHTML = 'Klaim';
      }
    } catch (e) {
      NOXARA.error('Koneksi gagal');
      this.disabled = false;
    }
  });
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
