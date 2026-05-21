<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$pageTitle = 'Cara Kerja - ' . APP_NAME;
$activePage = 'cara_kerja';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container aurora-bg">
  <div class="light-rays"></div>

  <h1 class="grad-text" style="font-size:1.6rem;">📖 Cara Kerja NOXARA</h1>
  <p class="text-secondary f-14 mb-12">Panduan lengkap cara kerja platform NOXARA dari awal sampai cair.</p>

  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;gap:12px;align-items:start;">
      <div style="width:48px;height:48px;border-radius:14px;background:var(--gradient-primary);display:grid;place-items:center;color:#fff;flex-shrink:0;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-user"/></svg>
      </div>
      <div>
        <h3 style="margin:0;">1. Daftar Akun Gratis</h3>
        <p class="text-secondary f-13 mt-4 mb-0">Buat akun dengan username, email, dan no HP. Dapatkan bonus saldo Rp 10.000 untuk member baru.</p>
      </div>
    </div>
  </div>

  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;gap:12px;align-items:start;">
      <div style="width:48px;height:48px;border-radius:14px;background:var(--gradient-gold);display:grid;place-items:center;color:#2A1F00;flex-shrink:0;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-arrow-down"/></svg>
      </div>
      <div>
        <h3 style="margin:0;">2. Isi Ulang Saldo via QRIS</h3>
        <p class="text-secondary f-13 mt-4 mb-0">Top up minimal Rp 10.000 menggunakan QRIS dari aplikasi e-wallet (DANA/OVO/GoPay/ShopeePay) atau mobile banking. Saldo masuk otomatis dalam beberapa detik.</p>
      </div>
    </div>
  </div>

  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;gap:12px;align-items:start;">
      <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#7B2FFF,#FF3BAA);display:grid;place-items:center;color:#fff;flex-shrink:0;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-package"/></svg>
      </div>
      <div>
        <h3 style="margin:0;">3. Pilih Paket Investasi</h3>
        <p class="text-secondary f-13 mt-4 mb-0">Pilih dari 15 paket di 3 kategori: Stone (modal kecil), Iron (menengah), Gold (premium). Mulai dari Rp 50rb sampai Rp 1 milyar dengan durasi semua 30 hari.</p>
      </div>
    </div>
  </div>

  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;gap:12px;align-items:start;">
      <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#00D4FF,#0EA5E9);display:grid;place-items:center;color:#fff;flex-shrink:0;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-mining"/></svg>
      </div>
      <div>
        <h3 style="margin:0;">4. Mining Setiap Hari (2 Jam)</h3>
        <p class="text-secondary f-13 mt-4 mb-0">Klik tombol <strong>"Start Mining"</strong> di Mining Center. Tunggu 2 jam, profit otomatis masuk saldo. Lakukan setiap hari sebelum jam 00:01 reset.</p>
        <p class="text-warning f-12 mt-4 mb-0">⚠️ Jika tidak mining hari itu, hari tetap terhitung tapi profit hari itu hilang.</p>
      </div>
    </div>
  </div>

  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;gap:12px;align-items:start;">
      <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#2DD881,#10B981);display:grid;place-items:center;color:#fff;flex-shrink:0;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-coin"/></svg>
      </div>
      <div>
        <h3 style="margin:0;">5. Profit Cair ke Saldo Utama</h3>
        <p class="text-secondary f-13 mt-4 mb-0">Setiap profit harian otomatis masuk saldo utama. Bisa langsung ditarik atau dipakai beli paket lain.</p>
      </div>
    </div>
  </div>

  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;gap:12px;align-items:start;">
      <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#FFB72B,#F59E0B);display:grid;place-items:center;color:#2A1F00;flex-shrink:0;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-arrow-up"/></svg>
      </div>
      <div>
        <h3 style="margin:0;">6. Tarik Kapan Saja</h3>
        <p class="text-secondary f-13 mt-4 mb-0">Tarik saldo ke rekening bank atau e-wallet. Min withdraw mengikuti VIP level Anda. Diproses 08:00-22:00 WIB.</p>
      </div>
    </div>
  </div>

  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;gap:12px;align-items:start;">
      <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#FF3BAA,#FFD700);display:grid;place-items:center;color:#fff;flex-shrink:0;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-users"/></svg>
      </div>
      <div>
        <h3 style="margin:0;">7. Ajak Teman → Komisi 3 Level</h3>
        <p class="text-secondary f-13 mt-4 mb-0">Share kode referral. Saat downline beli paket, Anda dapat komisi: L1 3%, L2 1.5%, L3 0.75%. Komisi langsung masuk saldo utama.</p>
      </div>
    </div>
  </div>

  <div class="card-glow card" data-anim="anim-fade-up">
    <h3 class="text-center grad-text-gold" style="font-size:1.3rem;">💎 Mulai Sekarang</h3>
    <p class="text-center text-secondary f-13">Daftar sekarang dan dapatkan bonus member baru!</p>
    <div style="display:flex;gap:8px;">
      <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-primary" style="flex:1;">Lihat Paket</a>
      <a href="<?= e(url('pages/topup.php')) ?>" class="btn btn-gold" style="flex:1;">Isi Ulang</a>
    </div>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
