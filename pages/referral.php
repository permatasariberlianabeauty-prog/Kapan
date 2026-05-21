<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$refLink = url('/auth/register.php?ref=' . urlencode($user['referral_code']));

$comm = db_fetch_all("SELECT * FROM commission_settings WHERE enabled = 1 ORDER BY level ASC");

$totalEarned = (float)(db_fetch("SELECT COALESCE(SUM(amount),0) AS s FROM commissions WHERE user_id = ?", 'i', [(int)$user['id']])['s'] ?? 0);
$counts = [];
$activeCounts = [];
for ($i = 1; $i <= 3; $i++) {
    $counts[$i] = referral_count_downlines((int)$user['id'], $i);
    $activeCounts[$i] = referral_active_count((int)$user['id'], $i);
}

$activeLevel = (int)($_GET['level'] ?? 1);
if (!in_array($activeLevel, [1, 2, 3], true)) $activeLevel = 1;

$downlines = db_fetch_all(
    "SELECT u.id, u.username, u.created_at, u.total_purchase, u.vip_level
     FROM referrals r JOIN users u ON u.id = r.user_id
     WHERE r.upline_id = ? AND r.level = ?
     ORDER BY u.id DESC LIMIT 100",
    'ii', [(int)$user['id'], $activeLevel]
);

$pageTitle = 'Referral - ' . APP_NAME;
$activePage = 'referral';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Program Referral</h1>

  <div class="balance-card">
    <div class="balance-label">Total Komisi Referral</div>
    <div class="balance-amount"><?= format_rp($totalEarned) ?></div>
    <div class="balance-sub">Dari <?= array_sum($counts) ?> downline (<?= array_sum($activeCounts) ?> aktif)</div>
  </div>

  <div class="card">
    <h3 class="card-title">Kode &amp; Link Referral</h3>
    <div style="display:flex;gap:8px;align-items:center;background:var(--bg-elev-2);border-radius:12px;padding:10px 14px;margin-bottom:10px;">
      <div style="flex:1;font-family:var(--font-mono);font-weight:800;font-size:1.2rem;letter-spacing:.06em;color:var(--accent-cyan);"><?= e($user['referral_code']) ?></div>
      <button class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText('<?= e($user['referral_code']) ?>');NOXARA.toast({type:'success',message:'Kode disalin'});" style="width:auto;padding:0 14px;">Copy</button>
    </div>
    <div class="form-group">
      <label class="form-label">Link Referral</label>
      <div style="display:flex;gap:6px;">
        <input type="text" class="form-control" id="refLink" value="<?= e($refLink) ?>" readonly>
        <button class="btn btn-primary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);NOXARA.toast({type:'success',message:'Link disalin'});" style="width:auto;padding:0 14px;">Copy</button>
      </div>
    </div>
    <button class="btn btn-outline btn-block" onclick="if(navigator.share){navigator.share({title:'NOXARA',text:'Daftar di NOXARA pakai kode <?= e($user['referral_code']) ?>',url:document.getElementById('refLink').value});}else{NOXARA.toast('Browser tidak support share');}">Bagikan</button>
  </div>

  <div class="card">
    <h3 class="card-title">Komisi Per Level</h3>
    <?php foreach ($comm as $c):
      $lv = (int)$c['level'];
    ?>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-soft);">
        <div>
          <div class="fw-700">Level <?= $lv ?></div>
          <div class="text-muted f-12"><?= $counts[$lv] ?? 0 ?> downline (<?= $activeCounts[$lv] ?? 0 ?> aktif)</div>
        </div>
        <div class="text-mono fw-800 text-cyan"><?= number_format((float)$c['percent'], 2, ',', '.') ?>%</div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="tabs">
    <a href="?level=1" class="tab <?= $activeLevel === 1 ? 'active' : '' ?>">Level 1 (<?= $counts[1] ?>)</a>
    <a href="?level=2" class="tab <?= $activeLevel === 2 ? 'active' : '' ?>">Level 2 (<?= $counts[2] ?>)</a>
    <a href="?level=3" class="tab <?= $activeLevel === 3 ? 'active' : '' ?>">Level 3 (<?= $counts[3] ?>)</a>
  </div>

  <div class="card">
    <?php if (empty($downlines)): ?>
      <div class="text-center text-secondary">Belum ada downline di level ini</div>
    <?php endif; ?>
    <?php foreach ($downlines as $d):
      $isActive = (float)$d['total_purchase'] > 0;
    ?>
    <div class="list-item">
      <div class="li-thumb">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-user"/></svg>
      </div>
      <div class="li-body">
        <div class="li-title"><?= e($d['username']) ?> <span class="vip-badge vip-<?= (int)$d['vip_level'] ?>">VIP <?= (int)$d['vip_level'] ?></span></div>
        <div class="li-sub">Bergabung <?= date_id($d['created_at']) ?></div>
      </div>
      <span class="pill <?= $isActive ? 'pill-success' : 'pill-muted' ?>"><?= $isActive ? 'Aktif' : 'Belum Aktif' ?></span>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
