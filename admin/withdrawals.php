<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $wdId = (int)($_POST['wd_id'] ?? 0);
    $action = clean_input($_POST['action'] ?? '');
    $note = clean_input($_POST['note'] ?? '');

    $w = db_fetch("SELECT * FROM withdrawals WHERE id = ? FOR UPDATE", 'i', [$wdId]);
    if (!$w || $w['status'] !== 'pending') {
        $err = 'Penarikan tidak ditemukan atau sudah diproses';
    } else {
        $db = DB::getInstance();
        $db->begin_transaction();
        try {
            if ($action === 'approve') {
                db_execute(
                    "UPDATE withdrawals SET status = 'approved', admin_id = ?, admin_note = ?, processed_at = NOW() WHERE id = ?",
                    'isi', [(int)$admin['id'], $note, $wdId]
                );
                db_execute("UPDATE user_wallets SET total_withdraw = total_withdraw + ? WHERE user_id = ?",
                    'di', [(float)$w['amount'], (int)$w['user_id']]);
                admin_log((int)$admin['id'], 'approve_withdraw', 'withdrawal', $wdId, 'Approve WD ' . format_rp((float)$w['amount']));
                notif_push((int)$w['user_id'], 'Penarikan Disetujui',
                    'Penarikan Anda sebesar ' . format_rp((float)$w['amount']) . ' telah disetujui dan akan ditransfer ke rekening Anda.',
                    'success', '/pages/history.php?type=withdraw');
                $msg = 'Penarikan disetujui';
            } elseif ($action === 'reject') {
                db_execute(
                    "UPDATE withdrawals SET status = 'rejected', admin_id = ?, admin_note = ?, processed_at = NOW() WHERE id = ?",
                    'isi', [(int)$admin['id'], $note, $wdId]
                );
                // Refund balance
                wallet_credit((int)$w['user_id'], 'balance', (float)$w['amount'], TX_WITHDRAW_REFUND, [
                    'reference_type' => 'withdrawal',
                    'reference_id' => $wdId,
                    'admin_id' => (int)$admin['id'],
                    'description' => 'Pengembalian dana - WD ditolak: ' . $note,
                ]);
                tx_record((int)$w['user_id'], TX_WITHDRAW_REFUND, (float)$w['amount'], 'withdrawal', $wdId,
                    'Pengembalian penarikan ditolak');
                admin_log((int)$admin['id'], 'reject_withdraw', 'withdrawal', $wdId, 'Reject WD - ' . $note);
                notif_push((int)$w['user_id'], 'Penarikan Ditolak',
                    'Penarikan Anda ditolak. Dana telah dikembalikan ke saldo. Alasan: ' . ($note ?: '-'),
                    'warning', '/pages/history.php?type=withdraw');
                $msg = 'Penarikan ditolak, dana dikembalikan';
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            $err = $e->getMessage();
        }
    }
}

$status = clean_input($_GET['status'] ?? 'pending');
$status = in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : 'pending';

$rows = db_fetch_all(
    "SELECT w.*, u.username, u.phone FROM withdrawals w
     JOIN users u ON u.id = w.user_id
     WHERE w.status = ? ORDER BY w.id DESC LIMIT 100",
    's', [$status]
);

admin_render_header('Penarikan', 'withdrawals');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);border-color:rgba(45,216,129,.3);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
<?php if ($err): ?><div class="card" style="background:rgba(255,77,109,.08);border-color:rgba(255,77,109,.3);"><div class="text-danger"><?= e($err) ?></div></div><?php endif; ?>

<div class="tabs">
  <a href="?status=pending" class="tab <?= $status==='pending'?'active':'' ?>">Pending</a>
  <a href="?status=approved" class="tab <?= $status==='approved'?'active':'' ?>">Disetujui</a>
  <a href="?status=rejected" class="tab <?= $status==='rejected'?'active':'' ?>">Ditolak</a>
</div>

<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr>
      <th>ID</th><th>User</th><th>Nominal</th><th>Fee</th><th>Net</th><th>Bank</th><th>VIP</th><th>Tanggal</th><th>Aksi</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $w): ?>
      <tr>
        <td>#<?= (int)$w['id'] ?></td>
        <td>
          <div class="fw-700"><?= e($w['username']) ?></div>
          <div class="text-muted f-12"><?= e($w['phone']) ?></div>
        </td>
        <td class="text-mono fw-700"><?= format_rp((float)$w['amount']) ?></td>
        <td class="text-mono text-danger">- <?= format_rp((float)$w['fee']) ?></td>
        <td class="text-mono text-cyan fw-700"><?= format_rp((float)$w['net_amount']) ?></td>
        <td>
          <div class="fw-700"><?= e($w['bank_name']) ?></div>
          <div class="text-mono f-12"><?= e($w['account_number']) ?></div>
          <div class="f-12"><?= e($w['account_name']) ?></div>
        </td>
        <td><span class="vip-badge vip-<?= (int)$w['vip_level'] ?>">VIP <?= (int)$w['vip_level'] ?></span></td>
        <td class="f-12"><?= e(date_id($w['created_at'], true)) ?></td>
        <td class="col-actions">
          <?php if ($status === 'pending'): ?>
          <form method="post" action="" style="margin-bottom:6px;">
            <?= csrf_field() ?>
            <input type="hidden" name="wd_id" value="<?= (int)$w['id'] ?>">
            <input type="hidden" name="action" value="approve">
            <input type="text" name="note" placeholder="Catatan (opsional)" class="form-control" style="min-height:32px;font-size:12px;margin-bottom:4px;">
            <button class="btn btn-success btn-sm" data-confirm="Setujui penarikan ini? Pastikan sudah ditransfer." style="width:100%;padding:0 12px;font-size:12px;">Setujui</button>
          </form>
          <form method="post" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="wd_id" value="<?= (int)$w['id'] ?>">
            <input type="hidden" name="action" value="reject">
            <input type="text" name="note" placeholder="Alasan tolak" class="form-control" style="min-height:32px;font-size:12px;margin-bottom:4px;" required>
            <button class="btn btn-danger btn-sm" data-confirm="Tolak penarikan? Saldo akan dikembalikan." style="width:100%;padding:0 12px;font-size:12px;">Tolak</button>
          </form>
          <?php else: ?>
            <div class="f-12 text-muted">
              Diproses: <?= e(date_id($w['processed_at'], true)) ?><br>
              Catatan: <?= e($w['admin_note'] ?: '-') ?>
            </div>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?><tr><td colspan="9" class="text-center text-secondary" style="padding:20px;">Tidak ada penarikan</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
