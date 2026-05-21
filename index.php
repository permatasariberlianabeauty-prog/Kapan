<?php
require_once __DIR__ . '/config/bootstrap.php';

// Maintenance check
if (maintenance_active() && !admin_logged_in()) {
    include __DIR__ . '/errors/maintenance.php';
    exit;
}

// Already logged in -> dashboard
if (logged_in()) {
    redirect('/pages/dashboard.php');
}

$pageTitle = APP_NAME . ' - ' . APP_TAGLINE;
$activePage = 'home';
$hideMobileNav = true;

$contact = contact_get();
$stats = [
    'members' => (int)setting('hero_member_count', 284750),
    'payout' => (float)setting('hero_payout_total', 15800000000),
    'rating' => setting('hero_rating', '4.9'),
    'year' => setting('hero_year', '2024'),
];
$products = db_fetch_all("SELECT p.*, c.slug AS cat_slug, c.name AS cat_name FROM products p JOIN product_categories c ON c.id = p.category_id WHERE p.status='active' ORDER BY p.sort_order LIMIT 6");

include INCLUDES_PATH . '/header.php';
$iconUrl = asset_url('assets/img/icons/icons.svg');
?>

<!-- HERO -->
<section class="hero-section">
  <div class="container">
    <span class="hero-eyebrow"><svg class="icon" width="12" height="12"><use href="<?= e($iconUrl) ?>#icon-bolt"/></svg> Platform Investasi Mobile-First</span>
    <h1 class="hero-title">Invest Smarter,<br>Grow Faster</h1>
    <p class="hero-subtitle">Mulai investasi mining digital hari ini dengan profit harian yang konsisten. Dirancang khusus untuk pengguna HP di Indonesia.</p>

    <div class="hero-cta">
      <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary" style="width:auto;padding:0 28px;">Daftar Gratis</a>
      <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline" style="width:auto;padding:0 28px;">Masuk</a>
    </div>

    <!-- Mining visual -->
    <div class="mining-visual" data-anim="anim-fade-up">
      <span class="scan-line"></span>
      <div class="robot"></div>
      <span class="coin"></span>
      <span class="coin"></span>
      <span class="coin"></span>
      <span class="coin"></span>
    </div>

    <!-- Stats -->
    <div class="hero-stats">
      <div class="hs-card">
        <div class="hs-num"><?= number_format($stats['members'] / 1000, 1) ?>K+</div>
        <div class="hs-label">Member</div>
      </div>
      <div class="hs-card">
        <div class="hs-num">Rp<?= number_format($stats['payout'] / 1000000000, 1) ?>M+</div>
        <div class="hs-label">Total Payout</div>
      </div>
      <div class="hs-card">
        <div class="hs-num"><?= e($stats['rating']) ?></div>
        <div class="hs-label">Rating</div>
      </div>
      <div class="hs-card">
        <div class="hs-num"><?= e($stats['year']) ?></div>
        <div class="hs-label">Sejak</div>
      </div>
    </div>
  </div>
</section>

