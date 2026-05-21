<?php
/**
 * Cron: check_packages.php
 *
 * Tujuan:
 * - Cek paket yang sudah expired (end_date <= today) tapi status masih active.
 * - Tandai sebagai completed dan kembalikan modal jika belum.
 *
 * Schedule disarankan: setiap 30 menit  *\/30 * * * *
 */

require_once __DIR__ . '/../config/bootstrap.php';

$start = microtime(true);
$r = db_execute("INSERT INTO cron_logs (job_name, status) VALUES (?, 'running')", 's', ['check_packages']);
$logId = (int)$r['insert_id'];

$processed = 0;
try {
    $expired = db_fetch_all(
        "SELECT * FROM user_products
         WHERE status = 'active' AND (days_claimed >= duration_days OR end_date < CURDATE())"
    );

    foreach ($expired as $up) {
        $db = DB::getInstance();
        $db->begin_transaction();
        try {
            db_execute("UPDATE user_products SET status='completed', next_claim_at=NULL WHERE id=?", 'i', [(int)$up['id']]);

            $refundAmount = (float)$up['paid_from_balance'];
            if ($refundAmount > 0) {
                wallet_credit((int)$up['user_id'], 'balance', $refundAmount, TX_RETURN_CAPITAL, [
                    'reference_type' => 'user_product',
                    'reference_id' => (int)$up['id'],
                    'description' => 'Pengembalian modal otomatis ' . $up['product_name'],
                ]);
                tx_record((int)$up['user_id'], TX_RETURN_CAPITAL, $refundAmount, 'user_product', (int)$up['id'], 'Refund modal');
                notif_push((int)$up['user_id'], 'Paket Selesai',
                    'Paket ' . $up['product_name'] . ' selesai. Modal dikembalikan ke saldo utama.',
                    'success', '/pages/my_packages.php');
            }

            $db->commit();
            $processed++;
        } catch (Throwable $e) {
            $db->rollback();
            error_log('check_packages error: ' . $e->getMessage());
        }
    }

    $duration = (int)((microtime(true) - $start) * 1000);
    db_execute("UPDATE cron_logs SET status='success', output=?, duration_ms=?, finished_at=NOW() WHERE id=?",
        'sii', ["Processed {$processed} expired packages", $duration, $logId]);
    echo "OK: processed {$processed}\n";
} catch (Throwable $e) {
    db_execute("UPDATE cron_logs SET status='failed', output=?, finished_at=NOW() WHERE id=?",
        'si', [$e->getMessage(), $logId]);
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
