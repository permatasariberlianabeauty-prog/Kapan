<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$wallet = wallet_get((int)$user['id']);
$totalSaldo = (float)$wallet['balance'] + (float)$wallet['bonus_balance'];

// Active packages count
$activePack = db_fetch("SELECT COUNT(*) AS c FROM user_products WHERE user_id = ? AND status = 'active'", 'i', [(int)$user['id']]);
$activeCount = (int)($activePack['c'] ?? 0);

// Profit hari ini (sum dari mining_logs hari ini)
$today = date('Y-m-d');
$profitToday = db_fetch("SELECT COALESCE(SUM(amount),0) AS t FROM mining_logs WHERE user_id = ? AND claim_date = ?",
    'is', [(int)$user['id'], $today]);
$profitTodayAmount = (float)($profitToday['t'] ?? 0);

// Paket yang siap diklaim
$claimable = user_packages_claimable_now((int)$user['id']);
$nextClaim = db_fetch(
    "SELECT MIN(next_claim_at) AS n FROM user_products
     WHERE user_id = ? AND status = 'active' AND next_claim_at > NOW()",
    'i', [(int)$user['id']]
);

// Banner home_slider
$banners = db_fetch_all("SELECT * FROM banners WHERE position = 'home_slider' AND status = 'active' ORDER BY sort_order ASC, id DESC LIMIT 5");

// Welcome popup data (rendered once per mode)
$welcome = popup_get('welcome');

$pageTitle = 'Dashboard - ' . APP_NAME;
$activePage = 'dashboard';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>

