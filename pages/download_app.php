<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$release = db_fetch("SELECT * FROM app_releases WHERE is_latest = 1 ORDER BY id DESC LIMIT 1");
if (!$release) $release = db_fetch("SELECT * FROM app_releases ORDER BY id DESC LIMIT 1");

$pageTitle = 'Download Aplikasi - ' . APP_NAME;
$activePage = 'download_app';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container aurora-bg">
  <div class="light-rays"></div>

  <h1 class="grad-text" style="font-size:1.6rem;">📥 Download Aplikasi</h1>
  <p class="text-secondary f-14 mb-12">Aplikasi NOXARA untuk Android — investasi lebih cepat, mining lebih praktis.</p>

  <?php if ($release): ?>
  <div class="card glass holo" data-anim="anim-pop">
    <div class="text-center">
      <div style="width:120px;height:120px;border-radius:24px;background:var(--gradient-luxe);display:grid;place-items:center;margin:0 auto 16px;color:#fff;font-family:'Orbitron';font-weight:900;font-size:48px;">N</div>
      <h2 class="text-display" style="margin:0;">NOXARA</h2>
      <div class="text-muted f-13">Versi <?= e($release['version']) ?> &middot; <?= number_format(((int)($release['file_size_kb'] ?? 0)) / 1024, 1) ?> MB</div>
      <?php if (!empty($release['min_android_version'])): ?>
        <div class="text-muted f-12">Min Android: <?= e($release['min_android_version']) ?></div>
      <?php endif; ?>
    </div>

    <a href="<?= e(url($release['download_url'])) ?>" class="btn btn-gold btn-block mt-16" download data-burst data-sound="success">
      <svg class="icon" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-arrow-down"/></svg>
      Download APK
    </a>

    <?php if (!empty($release['changelog'])): ?>
    <div class="mt-16">
      <h3 class="card-title">📋 Changelog</h3>
      <div class="text-secondary f-13" style="white-space:pre-line;"><?= e($release['changelog']) ?></div>
    </div>
    <?php endif; ?>
  </div>

  <div class="card glass mt-16">
    <h3 class="card-title">⚙️ Cara Install</h3>
    <ol style="padding-left:20px;color:var(--text-secondary);font-size:13px;line-height:1.8;">
      <li>Download file APK di tombol di atas</li>
      <li>Buka file APK yang sudah ter-download</li>
      <li>Jika diminta, izinkan "Install dari sumber tidak dikenal" di Pengaturan Android</li>
      <li>Tap "Install" dan tunggu sampai selesai</li>
      <li>Buka aplikasi NOXARA dan login</li>
    </ol>
    <div class="text-warning f-12 mt-8">⚠️ Aplikasi resmi NOXARA hanya didownload dari halaman ini.</div>
  </div>

  <?php else: ?>
  <div class="card text-center">
    <h3>Aplikasi Sedang Disiapkan</h3>
    <p class="text-secondary">Aplikasi Android NOXARA akan segera tersedia. Sementara, gunakan website ini melalui browser HP — sudah dioptimasi mobile-first.</p>
    <a href="<?= e(url('pages/dashboard.php')) ?>" class="btn btn-primary">Kembali ke Dashboard</a>
  </div>
  <?php endif; ?>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
