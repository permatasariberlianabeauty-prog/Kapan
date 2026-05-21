<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/pages/withdraw.php');
csrf_require();

$bankAccountId = (int)($_POST['bank_account_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 0);
$pin = clean_input($_POST['pin'] ?? '');
$confirm = (string)($_POST['confirm'] ?? '');

$bank = db_fetch("SELECT * FROM bank_accounts WHERE id = ? AND user_id = ?", 'ii', [$bankAccountId, (int)$user['id']]);
if (!$bank) {
    flash_set('error', 'Rekening bank tidak ditemukan', 'Gagal');
    redirect('/pages/withdraw.php');
}

$wallet = wallet_get((int)$user['id']);
$balance = (float)$wallet['balance'];
$vip = vip_get((int)$user['vip_level']) ?? vip_get(0);
$fee = round($amount * ((float)$vip['withdraw_fee_percent'] / 100));
$net = $amount - $fee;

// PROCESS confirm submit
if ($confirm === 'yes') {
    csrf_require();
    if ($amount < (float)$vip['min_withdraw']) {
        flash_set('error', 'Nominal di bawah minimum VIP', 'Gagal');
        redirect('/pages/withdraw.php');
    }
    if ($amount > $balance) {
        flash_set('error', 'Saldo tidak mencukupi', 'Gagal');
        redirect('/pages/withdraw.php');
    }
    if ($block = withdraw_blocked_reason((int)$user['id'])) {
        flash_set('error', $block, 'Gagal');
        redirect('/pages/withdraw.php');
    }
    // Cek pin
    if (empty($user['pin'])) {
        flash_set('error', 'Buat PIN transaksi terlebih dahulu', 'Gagal');
        redirect('/pages/security.php');
    }
    if (!password_verify_safe($pin, $user['pin'])) {
        flash_set('error', 'PIN salah', 'Gagal');
        redirect('/pages/withdraw.php');
    }
    // Cek pending count
    $maxPending = (int)setting('withdraw_max_pending_per_user', 1);
    $pendingCount = (int)(db_fetch("SELECT COUNT(*) AS c FROM withdrawals WHERE user_id = ? AND status = 'pending'", 'i', [(int)$user['id']])['c'] ?? 0);
    if ($pendingCount >= $maxPending) {
        flash_set('error', 'Anda masih punya penarikan tertunda', 'Gagal');
        redirect('/pages/withdraw.php');
    }

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        // Insert withdrawal
        $r = db_execute(
            "INSERT INTO withdrawals
             (user_id, amount, fee, fee_percent, net_amount, vip_level, bank_code, bank_name, account_number, account_name, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
            'iddddissss',
            [
                (int)$user['id'], $amount, $fee, (float)$vip['withdraw_fee_percent'], $net,
                (int)$user['vip_level'], $bank['bank_code'], $bank['bank_name'],
                $bank['account_number'], $bank['account_name'],
            ]
        );
        $wdId = (int)$r['insert_id'];

        // Hold balance (deduct dari balance)
        wallet_debit((int)$user['id'], 'balance', $amount, TX_WITHDRAW, [
            'reference_type' => 'withdrawal',
            'reference_id'   => $wdId,
            'description'    => 'Pengajuan penarikan #' . $wdId,
        ]);
        tx_record((int)$user['id'], TX_WITHDRAW, $amount, 'withdrawal', $wdId, 'Pengajuan penarikan');

        $db->commit();

        notif_push((int)$user['id'], 'Penarikan Diajukan', 'Penarikan ' . format_rp($amount) . ' sedang menunggu persetujuan admin.', 'info', '/pages/history.php?type=withdraw');

        flash_set('success', 'Penarikan berhasil diajukan. Menunggu persetujuan admin.', 'Berhasil');
        redirect('/pages/history.php?type=withdraw');
    } catch (Throwable $e) {
        $db->rollback();
        flash_set('error', 'Gagal: ' . $e->getMessage(), 'Error');
        redirect('/pages/withdraw.php');
    }
}

$pageTitle = 'Konfirmasi Penarikan - ' . APP_NAME;
$activePage = 'withdraw';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Konfirmasi Penarikan</h1>

  <div class="card" data-anim="anim-pop">
    <h3 class="card-title">Detail Penarikan</h3>
    <table style="width:100%;font-size:14px;">
      <tr><td class="text-secondary" style="padding:6px 0;">Username</td><td style="text-align:right;font-weight:700;"><?= e($user['username']) ?></td></tr>
      <tr><td class="text-secondary" style="padding:6px 0;">VIP</td><td style="text-align:right;"><span class="vip-badge vip-<?= (int)$vip['level'] ?>"><?= e($vip['name']) ?></span></td></tr>
      <tr><td class="text-secondary" style="padding:6px 0;">Bank</td><td style="text-align:right;font-weight:700;"><?= e($bank['bank_name']) ?></td></tr>
      <tr><td class="text-secondary" style="padding:6px 0;">No. Rekening</td><td style="text-align:right;font-weight:700;font-family:var(--font-mono);"><?= e($bank['account_number']) ?></td></tr>
      <tr><td class="text-secondary" style="padding:6px 0;">Atas Nama</td><td style="text-align:right;font-weight:700;"><?= e($bank['account_name']) ?></td></tr>
    </table>
  </div>

  <div class="card-glow card">
    <table style="width:100%;font-size:14px;">
      <tr><td class="text-secondary" style="padding:6px 0;">Nominal</td><td style="text-align:right;font-family:var(--font-mono);font-weight:700;"><?= format_rp($amount) ?></td></tr>
      <tr><td class="text-secondary" style="padding:6px 0;">Biaya Admin (<?= number_format((float)$vip['withdraw_fee_percent'], 2) ?>%)</td><td style="text-align:right;font-family:var(--font-mono);color:var(--danger);">- <?= format_rp($fee) ?></td></tr>
      <tr><td colspan="2"><hr></td></tr>
      <tr style="font-weight:800;font-size:16px;"><td>Total Diterima</td><td style="text-align:right;color:var(--accent-cyan);font-family:var(--font-mono);"><?= format_rp($net) ?></td></tr>
    </table>
  </div>

  <form method="post" action="<?= e(url('pages/withdraw_confirm.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="bank_account_id" value="<?= (int)$bank['id'] ?>">
    <input type="hidden" name="amount" value="<?= (float)$amount ?>">
    <input type="hidden" name="confirm" value="yes">
    <div class="card">
      <h3 class="card-title">Masukkan PIN</h3>
      <div class="input-pin" id="pinInputWd">
        <?php for ($i = 0; $i < 6; $i++): ?>
          <input type="password" inputmode="numeric" maxlength="1" required>
        <?php endfor; ?>
      </div>
      <input type="hidden" name="pin" id="pinHidden">
    </div>

    <div class="btn-row">
      <a href="<?= e(url('pages/withdraw.php')) ?>" class="btn btn-outline">Batal</a>
      <button type="submit" class="btn btn-primary" id="btnConfirmWd">Konfirmasi Tarik</button>
    </div>
  </form>
</div>

<script>
document.querySelector('form').addEventListener('submit', function (e) {
  const pin = NOXARA.getPin(document.getElementById('pinInputWd'));
  if (pin.length !== 6) { e.preventDefault(); NOXARA.error('PIN harus 6 digit'); return; }
  document.getElementById('pinHidden').value = pin;
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
