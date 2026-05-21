<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'manual_paid' && $id > 0) {
        $r = topup_mark_paid($id);
        $msg = $r['ok'] ? 'Topup ditandai paid' : ('Gagal: ' . $r['message']);
    } elseif ($action === 'force_check' && $id > 0) {
        $t = db_fetch("SELECT user_id FROM topups WHERE id = ?", 'i', [$id]);
        if ($t) {
            $r = topup_check_status($id, (int)$t['user_id']);
            $msg = 'Status: ' . ($r['status'] ?? 'unknown');
        }
    } elseif ($action === 'cancel' && $id > 0) {
        db_execute("UPDATE topups SET status = 'cancelled', cancelled_at = NOW() WHERE id = ?", 'i', [$id]);
        $msg = 'Topup dibatalkan';
    }
}

$status = clean_input($_GET['status'] ?? 'all');
$where = $status === 'all' ? '1=1' : 'status = ?';
$types = $status === 'all' ? '' : 's';
$params = $status === 'all' ? [] : [$status];

$rows = db_fetch_all("SELECT t.*, u.username FROM topups t LEFT JOIN users u ON u.id = t.user_id WHERE {$where} ORDER BY t.id DESC LIMIT 100", $types, $params);

admin_render_header('Topups', 'topups');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(0,212,255,.08);"><div class="text-cyan"><?= e($msg) ?></div></div><?php endif; ?>

<div class="tabs">
  <a href="?status=all" class="tab <?= $status==='all'?'active':'' ?>">Semua</a>
  <a href="?status=pending" class="tab <?= $status==='pending'?'active':'' ?>">Pending</a>
  <a href="?status=paid" class="tab <?= $status==='paid'?'active':'' ?>">Paid</a>
  <a href="?status=expired" class="tab <?= $status==='expired'?'active':'' ?>">Expired</a>
  <a href="?status=cancelled" class="tab <?= $status==='cancelled'?'active':'' ?>">Cancelled</a>
</div>

<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>ID</th><th>Ref</th><th>User</th><th>Amount</th><th>Total</th><th>Bonus</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $t): ?>
      <tr>
        <td>#<?= (int)$t['id'] ?></td>
        <td class="text-mono f-12"><?= e($t['ref_code']) ?></td>
        <td><?= e($t['username']) ?></td>
        <td class="text-mono"><?= format_rp((float)$t['amount']) ?></td>
        <td class="text-mono fw-700 text-cyan"><?= format_rp((float)$t['total_amount']) ?></td>
        <td class="text-mono"><?= (float)$t['bonus_amount'] > 0 ? '+' . format_rp((float)$t['bonus_amount']) : '-' ?></td>
        <td><span class="pill pill-<?= ($t['status']==='paid'?'success':($t['status']==='pending'?'info':'muted')) ?>"><?= e($t['status']) ?></span></td>
        <td class="f-12"><?= e(date_id($t['created_at'], true)) ?></td>
        <td class="col-actions">
          <?php if ($t['status']==='pending'): ?>
          <form method="post" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="force_check"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-outline btn-sm" style="width:auto;padding:0 10px;">Cek</button></form>
          <form method="post" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="manual_paid"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-success btn-sm" data-confirm="Tandai paid manual? Saldo akan dicredit." style="width:auto;padding:0 10px;">Paid</button></form>
          <form method="post" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-danger btn-sm" data-confirm="Batalkan topup ini?" style="width:auto;padding:0 10px;">Batal</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?><tr><td colspan="9" class="text-center text-secondary" style="padding:20px;">Belum ada topup</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
