<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $popups = $_POST['popup'] ?? [];
    foreach ($popups as $key => $data) {
        $key = preg_replace('/[^a-z0-9_]/', '', strtolower($key));
        if (!$key) continue;
        $enabled = isset($data['enabled']) ? 1 : 0;
        $title = clean_input($data['title'] ?? '');
        $message = clean_input($data['message'] ?? '');
        $type = in_array($data['type'] ?? 'info', ['success', 'error', 'warning', 'info'], true) ? $data['type'] : 'info';
        $btnText = clean_input($data['button_text'] ?? '');
        $btnLink = clean_input($data['button_link'] ?? '');
        $mode = in_array($data['display_mode'] ?? 'once_session', ['always', 'once_session', 'once_day'], true) ? $data['display_mode'] : 'once_session';
        db_execute(
            "INSERT INTO popup_settings (popup_key, enabled, title, message, type, button_text, button_link, display_mode)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE enabled=VALUES(enabled), title=VALUES(title), message=VALUES(message), type=VALUES(type), button_text=VALUES(button_text), button_link=VALUES(button_link), display_mode=VALUES(display_mode)",
            'sissssss',
            [$key, $enabled, $title, $message, $type, $btnText, $btnLink, $mode]
        );
    }
    admin_log((int)$admin['id'], 'update_popup_settings', 'popup_settings', null, '');
    $msg = 'Popup settings disimpan';
}

$popups = db_fetch_all("SELECT * FROM popup_settings ORDER BY id ASC");
admin_render_header('Popup Settings', 'popup');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
<form method="post" action="">
<?= csrf_field() ?>
<?php foreach ($popups as $p): ?>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <h3 style="margin:0;"><span class="text-mono text-cyan"><?= e($p['popup_key']) ?></span></h3>
      <label style="display:flex;align-items:center;gap:6px;font-size:13px;">
        <input type="checkbox" name="popup[<?= e($p['popup_key']) ?>][enabled]" value="1" <?= $p['enabled'] ? 'checked' : '' ?>> Aktif
      </label>
    </div>
    <div class="form-group"><label class="form-label">Judul</label><input type="text" name="popup[<?= e($p['popup_key']) ?>][title]" class="form-control" value="<?= e($p['title']) ?>"></div>
    <div class="form-group"><label class="form-label">Pesan</label><textarea name="popup[<?= e($p['popup_key']) ?>][message]" class="form-control" rows="3"><?= e($p['message']) ?></textarea></div>
    <div class="admin-grid">
      <div class="form-group"><label class="form-label">Tipe</label>
        <select name="popup[<?= e($p['popup_key']) ?>][type]" class="form-control">
          <?php foreach (['info','success','warning','error'] as $t): ?>
            <option value="<?= $t ?>" <?= $p['type']===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Mode</label>
        <select name="popup[<?= e($p['popup_key']) ?>][display_mode]" class="form-control">
          <?php foreach (['always','once_session','once_day'] as $m): ?>
            <option value="<?= $m ?>" <?= $p['display_mode']===$m?'selected':'' ?>><?= $m ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Teks Tombol</label><input type="text" name="popup[<?= e($p['popup_key']) ?>][button_text]" class="form-control" value="<?= e($p['button_text']) ?>"></div>
      <div class="form-group"><label class="form-label">Link Tombol</label><input type="url" name="popup[<?= e($p['popup_key']) ?>][button_link]" class="form-control" value="<?= e($p['button_link']) ?>"></div>
    </div>
  </div>
<?php endforeach; ?>
<button class="btn btn-primary btn-block">Simpan Semua</button>
</form>
<?php admin_render_footer(); ?>
