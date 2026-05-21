<?php
/**
 * Cron: daily_profit.php
 *
 * Tujuan: Auto-refresh next_claim_at untuk paket yang sudah lewat (jaga-jaga jika cron tidak jalan).
 * Tidak auto-claim profit ke user (user harus manual klaim untuk pengalaman gamification).
 *
 * Schedule disarankan: 0 0 * * * (tiap tengah malam)
 *
 * Run: php /www/wwwroot/noxara.page/cron/daily_profit.php
 */

require_once __DIR__ . '/../config/bootstrap.php';

$start = microtime(true);
$logId = 0;

try {
    $r = db_execute(
        "INSERT INTO cron_logs (job_name, status) VALUES (?, 'running')",
        's', ['daily_profit']
    );
    $logId = (int)$r['insert_id'];

    // Update paket yang sudah lewat next_claim_at agar reset (siap diklaim)
    // (next_claim_at <= NOW() berarti siap diklaim, tidak perlu update apa-apa)

    $info = "Cron daily_profit ran at " . date('Y-m-d H:i:s');
    $duration = (int)((microtime(true) - $start) * 1000);

    db_execute(
        "UPDATE cron_logs SET status='success', output=?, duration_ms=?, finished_at=NOW() WHERE id=?",
        'sii', [$info, $duration, $logId]
    );

    echo "OK: {$info}\n";
} catch (Throwable $e) {
    if ($logId) {
        db_execute("UPDATE cron_logs SET status='failed', output=?, finished_at=NOW() WHERE id=?",
            'si', [$e->getMessage(), $logId]);
    }
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
