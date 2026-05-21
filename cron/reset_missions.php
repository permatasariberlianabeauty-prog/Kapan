<?php
/**
 * Cron: reset_missions.php
 * Schedule: 5 0 * * * (tiap hari jam 00:05)
 * Reset progres misi harian dan rekap leaderboard.
 *
 * Catatan: Logic detail diimplementasikan di Fase 2.
 * Saat ini hanya mencatat eksekusi cron.
 */

require_once __DIR__ . '/../config/bootstrap.php';

$start = microtime(true);
$r = db_execute("INSERT INTO cron_logs (job_name, status) VALUES (?, 'running')", 's', ['reset_missions']);
$logId = (int)$r['insert_id'];

try {
    $today = date('Y-m-d');
    // Cleanup expired vip_codes
    $aff = db_execute("UPDATE vip_codes SET status='inactive' WHERE expires_at IS NOT NULL AND expires_at < NOW() AND status='active'")['affected'] ?? 0;

    // Cleanup expired vouchers
    db_execute("UPDATE vouchers SET status='inactive' WHERE expires_at IS NOT NULL AND expires_at < NOW() AND status='active'");

    $duration = (int)((microtime(true) - $start) * 1000);
    db_execute("UPDATE cron_logs SET status='success', output=?, duration_ms=?, finished_at=NOW() WHERE id=?",
        'sii', ["Inactivated {$aff} expired codes/vouchers", $duration, $logId]);
    echo "OK\n";
} catch (Throwable $e) {
    db_execute("UPDATE cron_logs SET status='failed', output=?, finished_at=NOW() WHERE id=?",
        'si', [$e->getMessage(), $logId]);
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
