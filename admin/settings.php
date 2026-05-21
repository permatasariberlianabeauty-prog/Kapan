<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $sec = clean_input($_POST['_section'] ?? '');
    if ($sec === 'general' || $sec === 'auth' || $sec === 'withdraw' || $sec === 'stats' || $sec === 'upload') {
        $data = $_POST['settings'] ?? [];
        foreach ($data as $k => $v) {
            setting_set($k, is_array($v) ? json_encode($v) : (string)$v);
        }
        admin_log((int)$admin['id'], 'update_settings', 'settings', null, "Section: {$sec}");
        $msg = 'Pengaturan disimpan';
    } elseif ($sec === 'contact') {
        $row = db_fetch("SELECT id FROM contact_settings ORDER BY id ASC LIMIT 1");
        $whatsapp = clean_input($_POST['whatsapp_number'] ?? '');
        $group = clean_input($_POST['whatsapp_group'] ?? '');
        $tg = clean_input($_POST['telegram'] ?? '');
        $email = clean_input($_POST['email_support'] ?? '');
        $address = clean_input($_POST['address'] ?? '');
        if ($row) {
            db_execute(
                "UPDATE contact_settings SET whatsapp_number=?, whatsapp_group=?, telegram=?, email_support=?, address=? WHERE id=?",
                'sssssi', [$whatsapp, $group, $tg, $email, $address, (int)$row['id']]
            );
        } else {
            db_execute(
                "INSERT INTO contact_settings (whatsapp_number, whatsapp_group, telegram, email_support, address) VALUES (?, ?, ?, ?, ?)",
                'sssss', [$whatsapp, $group, $tg, $email, $address]
            );
        }
        admin_log((int)$admin['id'], 'update_contact_settings', null, null, '');
        $msg = 'Kontak diupdate';
    } elseif ($sec === 'marquee') {
        $row = db_fetch("SELECT id FROM marquee_settings ORDER BY id ASC LIMIT 1");
        $text = clean_input($_POST['marquee_text'] ?? '');
        $speed = max(10, (int)($_POST['marquee_speed'] ?? 50));
        $enabled = isset($_POST['marquee_enabled']) ? 1 : 0;
        if ($row) {
            db_execute("UPDATE marquee_settings SET text=?, speed=?, enabled=? WHERE id=?",
                'siii', [$text, $speed, $enabled, (int)$row['id']]);
        } else {
            db_execute("INSERT INTO marquee_settings (text, speed, enabled) VALUES (?, ?, ?)",
                'sii', [$text, $speed, $enabled]);
        }
        $msg = 'Marquee diupdate';
    }
}

$contact = contact_get() ?: [];
$marquee = marquee_get() ?: ['text' => '', 'speed' => 50, 'enabled' => 1];

