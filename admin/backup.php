<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

require_once INCLUDES_PATH . '/backup.php';

$logs = backup_list(50);
admin_render_header('Backup', 'backup');
?>
<div class="card">
  <h3 class="card-title">Backup Database</h3>
  <p class="text-secondary f-13">
    Untuk keamanan, fitur backup database via web tidak diaktifkan di NOXARA.
    Backup database otomatis akan diatur via <strong>aaPanel &gt; Database &gt; Backup</strong> atau via cronjob mysqldump.
  </p>
  <p class="text-secondary f-13">Lihat panduan lengkap di <strong>PANDUAN_VPS_AAPANEL.md</strong> bagian Backup.</p>
  <div style="background:rgba(0,212,255,.06);border:1px solid rgba(0,212,255,.2);border-radius:10px;padding:12px;font-family:var(--font-mono);font-size:11px;line-height:1.6;color:var(--text-secondary);">
    # contoh cron backup harian jam 2 pagi (di aaPanel Cron):<br>
    0 2 * * * /usr/bin/mysqldump -u USER -pPASSWORD DBNAME &gt; /www/backup/noxara-$(date +\%F).sql
  </div>
</div>

<h3 class="mt-16">Riwayat Log Backup</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Tanggal</th><th>Filename</th><th>Size</th><th>Status</th><th>Note</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td class="f-12"><?= e(date_id($l['created_at'], true)) ?></td>
        <td class="text-mono f-12"><?= e($l['filename']) ?></td>
        <td><?= number_format((int)$l['size_bytes'] / 1024, 1) ?> KB</td>
        <td><span class="pill pill-<?= $l['status']==='success'?'success':'danger' ?>"><?= e($l['status']) ?></span></td>
        <td class="f-12"><?= e($l['note']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($logs)): ?><tr><td colspan="5" class="text-center text-secondary" style="padding:20px;">Belum ada log backup</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
