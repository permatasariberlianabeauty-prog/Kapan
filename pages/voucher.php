<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $code = clean_input($_POST['code'] ?? '');
    $r = voucher_redeem_cash((int)$user['id'], $code);
    if ($r['ok']) flash_set('success', $r['message'], 'Berhasil');
    else flash_set('error', $r['message'], 'Gagal');
    redirect('/pages/voucher.php');
}

$used = db_fetch_all("SELECT * FROM user_vouchers WHERE user_id = ? ORDER BY id DESC LIMIT 50", 'i', [(int)$user['id']]);
$activeVouchers = db_fetch_all(
    "SELECT * FROM vouchers WHERE status = 'active' AND (expires_at IS NULL OR expires_at > NOW())
     AND (max_uses = 0 OR used_count < max_uses)
     AND min_vip <= ? ORDER BY type, expires_at ASC LIMIT 30",
    'i', [(int)$user['vip_level']]
);

$pageTitle = 'Voucher - ' . APP_NAME;
$activePage = 'voucher';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Voucher Saya</h1>

  <div class="card">
    <h3 class="card-title">Tukar Voucher Redeem</h3>
    <p class="text-secondary f-13 mb-12">Punya kode voucher saldo gratis? Tukar di sini.</p>
    <form method="post" action="">
      <?= csrf_field() ?>
      <div style="display:flex;gap:8px;">
        <input type="text" name="code" class="form-control" required maxlength="50" placeholder="Masukkan kode" style="text-transform:uppercase;flex:1;">
        <button type="submit" class="btn btn-primary btn-sm" style="width:auto;padding:0 18px;">Tukar</button>
      </div>
    </form>
  </div>

  <h3 class="mt-16">Voucher Tersedia</h3>
  <p class="text-secondary f-13 mb-12">Catatan: Voucher Produk dipakai di halaman beli produk. Voucher Isi Ulang dipakai saat top up.</p>

  <?php if (empty($activeVouchers)): ?>
    <div class="card text-center text-secondary">Belum ada voucher aktif</div>
  <?php endif; ?>

  <?php foreach ($activeVouchers as $v):
    $typeLabel = ['product_discount' => 'Beli Produk', 'topup_bonus' => 'Isi Ulang', 'cash_redeem' => 'Saldo Gratis'][$v['type']] ?? $v['type'];
    $vipBadge = $v['min_vip'] > 0 ? "VIP " . (int)$v['min_vip'] . "+" : 'Semua VIP';
  ?>
  <div class="card" style="border-left:4px solid var(--accent-cyan);">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:6px;">
      <div>
        <div style="font-family:var(--font-mono);font-weight:800;color:var(--accent-cyan);font-size:1.05rem;letter-spacing:.06em;"><?= e($v['code']) ?></div>
        <div class="text-secondary f-13"><?= e($v['name'] ?? '') ?></div>
      </div>
      <span class="pill pill-info"><?= e($typeLabel) ?></span>
    </div>
    <div class="text-muted f-12">
      Nilai: <strong class="text-cyan"><?= $v['value_type'] === 'percent' ? number_format((float)$v['value'], 0) . '%' : 'Rp ' . number_format((float)$v['value'], 0, ',', '.') ?></strong>
      &middot; <?= e($vipBadge) ?>
      <?php if ($v['expires_at']): ?> &middot; Expired <?= e(date_id($v['expires_at'])) ?><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>

  <h3 class="mt-16">Riwayat Pemakaian</h3>
  <?php if (empty($used)): ?>
    <div class="card text-center text-secondary">Belum ada riwayat</div>
  <?php endif; ?>
  <?php foreach ($used as $u): ?>
  <div class="card" style="opacity:.8;">
    <div style="display:flex;justify-content:space-between;">
      <div>
        <div class="text-mono fw-700"><?= e($u['voucher_code']) ?></div>
        <div class="text-muted f-12"><?= e(date_id($u['used_at'], true)) ?></div>
      </div>
      <div class="text-success text-mono fw-700">+ <?= format_rp((float)$u['discount_amount']) ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
