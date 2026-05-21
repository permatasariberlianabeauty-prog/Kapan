<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();

// CSV export handler
if (($_GET['export'] ?? '') !== '') {
    $type = $_GET['export'];
    $from = clean_input($_GET['from'] ?? date('Y-m-01'));
    $to = clean_input($_GET['to'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="noxara-' . $type . '-' . $from . '-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF"); // BOM for Excel UTF-8

    if ($type === 'transactions') {
        fputcsv($out, ['ID', 'User ID', 'Tipe', 'Nominal', 'Status', 'Description', 'Created']);
        $rows = db_fetch_all("SELECT * FROM transactions WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY id ASC",
            'ss', [$from, $to]);
        foreach ($rows as $r) fputcsv($out, [$r['id'], $r['user_id'], $r['type'], $r['amount'], $r['status'], $r['description'], $r['created_at']]);
    } elseif ($type === 'withdrawals') {
        fputcsv($out, ['ID', 'User', 'Nominal', 'Fee', 'Net', 'Bank', 'Rekening', 'Atas Nama', 'Status', 'Created']);
        $rows = db_fetch_all("SELECT w.*, u.username FROM withdrawals w JOIN users u ON u.id = w.user_id WHERE DATE(w.created_at) BETWEEN ? AND ? ORDER BY w.id ASC",
            'ss', [$from, $to]);
        foreach ($rows as $r) fputcsv($out, [$r['id'], $r['username'], $r['amount'], $r['fee'], $r['net_amount'], $r['bank_name'], $r['account_number'], $r['account_name'], $r['status'], $r['created_at']]);
    } elseif ($type === 'users') {
        fputcsv($out, ['ID', 'Username', 'Email', 'Phone', 'VIP', 'Total Topup', 'Total Purchase', 'Status', 'Created']);
        $rows = db_fetch_all("SELECT * FROM users WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY id ASC",
            'ss', [$from, $to]);
        foreach ($rows as $r) fputcsv($out, [$r['id'], $r['username'], $r['email'], $r['phone'], $r['vip_level'], $r['total_topup'], $r['total_purchase'], $r['status'], $r['created_at']]);
    } elseif ($type === 'ledger') {
        fputcsv($out, ['ID', 'User', 'Wallet', 'Type', 'Direction', 'Amount', 'Before', 'After', 'Description', 'Created']);
        $rows = db_fetch_all("SELECT * FROM transaction_ledger WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY id ASC",
            'ss', [$from, $to]);
        foreach ($rows as $r) fputcsv($out, [$r['id'], $r['user_id'], $r['wallet_type'], $r['transaction_type'], $r['direction'], $r['amount'], $r['balance_before'], $r['balance_after'], $r['description'], $r['created_at']]);
    }
    admin_log((int)$admin['id'], 'export_report', 'report', null, "Export {$type} {$from} to {$to}");
    exit;
}

$from = clean_input($_GET['from'] ?? date('Y-m-01'));
$to = clean_input($_GET['to'] ?? date('Y-m-d'));

$stats = [
    'register' => (int)(db_fetch("SELECT COUNT(*) AS c FROM users WHERE DATE(created_at) BETWEEN ? AND ?", 'ss', [$from, $to])['c'] ?? 0),
    'purchase' => (float)(db_fetch("SELECT COALESCE(SUM(amount),0) AS s FROM transactions WHERE type='purchase' AND DATE(created_at) BETWEEN ? AND ?", 'ss', [$from, $to])['s'] ?? 0),
    'profit' => (float)(db_fetch("SELECT COALESCE(SUM(amount),0) AS s FROM mining_logs WHERE claim_date BETWEEN ? AND ?", 'ss', [$from, $to])['s'] ?? 0),
    'wd_approved' => (float)(db_fetch("SELECT COALESCE(SUM(net_amount),0) AS s FROM withdrawals WHERE status='approved' AND DATE(processed_at) BETWEEN ? AND ?", 'ss', [$from, $to])['s'] ?? 0),
    'wd_pending' => (int)(db_fetch("SELECT COUNT(*) AS c FROM withdrawals WHERE status='pending'")['c'] ?? 0),
    'commission' => (float)(db_fetch("SELECT COALESCE(SUM(amount),0) AS s FROM commissions WHERE DATE(created_at) BETWEEN ? AND ?", 'ss', [$from, $to])['s'] ?? 0),
];

admin_render_header('Laporan', 'reports');
?>
<form method="get" action="" class="card" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end;">
  <div class="form-group" style="margin:0;flex:1;min-width:140px;">
    <label class="form-label">Dari</label>
    <input type="date" name="from" class="form-control" value="<?= e($from) ?>" required>
  </div>
  <div class="form-group" style="margin:0;flex:1;min-width:140px;">
    <label class="form-label">Sampai</label>
    <input type="date" name="to" class="form-control" value="<?= e($to) ?>" required>
  </div>
  <button class="btn btn-primary btn-sm" style="width:auto;padding:0 18px;">Filter</button>
</form>

<div class="admin-grid admin-grid-3">
  <div class="card">
    <div class="text-muted f-12">Member Baru</div>
    <div class="text-mono fw-800" style="font-size:1.4rem;color:var(--accent-cyan);"><?= number_format($stats['register']) ?></div>
  </div>
  <div class="card">
    <div class="text-muted f-12">Total Pembelian</div>
    <div class="text-mono fw-800" style="font-size:1.2rem;color:var(--accent-cyan);"><?= format_rp($stats['purchase']) ?></div>
  </div>
  <div class="card">
    <div class="text-muted f-12">Total Profit Diklaim</div>
    <div class="text-mono fw-800" style="font-size:1.2rem;color:var(--success);"><?= format_rp($stats['profit']) ?></div>
  </div>
  <div class="card">
    <div class="text-muted f-12">WD Disetujui</div>
    <div class="text-mono fw-800" style="font-size:1.2rem;color:var(--warning);"><?= format_rp($stats['wd_approved']) ?></div>
  </div>
  <div class="card">
    <div class="text-muted f-12">WD Pending</div>
    <div class="text-mono fw-800" style="font-size:1.4rem;color:<?= $stats['wd_pending']>0?'var(--danger)':'var(--text-primary)' ?>;"><?= number_format($stats['wd_pending']) ?></div>
  </div>
  <div class="card">
    <div class="text-muted f-12">Komisi Dibayar</div>
    <div class="text-mono fw-800" style="font-size:1.2rem;color:#B084FF;"><?= format_rp($stats['commission']) ?></div>
  </div>
</div>

<h3 class="mt-16">Export CSV</h3>
<div class="admin-grid admin-grid-4">
  <a href="?export=users&from=<?= e($from) ?>&to=<?= e($to) ?>" class="btn btn-outline">Members CSV</a>
  <a href="?export=transactions&from=<?= e($from) ?>&to=<?= e($to) ?>" class="btn btn-outline">Transactions CSV</a>
  <a href="?export=withdrawals&from=<?= e($from) ?>&to=<?= e($to) ?>" class="btn btn-outline">Withdrawals CSV</a>
  <a href="?export=ledger&from=<?= e($from) ?>&to=<?= e($to) ?>" class="btn btn-outline">Ledger CSV</a>
</div>

<?php admin_render_footer(); ?>
