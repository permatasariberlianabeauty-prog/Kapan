<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$contact = contact_get() ?: [];
$pageTitle = 'Kontak - ' . APP_NAME;
$activePage = 'contact';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Hubungi Kami</h1>
  <p class="text-secondary f-13">Tim customer service NOXARA siap membantu Anda. Silakan pilih saluran komunikasi di bawah.</p>

  <?php if (!empty($contact['whatsapp_number'])): ?>
  <a href="https://wa.me/<?= e(preg_replace('/\D/', '', $contact['whatsapp_number'])) ?>" target="_blank" rel="noopener" class="card list-item" style="text-decoration:none;border-left:3px solid var(--success);">
    <div class="li-thumb" style="background:rgba(45,216,129,.15);"><svg class="icon text-success" width="24" height="24"><use href="<?= e($iconUrl) ?>#icon-phone"/></svg></div>
    <div class="li-body">
      <div class="li-title">WhatsApp Customer Service</div>
      <div class="li-sub"><?= e($contact['whatsapp_number']) ?></div>
    </div>
    <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-right"/></svg>
  </a>
  <?php endif; ?>

  <?php if (!empty($contact['whatsapp_group'])): ?>
  <a href="<?= e($contact['whatsapp_group']) ?>" target="_blank" rel="noopener" class="card list-item" style="text-decoration:none;border-left:3px solid var(--accent-cyan);">
    <div class="li-thumb" style="background:rgba(0,212,255,.15);"><svg class="icon text-cyan" width="24" height="24"><use href="<?= e($iconUrl) ?>#icon-users"/></svg></div>
    <div class="li-body">
      <div class="li-title">Grup WhatsApp</div>
      <div class="li-sub">Bergabung dengan komunitas</div>
    </div>
    <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-right"/></svg>
  </a>
  <?php endif; ?>

  <?php if (!empty($contact['telegram'])): ?>
  <a href="<?= e($contact['telegram']) ?>" target="_blank" rel="noopener" class="card list-item" style="text-decoration:none;">
    <div class="li-thumb"><svg class="icon text-cyan" width="24" height="24"><use href="<?= e($iconUrl) ?>#icon-message"/></svg></div>
    <div class="li-body">
      <div class="li-title">Telegram</div>
      <div class="li-sub">Channel resmi</div>
    </div>
    <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-right"/></svg>
  </a>
  <?php endif; ?>

  <?php if (!empty($contact['email_support'])): ?>
  <a href="mailto:<?= e($contact['email_support']) ?>" class="card list-item" style="text-decoration:none;">
    <div class="li-thumb"><svg class="icon text-cyan" width="24" height="24"><use href="<?= e($iconUrl) ?>#icon-message"/></svg></div>
    <div class="li-body">
      <div class="li-title">Email Support</div>
      <div class="li-sub"><?= e($contact['email_support']) ?></div>
    </div>
  </a>
  <?php endif; ?>

  <div class="card mt-16">
    <h3 class="card-title">Jam Operasional Customer Service</h3>
    <p class="text-secondary mb-0">Senin - Minggu, 08:00 - 22:00 WIB</p>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
