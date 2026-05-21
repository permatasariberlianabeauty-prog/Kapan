<?php
require_once __DIR__ . '/../config/bootstrap.php';
http_response_code(503);
$msg = setting('maintenance_message', 'Website sedang dalam perbaikan. Mohon tunggu.');
$pageTitle = 'Maintenance - ' . APP_NAME;
$hideMobileNav = true;
include INCLUDES_PATH . '/header.php';
$iconUrl = asset_url('assets/img/icons/icons.svg');
?>
<div class="container text-center" style="padding-top:40px;max-width:420px;">
  <div style="width:120px;height:120px;border-radius:50%;background:var(--gradient-primary);display:grid;place-items:center;margin:0 auto 20px;color:#fff;" class="anim-float">
    <svg class="icon" width="56" height="56"><use href="<?= e($iconUrl) ?>#icon-settings"/></svg>
  </div>
  <h1 class="text-display" style="background:var(--gradient-primary);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">Maintenance</h1>
  <p class="text-secondary"><?= e($msg) ?></p>
  <a href="<?= e(url('/')) ?>" class="btn btn-outline mt-12">Coba Lagi</a>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
