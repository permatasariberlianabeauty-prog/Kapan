<?php
if (!defined('NOXARA')) { exit('No direct access'); }
if (!current_user()) return;
$active = $activePage ?? '';
$_iconUrl = asset_url('assets/img/icons/icons.svg');
?>
<nav class="bottom-nav" aria-label="Navigasi utama">
  <a href="<?= e(url('pages/dashboard.php')) ?>" class="bn-item<?= nav_active($active, 'dashboard') ?>">
    <svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-home"/></svg>
    <span>Home</span>
  </a>
  <a href="<?= e(url('pages/products.php')) ?>" class="bn-item<?= nav_active($active, 'products') ?>">
    <svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-package"/></svg>
    <span>Produk</span>
  </a>
  <button type="button" class="bn-fab" id="btnFab" aria-label="Aksi cepat">
    <svg class="icon" width="28" height="28"><use href="<?= e($_iconUrl) ?>#icon-bolt"/></svg>
  </button>
  <a href="<?= e(url('pages/referral.php')) ?>" class="bn-item<?= nav_active($active, 'referral') ?>">
    <svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-users"/></svg>
    <span>Referral</span>
  </a>
  <a href="<?= e(url('pages/profile.php')) ?>" class="bn-item<?= nav_active($active, 'profile') ?>">
    <svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-user"/></svg>
    <span>Akun</span>
  </a>
</nav>

<div class="fab-sheet" id="fabSheet" aria-hidden="true">
  <div class="fab-sheet-inner">
    <div class="fab-sheet-handle"></div>
    <h3>Aksi Cepat</h3>
    <div class="fab-actions">
      <a href="<?= e(url('pages/products.php')) ?>" class="fab-action"><svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-package"/></svg><span>Beli Paket</span></a>
      <a href="<?= e(url('pages/my_packages.php')) ?>" class="fab-action"><svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-briefcase"/></svg><span>Paket Aktif</span></a>
      <a href="<?= e(url('pages/dashboard.php#claim')) ?>" class="fab-action"><svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-coin"/></svg><span>Klaim Profit</span></a>
      <a href="<?= e(url('pages/withdraw.php')) ?>" class="fab-action"><svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-wallet"/></svg><span>Withdraw</span></a>
      <a href="<?= e(url('pages/voucher.php')) ?>" class="fab-action"><svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-ticket"/></svg><span>Voucher</span></a>
      <a href="<?= e(url('pages/contact.php')) ?>" class="fab-action"><svg class="icon" width="22" height="22"><use href="<?= e($_iconUrl) ?>#icon-phone"/></svg><span>Kontak</span></a>
    </div>
  </div>
</div>
