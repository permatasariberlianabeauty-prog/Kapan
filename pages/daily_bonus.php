<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$ci = checkin_status((int)$user['id']);
$quests = quest_get_today((int)$user['id']);
$ch = coin_hunt_status((int)$user['id']);
$mboxUsed = mystery_box_used_today((int)$user['id'], 'free');
$spinUsed = spin_used_today((int)$user['id']);
$spinCfg = db_fetch("SELECT * FROM spin_settings ORDER BY id ASC LIMIT 1");
$spinPrizes = db_fetch_all("SELECT * FROM spin_prizes WHERE enabled=1 ORDER BY sort_order ASC");

$pageTitle = 'Daily Bonus - ' . APP_NAME;
$activePage = 'daily_bonus';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container aurora-bg">
  <div class="light-rays"></div>

  <h1 class="grad-text-gold" style="font-size:1.6rem;">🎁 Daily Bonus Center</h1>
  <p class="text-secondary f-14 mb-12">Klaim hadiah harian, putar wheel, mainkan game, dan dapatkan saldo gratis tiap hari!</p>

  <!-- 1. Daily Check-in -->
  <div class="card glass" data-anim="anim-fade-up">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <div>
        <h3 style="margin:0;">⏰ Daily Check-in 7 Hari</h3>
        <div class="text-muted f-12">Streak: <strong class="text-cyan"><?= (int)$ci['streak'] ?> hari</strong></div>
      </div>
      <?php if (!$ci['claimed_today']): ?>
        <button class="btn btn-primary btn-sm" id="btnCheckin" data-sound="coin" data-burst style="width:auto;padding:0 14px;">Klaim Hari Ini</button>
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

  <!-- 2. Spin Wheel -->
  <div class="card glass" data-anim="anim-fade-up">
    <h3 style="margin-top:0;">🎰 Spin Wheel of Fortune</h3>
    <p class="text-muted f-12">Free spin: <?= max(0, (int)($spinCfg['free_spins_per_day'] ?? 1) - $spinUsed) ?> tersisa hari ini.</p>

    <div class="spin-wheel-host">
      <div class="spin-wheel-pointer"></div>
      <svg id="spinWheel" class="spin-wheel" viewBox="0 0 200 200">
        <defs>
          <linearGradient id="g0" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#00D4FF"/><stop offset="1" stop-color="#7B2FFF"/></linearGradient>
        </defs>
        <?php
        $count = max(1, count($spinPrizes));
        $angleStep = 360 / $count;
        $colors = ['9CA3AF','00D4FF','7B2FFF','2DD881','FFB72B','FFD700','FF3BAA'];
        foreach ($spinPrizes as $idx => $p):
          $startA = $idx * $angleStep - 90;
          $endA = $startA + $angleStep;
          $x1 = 100 + 100 * cos(deg2rad($startA));
          $y1 = 100 + 100 * sin(deg2rad($startA));
          $x2 = 100 + 100 * cos(deg2rad($endA));
          $y2 = 100 + 100 * sin(deg2rad($endA));
          $largeArc = $angleStep > 180 ? 1 : 0;
          $color = '#' . ($p['color'] ?: $colors[$idx % count($colors)]);
          $textA = $startA + $angleStep / 2;
          $tx = 100 + 60 * cos(deg2rad($textA));
          $ty = 100 + 60 * sin(deg2rad($textA));
        ?>
        <path d="M100,100 L<?= $x1 ?>,<?= $y1 ?> A100,100 0 <?= $largeArc ?>,1 <?= $x2 ?>,<?= $y2 ?> Z" fill="<?= $color ?>" stroke="#0F1629" stroke-width="1"/>
        <text x="<?= $tx ?>" y="<?= $ty ?>" text-anchor="middle" fill="#fff" font-size="11" font-weight="700" transform="rotate(<?= $textA + 90 ?> <?= $tx ?> <?= $ty ?>)"><?= e($p['label']) ?></text>
        <?php endforeach; ?>
      </svg>
      <div class="spin-wheel-center">SPIN</div>
    </div>

    <div style="display:flex;gap:8px;margin-top:14px;">
      <button class="btn btn-primary" id="btnSpin" style="flex:1;" data-sound="success">🎰 Spin Gratis</button>
      <button class="btn btn-gold" id="btnSpinPaid" style="flex:1;" data-sound="success">💰 Spin Rp <?= number_format((float)$spinCfg['cost_extra_spin'], 0, ',', '.') ?></button>
    </div>
  </div>

  <!-- 3. Daily Quest -->
  <div class="card glass" data-anim="anim-fade-up">
    <h3 style="margin-top:0;">📋 Daily Quest</h3>
    <p class="text-muted f-12">Selesaikan misi harian untuk dapat reward.</p>
    <?php foreach ($quests as $q):
      $isCompleted = (int)$q['completed'];
      $isClaimed = (int)$q['claimed'];
      $progress = (int)$q['progress'];
      $target = (int)$q['target_value'];
      $pct = $target > 0 ? min(100, round(($progress / $target) * 100)) : 0;
    ?>
    <div class="list-item">
      <div class="li-thumb"><svg class="icon text-cyan" width="20" height="20"><use href="<?= e($iconUrl) ?>#icon-target"/></svg></div>
      <div class="li-body">
        <div class="li-title"><?= e($q['title']) ?></div>
        <div class="li-sub"><?= e($q['description']) ?></div>
        <div class="progress-bar mt-4" style="height:6px;"><i style="width: <?= $pct ?>%"></i></div>
        <div class="text-muted f-11 mt-4"><?= $progress ?>/<?= $target ?> &middot; +Rp <?= number_format((float)$q['reward_amount'], 0, ',', '.') ?></div>
      </div>
      <?php if ($isClaimed): ?>
        <span class="pill pill-success">✓</span>
      <?php elseif ($isCompleted): ?>
        <button class="btn btn-success btn-sm" data-claim-quest="<?= (int)$q['id'] ?>" style="width:auto;padding:0 12px;font-size:11px;" data-sound="coin">Klaim</button>
      <?php else: ?>
        <span class="pill pill-muted">⏳</span>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- 4. Mystery Box -->
  <div class="card glass text-center" data-anim="anim-fade-up">
    <h3 style="margin-top:0;">📦 Mystery Box</h3>
    <p class="text-muted f-12">1 box gratis hari ini. Hadiah random Rp 100 - Rp 2.000.</p>
    <div class="mbox" style="margin:12px auto;" id="boxFree">
      <svg class="icon" width="40" height="40"><use href="<?= e($iconUrl) ?>#icon-gift"/></svg>
    </div>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
      <?php if ($mboxUsed === 0): ?>
        <button class="btn btn-primary btn-sm" data-mbox="free" style="width:auto;padding:0 18px;" data-sound="coin">📦 Buka Free</button>
      <?php else: ?>
        <span class="pill pill-muted">Sudah dipakai hari ini</span>
      <?php endif; ?>
      <button class="btn btn-outline btn-sm" data-mbox="paid" data-cost="5000" style="width:auto;padding:0 14px;" data-sound="coin">💰 Box Rp 5.000</button>
      <button class="btn btn-gold btn-sm" data-mbox="paid" data-cost="25000" style="width:auto;padding:0 14px;" data-sound="coin">👑 Box Rp 25.000</button>
    </div>
  </div>

  <!-- 5. Coin Hunt -->
  <div class="card glass" data-anim="anim-fade-up">
    <h3 style="margin-top:0;">🪙 Coin Hunt Game</h3>
    <p class="text-muted f-12">Tap koin sebanyak mungkin dalam 30 detik. Max <?= format_rp($ch['max_per_day']) ?> per hari.</p>
    <div class="text-center mb-8 f-13">
      Sisa hari ini: <strong class="text-cyan"><?= format_rp($ch['remaining']) ?></strong>
    </div>
    <button class="btn btn-mining" id="btnCoinHunt" <?= $ch['remaining'] <= 0 ? 'disabled' : '' ?>>
      ⛏️ <?= $ch['remaining'] > 0 ? 'MAIN COIN HUNT' : 'BATAS HARIAN TERCAPAI' ?>
    </button>
  </div>

  <!-- Special Events Hint -->
  <div class="card-glow card text-center" data-anim="anim-fade-up">
    <h3>✨ Event Spesial</h3>
    <p class="text-secondary f-13">First Topup Bonus 50% (max Rp 100rb) sekali seumur hidup. Birthday Bonus, Cashback Sabtu/Minggu, dan Lucky Draw mingguan.</p>
    <a href="<?= e(url('pages/topup.php')) ?>" class="btn btn-primary">Top Up Sekarang</a>
  </div>
