<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$wallet = wallet_get((int)$user['id']);
$totalSaldo = (float)$wallet['balance'] + (float)$wallet['bonus_balance'];

$activeCat = (int)($_GET['cat'] ?? 0);

$cats = db_fetch_all("SELECT * FROM product_categories WHERE status = 'active' ORDER BY sort_order ASC, id ASC");

if ($activeCat) {
    $products = db_fetch_all("SELECT p.*, c.slug AS cat_slug, c.name AS cat_name FROM products p
        JOIN product_categories c ON c.id = p.category_id
        WHERE p.status = 'active' AND p.category_id = ? ORDER BY p.sort_order ASC, p.id ASC",
        'i', [$activeCat]);
} else {
    $products = db_fetch_all("SELECT p.*, c.slug AS cat_slug, c.name AS cat_name FROM products p
        JOIN product_categories c ON c.id = p.category_id
        WHERE p.status = 'active' ORDER BY p.sort_order ASC, p.id ASC");
}

$pageTitle = 'Produk - ' . APP_NAME;
$activePage = 'products';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <div class="card-glow card" style="margin-bottom:14px;">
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

  <div class="tabs" role="tablist">
    <a href="?cat=0" class="tab <?= $activeCat === 0 ? 'active' : '' ?>">Semua</a>
    <?php foreach ($cats as $c): ?>
      <a href="?cat=<?= (int)$c['id'] ?>" class="tab <?= $activeCat === (int)$c['id'] ? 'active' : '' ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($products)): ?>
    <div class="card text-center"><p class="text-secondary">Belum ada produk pada kategori ini.</p></div>
  <?php endif; ?>

  <?php foreach ($products as $p):
    $catSlug = $p['cat_slug'];
  ?>
  <div class="product-card cat-<?= e($catSlug) ?>" data-anim="anim-fade-up">
    <div class="product-head">
      <div class="product-icon cat-<?= e($catSlug) ?>">
        <svg class="icon" width="26" height="26"><use href="<?= e($iconUrl) ?>#icon-<?= e($catSlug) ?>"/></svg>
      </div>
      <div style="flex:1;">
        <div class="product-name"><?= e($p['name']) ?></div>
        <div class="product-cat"><?= e($p['cat_name']) ?></div>
      </div>
      <?php if ((int)$p['min_vip'] > 0): ?>
        <span class="vip-badge vip-<?= (int)$p['min_vip'] ?>" title="Min VIP <?= (int)$p['min_vip'] ?>">VIP <?= (int)$p['min_vip'] ?>+</span>
      <?php endif; ?>
    </div>
    <p class="text-secondary f-13" style="margin-bottom:8px;"><?= e($p['description']) ?></p>
    <div class="product-meta">
      <div>
        <div class="pm-label">Profit/hari</div>
        <div class="pm-value pm-cyan"><?= format_rp((float)$p['daily_profit']) ?></div>
      </div>
      <div>
        <div class="pm-label">Durasi</div>
        <div class="pm-value"><?= (int)$p['duration_days'] ?> hari</div>
      </div>
      <div>
        <div class="pm-label">ROI</div>
        <div class="pm-value pm-cyan"><?= number_format((float)$p['roi_percent'], 0, ',', '.') ?>%</div>
      </div>
    </div>
    <div class="product-price">
      <div>
        <div class="text-muted f-12">Harga</div>
        <div class="pp-amount"><?= format_rp((float)$p['price']) ?></div>
      </div>
      <button class="btn btn-primary btn-sm" data-buy="<?= (int)$p['id'] ?>" style="width:auto;min-height:42px;padding:0 18px;">
        Beli
      </button>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Popup detail produk (template) -->
<template id="purchaseModalTpl">
  <div class="popup-buy">
    <h3 class="popup-title" id="modalProductName"></h3>
    <div class="text-muted f-12 text-center mb-12" id="modalProductCat"></div>

    <div style="background:var(--bg-elev-2);border-radius:14px;padding:14px;margin-bottom:14px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span class="text-secondary">Harga</span>
        <span class="text-mono fw-700" id="modalPrice"></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span class="text-secondary">Profit/hari</span>
        <span class="text-mono fw-700 text-cyan" id="modalDaily"></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span class="text-secondary">Durasi</span>
        <span class="text-mono fw-700" id="modalDuration"></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span class="text-secondary">Total Profit</span>
        <span class="text-mono fw-700 text-cyan" id="modalTotalProfit"></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;">
        <span class="text-secondary">ROI</span>
        <span class="text-mono fw-700" id="modalRoi"></span>
      </div>
    </div>

    <div class="form-group" style="text-align:left;">
      <label class="form-label">Kode Voucher (opsional)</label>
      <div style="display:flex;gap:8px;">
        <input type="text" id="voucherInput" class="form-control" style="text-transform:uppercase;flex:1;" placeholder="Masukkan kode">
        <button type="button" class="btn btn-outline btn-sm" id="btnApplyVoucher" style="width:auto;padding:0 14px;">Pakai</button>
      </div>
      <div id="voucherStatus" class="form-hint"></div>
    </div>

    <div style="background:rgba(0,212,255,.06);border:1px solid rgba(0,212,255,.2);border-radius:12px;padding:12px;margin-bottom:14px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;" id="modalSubtotalRow">
        <span class="text-secondary">Subtotal</span>
        <span id="modalSubtotal"></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;color:var(--success);display:none;" id="modalDiscountRow">
        <span>Diskon</span>
        <span id="modalDiscount"></span>
      </div>
      <hr>
      <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;">
        <span>Total Bayar</span>
        <span class="text-mono text-cyan" id="modalTotal"></span>
      </div>
    </div>

    <div class="text-secondary f-12 text-center mb-12">Saldo Anda: <strong class="text-cyan" id="modalSaldo"><?= format_rp($totalSaldo) ?></strong></div>
  </div>
</template>

<script>
const PRODUCTS_DATA = <?= json_encode(array_map(function($p) {
    return [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'cat' => $p['cat_name'],
        'price' => (float)$p['price'],
        'daily' => (float)$p['daily_profit'],
        'duration' => (int)$p['duration_days'],
        'total_profit' => (float)$p['total_profit'],
        'roi' => (float)$p['roi_percent'],
        'min_vip' => (int)$p['min_vip'],
    ];
}, $products), JSON_UNESCAPED_UNICODE) ?>;
const SALDO = <?= json_encode($totalSaldo) ?>;
const USER_VIP = <?= (int)$user['vip_level'] ?>;

document.querySelectorAll('[data-buy]').forEach(btn => {
  btn.addEventListener('click', () => openPurchase(parseInt(btn.dataset.buy)));
});

async function openPurchase(productId) {
  const p = PRODUCTS_DATA.find(x => x.id === productId);
  if (!p) return;
  if (p.min_vip > USER_VIP) {
    NOXARA.warning('Produk ini hanya untuk VIP ' + p.min_vip + ' ke atas.', 'Upgrade VIP');
    return;
  }

  const tpl = document.getElementById('purchaseModalTpl').innerHTML;
  let voucherCode = '';
  let discount = 0;
  let final = p.price;

  function fmt(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

  function refresh() {
    document.getElementById('modalSubtotal').textContent = fmt(p.price);
    const dr = document.getElementById('modalDiscountRow');
    if (discount > 0) { dr.style.display = 'flex'; document.getElementById('modalDiscount').textContent = '-' + fmt(discount); }
    else { dr.style.display = 'none'; }
    document.getElementById('modalTotal').textContent = fmt(final);
  }

  const result = await NOXARA.popup({
    type: 'info',
    title: '',
    message: '',
    bodyHtml: tpl,
    dismissible: true,
    buttons: [
      { text: 'Batal' },
      { text: 'Konfirmasi Beli', primary: true, onClick: () => { confirmBuy(); return false; } }
    ]
  });

  setTimeout(() => {
    document.getElementById('modalProductName').textContent = p.name;
    document.getElementById('modalProductCat').textContent = p.cat;
    document.getElementById('modalPrice').textContent = fmt(p.price);
    document.getElementById('modalDaily').textContent = fmt(p.daily);
    document.getElementById('modalDuration').textContent = p.duration + ' hari';
    document.getElementById('modalTotalProfit').textContent = fmt(p.total_profit);
    document.getElementById('modalRoi').textContent = p.roi.toFixed(0) + '%';
    refresh();
  }, 50);

  document.addEventListener('click', voucherListener, { once: false });
  function voucherListener(e) {
    if (e.target.id === 'btnApplyVoucher') {
      applyVoucher();
    }
  }
  async function applyVoucher() {
    const inp = document.getElementById('voucherInput');
    const code = (inp.value || '').toUpperCase().trim();
    const status = document.getElementById('voucherStatus');
    if (!code) {
      voucherCode = ''; discount = 0; final = p.price;
      status.textContent = ''; refresh(); return;
    }
    status.textContent = 'Memvalidasi...';
    status.style.color = 'var(--text-muted)';
    try {
      const res = await NOXARA.api('/api/wallet.php?action=validate_voucher', {
        body: { code: code, product_id: p.id }
      });
      if (res.ok) {
        voucherCode = code;
        discount = res.discount;
        final = res.final;
        status.textContent = '✓ ' + res.message;
        status.style.color = 'var(--success)';
      } else {
        voucherCode = ''; discount = 0; final = p.price;
        status.textContent = '✗ ' + res.message;
        status.style.color = 'var(--danger)';
      }
      refresh();
    } catch (e) {
      status.textContent = 'Koneksi gagal';
      status.style.color = 'var(--danger)';
    }
  }

  async function confirmBuy() {
    if (final > SALDO) {
      NOXARA.error('Saldo Anda tidak cukup. Total bayar ' + fmt(final) + ', saldo ' + fmt(SALDO) + '.');
      return;
    }
    // Tutup popup detail, buka popup PIN
    document.getElementById('popupRoot').classList.remove('show');
    setTimeout(() => askPinAndBuy(p.id, voucherCode, final), 200);
  }
}

async function askPinAndBuy(productId, voucherCode, finalAmount) {
  const pinHtml = `
    <div style="margin: 8px 0 4px;font-size:13px;color:var(--text-secondary);">Total Bayar: <strong class="text-cyan text-mono">Rp ${Math.round(finalAmount).toLocaleString('id-ID')}</strong></div>
    <div class="input-pin" id="pinInputBuy">
      ${[1,2,3,4,5,6].map(()=>`<input type="password" inputmode="numeric" maxlength="1">`).join('')}
    </div>
    <div class="text-center f-12"><a href="<?= e(url('pages/security.php')) ?>">Lupa PIN?</a></div>
  `;
  await NOXARA.popup({
    type: 'info',
    title: 'Masukkan PIN',
    message: '',
    bodyHtml: pinHtml,
    dismissible: true,
    buttons: [
      { text: 'Batal' },
      { text: 'Konfirmasi', primary: true, onClick: () => { submitBuy(productId, voucherCode); return false; } }
    ]
  });
  setTimeout(() => {
    const first = document.querySelector('#pinInputBuy input');
    if (first) first.focus();
  }, 100);
}

async function submitBuy(productId, voucherCode) {
  const pin = NOXARA.getPin(document.getElementById('pinInputBuy'));
  if (pin.length !== 6) { NOXARA.error('PIN harus 6 digit'); return; }
  document.getElementById('popupRoot').classList.remove('show');
  try {
    const res = await NOXARA.api('/api/mining.php?action=purchase', {
      body: { product_id: productId, voucher_code: voucherCode, pin: pin }
    });
    if (res.ok) {
      await NOXARA.success(res.message || 'Pembelian berhasil! Profit pertama bisa diklaim besok.');
      location.href = '<?= e(url('pages/my_packages.php')) ?>';
    } else {
      NOXARA.error(res.message || 'Gagal');
    }
  } catch (e) {
    NOXARA.error('Koneksi gagal');
  }
}
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
