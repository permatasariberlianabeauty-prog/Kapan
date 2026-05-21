<?php
/**
 * Cron: backup.php
 * Schedule: 0 2 * * * (tiap hari jam 2 pagi)
 *
 * Logging only. Backup database aktual harus pakai aaPanel > Backup atau mysqldump:
 * 0 2 * * * /usr/bin/mysqldump -u USER -pPASS DBNAME > /www/backup/noxara-$(date +\%F).sql
 *
 * File ini hanya menulis log eksekusi cron.
 */

require_once __DIR__ . '/../config/bootstrap.php';

$start = microtime(true);
$r = db_execute("INSERT INTO cron_logs (job_name, status) VALUES (?, 'running')", 's', ['backup']);
$logId = (int)$r['insert_id'];

try {
    $note = 'Backup logging stub. Konfigurasi mysqldump via aaPanel cron untuk backup nyata.';
    $duration = (int)((microtime(true) - $start) * 1000);
    db_execute("UPDATE cron_logs SET status='success', output=?, duration_ms=?, finished_at=NOW() WHERE id=?",
        'sii', [$note, $duration, $logId]);
    echo "OK: {$note}\n";
} catch (Throwable $e) {
    db_execute("UPDATE cron_logs SET status='failed', output=?, finished_at=NOW() WHERE id=?",
        'si', [$e->getMessage(), $logId]);
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
