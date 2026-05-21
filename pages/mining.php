<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$packages = user_active_packages((int)$user['id']);

$pageTitle = 'Mining Center - ' . APP_NAME;
$activePage = 'mining';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container aurora-bg">
  <div class="light-rays"></div>

  <h1 class="grad-text" style="font-size:1.5rem;">⛏️ Mining Center</h1>
  <p class="text-secondary f-13 mb-12">
    Streak mining: <strong class="text-cyan"><?= (int)($user['mining_streak'] ?? 0) ?> hari</strong> 🔥
  </p>

  <?php if (empty($packages)): ?>
    <div class="card text-center" style="padding:30px 16px;">
      <svg class="icon text-muted" width="48" height="48"><use href="<?= e($iconUrl) ?>#icon-mining"/></svg>
      <p class="text-secondary mt-12">Belum ada paket aktif. Beli paket untuk mulai mining!</p>
      <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-primary btn-block mt-12">Beli Paket Sekarang</a>
    </div>
  <?php else: ?>
    <?php foreach ($packages as $up):
      $st = mining_state_card($up);
      $progress = $up['duration_days'] > 0 ? round(((int)$up['days_claimed'] / (int)$up['duration_days']) * 100, 0) : 0;
    ?>
    <div class="card mining-card-pro" data-pkg-id="<?= (int)$up['id'] ?>" data-anim="anim-fade-up">
      <span class="scan-line"></span>
      <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:12px;">
        <div>
          <div class="fw-800" style="font-size:1.1rem;"><?= e($up['product_name']) ?></div>
          <div class="text-muted f-12">Profit: <strong class="text-cyan"><?= format_rp((float)$up['daily_profit']) ?>/hari</strong></div>
        </div>
        <span class="pill pill-info"><?= (int)$up['days_claimed'] ?>/<?= (int)$up['duration_days'] ?></span>
      </div>

      <?php if ($st['is_mining'] && !empty($up['mining_finished_at'])): ?>
        <div class="text-center" style="padding:16px 0;">
          <div class="coin-3d" style="margin:0 auto 12px;"></div>
          <div class="text-muted f-12">Sedang menambang...</div>
          <div class="text-mono fw-800" style="font-size:1.8rem;color:var(--accent-cyan);" data-countdown="<?= e($up['mining_finished_at']) ?>" data-finished-text="Siap diklaim!" data-on-done="reload">--:--:--</div>
          <div class="text-muted f-12 mt-4">Profit akan otomatis masuk saldo setelah selesai.</div>
        </div>
      <?php elseif ($st['is_finished_pending']): ?>
        <button class="btn btn-mining" data-claim="<?= (int)$up['id'] ?>" data-sound="coin" data-burst>
          <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-coin"/></svg>
          KLAIM PROFIT <?= format_rp((float)$up['daily_profit']) ?>
        </button>
        <div class="text-success text-center f-12 mt-8">⚡ Mining selesai! Klik untuk klaim sekarang.</div>
      <?php elseif ($st['is_done_today']): ?>
        <div class="text-center" style="padding:20px 0;">
          <svg class="icon text-success" width="48" height="48"><use href="<?= e($iconUrl) ?>#icon-check"/></svg>
          <div class="text-success fw-700 mt-8">✅ Selesai Mining Hari Ini</div>
          <div class="text-muted f-12">Hadir lagi besok jam 00:01</div>
        </div>
      <?php else: ?>
        <button class="btn btn-mining" data-start="<?= (int)$up['id'] ?>" data-sound="click" data-burst>
          <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-mining"/></svg>
          START MINING ⛏️
        </button>
        <?php
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        if (!empty($up['last_mining_date']) && $up['last_mining_date'] !== $yesterday && $up['last_mining_date'] !== date('Y-m-d')):
        ?>
          <div class="text-warning text-center f-12 mt-8">⚠️ Anda missed beberapa hari. Hari yang terlewat tetap menambah hitungan.</div>
        <?php endif; ?>
      <?php endif; ?>

      <div class="progress-bar mt-12"><i style="width: <?= $progress ?>%"></i></div>
      <div class="text-center text-muted f-11 mt-4">Progress: <?= $progress ?>%</div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="text-center mt-16">
    <a href="<?= e(url('pages/mining_history.php')) ?>" class="btn btn-outline">📅 Lihat Riwayat Mining</a>
  </div>
</div>

<script>
async function callAPI(action, body){
  const res = await NOXARA.api('/api/mining.php?action=' + action, { body: body });
  return res;
}
document.querySelectorAll('[data-start]').forEach(btn => {
  btn.addEventListener('click', async function() {
    const id = this.dataset.start;
    this.disabled = true;
    this.innerHTML = '<span class="anim-spin" style="width:16px;height:16px;border-radius:50%;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;display:inline-block;"></span> Memulai...';
    const res = await callAPI('start_mining', { user_product_id: id });
    if (res.ok) {
      NOXARA.success(res.message);
      setTimeout(() => location.reload(), 800);
    } else {
      NOXARA.error(res.message);
      this.disabled = false;
      this.innerHTML = '⛏️ START MINING';
    }
  });
});
document.querySelectorAll('[data-claim]').forEach(btn => {
  btn.addEventListener('click', async function() {
    const id = this.dataset.claim;
    this.disabled = true;
    const res = await callAPI('claim_one', { user_product_id: id });
    if (res.ok) {
      NOXARA.confetti({ count: 80 });
      if (NOXARA.soundCoin) NOXARA.soundCoin();
      NOXARA.success(res.message);
      setTimeout(() => location.reload(), 1200);
    } else {
      NOXARA.error(res.message);
      this.disabled = false;
    }
  });
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
