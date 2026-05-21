<?php
if (!defined('NOXARA')) { exit('No direct access'); }

$_pageTitle    = $pageTitle    ?? APP_NAME . ' - ' . APP_TAGLINE;
$_activePage   = $activePage   ?? '';
$_bodyClass    = $bodyClass    ?? '';
$_hideMobileNav = $hideMobileNav ?? false;
$_isAdmin      = $isAdminLayout ?? false;

$_user = current_user();
$_unread = $_user ? notif_unread_count((int)$_user['id']) : 0;
$_marquee = marquee_get();
$_contact = contact_get();
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<meta name="theme-color" content="#0A0E1A">
<meta name="description" content="<?= e(APP_NAME) ?> - <?= e(APP_TAGLINE) ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="mobile-web-app-capable" content="yes">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(BASE_URL) ?>">
<title><?= e($_pageTitle) ?></title>
<link rel="manifest" href="<?= e(url('manifest.json')) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(asset_url('assets/img/pwa/icon-192.svg')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset_url('assets/img/pwa/icon-192.svg')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&family=Orbitron:wght@600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset_url('assets/css/animations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('assets/css/mobile.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('assets/css/premium.css')) ?>">
</head>
<body class="<?= e($_bodyClass) ?> <?= $_isAdmin ? 'admin-layout' : 'member-layout' ?>" data-page="<?= e($_activePage) ?>">

<?php if (!$_isAdmin && $_marquee): ?>
<div class="marquee-bar" aria-label="Pengumuman">
  <div class="marquee-track" style="animation-duration: <?= max(20, 80 - (int)$_marquee['speed']) ?>s;">
    <span><?= e($_marquee['text']) ?></span>
    <span aria-hidden="true"><?= e($_marquee['text']) ?></span>
  </div>
</div>
<?php endif; ?>

<?php if (!$_isAdmin): ?>
<header class="app-header">
  <button class="icon-btn" id="btnDrawer" aria-label="Menu">
    <svg class="icon" width="22" height="22"><use href="<?= e(asset_url('assets/img/icons/icons.svg')) ?>#icon-menu"/></svg>
  </button>
  <a href="<?= e(url('/')) ?>" class="brand">
    <span class="brand-logo">N<span class="brand-dot"></span></span>
    <span class="brand-text">NOXARA</span>
  </a>
  <a href="<?= e(url('pages/notifications.php')) ?>" class="icon-btn notif-btn" aria-label="Notifikasi">
    <svg class="icon" width="22" height="22"><use href="<?= e(asset_url('assets/img/icons/icons.svg')) ?>#icon-bell"/></svg>
    <?php if ($_unread > 0): ?>
      <span class="badge-dot"><?= $_unread > 99 ? '99+' : (int)$_unread ?></span>
    <?php endif; ?>
  </a>
</header>
<?php endif; ?>

<main class="app-main <?= $_isAdmin ? 'admin-main' : '' ?>">