<div class="container">
  <!-- Saldo Card -->
  <div class="balance-card has-particles" data-anim="anim-fade-up">
    <div class="balance-label">Total Saldo</div>
    <div class="balance-amount" id="balanceTotal"><?= format_rp($totalSaldo) ?></div>
    <div class="balance-sub" style="display:flex;justify-content:space-between;align-items:center;">
      <span>Halo, <?= e($user['username']) ?>!
        <span class="vip-badge vip-<?= (int)$user['vip_level'] ?>">
          <svg class="icon" width="11" height="11"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg>
          VIP <?= (int)$user['vip_level'] ?>
        </span>
      </span>
      <a href="<?= e(url('pages/withdraw.php')) ?>" class="text-cyan f-13" style="font-weight:700;">Tarik <svg class="icon" width="14" height="14"><use href="<?= e($iconUrl) ?>#icon-arrow-right"/></svg></a>
    </div>
  </div>

  <!-- Stat grid -->
  <div class="stat-grid stat-grid-3">
    <div class="stat-card cyan">
      <div class="stat-label">Profit Hari Ini</div>
      <div class="stat-value"><?= format_rp($profitTodayAmount) ?></div>
    </div>
    <div class="stat-card purple">
      <div class="stat-label">Total Profit</div>
      <div class="stat-value"><?= format_rp((float)$wallet['total_profit']) ?></div>
    </div>
    <div class="stat-card gold">
      <div class="stat-label">Paket Aktif</div>
      <div class="stat-value"><?= (int)$activeCount ?></div>
    </div>
  </div>

  <!-- Claim button -->
  <div class="card" id="claim" data-anim="anim-fade-up">
    <h3 class="card-title">Klaim Profit Harian</h3>
    <?php if (count($claimable) > 0): ?>
      <p class="text-secondary f-13" style="margin-bottom:10px;">Anda punya <strong class="text-cyan"><?= count($claimable) ?></strong> paket siap diklaim hari ini.</p>
      <button class="btn btn-claim" id="btnClaimAll">
        <svg class="icon" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-coin"/></svg>
        Klaim Semua Profit
      </button>
    <?php elseif ($activeCount > 0 && !empty($nextClaim['n'])): ?>
      <p class="text-secondary f-13">Klaim berikutnya tersedia dalam:</p>
      <div class="text-mono text-cyan" style="font-size:1.6rem;font-weight:800;text-align:center;padding:12px 0;" data-countdown="<?= e($nextClaim['n']) ?>" data-finished-text="Siap diklaim!" data-on-done="reload">--:--:--</div>
      <button class="btn btn-claim" disabled>Belum Bisa Diklaim</button>
    <?php else: ?>
      <p class="text-secondary f-13">Belum ada paket aktif. Beli paket untuk mulai mendapat profit harian.</p>
      <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-primary btn-block">
        <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-package"/></svg>
        Lihat Produk
      </a>
    <?php endif; ?>
  </div>

  <!-- Quick actions -->
  <div class="stat-grid" style="grid-template-columns:repeat(4,1fr);">
    <a href="<?= e(url('pages/products.php')) ?>" class="stat-card text-center" style="text-decoration:none;">
      <svg class="icon text-cyan" width="22" height="22" style="margin:4px 0;"><use href="<?= e($iconUrl) ?>#icon-package"/></svg>
      <div class="stat-label" style="text-transform:none;font-size:11px;color:var(--text-primary);font-weight:600;">Beli Paket</div>
    </a>
    <a href="<?= e(url('pages/my_packages.php')) ?>" class="stat-card text-center" style="text-decoration:none;">
      <svg class="icon text-cyan" width="22" height="22" style="margin:4px 0;"><use href="<?= e($iconUrl) ?>#icon-briefcase"/></svg>
      <div class="stat-label" style="text-transform:none;font-size:11px;color:var(--text-primary);font-weight:600;">Paket Saya</div>
    </a>
    <a href="<?= e(url('pages/referral.php')) ?>" class="stat-card text-center" style="text-decoration:none;">
      <svg class="icon text-cyan" width="22" height="22" style="margin:4px 0;"><use href="<?= e($iconUrl) ?>#icon-users"/></svg>
      <div class="stat-label" style="text-transform:none;font-size:11px;color:var(--text-primary);font-weight:600;">Referral</div>
    </a>
    <a href="<?= e(url('pages/voucher.php')) ?>" class="stat-card text-center" style="text-decoration:none;">
      <svg class="icon text-cyan" width="22" height="22" style="margin:4px 0;"><use href="<?= e($iconUrl) ?>#icon-ticket"/></svg>
      <div class="stat-label" style="text-transform:none;font-size:11px;color:var(--text-primary);font-weight:600;">Voucher</div>
    </a>
  </div>

  <!-- Banner slider (simple) -->
  <?php if (!empty($banners)): ?>
  <div class="banner-slider" style="display:flex;gap:10px;overflow-x:auto;padding-bottom:10px;margin-bottom:14px;scroll-snap-type:x mandatory;">
    <?php foreach ($banners as $b): ?>
      <a href="<?= e($b['link'] ?: '#') ?>" style="flex:0 0 86%;scroll-snap-align:start;border-radius:18px;overflow:hidden;display:block;min-height:120px;background:var(--bg-elev-1);border:1px solid var(--border-soft);">
        <?php if ($b['image']): ?>
          <img src="<?= e(url($b['image'])) ?>" alt="<?= e($b['title']) ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
        <?php else: ?>
          <div style="padding:20px;color:var(--text-primary);font-weight:700;"><?= e($b['title']) ?></div>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Active packages preview -->
  <?php if ($activeCount > 0):
    $activeList = db_fetch_all("SELECT * FROM user_products WHERE user_id = ? AND status = 'active' ORDER BY id DESC LIMIT 3", 'i', [(int)$user['id']]);
  ?>
  <div class="section-header">
    <h2>Paket Aktif</h2>
    <a href="<?= e(url('pages/my_packages.php')) ?>" class="more">Lihat Semua</a>
  </div>
  <?php foreach ($activeList as $up):
    $progress = $up['duration_days'] > 0 ? round(((int)$up['days_claimed'] / (int)$up['duration_days']) * 100, 0) : 0;
  ?>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:8px;">
      <div>
        <div class="fw-800"><?= e($up['product_name']) ?></div>
        <div class="text-muted f-12">Profit harian <?= format_rp((float)$up['daily_profit']) ?></div>
      </div>
      <span class="pill pill-info"><?= (int)$up['days_claimed'] ?>/<?= (int)$up['duration_days'] ?> hari</span>
    </div>
    <div class="progress-bar"><i style="width: <?= $progress ?>%"></i></div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>

  <div style="text-align:center;margin-top:24px;color:var(--text-muted);font-size:11px;line-height:1.6;">
    Investasi mengandung risiko. <?= e(APP_NAME) ?> bukan produk berlisensi OJK.
  </div>
</div>

<?php if ($welcome && $welcome['enabled']): ?>
<script>
window.NOXARA_WELCOME = <?= json_encode([
  'title' => $welcome['title'],
  'message' => $welcome['message'],
  'type' => $welcome['type'],
  'button_text' => $welcome['button_text'],
  'button_link' => $welcome['button_link'] ?: ($_contact['whatsapp_group'] ?? null),
  'mode' => $welcome['display_mode'],
]) ?>;
</script>
<?php endif; ?>

<script>
document.getElementById('btnClaimAll')?.addEventListener('click', async function () {
  this.disabled = true;
  this.innerHTML = '<span class="anim-spin" style="width:16px;height:16px;border-radius:50%;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;display:inline-block;"></span> Mengklaim...';
  try {
    const res = await NOXARA.api('/api/mining.php?action=claim_all');
    if (res.ok) {
      await NOXARA.success(res.message || 'Profit berhasil diklaim');
      location.reload();
    } else {
      NOXARA.error(res.message || 'Gagal klaim');
      this.disabled = false;
      this.innerHTML = '<svg class="icon" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-coin"/></svg> Klaim Semua Profit';
    }
  } catch (e) {
    NOXARA.error('Koneksi gagal');
    this.disabled = false;
  }
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
