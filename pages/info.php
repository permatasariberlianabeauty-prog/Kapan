<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$slug = clean_input($_GET['slug'] ?? 'about');
$slug = preg_replace('/[^a-z0-9_-]/', '', $slug);
$page = legal_get($slug);
if (!$page) {
    $page = ['title' => 'Halaman Tidak Ditemukan', 'content' => '<p>Halaman tidak tersedia.</p>'];
}
$pageTitle = $page['title'] . ' - ' . APP_NAME;
$activePage = 'info';
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;"><?= e($page['title']) ?></h1>
  <div class="card" style="line-height:1.7;">
    <?= $page['content'] ?>
  </div>
  <div class="card-glow card text-center mt-16">
    <h3>Daftar Halaman Legal</h3>
    <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:8px;">
      <a class="btn btn-outline btn-sm" href="?slug=about" style="width:auto;padding:0 14px;">Tentang</a>
      <a class="btn btn-outline btn-sm" href="?slug=terms" style="width:auto;padding:0 14px;">Syarat &amp; Ketentuan</a>
      <a class="btn btn-outline btn-sm" href="?slug=privacy" style="width:auto;padding:0 14px;">Kebijakan Privasi</a>
      <a class="btn btn-outline btn-sm" href="?slug=faq" style="width:auto;padding:0 14px;">FAQ</a>
    </div>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
