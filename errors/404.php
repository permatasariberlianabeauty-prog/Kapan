<?php
require_once __DIR__ . '/../config/bootstrap.php';
http_response_code(404);
$pageTitle = '404 - ' . APP_NAME;
$hideMobileNav = !logged_in();
include INCLUDES_PATH . '/header.php';
?>
<div class="container text-center" style="padding-top:40px;">
  <div style="font-size:4rem;font-family:var(--font-mono);font-weight:900;background:var(--gradient-primary);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">404</div>
  <h2>Halaman Tidak Ditemukan</h2>
  <p class="text-secondary">Halaman yang Anda cari tidak ada atau sudah dipindahkan.</p>
  <a href="<?= e(url('/')) ?>" class="btn btn-primary mt-12">Kembali ke Beranda</a>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
