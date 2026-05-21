<?php
/**
 * Cron: daily_reset.php
 * Schedule: 1 0 * * * (jam 00:01 setiap hari)
 * - Advance days_claimed +1 untuk paket aktif yang TIDAK mining kemarin (missed)
 * - Reset mining_state ke idle
 */
require_once __DIR__ . '/../config/bootstrap.php';

$start = microtime(true);
$r = db_execute("INSERT INTO cron_logs (job_name, status) VALUES (?, 'running')", 's', ['daily_reset']);
$logId = (int)$r['insert_id'];

try {
    $r = mining_apply_daily_reset();

    // Cleanup expired topups (mark expired)
    db_execute("UPDATE topups SET status = 'expired' WHERE status = 'pending' AND expires_at < NOW()");

    // Cleanup expired vouchers
    db_execute("UPDATE vouchers SET status = 'inactive' WHERE expires_at IS NOT NULL AND expires_at < NOW() AND status = 'active'");

    // Cleanup expired vip_codes
    db_execute("UPDATE vip_codes SET status = 'inactive' WHERE expires_at IS NOT NULL AND expires_at < NOW() AND status = 'active'");

    // Reset login streak yang sudah > 1 hari tidak login
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    db_execute("UPDATE users SET current_streak = 0 WHERE last_checkin_date IS NOT NULL AND last_checkin_date < ?", 's', [$yesterday]);

    // Reset mining streak
    db_execute(
        "UPDATE users u
         SET mining_streak = 0
         WHERE NOT EXISTS (SELECT 1 FROM user_products up WHERE up.user_id = u.id AND up.last_mining_date = ? AND up.status = 'active')
           AND mining_streak > 0",
        's', [$yesterday]
    );

    $duration = (int)((microtime(true) - $start) * 1000);
    db_execute("UPDATE cron_logs SET status='success', output=?, duration_ms=?, finished_at=NOW() WHERE id=?",
        'sii', ["Reset done. Processed {$r['processed']} packages with missed mining.", $duration, $logId]);
    echo "OK\n";
} catch (Throwable $e) {
    db_execute("UPDATE cron_logs SET status='failed', output=?, finished_at=NOW() WHERE id=?",
        'si', [$e->getMessage(), $logId]);
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
