<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$wallet = wallet_get((int)$user['id']);
$totalSaldo = (float)$wallet['balance'] + (float)$wallet['bonus_balance'];
$cfg = qris_settings_get();

$pageTitle = 'Isi Ulang - ' . APP_NAME;
$activePage = 'topup';
$bodyClass = 'topup-page';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container aurora-bg">
  <div class="light-rays"></div>

  <div class="card glass" style="margin-bottom:14px;">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <div>
        <div class="text-muted f-12">Saldo Anda</div>
        <div class="text-mono fw-800" style="font-size:1.2rem;color:var(--accent-cyan);"><?= format_rp($totalSaldo) ?></div>
      </div>
      <span class="vip-badge vip-<?= (int)$user['vip_level'] ?>">
        <svg class="icon" width="11" height="11"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg>
        VIP <?= (int)$user['vip_level'] ?>
      </span>
    </div>
  </div>

  <h1 class="grad-text" style="font-size:1.5rem;">💎 Isi Ulang Saldo</h1>
  <p class="text-secondary f-14 mb-12">Bayar dari aplikasi e-wallet atau mobile banking apa saja yang support QRIS.</p>

  <div class="card">
    <h3 class="card-title">💳 Bayar Dari Aplikasi:</h3>
    <div class="bank-icons-row">
      <span class="bank-chip">BCA</span>
      <span class="bank-chip">BRI</span>
      <span class="bank-chip">BNI</span>
      <span class="bank-chip">Mandiri</span>
      <span class="bank-chip">CIMB</span>
      <span class="bank-chip">DANA</span>
      <span class="bank-chip">OVO</span>
      <span class="bank-chip">GoPay</span>
      <span class="bank-chip">ShopeePay</span>
      <span class="bank-chip">LinkAja</span>
    </div>
    <p class="text-muted f-12">Scan QR di langkah berikutnya menggunakan salah satu aplikasi di atas.</p>
  </div>

  <div class="card">
    <h3 class="card-title">⚡ Isi Cepat</h3>
    <div class="topup-amount-grid" id="presetGrid">
      <button type="button" data-amount="50000">50rb</button>
      <button type="button" data-amount="100000">100rb</button>
      <button type="button" data-amount="200000">200rb</button>
      <button type="button" data-amount="500000">500rb</button>
      <button type="button" data-amount="1000000">1jt</button>
      <button type="button" data-amount="2000000">2jt</button>
      <button type="button" data-amount="5000000">5jt</button>
      <button type="button" data-amount="10000000">10jt</button>
    </div>

    <div class="form-group">
      <label class="form-label">Atau Input Manual</label>
      <input type="number" id="amountInput" class="form-control text-mono" placeholder="Min Rp <?= number_format((float)$cfg['min_amount'], 0, ',', '.') ?>" min="<?= (int)$cfg['min_amount'] ?>" max="<?= (int)$cfg['max_amount'] ?>" step="1000" inputmode="numeric">
    </div>

    <div class="form-group">
      <label class="form-label">🎟️ Kode Voucher Topup (opsional)</label>
      <div style="display:flex;gap:8px;">
        <input type="text" id="voucherInput" class="form-control" placeholder="Masukkan kode" style="text-transform:uppercase;flex:1;">
        <button type="button" id="btnApplyVoucher" class="btn btn-outline btn-sm" style="width:auto;padding:0 18px;">Pakai</button>
      </div>
      <div class="form-hint" id="voucherStatus"></div>
    </div>

    <div class="card-glow card" style="margin-bottom:14px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span class="text-secondary">Nominal Topup</span>
        <span class="text-mono" id="rowAmount">Rp 0</span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;color:var(--success);display:none;" id="rowBonus">
        <span>Bonus Voucher</span>
        <span class="text-mono" id="rowBonusAmt">+Rp 0</span>
      </div>
      <hr>
      <div style="display:flex;justify-content:space-between;font-weight:800;font-size:15px;">
        <span>Saldo Diterima</span>
        <span class="text-cyan text-mono" id="rowReceive">Rp 0</span>
      </div>
    </div>

    <button type="button" class="btn btn-neon btn-block" id="btnContinue" data-burst data-sound="click">
      <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-bolt"/></svg>
      Lanjut Bayar
    </button>
  </div>
</div>

<script>
const MIN_AMT = <?= (int)$cfg['min_amount'] ?>;
const MAX_AMT = <?= (int)$cfg['max_amount'] ?>;
let amount = 0;
let voucherCode = '';
let bonus = 0;

function fmt(n){ return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
function refresh(){
  document.getElementById('rowAmount').textContent = fmt(amount);
  document.getElementById('rowBonus').style.display = bonus > 0 ? 'flex' : 'none';
  document.getElementById('rowBonusAmt').textContent = '+' + fmt(bonus);
  document.getElementById('rowReceive').textContent = fmt(amount + bonus);
}
document.getElementById('amountInput').addEventListener('input', function(){
  amount = parseFloat(this.value) || 0;
  document.querySelectorAll('#presetGrid button').forEach(b => b.classList.remove('active'));
  refresh();
});
document.querySelectorAll('#presetGrid button').forEach(btn => {
  btn.addEventListener('click', function(){
    document.querySelectorAll('#presetGrid button').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    amount = parseInt(this.dataset.amount);
    document.getElementById('amountInput').value = amount;
    refresh();
  });
});

document.getElementById('btnApplyVoucher').addEventListener('click', async function(){
  const code = document.getElementById('voucherInput').value.toUpperCase().trim();
  const status = document.getElementById('voucherStatus');
  if (!code) { voucherCode=''; bonus=0; status.textContent=''; refresh(); return; }
  if (!amount || amount < MIN_AMT) { status.textContent='Isi nominal dulu (min '+fmt(MIN_AMT)+')'; status.style.color='var(--warning)'; return; }
  status.textContent = 'Memvalidasi...';
  status.style.color = 'var(--text-muted)';
  try {
    const res = await NOXARA.api('/api/topup.php?action=validate_voucher', { body: { code, amount } });
    if (res.ok) {
      voucherCode = code; bonus = res.bonus || 0;
      status.textContent = '✓ ' + res.message; status.style.color = 'var(--success)';
    } else {
      voucherCode=''; bonus=0;
      status.textContent = '✗ ' + res.message; status.style.color = 'var(--danger)';
    }
    refresh();
  } catch(e) {
    status.textContent = 'Koneksi gagal'; status.style.color='var(--danger)';
  }
});

document.getElementById('btnContinue').addEventListener('click', async function(){
  if (!amount || amount < MIN_AMT) { NOXARA.error('Min top up '+fmt(MIN_AMT)); return; }
  if (amount > MAX_AMT) { NOXARA.error('Max top up '+fmt(MAX_AMT)); return; }
  this.disabled = true;
  this.innerHTML = '<span class="anim-spin" style="width:16px;height:16px;border-radius:50%;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;display:inline-block;"></span> Membuat QR...';
  try {
    const res = await NOXARA.api('/api/topup.php?action=create', { body: { amount, voucher_code: voucherCode } });
    if (res.ok) {
      window.location.href = '<?= e(url('pages/topup_pay.php')) ?>?id=' + res.topup_id;
    } else {
      NOXARA.error(res.message || 'Gagal');
      this.disabled = false;
      this.innerHTML = '<svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-bolt"/></svg> Lanjut Bayar';
    }
  } catch(e) {
    NOXARA.error('Koneksi gagal');
    this.disabled = false;
  }
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