</div>

<!-- Coin Hunt Modal -->
<div id="coinHuntModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:1000;padding:20px;">
  <div style="max-width:480px;margin:20px auto;">
    <div style="text-align:center;color:#fff;">
      <h2>🪙 Coin Hunt</h2>
      <div>Waktu: <span id="chTimer" class="text-cyan text-mono fw-800" style="font-size:1.5rem;">30</span> detik</div>
      <div>Tertangkap: <strong id="chCount">0</strong> koin</div>
    </div>
    <div class="coin-hunt-area no-select" id="chArea"></div>
    <button class="btn btn-outline mt-12" id="chClose">Tutup</button>
  </div>
</div>

<script>
// Check-in
document.getElementById('btnCheckin')?.addEventListener('click', async function(){
  this.disabled = true;
  const res = await NOXARA.api('/api/daily_bonus.php?action=claim_checkin');
  if (res.ok) {
    NOXARA.confetti({count:50});
    if (NOXARA.soundCoin) NOXARA.soundCoin();
    NOXARA.success(res.message);
    setTimeout(() => location.reload(), 1200);
  } else { NOXARA.error(res.message); this.disabled = false; }
});

// Spin
const wheel = document.getElementById('spinWheel');
async function doSpin(paid){
  const res = await NOXARA.api('/api/daily_bonus.php?action=spin', { body: { paid } });
  if (res.ok) {
    // Animate wheel
    const totalRot = 1800 + Math.random() * 720;
    wheel.style.transform = 'rotate(' + totalRot + 'deg)';
    setTimeout(() => {
      NOXARA.confetti({count:60});
      if (NOXARA.soundSuccess) NOXARA.soundSuccess();
      NOXARA.success(res.message || ('Anda dapat ' + (res.prize?.label || '')));
      setTimeout(() => location.reload(), 1500);
    }, 5200);
  } else NOXARA.error(res.message);
}
document.getElementById('btnSpin')?.addEventListener('click', () => doSpin(false));
document.getElementById('btnSpinPaid')?.addEventListener('click', () => doSpin(true));

