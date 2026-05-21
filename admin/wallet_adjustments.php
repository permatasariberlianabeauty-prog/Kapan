<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $userId = (int)($_POST['user_id'] ?? 0);
    $walletType = clean_input($_POST['wallet_type'] ?? '');
    $action = clean_input($_POST['action'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $reason = clean_input($_POST['reason'] ?? '');
    $countAsTopup = isset($_POST['count_as_topup']) ? 1 : 0;

    if ($userId <= 0) {
        $err = 'User tidak dipilih';
    } elseif (!in_array($walletType, ['balance', 'bonus_balance'], true)) {
        $err = 'Jenis saldo tidak valid';
    } elseif (!in_array($action, ['add', 'deduct'], true)) {
        $err = 'Aksi tidak valid';
    } elseif ($amount <= 0) {
        $err = 'Nominal harus > 0';
    } elseif ($reason === '') {
        $err = 'Alasan wajib diisi';
    } else {
        $u = db_fetch("SELECT * FROM users WHERE id = ?", 'i', [$userId]);
        if (!$u) {
            $err = 'User tidak ditemukan';
        } else {
            $w = wallet_get($userId);
            $before = (float)$w[$walletType];
            $db = DB::getInstance();
            $db->begin_transaction();
            try {
                if ($action === 'add') {
                    wallet_credit($userId, $walletType, $amount, TX_ADMIN_ADD, [
                        'reference_type' => 'wallet_adjustment',
                        'admin_id' => (int)$admin['id'],
                        'description' => 'Koreksi admin: ' . $reason,
                    ]);
                    $after = $before + $amount;
                    if ($countAsTopup && $walletType === 'balance') {
                        vip_add_topup($userId, $amount);
                    }
                    tx_record($userId, TX_ADMIN_ADD, $amount, 'wallet_adjustment', null, 'Koreksi admin (+): ' . $reason);
                } else {
                    if ($before < $amount) {
                        throw new RuntimeException('Saldo tidak mencukupi untuk dikurangi');
                    }
                    wallet_debit($userId, $walletType, $amount, TX_ADMIN_DEDUCT, [
                        'reference_type' => 'wallet_adjustment',
                        'admin_id' => (int)$admin['id'],
                        'description' => 'Koreksi admin: ' . $reason,
                    ]);
                    $after = $before - $amount;
                    tx_record($userId, TX_ADMIN_DEDUCT, $amount, 'wallet_adjustment', null, 'Koreksi admin (-): ' . $reason);
                }

                db_execute(
                    "INSERT INTO wallet_adjustments (user_id, admin_id, wallet_type, action, amount, balance_before, balance_after, reason, count_as_topup, ip_address)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    'iissdddsis',
                    [$userId, (int)$admin['id'], $walletType, $action, $amount, $before, $after, $reason, $countAsTopup, client_ip()]
                );

                admin_log((int)$admin['id'], 'wallet_adjust', 'user', $userId,
                    sprintf('%s %s %s pada user %s. Alasan: %s',
                        $action === 'add' ? '+' : '-',
                        format_rp($amount),
                        $walletType,
                        $u['username'],
                        $reason));

                notif_push($userId, 'Koreksi Saldo',
                    ($action === 'add' ? 'Saldo Anda ditambah ' : 'Saldo Anda dikurangi ') . format_rp($amount) . ' (' . $walletType . '). Alasan: ' . $reason,
                    'info', '/pages/history.php');

                $db->commit();
                $msg = 'Koreksi saldo berhasil. Saldo ' . $walletType . ' user ' . $u['username'] . ' kini ' . format_rp($after);
            } catch (Throwable $e) {
                $db->rollback();
                $err = $e->getMessage();
            }
        }
    }
}

$preselectUser = (int)($_GET['user'] ?? 0);
$preUser = $preselectUser ? db_fetch("SELECT u.*, w.balance, w.bonus_balance FROM users u LEFT JOIN user_wallets w ON w.user_id = u.id WHERE u.id = ?", 'i', [$preselectUser]) : null;

$recent = db_fetch_all(
    "SELECT wa.*, u.username, a.username AS admin_username
     FROM wallet_adjustments wa
     JOIN users u ON u.id = wa.user_id
     LEFT JOIN admin_users a ON a.id = wa.admin_id
     ORDER BY wa.id DESC LIMIT 30"
);

admin_render_header('Koreksi Saldo', 'wallet_adj');
?>

<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);border-color:rgba(45,216,129,.3);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
<?php if ($err): ?><div class="card" style="background:rgba(255,77,109,.08);border-color:rgba(255,77,109,.3);"><div class="text-danger"><?= e($err) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title">Tambah / Kurangi Saldo User</h3>
  <p class="text-secondary f-13 mb-12">Gunakan fitur ini untuk topup manual atau koreksi saldo. Semua aktivitas tercatat di ledger &amp; admin logs.</p>
  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label">Cari User (ketik username/email/HP)</label>
      <input type="text" id="userSearch" class="form-control" placeholder="Cari user..." value="<?= e($preUser['username'] ?? '') ?>" autocomplete="off">
      <input type="hidden" name="user_id" id="userIdInput" value="<?= (int)$preselectUser ?>">
      <div id="userSearchResult" style="background:var(--bg-elev-2);border-radius:10px;margin-top:6px;display:none;max-height:200px;overflow:auto;"></div>
      <?php if ($preUser): ?>
        <div class="form-hint">Saldo saat ini: balance <?= format_rp((float)$preUser['balance']) ?> &middot; bonus <?= format_rp((float)$preUser['bonus_balance']) ?></div>
      <?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label">Jenis Saldo</label>
      <select name="wallet_type" class="form-control" required>
        <option value="balance">Saldo Utama (balance)</option>
        <option value="bonus_balance">Saldo Bonus (bonus_balance)</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">Aksi</label>
      <select name="action" class="form-control" required>
        <option value="add">Tambah</option>
        <option value="deduct">Kurangi</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">Nominal (Rp)</label>
      <input type="number" name="amount" class="form-control text-mono" min="1" step="1" required>
    </div>
    <div class="form-group">
      <label class="form-label">Alasan</label>
      <textarea name="reason" class="form-control" required maxlength="255" placeholder="Wajib diisi: contoh 'Topup manual via BCA tgl 20 Mei', 'Koreksi karena salah klaim', dst"></textarea>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;">
        <input type="checkbox" name="count_as_topup" value="1" checked>
        <span>Hitung sebagai isi ulang (untuk perhitungan VIP)</span>
      </label>
      <div class="form-hint">Hanya berlaku jika menambah saldo utama. VIP user akan auto-recalculate.</div>
    </div>
    <button type="submit" class="btn btn-primary btn-block" data-confirm="Konfirmasi koreksi saldo user?">Submit Koreksi</button>
  </form>
