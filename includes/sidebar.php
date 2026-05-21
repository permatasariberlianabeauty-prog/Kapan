<?php
if (!defined('NOXARA')) { exit('No direct access'); }

$_user = current_user();
if (!$_user) return;
$_wallet = wallet_get((int)$_user['id']);
$_total = (float)$_wallet['balance'] + (float)$_wallet['bonus_balance'];
$_iconUrl = asset_url('assets/img/icons/icons.svg');
$_avatar = !empty($_user['avatar']) ? url($_user['avatar']) : asset_url('assets/img/illustrations/avatar-default.svg');
?>
<div class="drawer-overlay" id="drawerOverlay"></div>
<aside class="drawer" id="drawer" aria-label="Sidebar">
  <div class="drawer-profile">
    <img src="<?= e($_avatar) ?>" alt="avatar" class="drawer-avatar" onerror="this.src='<?= e(asset_url('assets/img/illustrations/avatar-default.svg')) ?>'">
    <div>
      <div class="drawer-name"><?= e($_user['username']) ?>
        <span class="vip-badge vip-<?= (int)$_user['vip_level'] ?>" title="VIP <?= (int)$_user['vip_level'] ?>">
          <svg class="icon" width="12" height="12"><use href="<?= e($_iconUrl) ?>#icon-crown"/></svg>
          VIP <?= (int)$_user['vip_level'] ?>
        </span>
      </div>
      <div class="drawer-balance"><?= format_rp($_total) ?></div>
    </div>
  </div>
  <nav class="drawer-nav">
    <a href="<?= e(url('pages/dashboard.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-home"/></svg> Dashboard</a>
    <a href="<?= e(url('pages/products.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-package"/></svg> Produk Investasi</a>
    <a href="<?= e(url('pages/my_packages.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-briefcase"/></svg> Paket Saya</a>
    <a href="<?= e(url('pages/withdraw.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-wallet"/></svg> Penarikan</a>
    <a href="<?= e(url('pages/referral.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-users"/></svg> Referral</a>
    <a href="<?= e(url('pages/voucher.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-ticket"/></svg> Voucher</a>
    <a href="<?= e(url('pages/vip.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-crown"/></svg> VIP Status</a>
    <a href="<?= e(url('pages/history.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-history"/></svg> Riwayat</a>
    <a href="<?= e(url('pages/notifications.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-bell"/></svg> Notifikasi</a>
    <a href="<?= e(url('pages/bank_account.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-card"/></svg> Rekening Bank</a>
    <a href="<?= e(url('pages/security.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-shield"/></svg> Keamanan &amp; PIN</a>
    <a href="<?= e(url('pages/profile.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-user"/></svg> Profil</a>
    <a href="<?= e(url('pages/faq.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-help"/></svg> FAQ</a>
    <a href="<?= e(url('pages/info.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-info"/></svg> Tentang Platform</a>
    <a href="<?= e(url('pages/contact.php')) ?>"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-phone"/></svg> Kontak</a>
    <a href="<?= e(url('auth/logout.php')) ?>" class="text-danger"><svg class="icon" width="18" height="18"><use href="<?= e($_iconUrl) ?>#icon-logout"/></svg> Keluar</a>
  </nav>
  <div class="drawer-foot">
    <small><?= e(APP_NAME) ?> v<?= e(ASSET_VERSION) ?></small>
  </div>
</aside>
