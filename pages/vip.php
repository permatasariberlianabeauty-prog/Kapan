<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$wallet = wallet_get((int)$user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $code = strtoupper(clean_input($_POST['vip_code'] ?? ''));
    if ($code !== '') {
        $r = vip_redeem_code((int)$user['id'], $code);
        if ($r['ok']) flash_set('success', $r['message'], 'Berhasil');
        else flash_set('error', $r['message'], 'Gagal');
        redirect('/pages/vip.php');
    }
}

$user = current_user();
$levels = vip_levels_all();
$progress = vip_progress_to_next((int)$user['vip_level'], (float)$user['total_topup']);

$pageTitle = 'VIP - ' . APP_NAME;
$activePage = 'vip';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Status VIP</h1>

  <div class="card-glow card text-center" data-anim="anim-pop" style="padding:24px 16px;">
    <div style="font-size:14px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;">Level Anda</div>
    <div class="text-display" style="font-size:2.4rem;font-weight:800;background:var(--gradient-primary);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin-top:6px;">
      VIP <?= (int)$user['vip_level'] ?>
    </div>
    <span class="vip-badge vip-<?= (int)$user['vip_level'] ?>" style="font-size:13px;padding:4px 12px;">
      <svg class="icon" width="14" height="14"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg>
      <?= e(vip_get((int)$user['vip_level'])['name'] ?? 'VIP') ?>
    </span>
    <div class="mt-12 text-secondary f-13">Total isi ulang: <strong class="text-cyan text-mono"><?= format_rp((float)$user['total_topup']) ?></strong></div>

    <?php if ($progress['next_level'] !== null): ?>
    <div style="margin-top:16px;text-align:left;">
      <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px;">
        <span class="text-secondary">Menuju VIP <?= $progress['next_level'] ?></span>
        <span class="text-cyan fw-700"><?= number_format($progress['progress_percent'], 0) ?>%</span>
      </div>
      <div class="progress-bar"><i style="width:<?= $progress['progress_percent'] ?>%"></i></div>
      <div class="text-center text-muted f-12 mt-8">
        Tinggal <strong class="text-cyan"><?= format_rp($progress['remaining']) ?></strong> isi ulang lagi
      </div>
    </div>
    <?php else: ?>
      <div class="text-success mt-12">🏆 Anda sudah di level tertinggi!</div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3 class="card-title">Tukar Kode VIP</h3>
    <p class="text-secondary f-13 mb-12">Punya kode upgrade VIP dari admin/promo? Tukar di sini.</p>
    <form method="post" action="">
      <?= csrf_field() ?>
      <div style="display:flex;gap:8px;">
        <input type="text" name="vip_code" class="form-control" required maxlength="50" placeholder="Masukkan kode" style="text-transform:uppercase;flex:1;">
        <button type="submit" class="btn btn-primary btn-sm" style="width:auto;padding:0 18px;">Tukar</button>
      </div>
    </form>
  </div>

  <h3 class="mt-16">Daftar Level VIP</h3>
  <?php foreach ($levels as $lv):
    $isCurrent = (int)$lv['level'] === (int)$user['vip_level'];
  ?>
  <div class="card <?= $isCurrent ? 'card-glow' : '' ?>" style="<?= $isCurrent ? '' : 'opacity:.85;' ?>">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <h3 style="margin:0;">
        <span class="vip-badge vip-<?= (int)$lv['level'] ?>" style="margin-right:6px;">
          <svg class="icon" width="12" height="12"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg>
          <?= e($lv['name']) ?>
        </span>
      </h3>
      <?php if ($isCurrent): ?><span class="pill pill-info">Aktif</span><?php endif; ?>
    </div>
    <div class="stat-grid stat-grid-3">
      <div>
        <div class="text-muted f-12">Min. Isi Ulang</div>
        <div class="text-mono fw-700"><?= format_rp((float)$lv['min_topup']) ?></div>
      </div>
      <div>
        <div class="text-muted f-12">Min. WD</div>
        <div class="text-mono fw-700">
          <?= (float)$lv['min_withdraw'] > 0 ? format_rp((float)$lv['min_withdraw']) : '<span class="text-success">Bebas</span>' ?>
        </div>
      </div>
      <div>
        <div class="text-muted f-12">Fee</div>
        <div class="text-mono fw-700">
          <?= (float)$lv['withdraw_fee_percent'] > 0 ? number_format((float)$lv['withdraw_fee_percent'], 2) . '%' : '<span class="text-success">GRATIS</span>' ?>
        </div>
      </div>
    </div>
    <?php if (!empty($lv['description'])): ?>
      <p class="text-secondary f-13 mt-8 mb-0"><?= e($lv['description']) ?></p>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
