<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'create') {
        $count = max(1, min(50, (int)($_POST['count'] ?? 1)));
        $targetVip = max(1, min(3, (int)$_POST['target_vip']));
        $maxUses = max(1, (int)($_POST['max_uses'] ?? 1));
        $expiresAt = clean_input($_POST['expires_at'] ?? '');
        $expiresAt = $expiresAt ? date('Y-m-d H:i:s', strtotime($expiresAt)) : null;
        $created = [];
        for ($i = 0; $i < $count; $i++) {
            do {
                $code = 'VIP' . $targetVip . '-' . strtoupper(bin2hex(random_bytes(4)));
                $exists = db_fetch("SELECT id FROM vip_codes WHERE code = ?", 's', [$code]);
            } while ($exists);
            db_execute(
                "INSERT INTO vip_codes (code, target_vip_level, max_uses, expires_at, created_by) VALUES (?, ?, ?, ?, ?)",
                'siisi',
                [$code, $targetVip, $maxUses, $expiresAt, (int)$admin['id']]
            );
            $created[] = $code;
        }
        admin_log((int)$admin['id'], 'create_vip_codes', 'vip_codes', null, "Created {$count} codes for VIP {$targetVip}");
        $msg = "Kode dibuat ({$count}): " . implode(', ', array_map('htmlspecialchars', $created));
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        db_execute("UPDATE vip_codes SET status='inactive' WHERE id=?", 'i', [$id]);
        $msg = 'Kode dinonaktifkan';
    }
}

$codes = db_fetch_all("SELECT * FROM vip_codes ORDER BY id DESC LIMIT 100");
admin_render_header('Kode VIP', 'vip_codes');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= $msg /* allow safe HTML */ ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title">Generate Kode VIP</h3>
  <p class="text-secondary f-13">Kode random untuk upgrade VIP user tanpa harus topup.</p>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div class="admin-grid">
      <div class="form-group">
        <label class="form-label">Target VIP</label>
        <select name="target_vip" class="form-control" required>
          <option value="1">VIP 1</option>
          <option value="2">VIP 2</option>
          <option value="3">VIP 3</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Jumlah Kode</label>
        <input type="number" name="count" class="form-control" min="1" max="50" value="1" required>
      </div>
      <div class="form-group">
        <label class="form-label">Max Pakai per Kode</label>
        <input type="number" name="max_uses" class="form-control" min="1" value="1" required>
      </div>
      <div class="form-group">
        <label class="form-label">Expired (kosong = tidak expired)</label>
        <input type="datetime-local" name="expires_at" class="form-control">
      </div>
    </div>
    <button class="btn btn-primary btn-block">Generate</button>
  </form>
</div>

<h3 class="mt-16">Daftar Kode</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Kode</th><th>Target VIP</th><th>Pakai</th><th>Expired</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($codes as $c): ?>
      <tr>
        <td class="text-mono fw-700 text-cyan"><?= e($c['code']) ?></td>
        <td><span class="vip-badge vip-<?= (int)$c['target_vip_level'] ?>">VIP <?= (int)$c['target_vip_level'] ?></span></td>
        <td><?= (int)$c['used_count'] ?>/<?= (int)$c['max_uses'] ?></td>
        <td class="f-12"><?= e(date_id($c['expires_at'])) ?></td>
        <td><span class="pill pill-<?= $c['status']==='active'?'success':'muted' ?>"><?= e($c['status']) ?></span></td>
        <td>
          <form method="post" action="" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button class="btn btn-danger btn-sm" data-confirm="Nonaktifkan kode?" style="width:auto;padding:0 12px;">×</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
