<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$logs = db_fetch_all("SELECT * FROM cron_logs ORDER BY id DESC LIMIT 100");
$jobs = [
    'daily_profit'    => ['Profit Harian (auto-claim)', 'php /www/wwwroot/noxara.page/cron/daily_profit.php', '0 0 * * *'],
    'check_packages'  => ['Cek Paket Selesai', 'php /www/wwwroot/noxara.page/cron/check_packages.php', '*/30 * * * *'],
    'reset_missions'  => ['Reset Misi Harian', 'php /www/wwwroot/noxara.page/cron/reset_missions.php', '5 0 * * *'],
    'backup'          => ['Backup Database', 'php /www/wwwroot/noxara.page/cron/backup.php', '0 2 * * *'],
];
admin_render_header('Cron Status', 'cron');
?>
<div class="card">
  <h3 class="card-title">Cronjob yang Disarankan</h3>
  <p class="text-secondary f-13">Setup cronjob ini di aaPanel &gt; Cron untuk berjalan otomatis. Salin perintah di bawah.</p>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Job</th><th>Schedule</th><th>Command</th><th>Last Run</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($jobs as $key => [$label, $cmd, $sched]):
        $last = db_fetch("SELECT * FROM cron_logs WHERE job_name = ? ORDER BY id DESC LIMIT 1", 's', [$key]);
      ?>
        <tr>
          <td class="fw-700"><?= e($label) ?><div class="text-muted f-12"><?= e($key) ?></div></td>
          <td class="text-mono f-12"><?= e($sched) ?></td>
          <td class="text-mono f-12" style="word-break:break-all;"><?= e($cmd) ?></td>
          <td class="f-12"><?= $last ? e(time_humanize($last['started_at'])) : '<span class="text-muted">Belum pernah</span>' ?></td>
          <td><?= $last ? '<span class="pill pill-' . ($last['status'] === 'success' ? 'success' : 'danger') . '">' . e($last['status']) . '</span>' : '<span class="pill pill-muted">-</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<h3 class="mt-16">Log Eksekusi Cron (100 terbaru)</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Waktu</th><th>Job</th><th>Status</th><th>Durasi</th><th>Output</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td class="f-12"><?= e(date_id($l['started_at'], true)) ?></td>
        <td><?= e($l['job_name']) ?></td>
        <td><span class="pill pill-<?= $l['status']==='success'?'success':'danger' ?>"><?= e($l['status']) ?></span></td>
        <td class="text-mono f-12"><?= number_format((int)$l['duration_ms']) ?>ms</td>
        <td class="f-12 text-muted"><?= e(mb_substr($l['output'] ?? '', 0, 200)) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($logs)): ?><tr><td colspan="5" class="text-center text-secondary" style="padding:20px;">Belum ada log cron</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
