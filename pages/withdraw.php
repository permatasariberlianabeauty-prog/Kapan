<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$wallet = wallet_get((int)$user['id']);
$balance = (float)$wallet['balance'];
$bonus = (float)$wallet['bonus_balance'];

$vip = vip_get((int)$user['vip_level']) ?? vip_get(0);
$banks = db_fetch_all("SELECT * FROM bank_accounts WHERE user_id = ? ORDER BY is_default DESC, id DESC", 'i', [(int)$user['id']]);

// Cek pending withdraw
$maxPending = (int)setting('withdraw_max_pending_per_user', 1);
$pendingCount = (int)(db_fetch("SELECT COUNT(*) AS c FROM withdrawals WHERE user_id = ? AND status = 'pending'", 'i', [(int)$user['id']])['c'] ?? 0);

// Cek jam operasional
$openH = (int)setting('withdraw_open_hour', 8);
$closeH = (int)setting('withdraw_close_hour', 22);
$nowH = (int)date('H');
$inHours = ($nowH >= $openH && $nowH < $closeH);
$wdGlobalEnabled = (string)setting('withdraw_enabled', '1') === '1';

// Cek pin change lock
$pinChangeLockHours = (int)setting('withdraw_pin_change_lock_hours', 24);
$wdLocked = !empty($user['withdraw_locked_until']) && strtotime($user['withdraw_locked_until']) > time();
$wdLockedUntil = $wdLocked ? $user['withdraw_locked_until'] : null;

$blockedReason = withdraw_blocked_reason((int)$user['id']);

