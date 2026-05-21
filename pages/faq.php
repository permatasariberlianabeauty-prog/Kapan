<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$page = legal_get('faq');
$pageTitle = 'FAQ - ' . APP_NAME;
$activePage = 'faq';
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;"><?= e($page['title'] ?? 'FAQ') ?></h1>
  <div class="card">
    <?= $page['content'] ?? '<p>Belum ada konten.</p>' ?>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
