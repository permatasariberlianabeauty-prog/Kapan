<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$wallet = wallet_get((int)$user['id']);
$totalSaldo = (float)$wallet['balance'] + (float)$wallet['bonus_balance'];

// Greeting
$h = (int)date('G');
$greeting = $h < 11 ? 'Selamat Pagi' : ($h < 15 ? 'Selamat Siang' : ($h < 19 ? 'Selamat Sore' : 'Selamat Malam'));

// Active mining countdown
$miningActive = db_fetch(
    "SELECT up.id, up.product_name, up.mining_finished_at FROM user_products up
     WHERE up.user_id = ? AND up.status = 'active' AND up.mining_state = 'mining'
     ORDER BY up.mining_finished_at ASC LIMIT 1",
    'i', [(int)$user['id']]
);

// Check-in status
$ci = checkin_status((int)$user['id']);

// Stats fake
$heroMembers = (int)setting('hero_member_count', 284750);
$heroPayout  = (float)setting('hero_payout_total', 15800000000);
$heroTopup   = (float)setting('hero_topup_total', 28400000000);

// Banners
$banners = db_fetch_all("SELECT * FROM banners WHERE position='home_slider' AND status='active' ORDER BY sort_order ASC, id DESC LIMIT 5");

// Activity feed
$feedItems = feed_get(15);

// Welcome popup
$welcome = popup_get('welcome');
$_contact = contact_get();

$pageTitle = 'Dashboard - ' . APP_NAME;
$activePage = 'dashboard';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>

<!-- Live Stats Ticker -->
<div class="stat-ticker" data-anim="anim-fade-in">
  <div>👥 <span class="tk-num" data-live-counter="<?= $heroMembers ?>" data-live-min="1" data-live-max="3" data-live-interval="5000"><?= number_format($heroMembers) ?></span> Member</div>
  <div>💸 <span class="tk-num" data-live-counter="<?= $heroPayout ?>" data-live-min="50000" data-live-max="500000" data-live-interval="5000" data-prefix="Rp "><?= 'Rp ' . number_format($heroPayout) ?></span> Total WD</div>
  <div>💳 <span class="tk-num" data-live-counter="<?= $heroTopup ?>" data-live-min="75000" data-live-max="750000" data-live-interval="5000" data-prefix="Rp "><?= 'Rp ' . number_format($heroTopup) ?></span> Total Topup</div>
</div>