admin_render_header('Pengaturan', 'settings');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title">Pengaturan Umum</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="_section" value="general">
    <div class="form-group"><label class="form-label">Nama Website</label><input type="text" name="settings[site_name]" class="form-control" value="<?= e(setting('site_name')) ?>"></div>
    <div class="form-group"><label class="form-label">Tagline</label><input type="text" name="settings[site_tagline]" class="form-control" value="<?= e(setting('site_tagline')) ?>"></div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;">
        <input type="checkbox" name="settings[maintenance_mode]" value="1" <?= setting('maintenance_mode')==='1'?'checked':'' ?>>
        <span>Maintenance Mode</span>
      </label>
    </div>
    <div class="form-group"><label class="form-label">Pesan Maintenance</label><textarea name="settings[maintenance_message]" class="form-control" rows="2"><?= e(setting('maintenance_message')) ?></textarea></div>
    <button class="btn btn-primary">Simpan</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Pengaturan Auth &amp; Bonus</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="_section" value="auth">
    <div class="form-group"><label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="settings[register_enabled]" value="1" <?= setting('register_enabled')==='1'?'checked':'' ?>><span>Pendaftaran Dibuka</span></label></div>
    <div class="form-group"><label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="settings[register_bonus_enabled]" value="1" <?= setting('register_bonus_enabled')==='1'?'checked':'' ?>><span>Bonus Registrasi Aktif</span></label></div>
    <div class="form-group"><label class="form-label">Nominal Bonus Registrasi (Rp)</label><input type="number" name="settings[register_bonus_amount]" class="form-control text-mono" value="<?= e(setting('register_bonus_amount')) ?>"></div>
    <div class="form-group">
      <label class="form-label">Bonus Masuk ke Saldo</label>
      <select name="settings[register_bonus_wallet]" class="form-control">
        <option value="bonus_balance" <?= setting('register_bonus_wallet')==='bonus_balance'?'selected':'' ?>>Saldo Bonus</option>
        <option value="balance" <?= setting('register_bonus_wallet')==='balance'?'selected':'' ?>>Saldo Utama</option>
      </select>
    </div>
    <div class="form-group"><label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="settings[referral_required_on_register]" value="1" <?= setting('referral_required_on_register')==='1'?'checked':'' ?>><span>Wajibkan Kode Referral saat Daftar</span></label></div>
    <button class="btn btn-primary">Simpan</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Pengaturan Penarikan</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="_section" value="withdraw">
    <div class="form-group"><label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="settings[withdraw_enabled]" value="1" <?= setting('withdraw_enabled')==='1'?'checked':'' ?>><span>Penarikan Aktif</span></label></div>
    <div class="admin-grid">
      <div class="form-group"><label class="form-label">Jam Buka (0-23)</label><input type="number" name="settings[withdraw_open_hour]" class="form-control" min="0" max="23" value="<?= e(setting('withdraw_open_hour')) ?>"></div>
      <div class="form-group"><label class="form-label">Jam Tutup (0-23)</label><input type="number" name="settings[withdraw_close_hour]" class="form-control" min="0" max="23" value="<?= e(setting('withdraw_close_hour')) ?>"></div>
      <div class="form-group"><label class="form-label">Lock setelah ganti PIN (jam)</label><input type="number" name="settings[withdraw_pin_change_lock_hours]" class="form-control" min="0" value="<?= e(setting('withdraw_pin_change_lock_hours')) ?>"></div>
      <div class="form-group"><label class="form-label">Max Pending per User</label><input type="number" name="settings[withdraw_max_pending_per_user]" class="form-control" min="1" value="<?= e(setting('withdraw_max_pending_per_user')) ?>"></div>
    </div>
    <button class="btn btn-primary">Simpan</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Statistik Hero (Landing)</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="_section" value="stats">
    <div class="admin-grid">
      <div class="form-group"><label class="form-label">Member Count</label><input type="number" name="settings[hero_member_count]" class="form-control" value="<?= e(setting('hero_member_count')) ?>"></div>
      <div class="form-group"><label class="form-label">Total Payout</label><input type="number" name="settings[hero_payout_total]" class="form-control" value="<?= e(setting('hero_payout_total')) ?>"></div>
      <div class="form-group"><label class="form-label">Rating</label><input type="text" name="settings[hero_rating]" class="form-control" value="<?= e(setting('hero_rating')) ?>"></div>
      <div class="form-group"><label class="form-label">Tahun</label><input type="text" name="settings[hero_year]" class="form-control" value="<?= e(setting('hero_year')) ?>"></div>
    </div>
    <button class="btn btn-primary">Simpan</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Kontak</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="_section" value="contact">
    <div class="form-group"><label class="form-label">No. WhatsApp</label><input type="text" name="whatsapp_number" class="form-control" value="<?= e($contact['whatsapp_number'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Link Grup WhatsApp</label><input type="url" name="whatsapp_group" class="form-control" value="<?= e($contact['whatsapp_group'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Telegram</label><input type="url" name="telegram" class="form-control" value="<?= e($contact['telegram'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Email Support</label><input type="email" name="email_support" class="form-control" value="<?= e($contact['email_support'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Alamat</label><textarea name="address" class="form-control" rows="2"><?= e($contact['address'] ?? '') ?></textarea></div>
    <button class="btn btn-primary">Simpan</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Marquee / Running Text</h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="_section" value="marquee">
    <div class="form-group"><label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="marquee_enabled" value="1" <?= $marquee['enabled']?'checked':'' ?>><span>Tampilkan Marquee</span></label></div>
    <div class="form-group"><label class="form-label">Teks Marquee</label><textarea name="marquee_text" class="form-control" rows="2" required><?= e($marquee['text']) ?></textarea></div>
    <div class="form-group"><label class="form-label">Kecepatan (10-100, makin tinggi makin cepat)</label><input type="number" name="marquee_speed" class="form-control" min="10" max="100" value="<?= (int)$marquee['speed'] ?>"></div>
    <button class="btn btn-primary">Simpan</button>
  </form>
</div>

<?php admin_render_footer(); ?>
