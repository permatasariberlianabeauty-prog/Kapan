<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$totals = [
    'users' => (int)(db_fetch("SELECT COUNT(*) AS c FROM users")['c'] ?? 0),
    'users_active' => (int)(db_fetch("SELECT COUNT(*) AS c FROM users WHERE status='active'")['c'] ?? 0),
    'pending_wd' => (int)(db_fetch("SELECT COUNT(*) AS c FROM withdrawals WHERE status='pending'")['c'] ?? 0),
    'today_purchase' => (float)(db_fetch("SELECT COALESCE(SUM(amount),0) AS s FROM transactions WHERE type='purchase' AND DATE(created_at)=CURDATE()")['s'] ?? 0),
    'today_profit' => (float)(db_fetch("SELECT COALESCE(SUM(amount),0) AS s FROM mining_logs WHERE claim_date=CURDATE()")['s'] ?? 0),
    'today_wd' => (float)(db_fetch("SELECT COALESCE(SUM(net_amount),0) AS s FROM withdrawals WHERE status='approved' AND DATE(processed_at)=CURDATE()")['s'] ?? 0),
    'total_balance' => (float)(db_fetch("SELECT COALESCE(SUM(balance),0) AS s FROM user_wallets")['s'] ?? 0),
    'total_bonus' => (float)(db_fetch("SELECT COALESCE(SUM(bonus_balance),0) AS s FROM user_wallets")['s'] ?? 0),
    'active_packages' => (int)(db_fetch("SELECT COUNT(*) AS c FROM user_products WHERE status='active'")['c'] ?? 0),
];

$recentMembers = db_fetch_all("SELECT id, username, vip_level, created_at FROM users ORDER BY id DESC LIMIT 5");
$recentWd = db_fetch_all("SELECT w.*, u.username FROM withdrawals w JOIN users u ON u.id = w.user_id WHERE w.status = 'pending' ORDER BY w.id DESC LIMIT 5");

admin_render_header('Dashboard', 'dashboard');
?>

<div class="admin-grid admin-grid-3">
  <div class="card-glow card">
    <div class="text-secondary f-12">Total Member</div>
    <div class="text-mono fw-800" style="font-size:1.6rem;color:var(--accent-cyan);"><?= number_format($totals['users']) ?></div>
    <div class="f-12 text-muted">Aktif: <?= number_format($totals['users_active']) ?></div>
  </div>
  <div class="card-glow card">
    <div class="text-secondary f-12">WD Pending</div>
    <div class="text-mono fw-800" style="font-size:1.6rem;color:<?= $totals['pending_wd'] > 0 ? 'var(--warning)' : 'var(--text-primary)' ?>;"><?= number_format($totals['pending_wd']) ?></div>
    <div class="f-12 text-muted"><a href="<?= e(url('/admin/withdrawals.php')) ?>">Proses sekarang →</a></div>
  </div>
  <div class="card-glow card">
    <div class="text-secondary f-12">Paket Aktif</div>
    <div class="text-mono fw-800" style="font-size:1.6rem;color:var(--accent-gold);"><?= number_format($totals['active_packages']) ?></div>
  </div>
</div>

<h3 class="mt-16">Aktivitas Hari Ini</h3>
<div class="admin-grid admin-grid-3">
  <div class="card">
    <div class="text-secondary f-12">Pembelian Hari Ini</div>
    <div class="text-mono fw-800 text-cyan" style="font-size:1.2rem;"><?= format_rp($totals['today_purchase']) ?></div>
  </div>
  <div class="card">
    <div class="text-secondary f-12">Profit Klaim Hari Ini</div>
    <div class="text-mono fw-800 text-cyan" style="font-size:1.2rem;"><?= format_rp($totals['today_profit']) ?></div>
  </div>
  <div class="card">
    <div class="text-secondary f-12">WD Disetujui Hari Ini</div>
    <div class="text-mono fw-800 text-cyan" style="font-size:1.2rem;"><?= format_rp($totals['today_wd']) ?></div>
  </div>
</div>

<h3 class="mt-16">Saldo Sistem</h3>
<div class="admin-grid">
  <div class="card">
    <div class="text-secondary f-12">Total Saldo Utama (semua user)</div>
    <div class="text-mono fw-800" style="font-size:1.4rem;"><?= format_rp($totals['total_balance']) ?></div>
  </div>
  <div class="card">
    <div class="text-secondary f-12">Total Saldo Bonus (semua user)</div>
    <div class="text-mono fw-800" style="font-size:1.4rem;"><?= format_rp($totals['total_bonus']) ?></div>
  </div>
</div>

<h3 class="mt-16">Member Terbaru</h3>
<div class="card">
  <?php foreach ($recentMembers as $m): ?>
    <div class="list-item">
      <div class="li-thumb"><svg class="icon text-cyan" width="20" height="20"><use href="<?= e(asset_url('assets/img/icons/icons.svg')) ?>#icon-user"/></svg></div>
      <div class="li-body">
        <div class="li-title"><?= e($m['username']) ?> <span class="vip-badge vip-<?= (int)$m['vip_level'] ?>">VIP <?= (int)$m['vip_level'] ?></span></div>
        <div class="li-sub"><?= e(time_humanize($m['created_at'])) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($recentMembers)): ?><div class="text-center text-secondary">Belum ada member</div><?php endif; ?>
</div>

<h3 class="mt-16">Penarikan Pending</h3>
<div class="card">
  <?php if (empty($recentWd)): ?>
    <div class="text-center text-secondary">Tidak ada penarikan pending</div>
  <?php else: ?>
    <?php foreach ($recentWd as $w): ?>
      <div class="list-item">
        <div class="li-thumb"><svg class="icon text-warning" width="20" height="20"><use href="<?= e(asset_url('assets/img/icons/icons.svg')) ?>#icon-wallet"/></svg></div>
        <div class="li-body">
          <div class="li-title"><?= e($w['username']) ?> - <?= format_rp((float)$w['amount']) ?></div>
          <div class="li-sub"><?= e($w['bank_name']) ?> &middot; <?= e(time_humanize($w['created_at'])) ?></div>
        </div>
        <a href="<?= e(url('/admin/withdrawals.php?id=' . (int)$w['id'])) ?>" class="btn btn-primary btn-sm" style="width:auto;padding:0 14px;">Proses</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php admin_render_footer(); ?>