<div class="container aurora-bg" data-crypto-bg="6">
  <div class="light-rays"></div>

  <!-- Greeting -->
  <div class="greeting-header" data-anim="anim-fade-up">
    <h2><?= e($greeting) ?>, <?= e($user['username']) ?>! 👋</h2>
    <div class="greeting-time"><?= date('l, d F Y', strtotime('+0 hours')) ?></div>
  </div>

  <!-- Saldo Card -->
  <div class="balance-card holo" data-anim="anim-fade-up">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
      <div class="balance-label">Total Saldo</div>
      <button id="toggleSaldo" type="button" class="icon-btn" style="width:32px;height:32px;background:transparent;border:0;color:var(--text-secondary);">
        <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-eye"/></svg>
      </button>
    </div>
    <div class="balance-amount" id="balanceAmount"><?= format_rp($totalSaldo) ?></div>
    <div class="balance-sub">
      <span class="vip-badge vip-<?= (int)$user['vip_level'] ?>">
        <svg class="icon" width="11" height="11"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg>
        VIP <?= (int)$user['vip_level'] ?>
      </span>
    </div>
    <div style="display:flex;gap:8px;margin-top:14px;">
      <a href="<?= e(url('pages/withdraw.php')) ?>" class="btn btn-outline" style="flex:1;background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.2);">
        <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-up"/></svg>
        Tarik
      </a>
      <a href="<?= e(url('pages/topup.php')) ?>" class="btn btn-gold" style="flex:1;">
        <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-arrow-down"/></svg>
        Isi Ulang
      </a>
    </div>
  </div>

  <!-- Active Mining Sticky -->
  <?php if ($miningActive && !empty($miningActive['mining_finished_at'])): ?>
  <div class="card mining-card-pro" data-anim="anim-fade-up">
    <span class="scan-line"></span>
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <div>
        <div class="text-muted f-12">⛏️ Sedang Mining</div>
        <div class="fw-700"><?= e($miningActive['product_name']) ?></div>
      </div>
      <div class="text-mono fw-800 text-cyan" style="font-size:1.3rem;" data-countdown="<?= e($miningActive['mining_finished_at']) ?>" data-finished-text="Siap diklaim!" data-on-done="reload">--:--:--</div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Daily Check-in Strip -->
  <div class="card" data-anim="anim-fade-up">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <div>
        <div class="fw-700">⏰ Daily Check-in</div>
        <div class="text-muted f-12">Streak: <strong class="text-cyan"><?= (int)$ci['streak'] ?> hari</strong></div>
      </div>
      <?php if (!$ci['claimed_today']): ?>
        <button class="btn btn-primary btn-sm" id="btnCheckin" style="width:auto;padding:0 14px;" data-sound="coin">
          Klaim
        </button>
      <?php else: ?>
        <span class="pill pill-success">✓ Sudah klaim</span>
      <?php endif; ?>
    </div>
    <div class="checkin-grid">
      <?php for ($i = 1; $i <= 7; $i++):
        $item = $ci['items'][$i] ?? null;
        $cls = '';
        if ($i < $ci['streak'] || ($ci['claimed_today'] && $i <= $ci['streak'])) $cls = 'claimed';
        elseif ($i === $ci['next_day'] && !$ci['claimed_today']) $cls = 'today';
        if ($item && (int)$item['is_special']) $cls .= ' special';
      ?>
      <div class="checkin-day <?= $cls ?>">
        <div class="cd-day">Day <?= $i ?></div>
        <div class="cd-amt">Rp <?= number_format((float)($item['amount'] ?? 0), 0, ',', '.') ?></div>
      </div>
      <?php endfor; ?>
    </div>
  </div>

  <!-- 8 MENU GRID -->
  <div class="home-menu-grid" data-anim="anim-fade-up">
    <a href="<?= e(url('pages/mining.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-mining"/></svg></div>
      <div class="hm-label">Mining</div>
    </a>
    <a href="<?= e(url('pages/cara_kerja.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-info"/></svg></div>
      <div class="hm-label">Cara Kerja</div>
    </a>
    <a href="<?= e(url('pages/vip.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-crown"/></svg></div>
      <div class="hm-label">VIP</div>
    </a>
    <a href="<?= e(url('pages/voucher.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-ticket"/></svg></div>
      <div class="hm-label">Voucher</div>
    </a>
    <a href="<?= e(url('pages/history.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-history"/></svg></div>
      <div class="hm-label">Riwayat</div>
    </a>
    <a href="<?= e(url('pages/download_app.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-arrow-down"/></svg></div>
      <div class="hm-label">Download App</div>
    </a>
    <a href="<?= e(url('pages/team.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-users"/></svg></div>
      <div class="hm-label">Tim</div>
    </a>
    <a href="<?= e(url('pages/daily_bonus.php')) ?>" class="hm-item" data-sound="click">
      <div class="hm-icon" style="background:var(--gradient-gold);color:#2A1F00;"><svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-gift"/></svg></div>
      <div class="hm-label">Daily Bonus</div>
    </a>
  </div>

  <!-- Banner Slider -->
  <?php if (!empty($banners)): ?>
  <div class="banner-slider-pro" id="bannerSlider">
    <div class="slides" id="bannerSlides">
      <?php foreach ($banners as $b): ?>
        <a href="<?= e($b['link'] ?: '#') ?>">
          <?php if ($b['image']): ?>
            <img src="<?= e(url($b['image'])) ?>" alt="<?= e($b['title']) ?>">
          <?php else: ?>
            <div style="background:var(--gradient-luxe);width:100%;height:100%;display:grid;place-items:center;color:#fff;font-weight:800;font-size:1.2rem;text-align:center;padding:20px;"><?= e($b['title']) ?></div>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="dots" id="bannerDots">
      <?php foreach ($banners as $i => $b): ?>
        <span data-i="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>"></span>
      <?php endforeach; ?>
    </div>
  </div>
  <?php else: ?>
  <!-- Default banners -->
  <div class="banner-slider-pro" id="bannerSlider">
    <div class="slides" id="bannerSlides">
      <a href="<?= e(url('auth/register.php')) ?>"><div style="background:linear-gradient(135deg,#00D4FF,#7B2FFF);width:100%;height:100%;display:grid;place-items:center;color:#fff;font-weight:800;text-align:center;padding:20px;font-family:'Orbitron'">🎁 Bonus Member Baru<br>Rp 10.000</div></a>
      <a href="<?= e(url('pages/vip.php')) ?>"><div style="background:linear-gradient(135deg,#FFD700,#F59E0B);width:100%;height:100%;display:grid;place-items:center;color:#2A1F00;font-weight:800;text-align:center;padding:20px;font-family:'Orbitron'">👑 VIP 3 Withdraw GRATIS<br>Tanpa Min</div></a>
      <a href="<?= e(url('pages/referral.php')) ?>"><div style="background:linear-gradient(135deg,#7B2FFF,#FF3BAA);width:100%;height:100%;display:grid;place-items:center;color:#fff;font-weight:800;text-align:center;padding:20px;font-family:'Orbitron'">🤝 Komisi Referral<br>3 Level</div></a>
    </div>
    <div class="dots" id="bannerDots">
      <span data-i="0" class="active"></span>
      <span data-i="1"></span>
      <span data-i="2"></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- Live Stats Counter -->
  <div class="stat-grid stat-grid-3" data-anim="anim-fade-up">
    <div class="stat-card cyan tilt-3d">
      <div class="stat-label">Member</div>
      <div class="stat-value" data-counter="<?= $heroMembers ?>"><?= number_format($heroMembers) ?>+</div>
    </div>
    <div class="stat-card purple tilt-3d">
      <div class="stat-label">Total Withdraw</div>
      <div class="stat-value" data-counter="<?= $heroPayout/1000000000 ?>" data-prefix="Rp " data-suffix="M+"><?= 'Rp ' . number_format($heroPayout/1000000000, 1) . 'M+' ?></div>
    </div>
    <div class="stat-card gold tilt-3d">
      <div class="stat-label">Total Topup</div>
      <div class="stat-value" data-counter="<?= $heroTopup/1000000000 ?>" data-prefix="Rp " data-suffix="M+"><?= 'Rp ' . number_format($heroTopup/1000000000, 1) . 'M+' ?></div>
    </div>
  </div>

  <!-- Activity Feed -->
  <div class="section-header">
    <h2>📰 Live Activity</h2>
    <span class="text-cyan f-12">● Live</span>
  </div>
  <div class="activity-feed">
    <?php
    if (empty($feedItems)) {
      // dummy
      $dummy = [
        ['username_masked'=>'R***Y','event_type'=>'mining_claim','amount'=>850000],
        ['username_masked'=>'N***A','event_type'=>'topup','amount'=>2000000],
        ['username_masked'=>'B***I','event_type'=>'vip_up','amount'=>0,'meta'=>'2'],
        ['username_masked'=>'A***K','event_type'=>'spin_win','amount'=>2000],
        ['username_masked'=>'D***E','event_type'=>'badge_unlock','amount'=>0,'meta'=>'Mining 30x'],
      ];
      foreach ($dummy as $f) {
        echo '<div class="feed-item"><span class="feed-dot"></span><span>' . feed_label($f) . '</span></div>';
      }
    } else {
      foreach ($feedItems as $f) {
        echo '<div class="feed-item"><span class="feed-dot"></span><span>' . feed_label($f) . '</span></div>';
      }
    }
    ?>
  </div>

  <!-- Trust Badges -->
  <div class="trust-badges mt-16">
    <span class="tb">🔒 SSL Encrypted</span>
    <span class="tb">⚡ Instant Topup</span>
    <span class="tb">✓ Verified</span>
    <span class="tb">🇮🇩 Indonesia</span>
  </div>

  <!-- Disclaimer removed per request -->
  <div class="text-center mt-16 mb-16 text-muted f-11">
    NOXARA &copy; <?= date('Y') ?> &middot; Invest Smarter, Grow Faster
  </div>
