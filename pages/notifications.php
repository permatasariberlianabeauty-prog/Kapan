<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    notif_mark_read((int)$user['id']);
    redirect('/pages/notifications.php');
}

$rows = notif_list((int)$user['id'], 50);

$pageTitle = 'Notifikasi - ' . APP_NAME;
$activePage = 'notifications';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h1 style="font-size:1.3rem;">Notifikasi</h1>
    <form method="post" action="" style="margin:0;">
      <?= csrf_field() ?>
      <button class="btn btn-outline btn-sm" style="width:auto;padding:0 14px;">Tandai Semua Dibaca</button>
    </form>
  </div>

  <div class="card">
    <?php if (empty($rows)): ?>
      <div class="text-center text-secondary" style="padding:30px 0;">
        <svg class="icon text-muted" width="48" height="48"><use href="<?= e($iconUrl) ?>#icon-bell"/></svg>
        <p class="mt-12">Belum ada notifikasi</p>
      </div>
    <?php endif; ?>
    <?php foreach ($rows as $n):
      $iconKey = match($n['type']) {
          'success' => 'icon-check',
          'error', 'danger' => 'icon-alert',
          'warning' => 'icon-alert',
          default => 'icon-info',
      };
      $colorClass = match($n['type']) {
          'success' => 'text-success',
          'error', 'danger' => 'text-danger',
          'warning' => 'text-warning',
          default => 'text-cyan',
      };
    ?>
    <a href="<?= e($n['link'] ? url($n['link']) : '#') ?>" class="list-item" style="text-decoration:none;<?= !$n['is_read'] ? 'background:rgba(0,212,255,.04);' : '' ?>">
      <div class="li-thumb"><svg class="icon <?= $colorClass ?>" width="22" height="22"><use href="<?= e($iconUrl) ?>#<?= $iconKey ?>"/></svg></div>
      <div class="li-body">
        <div class="li-title"><?= e($n['title']) ?> <?php if (!$n['is_read']): ?><span class="text-cyan f-12">●</span><?php endif; ?></div>
        <div class="li-sub"><?= e($n['message']) ?></div>
        <div class="text-muted f-12 mt-4"><?= e(time_humanize($n['created_at'])) ?></div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