</div>

<script>
const searchInp = document.getElementById('userSearch');
const result = document.getElementById('userSearchResult');
const idInp = document.getElementById('userIdInput');
let timer;
searchInp.addEventListener('input', function () {
  clearTimeout(timer);
  const q = this.value.trim();
  if (q.length < 2) { result.style.display = 'none'; idInp.value = ''; return; }
  timer = setTimeout(async () => {
    const r = await fetch('<?= e(url('/admin/members.php?search=')) ?>' + encodeURIComponent(q), { credentials: 'same-origin' });
  }, 300);
});
</script>

<h3 class="mt-16">Riwayat Koreksi (30 terbaru)</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Tanggal</th><th>User</th><th>Jenis</th><th>Aksi</th><th>Nominal</th><th>Sebelum</th><th>Sesudah</th><th>Alasan</th><th>Admin</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $a): ?>
      <tr>
        <td class="f-12"><?= e(date_id($a['created_at'], true)) ?></td>
        <td><?= e($a['username']) ?></td>
        <td><?= e($a['wallet_type']) ?></td>
        <td><span class="pill pill-<?= $a['action']==='add'?'success':'danger' ?>"><?= e($a['action']) ?></span></td>
        <td class="text-mono fw-700"><?= format_rp((float)$a['amount']) ?></td>
        <td class="text-mono"><?= format_rp((float)$a['balance_before']) ?></td>
        <td class="text-mono"><?= format_rp((float)$a['balance_after']) ?></td>
        <td class="f-12"><?= e($a['reason']) ?></td>
        <td><?= e($a['admin_username'] ?? '-') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($recent)): ?><tr><td colspan="9" class="text-center text-secondary" style="padding:20px;">Belum ada riwayat</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