</div>

<?php if ($welcome && (int)$welcome['enabled']): ?>
<script>
window.NOXARA_WELCOME = <?= json_encode([
  'title' => $welcome['title'],
  'message' => $welcome['message'],
  'type' => $welcome['type'],
  'button_text' => $welcome['button_text'],
  'button_link' => $welcome['button_link'] ?: ($_contact['whatsapp_group'] ?? null),
  'mode' => $welcome['display_mode'],
]) ?>;
</script>
<?php endif; ?>

<script>
// Saldo toggle
let saldoVisible = true;
document.getElementById('toggleSaldo').addEventListener('click', function(){
  saldoVisible = !saldoVisible;
  document.getElementById('balanceAmount').classList.toggle('privacy-blur', !saldoVisible);
});

// Banner auto-slide
(function(){
  const slides = document.getElementById('bannerSlides');
  const dots = document.querySelectorAll('#bannerDots span');
  if (!slides) return;
  const total = slides.children.length;
  let cur = 0;
  function go(i){ cur = (i + total) % total; slides.style.transform = 'translateX(-' + (cur * 100) + '%)'; dots.forEach((d, di) => d.classList.toggle('active', di === cur)); }
  let timer = setInterval(() => go(cur + 1), 5000);
  dots.forEach(d => d.addEventListener('click', () => { clearInterval(timer); go(parseInt(d.dataset.i)); timer = setInterval(() => go(cur + 1), 5000); }));
  // Touch swipe
  let startX = 0;
  slides.parentElement.addEventListener('touchstart', e => { startX = e.touches[0].clientX; clearInterval(timer); }, {passive:true});
  slides.parentElement.addEventListener('touchend', e => {
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 40) go(cur + (dx < 0 ? 1 : -1));
    timer = setInterval(() => go(cur + 1), 5000);
  });
})();

// Daily checkin
document.getElementById('btnCheckin')?.addEventListener('click', async function(){
  this.disabled = true;
  const res = await NOXARA.api('/api/daily_bonus.php?action=claim_checkin');
  if (res.ok) {
    NOXARA.confetti({count: 40});
    if (NOXARA.soundCoin) NOXARA.soundCoin();
    NOXARA.success(res.message);
    setTimeout(() => location.reload(), 1200);
  } else {
    NOXARA.error(res.message);
    this.disabled = false;
  }
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