// Quest claim
document.querySelectorAll('[data-claim-quest]').forEach(btn => {
  btn.addEventListener('click', async function(){
    this.disabled = true;
    const id = this.dataset.claimQuest;
    const res = await NOXARA.api('/api/daily_bonus.php?action=claim_quest', { body: { quest_id: id } });
    if (res.ok) {
      NOXARA.confetti({count:30});
      if (NOXARA.soundCoin) NOXARA.soundCoin();
      NOXARA.success(res.message);
      setTimeout(() => location.reload(), 1000);
    } else { NOXARA.error(res.message); this.disabled = false; }
  });
});

// Mystery box
document.querySelectorAll('[data-mbox]').forEach(btn => {
  btn.addEventListener('click', async function(){
    const isPaid = this.dataset.mbox === 'paid';
    const cost = parseFloat(this.dataset.cost || 0);
    if (isPaid && !confirm('Beli mystery box Rp ' + cost.toLocaleString('id-ID') + '?')) return;
    this.disabled = true;
    const res = await NOXARA.api('/api/daily_bonus.php?action=mystery_box', { body: { paid: isPaid, cost: cost } });
    if (res.ok) {
      NOXARA.confetti({count:50});
      NOXARA.success(res.message);
      setTimeout(() => location.reload(), 1200);
    } else { NOXARA.error(res.message); this.disabled = false; }
  });
});

// Coin Hunt
const chModal = document.getElementById('coinHuntModal');
const chArea = document.getElementById('chArea');
const chTimer = document.getElementById('chTimer');
const chCount = document.getElementById('chCount');
let chCaught = 0, chRunning = false, chInterval = null, chTimeLeft = 30;

function spawnCoin(){
  if (!chRunning) return;
  const c = document.createElement('div');
  c.className = 'ch-coin';
  c.textContent = '¢';
  c.style.left = (Math.random() * (chArea.clientWidth - 50)) + 'px';
  c.style.top = (Math.random() * (chArea.clientHeight - 50)) + 'px';
  c.addEventListener('click', () => {
    chCaught++;
    chCount.textContent = chCaught;
    c.remove();
    if (NOXARA.haptic) NOXARA.haptic(8);
  }, { once: true });
  chArea.appendChild(c);
  setTimeout(() => c.remove(), 2000);
}
function chStart(){
  chCaught = 0; chTimeLeft = 30; chRunning = true;
  chCount.textContent = 0; chTimer.textContent = 30;
  chArea.innerHTML = '';
  chModal.style.display = 'block';
  chInterval = setInterval(() => {
    chTimeLeft--; chTimer.textContent = chTimeLeft;
    if (chTimeLeft <= 0) { chFinish(); }
  }, 1000);
  // spawn coins
  const spawnTimer = setInterval(() => {
    if (!chRunning) { clearInterval(spawnTimer); return; }
    spawnCoin();
  }, 800);
}
async function chFinish(){
  chRunning = false;
  clearInterval(chInterval);
  chArea.innerHTML = '';
  const res = await NOXARA.api('/api/daily_bonus.php?action=coin_hunt_finish', { body: { coins: chCaught } });
  chModal.style.display = 'none';
  if (res.ok) {
    NOXARA.confetti({count:60});
    NOXARA.success(res.message);
    setTimeout(() => location.reload(), 1200);
  } else NOXARA.error(res.message);
}
document.getElementById('btnCoinHunt')?.addEventListener('click', chStart);
document.getElementById('chClose')?.addEventListener('click', () => { chRunning = false; chModal.style.display = 'none'; });
</script>
<?php include INCLUDES_PATH . '/footer.php'; ?>
