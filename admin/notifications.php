<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $title = clean_input($_POST['title'] ?? '');
    $message = clean_input($_POST['message'] ?? '');
    $type = in_array(($_POST['type'] ?? 'info'), ['info','success','warning','error'], true) ? $_POST['type'] : 'info';
    $link = clean_input($_POST['link'] ?? '');
    $target = clean_input($_POST['target'] ?? 'broadcast');
    if ($title && $message) {
        if ($target === 'broadcast') {
            notif_broadcast($title, $message, $type, $link ?: null);
            $msg = 'Notifikasi broadcast terkirim ke semua user';
        } else {
            $userId = (int)($_POST['user_id'] ?? 0);
            if ($userId > 0) {
                notif_push($userId, $title, $message, $type, $link ?: null);
                $msg = 'Notifikasi terkirim ke user #' . $userId;
            }
        }
        admin_log((int)$admin['id'], 'send_notification', null, null, $title);
    }
}

$recent = db_fetch_all("SELECT * FROM notifications ORDER BY id DESC LIMIT 30");
admin_render_header('Notifikasi', 'notif');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title">Kirim Notifikasi</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label">Target</label>
      <select name="target" class="form-control" id="targetSel">
        <option value="broadcast">Broadcast (semua user)</option>
        <option value="user">User Spesifik (by ID)</option>
      </select>
    </div>
    <div class="form-group" id="userIdField" style="display:none;">
      <label class="form-label">User ID</label>
      <input type="number" name="user_id" class="form-control">
    </div>
    <div class="form-group"><label class="form-label">Judul</label><input type="text" name="title" class="form-control" required></div>
    <div class="form-group"><label class="form-label">Pesan</label><textarea name="message" class="form-control" rows="3" required></textarea></div>
    <div class="admin-grid">
      <div class="form-group">
        <label class="form-label">Tipe</label>
        <select name="type" class="form-control">
          <option value="info">Info</option><option value="success">Success</option><option value="warning">Warning</option><option value="error">Error</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Link (opsional)</label><input type="text" name="link" class="form-control" placeholder="/pages/dashboard.php"></div>
    </div>
    <button class="btn btn-primary btn-block">Kirim</button>
  </form>
</div>

<script>
document.getElementById('targetSel').addEventListener('change', function () {
  document.getElementById('userIdField').style.display = this.value === 'user' ? 'block' : 'none';
});
</script>

<h3 class="mt-16">Notifikasi Terkirim Terbaru</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Tanggal</th><th>Target</th><th>Judul</th><th>Tipe</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $n): ?>
      <tr>
        <td class="f-12"><?= e(date_id($n['created_at'], true)) ?></td>
        <td><?= $n['is_broadcast'] ? 'Broadcast' : 'User #' . (int)$n['user_id'] ?></td>
        <td><?= e($n['title']) ?></td>
        <td><span class="pill pill-info"><?= e($n['type']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
