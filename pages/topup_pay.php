<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$id = (int)($_GET['id'] ?? 0);
$t = db_fetch("SELECT * FROM topups WHERE id = ? AND user_id = ?", 'ii', [$id, (int)$user['id']]);
if (!$t) {
    flash_set('error', 'Topup tidak ditemukan', 'Gagal');
    redirect('/pages/topup.php');
}

$cfg = qris_settings_get();
$pollInterval = max(3, (int)$cfg['polling_interval_seconds']);

$pageTitle = 'Pembayaran QRIS - ' . APP_NAME;
$activePage = 'topup';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 class="grad-text" style="font-size:1.4rem;">📱 Scan QR Pembayaran</h1>
  <p class="text-secondary f-13 mb-12">Buka aplikasi e-wallet/m-banking → scan QR di bawah → bayar sesuai nominal.</p>

  <div class="qr-card" data-anim="anim-pop">
    <div class="qr-img" id="qrImage">
      <div style="width:100%;height:100%;display:grid;place-items:center;color:#666;">Loading QR...</div>
    </div>

    <div style="margin-top:14px;">
      <div class="text-muted f-12">Total Bayar</div>
      <div class="text-mono fw-800 grad-text" style="font-size:2rem;"><?= format_rp((float)$t['total_amount']) ?></div>
      <div class="f-12 text-muted">Ref: <?= e($t['ref_code']) ?></div>
    </div>

    <div style="margin-top:14px;">
      <div class="text-muted f-12">Berakhir dalam</div>
      <div class="text-mono fw-800" style="font-size:1.4rem;color:var(--warning);" data-countdown="<?= e($t['expires_at']) ?>" data-finished-text="Expired" data-on-done="reload">--:--:--</div>
    </div>

    <div style="margin-top:14px;padding:10px;background:rgba(0,212,255,.06);border-radius:10px;border:1px solid rgba(0,212,255,.2);">
      <div id="topupStatus" class="text-cyan fw-700">⏳ Menunggu pembayaran...</div>
      <div class="f-12 text-muted mt-4">Auto-refresh setiap <?= $pollInterval ?> detik</div>
    </div>

    <div style="display:flex;gap:8px;margin-top:14px;">
      <button class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText('<?= e($t['qr_string']) ?>');NOXARA.toast({type:'success',message:'QR string disalin'});" style="flex:1;">
        <svg class="icon" width="16" height="16"><use href="<?= e($iconUrl) ?>#icon-card"/></svg> Salin
      </button>
      <button class="btn btn-danger btn-sm" id="btnCancel" style="flex:1;" data-confirm="Yakin batalkan topup ini?">Batal</button>
    </div>
  </div>

  <div class="card mt-16">
    <h3 class="card-title">📋 Cara Bayar</h3>
    <ol style="padding-left:20px;color:var(--text-secondary);font-size:13px;line-height:1.8;">
      <li>Buka aplikasi e-wallet atau mobile banking Anda</li>
      <li>Pilih menu <strong>Scan QRIS</strong></li>
      <li>Scan QR di atas</li>
      <li>Pastikan nominal yang muncul = <strong class="text-cyan"><?= format_rp((float)$t['total_amount']) ?></strong></li>
      <li>Konfirmasi pembayaran</li>
      <li>Saldo otomatis masuk dalam beberapa detik</li>
    </ol>
  </div>
</div>

<script src="<?= e(asset_url('assets/js/qrcode-pure.js')) ?>"></script>
<script>
const TOPUP_ID = <?= (int)$t['id'] ?>;
const QR_STRING = <?= json_encode($t['qr_string']) ?>;
const QR_IMAGE_URL = <?= json_encode($t['qr_image_url']) ?>;
const POLL_INTERVAL = <?= $pollInterval * 1000 ?>;
const REDIRECT_URL = '<?= e(url('pages/dashboard.php')) ?>';

document.addEventListener('DOMContentLoaded', function() {
  // Render branded QR
  const qrContainer = document.getElementById('qrImage');
  if (window.NOXARA && NOXARA.qr) {
    NOXARA.qr.render({
      container: qrContainer,
      qrString: QR_STRING,
      size: '500x500',
      style: 2,
      color: '00D4FF',
      brandText: 'Total: <?= format_rp((float)$t['total_amount']) ?>'
    });
  } else {
    qrContainer.innerHTML = '<img src="' + QR_IMAGE_URL + '" style="width:100%;">';
  }

  // Polling
  let polling = true;
  async function pollStatus() {
    if (!polling) return;
    try {
      const res = await fetch('<?= e(url('api/topup.php')) ?>?action=status&id=' + TOPUP_ID, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      const data = await res.json();
      if (data.ok) {
        if (data.status === 'paid') {
          polling = false;
          document.getElementById('topupStatus').innerHTML = '✅ <strong style="color:var(--success);">Pembayaran Berhasil!</strong>';
          NOXARA.confetti({ count: 100 });
          if (NOXARA.soundSuccess) NOXARA.soundSuccess();
          NOXARA.success('Top up berhasil! Saldo telah masuk.', 'Berhasil').then(() => {
            window.location.href = REDIRECT_URL;
          });
          return;
        }
        if (data.status === 'expired') {
          polling = false;
          document.getElementById('topupStatus').innerHTML = '⌛ <strong style="color:var(--warning);">QR Expired</strong>';
          return;
        }
        if (data.status === 'cancelled') {
          polling = false;
          window.location.href = '<?= e(url('pages/topup.php')) ?>';
          return;
        }
      }
    } catch (e) {}
    setTimeout(pollStatus, POLL_INTERVAL);
  }
  setTimeout(pollStatus, POLL_INTERVAL);

  document.getElementById('btnCancel').addEventListener('click', async function(e) {
    if (!confirm('Batalkan topup?')) return;
    const res = await NOXARA.api('/api/topup.php?action=cancel', { body: { id: TOPUP_ID } });
    if (res.ok) {
      polling = false;
      window.location.href = '<?= e(url('pages/topup.php')) ?>';
    } else {
      NOXARA.error(res.message || 'Gagal');
    }
  });
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