$pageTitle = 'Penarikan - ' . APP_NAME;
$activePage = 'withdraw';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Penarikan</h1>

  <?php if (!$wdGlobalEnabled): ?>
    <div class="card" style="background:rgba(255,77,109,.08);border-color:rgba(255,77,109,.3);">
      <h3 class="text-danger">Penarikan Sedang Ditutup</h3>
      <p class="text-secondary f-13 mb-0">Mohon menunggu sampai admin membuka kembali fitur penarikan.</p>
    </div>
  <?php elseif ($blockedReason): ?>
    <div class="card" style="background:rgba(255,183,43,.08);border-color:rgba(255,183,43,.3);">
      <h3 class="text-warning">Penarikan Belum Bisa</h3>
      <p class="text-secondary f-13"><?= e($blockedReason) ?></p>
      <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-primary btn-block">Lihat Produk</a>
    </div>
  <?php elseif (!$inHours): ?>
    <div class="card" style="background:rgba(255,183,43,.08);border-color:rgba(255,183,43,.3);">
      <h3 class="text-warning">Di Luar Jam Operasional</h3>
      <p class="text-secondary f-13">Penarikan hanya bisa dilakukan pukul <strong><?= sprintf('%02d:00', $openH) ?> - <?= sprintf('%02d:00', $closeH) ?></strong> WIB.</p>
    </div>
  <?php elseif ($wdLocked): ?>
    <div class="card" style="background:rgba(255,183,43,.08);border-color:rgba(255,183,43,.3);">
      <h3 class="text-warning">Penarikan Terkunci</h3>
      <p class="text-secondary f-13">Anda baru mengubah PIN. Penarikan akan terbuka kembali pada <strong><?= e(date_id($wdLockedUntil, true)) ?></strong> WIB.</p>
    </div>
  <?php elseif ($pendingCount >= $maxPending): ?>
    <div class="card" style="background:rgba(0,212,255,.08);border-color:rgba(0,212,255,.3);">
      <h3>Ada Penarikan Tertunda</h3>
      <p class="text-secondary f-13">Anda masih punya <?= $pendingCount ?> penarikan menunggu persetujuan admin. Tunggu sampai diproses untuk membuat penarikan baru.</p>
      <a href="<?= e(url('pages/history.php?type=withdraw')) ?>" class="btn btn-outline btn-block">Lihat Riwayat</a>
    </div>
  <?php elseif (empty($user['pin'])): ?>
    <div class="card" style="background:rgba(123,47,255,.08);border-color:rgba(123,47,255,.3);">
      <h3 class="text-purple">Buat PIN Transaksi Dulu</h3>
      <p class="text-secondary f-13">PIN diperlukan untuk penarikan. Buat PIN 6 digit di halaman Keamanan.</p>
      <a href="<?= e(url('pages/security.php')) ?>" class="btn btn-primary btn-block">Buat PIN</a>
    </div>
  <?php elseif (empty($banks)): ?>
    <div class="card" style="background:rgba(123,47,255,.08);border-color:rgba(123,47,255,.3);">
      <h3 class="text-purple">Tautkan Rekening Bank Dulu</h3>
      <p class="text-secondary f-13">Tambahkan rekening bank tujuan untuk penarikan.</p>
      <a href="<?= e(url('pages/bank_account.php')) ?>" class="btn btn-primary btn-block">Tambah Bank</a>
    </div>
  <?php else: ?>

  <form id="wdForm" method="post" action="<?= e(url('pages/withdraw_confirm.php')) ?>">
    <?= csrf_field() ?>

    <div class="card">
      <h3 class="card-title">Pilih Bank Tujuan</h3>
      <div class="form-group">
        <select name="bank_account_id" id="bankSelect" class="form-control" required>
          <?php foreach ($banks as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= $b['is_default'] ? 'selected' : '' ?>>
              <?= e($b['bank_name']) ?> - <?= e(masked_account($b['account_number'])) ?> (<?= e($b['account_name']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <a href="<?= e(url('pages/bank_account.php')) ?>" class="text-cyan f-13" style="font-weight:700;">+ Tambah Bank Lain</a>
    </div>

    <div class="card">
      <h3 class="card-title">Status VIP Anda</h3>
      <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
        <span class="text-secondary">Level</span>
        <span class="vip-badge vip-<?= (int)$vip['level'] ?>">
          <svg class="icon" width="11" height="11"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg>
          <?= e($vip['name']) ?>
        </span>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:13px;">
        <span class="text-secondary">Min. Penarikan</span>
        <span class="text-mono fw-700"><?= format_rp((float)$vip['min_withdraw']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;">
        <span class="text-secondary">Biaya Admin</span>
        <span class="text-mono fw-700"><?= number_format((float)$vip['withdraw_fee_percent'], 2) ?>%</span>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title">Nominal Penarikan</h3>
      <div class="text-secondary f-13 mb-8">Saldo tersedia: <strong class="text-cyan text-mono"><?= format_rp($balance) ?></strong></div>
      <div class="form-group">
        <input type="number" name="amount" id="amountInput" class="form-control text-mono" min="<?= (int)$vip['min_withdraw'] ?>" max="<?= (int)$balance ?>" step="1000" required placeholder="Masukkan nominal" inputmode="numeric">
      </div>
      <button type="button" id="btnMax" class="btn btn-outline btn-sm" style="margin-bottom:10px;">Tarik Semua (<?= format_rp($balance) ?>)</button>
      <div style="background:var(--bg-elev-2);border-radius:12px;padding:12px;font-size:13px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
          <span class="text-secondary">Biaya Admin (<?= number_format((float)$vip['withdraw_fee_percent'], 2) ?>%)</span>
          <span class="text-mono" id="feeDisplay">Rp 0</span>
        </div>
        <hr>
        <div style="display:flex;justify-content:space-between;font-weight:800;">
          <span>Total Diterima</span>
          <span class="text-cyan text-mono" id="netDisplay">Rp 0</span>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Lanjutkan</button>
  </form>

  <script>
    const VIP_FEE = <?= (float)$vip['withdraw_fee_percent'] ?>;
    const VIP_MIN = <?= (float)$vip['min_withdraw'] ?>;
    const BALANCE = <?= (float)$balance ?>;
    const VIP_MAX_PER_DAY = <?= (float)$vip['max_withdraw_per_day'] ?>;
    function fmt(n){ return 'Rp ' + Math.round(Math.max(0,n)).toLocaleString('id-ID'); }
    function recalc() {
      const v = parseFloat(document.getElementById('amountInput').value || 0);
      const fee = Math.round(v * (VIP_FEE / 100));
      const net = v - fee;
      document.getElementById('feeDisplay').textContent = fmt(fee);
      document.getElementById('netDisplay').textContent = fmt(net);
    }
    document.getElementById('amountInput').addEventListener('input', recalc);
    document.getElementById('btnMax').addEventListener('click', function () {
      document.getElementById('amountInput').value = Math.floor(BALANCE);
      recalc();
    });
    document.getElementById('wdForm').addEventListener('submit', function (e) {
      const v = parseFloat(document.getElementById('amountInput').value || 0);
      if (v < VIP_MIN) { e.preventDefault(); NOXARA.error('Minimal penarikan ' + fmt(VIP_MIN)); return; }
      if (v > BALANCE) { e.preventDefault(); NOXARA.error('Saldo tidak cukup'); return; }
      if (VIP_MAX_PER_DAY > 0 && v > VIP_MAX_PER_DAY) { e.preventDefault(); NOXARA.error('Maks. penarikan VIP Anda ' + fmt(VIP_MAX_PER_DAY) + '/hari'); return; }
    });
  </script>
  <?php endif; ?>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
