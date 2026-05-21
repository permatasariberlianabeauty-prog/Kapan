<?php
/**
 * Cron: topup_check.php
 * Schedule: tiap 5 menit (*\/5 * * * *)
 * Backup polling for pending topups (jika frontend polling gagal)
 */
require_once __DIR__ . '/../config/bootstrap.php';

$start = microtime(true);
$r = db_execute("INSERT INTO cron_logs (job_name, status) VALUES (?, 'running')", 's', ['topup_check']);
$logId = (int)$r['insert_id'];
$updated = 0;

try {
    $rows = db_fetch_all(
        "SELECT id, user_id FROM topups
         WHERE status = 'pending' AND provider_trx_id IS NOT NULL
         AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
         LIMIT 50"
    );
    foreach ($rows as $t) {
        $r = topup_check_status((int)$t['id'], (int)$t['user_id']);
        if (($r['status'] ?? '') === 'paid') $updated++;
        usleep(200000); // throttle 200ms
    }
    // Mark expired pending older than expires_at
    db_execute("UPDATE topups SET status = 'expired' WHERE status = 'pending' AND expires_at < NOW()");

    $duration = (int)((microtime(true) - $start) * 1000);
    db_execute("UPDATE cron_logs SET status='success', output=?, duration_ms=?, finished_at=NOW() WHERE id=?",
        'sii', ["Updated {$updated} topups to paid", $duration, $logId]);
    echo "OK: {$updated}\n";
} catch (Throwable $e) {
    db_execute("UPDATE cron_logs SET status='failed', output=?, finished_at=NOW() WHERE id=?",
        'si', [$e->getMessage(), $logId]);
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
