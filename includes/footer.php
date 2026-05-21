<?php
if (!defined('NOXARA')) { exit('No direct access'); }
$_isAdmin = $isAdminLayout ?? false;
$_hideMobileNav = $hideMobileNav ?? false;
?>
</main>

<?php if (!$_isAdmin && current_user() && !$_hideMobileNav): ?>
  <?php include INCLUDES_PATH . '/sidebar.php'; ?>
  <?php include INCLUDES_PATH . '/mobile_nav.php'; ?>
<?php endif; ?>

<!-- Popup root -->
<div id="popupRoot" class="popup-root" aria-live="polite"></div>
<div id="toastRoot" class="toast-root" aria-live="polite"></div>

<?= flash_render() ?>
<script>
window.NOXARA = window.NOXARA || {};
window.NOXARA.baseUrl = <?= json_encode(BASE_URL) ?>;
window.NOXARA.csrfToken = <?= json_encode(csrf_token()) ?>;
window.NOXARA.user = <?= current_user() ? json_encode([
  'id' => (int)current_user()['id'],
  'username' => current_user()['username'],
  'vip_level' => (int)current_user()['vip_level'],
]) : 'null' ?>;
</script>
<script src="<?= e(asset_url('assets/js/popup.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/mobile.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/countdown.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/animations.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/animations-pro.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/slider-captcha.js')) ?>"></script>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function() {
    navigator.serviceWorker.register(<?= json_encode(url('service-worker.js')) ?>).catch(function(){});
  });
}
</script>
</body>
</html>
