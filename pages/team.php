<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$members = db_fetch_all("SELECT * FROM team_members WHERE status='active' ORDER BY sort_order ASC, id ASC");

$pageTitle = 'Tim NOXARA - ' . APP_NAME;
$activePage = 'team';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container aurora-bg">
  <div class="light-rays"></div>

  <h1 class="grad-text" style="font-size:1.6rem;">👥 Tim NOXARA</h1>
  <p class="text-secondary f-14 mb-12">Tim profesional di balik platform NOXARA, berkomitmen memberikan layanan investasi terbaik.</p>

  <?php if (empty($members)): ?>
    <div class="card text-center"><p class="text-secondary">Belum ada anggota tim.</p></div>
  <?php endif; ?>

  <?php foreach ($members as $m): ?>
  <div class="card glass tilt-3d" data-anim="anim-fade-up">
    <div style="display:flex;gap:14px;align-items:start;">
      <div class="avatar-frame-premium" style="width:72px;height:72px;flex-shrink:0;">
        <?php if (!empty($m['photo']) && file_exists(ROOT_PATH . '/' . $m['photo'])): ?>
          <img src="<?= e(url($m['photo'])) ?>" alt="<?= e($m['name']) ?>">
        <?php else: ?>
          <div style="width:100%;height:100%;border-radius:50%;background:var(--gradient-luxe);display:grid;place-items:center;color:#fff;font-weight:900;font-size:24px;border:3px solid var(--bg-elev-1);">
            <?= e(strtoupper(substr($m['name'], 0, 1))) ?>
          </div>
        <?php endif; ?>
      </div>
      <div style="flex:1;">
        <h3 style="margin:0 0 4px;font-size:1.05rem;"><?= e($m['name']) ?></h3>
        <div class="text-cyan f-12 fw-700"><?= e($m['position']) ?></div>
        <p class="text-secondary f-13 mt-8 mb-0"><?= nl2br(e($m['bio'])) ?></p>
        <div style="display:flex;gap:8px;margin-top:8px;">
          <?php if (!empty($m['linkedin'])): ?><a href="<?= e($m['linkedin']) ?>" target="_blank" class="text-cyan f-12">LinkedIn</a><?php endif; ?>
          <?php if (!empty($m['twitter'])): ?><a href="<?= e($m['twitter']) ?>" target="_blank" class="text-cyan f-12">Twitter</a><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
