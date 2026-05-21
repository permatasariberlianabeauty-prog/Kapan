<?php
/**
 * Cron: mining_finalize.php
 * Schedule: tiap menit (* * * * *)
 * Auto-finalize mining_logs yang status='mining' dan finished_at <= NOW()
 */
require_once __DIR__ . '/../config/bootstrap.php';

$start = microtime(true);
$r = db_execute("INSERT INTO cron_logs (job_name, status) VALUES (?, 'running')", 's', ['mining_finalize']);
$logId = (int)$r['insert_id'];
$processed = 0;

try {
    $rows = db_fetch_all(
        "SELECT user_product_id, user_id FROM mining_logs
         WHERE status = 'mining' AND finished_at IS NOT NULL AND finished_at <= NOW()
         LIMIT 200"
    );
    foreach ($rows as $row) {
        $r = mining_finalize((int)$row['user_product_id'], (int)$row['user_id'], false);
        if ($r['ok']) $processed++;
    }
    $duration = (int)((microtime(true) - $start) * 1000);
    db_execute("UPDATE cron_logs SET status='success', output=?, duration_ms=?, finished_at=NOW() WHERE id=?",
        'sii', ["Auto-finalized {$processed} mining sessions", $duration, $logId]);
    echo "OK: {$processed}\n";
} catch (Throwable $e) {
    db_execute("UPDATE cron_logs SET status='failed', output=?, finished_at=NOW() WHERE id=?",
        'si', [$e->getMessage(), $logId]);
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
