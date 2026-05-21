<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Akun Diblokir - ' . APP_NAME;
$hideMobileNav = true;
include INCLUDES_PATH . '/header.php';
$iconUrl = asset_url('assets/img/icons/icons.svg');
$contact = contact_get();
?>
<div class="container text-center" style="padding-top:40px;max-width:420px;">
  <div style="width:120px;height:120px;border-radius:50%;background:rgba(255,77,109,.15);display:grid;place-items:center;margin:0 auto 20px;color:var(--danger);">
    <svg class="icon" width="56" height="56"><use href="<?= e($iconUrl) ?>#icon-shield"/></svg>
  </div>
  <h1>Akun Anda Diblokir</h1>
  <p class="text-secondary">Akun Anda telah dinonaktifkan oleh admin. Silakan hubungi customer service untuk bantuan.</p>
  <?php if (!empty($contact['whatsapp_number'])): ?>
    <a href="https://wa.me/<?= e(preg_replace('/\D/', '', $contact['whatsapp_number'])) ?>" target="_blank" rel="noopener" class="btn btn-primary mt-12">Hubungi via WhatsApp</a>
  <?php endif; ?>
  <a href="<?= e(url('/auth/logout.php')) ?>" class="btn btn-outline mt-8">Keluar</a>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