<div class="container" style="padding:24px 14px 60px;">

  <!-- Cara Kerja -->
  <h2 class="text-display" style="margin-top:24px;">Cara Kerja</h2>
  <div class="admin-grid">
    <div class="card" data-anim="anim-fade-up">
      <div style="width:48px;height:48px;border-radius:14px;background:rgba(0,212,255,.1);color:var(--accent-cyan);display:grid;place-items:center;margin-bottom:10px;"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-user"/></svg></div>
      <h3>1. Daftar Akun</h3>
      <p class="text-secondary">Buat akun gratis hanya butuh username, email, dan no HP.</p>
    </div>
    <div class="card" data-anim="anim-fade-up">
      <div style="width:48px;height:48px;border-radius:14px;background:rgba(123,47,255,.1);color:#B084FF;display:grid;place-items:center;margin-bottom:10px;"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-package"/></svg></div>
      <h3>2. Pilih &amp; Beli Paket</h3>
      <p class="text-secondary">Pilih paket sesuai modal Anda mulai dari Rp 50.000 sampai Rp 1 milyar.</p>
    </div>
    <div class="card" data-anim="anim-fade-up">
      <div style="width:48px;height:48px;border-radius:14px;background:rgba(255,215,0,.1);color:var(--accent-gold);display:grid;place-items:center;margin-bottom:10px;"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-coin"/></svg></div>
      <h3>3. Klaim Profit Harian</h3>
      <p class="text-secondary">Klaim profit setiap hari selama 30 hari. Modal kembali otomatis di akhir.</p>
    </div>
    <div class="card" data-anim="anim-fade-up">
      <div style="width:48px;height:48px;border-radius:14px;background:rgba(45,216,129,.1);color:var(--success);display:grid;place-items:center;margin-bottom:10px;"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-wallet"/></svg></div>
      <h3>4. Tarik Kapan Saja</h3>
      <p class="text-secondary">Withdraw ke bank atau e-wallet sesuai jam operasional.</p>
    </div>
  </div>

  <!-- Preview Produk -->
  <div class="section-header" style="margin-top:32px;">
    <h2>Paket Investasi</h2>
    <a href="<?= e(url('auth/register.php')) ?>" class="more">Daftar untuk lihat semua →</a>
  </div>
  <?php foreach ($products as $p): ?>
  <div class="product-card cat-<?= e($p['cat_slug']) ?>" data-anim="anim-fade-up">
    <div class="product-head">
      <div class="product-icon cat-<?= e($p['cat_slug']) ?>">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-<?= e($p['cat_slug']) ?>"/></svg>
      </div>
      <div style="flex:1;">
        <div class="product-name"><?= e($p['name']) ?></div>
        <div class="product-cat"><?= e($p['cat_name']) ?></div>
      </div>
    </div>
    <div class="product-meta">
      <div><div class="pm-label">Profit/hari</div><div class="pm-value pm-cyan"><?= format_rp((float)$p['daily_profit']) ?></div></div>
      <div><div class="pm-label">Durasi</div><div class="pm-value"><?= (int)$p['duration_days'] ?>h</div></div>
      <div><div class="pm-label">ROI</div><div class="pm-value pm-cyan"><?= number_format((float)$p['roi_percent'], 0) ?>%</div></div>
    </div>
    <div class="product-price">
      <div><div class="text-muted f-12">Harga</div><div class="pp-amount"><?= format_rp((float)$p['price']) ?></div></div>
      <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary btn-sm" style="width:auto;padding:0 18px;">Daftar</a>
    </div>
  </div>
  <?php endforeach; ?>

  <!-- Referral Info -->
  <div class="card-glow card mt-16" data-anim="anim-fade-up">
    <h2>Komisi Referral 3 Level</h2>
    <p class="text-secondary">Ajak teman dan dapatkan komisi setiap mereka beli paket investasi.</p>
    <div class="stat-grid stat-grid-3 mt-12">
      <div class="stat-card cyan"><div class="stat-label">Level 1</div><div class="stat-value">3.0%</div></div>
      <div class="stat-card cyan"><div class="stat-label">Level 2</div><div class="stat-value">1.5%</div></div>
      <div class="stat-card cyan"><div class="stat-label">Level 3</div><div class="stat-value">0.75%</div></div>
    </div>
  </div>

  <!-- FAQ Singkat -->
  <h2 class="text-display mt-16">FAQ</h2>
  <div class="card">
    <details style="padding:10px 0;border-bottom:1px solid var(--border-soft);">
      <summary style="cursor:pointer;font-weight:700;">Bagaimana cara daftar?</summary>
      <p class="text-secondary mt-8">Klik tombol Daftar di atas, isi data username, email, no HP, dan password. Dapatkan bonus saldo Rp 10.000 untuk member baru.</p>
    </details>
    <details style="padding:10px 0;border-bottom:1px solid var(--border-soft);">
      <summary style="cursor:pointer;font-weight:700;">Apakah ROI dijamin?</summary>
      <p class="text-secondary mt-8">ROI yang ditampilkan adalah perkiraan berdasarkan nilai paket. Investasi mengandung risiko - hasil aktual bisa berbeda. NOXARA bukan produk berlisensi OJK.</p>
    </details>
    <details style="padding:10px 0;border-bottom:1px solid var(--border-soft);">
      <summary style="cursor:pointer;font-weight:700;">Berapa minimum withdraw?</summary>
      <p class="text-secondary mt-8">Minimum withdraw mengikuti VIP level. VIP 0: Rp 100.000, VIP 1: Rp 50.000, VIP 2: Rp 30.000, VIP 3: bebas tanpa minimum.</p>
    </details>
    <details style="padding:10px 0;">
      <summary style="cursor:pointer;font-weight:700;">Kapan jam operasional withdraw?</summary>
      <p class="text-secondary mt-8">Penarikan diproses pukul 08:00 - 22:00 WIB setiap hari. Permintaan di luar jam akan diproses keesokan harinya.</p>
    </details>
  </div>

  <!-- CTA Akhir -->
  <div class="card text-center mt-16" data-anim="anim-pop" style="background:linear-gradient(135deg,rgba(0,212,255,.1),rgba(123,47,255,.1));border-color:rgba(0,212,255,.3);">
    <h2>Siap Mulai Investasi?</h2>
    <p class="text-secondary">Bergabung dengan ribuan investor lainnya hari ini.</p>
    <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary" style="max-width:240px;margin:0 auto;">Daftar Gratis Sekarang</a>
  </div>

  <!-- Footer -->
  <footer style="text-align:center;padding:24px 0 80px;color:var(--text-muted);font-size:12px;line-height:1.7;">
    <div class="brand-text" style="font-size:1rem;margin-bottom:6px;">NOXARA</div>
    <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. <?= e(APP_TAGLINE) ?>.</p>
    <p style="max-width:380px;margin:8px auto;">⚠️ Investasi mengandung risiko. NOXARA bukan produk berlisensi OJK. Pengguna bertanggung jawab atas keputusan investasi masing-masing.</p>
    <p>
      <a href="<?= e(url('pages/info.php?slug=terms')) ?>" class="text-secondary">Syarat &amp; Ketentuan</a> &middot;
      <a href="<?= e(url('pages/info.php?slug=privacy')) ?>" class="text-secondary">Privasi</a> &middot;
      <a href="<?= e(url('pages/info.php?slug=about')) ?>" class="text-secondary">Tentang</a>
    </p>
  </footer>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
