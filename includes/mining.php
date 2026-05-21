<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Mining v2 - 2-hour cycle dengan auto-finalize + manual claim.
 *
 * Flow:
 *  - User klik "Start Mining" -> set mining_state='mining', mining_started_at=now,
 *    mining_finished_at=now+2h, last_mining_date=today.
 *    Insert mining_logs status='mining'.
 *  - Setelah 2 jam, cron mining_finalize.php auto-credit profit & ubah state ke 'done_today'.
 *    ATAU user klik "Klaim Manual" jika cron telat -> sama saja.
 *  - Jika user gak start mining hari ini -> cron daily_reset.php advance days_claimed +1
 *    (state='missed' untuk hari itu di mining_logs), tetap NO profit.
 *  - Reset 00:01: mining_state idle lagi (kalau done_today/missed).
 *  - Saat days_claimed >= duration_days -> paket completed, modal balance kembali.
 */

function user_active_packages(int $userId): array
{
    return db_fetch_all(
        "SELECT * FROM user_products WHERE user_id = ? AND status = 'active' ORDER BY id DESC",
        'i', [$userId]
    );
}

function mining_state_card(array $up): array
{
    $today = date('Y-m-d');
    $state = $up['mining_state'] ?? 'idle';
    $lastMining = $up['last_mining_date'] ?? null;

    // Auto-derive state for display
    if ($state === 'mining' && !empty($up['mining_finished_at']) && strtotime($up['mining_finished_at']) <= time()) {
        $derivedState = 'finished_pending'; // siap diklaim manual
    } else {
        $derivedState = $state;
    }
    if ($state === 'done_today' && $lastMining !== $today) {
        $derivedState = 'idle'; // hari baru, sudah reset
    }
    if ($state === 'missed' && $lastMining !== $today) {
        $derivedState = 'idle';
    }
    return [
        'state' => $derivedState,
        'is_idle' => $derivedState === 'idle',
        'is_mining' => $derivedState === 'mining',
        'is_finished_pending' => $derivedState === 'finished_pending',
        'is_done_today' => $derivedState === 'done_today',
    ];
}

function mining_start(int $userProductId, int $userId): array
{
    $today = date('Y-m-d');
    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $up = db_fetch("SELECT * FROM user_products WHERE id = ? AND user_id = ? FOR UPDATE", 'ii', [$userProductId, $userId]);
        if (!$up) throw new RuntimeException('Paket tidak ditemukan');
        if ($up['status'] !== 'active') throw new RuntimeException('Paket tidak aktif');

        // Cek sudah mining hari ini?
        $exists = db_fetch("SELECT id, status FROM mining_logs WHERE user_product_id = ? AND claim_date = ?",
            'is', [$userProductId, $today]);
        if ($exists && in_array($exists['status'], ['done', 'mining'], true)) {
            throw new RuntimeException('Sudah mining hari ini');
        }

        $duration = (int)setting('mining_duration_hours', MINING_DURATION_HOURS);
        $finishAt = date('Y-m-d H:i:s', strtotime("+{$duration} hours"));

        if ($exists) {
            db_execute("UPDATE mining_logs SET status='mining', started_at=NOW(), finished_at=? WHERE id = ?",
                'si', [$finishAt, (int)$exists['id']]);
        } else {
            db_execute(
                "INSERT INTO mining_logs (user_id, user_product_id, amount, claim_date, status, started_at, finished_at)
                 VALUES (?, ?, ?, ?, 'mining', NOW(), ?)",
                'iidss',
                [$userId, $userProductId, (float)$up['daily_profit'], $today, $finishAt]
            );
        }
        db_execute(
            "UPDATE user_products
             SET mining_state = 'mining', mining_started_at = NOW(), mining_finished_at = ?, last_mining_date = ?
             WHERE id = ?",
            'ssi',
            [$finishAt, $today, $userProductId]
        );

        $db->commit();
        return [
            'ok' => true,
            'message' => 'Mining dimulai. Profit akan masuk dalam ' . $duration . ' jam.',
            'finish_at' => $finishAt,
            'duration_hours' => $duration,
        ];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

function mining_finalize(int $userProductId, int $userId, bool $manual = false): array
{
    $today = date('Y-m-d');
    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $up = db_fetch("SELECT * FROM user_products WHERE id = ? AND user_id = ? FOR UPDATE", 'ii', [$userProductId, $userId]);
        if (!$up) throw new RuntimeException('Paket tidak ditemukan');

        $log = db_fetch("SELECT * FROM mining_logs WHERE user_product_id = ? AND claim_date = ?",
            'is', [$userProductId, $today]);
        if (!$log) throw new RuntimeException('Mining belum dimulai hari ini');
        if ($log['status'] === 'done') throw new RuntimeException('Profit hari ini sudah cair');
        if ($log['status'] !== 'mining') throw new RuntimeException('Status mining tidak valid');

        // Cek waktu sudah lewat
        if (!empty($log['finished_at']) && strtotime($log['finished_at']) > time()) {
            $remaining = strtotime($log['finished_at']) - time();
            throw new RuntimeException('Belum waktunya. Sisa ' . ceil($remaining / 60) . ' menit.');
        }

        $amount = (float)$log['amount'];

        db_execute("UPDATE mining_logs SET status='done' WHERE id = ?", 'i', [(int)$log['id']]);

        $daysClaimed = (int)$up['days_claimed'] + 1;
        $totalEarned = (float)$up['total_earned'] + $amount;
        $duration = (int)$up['duration_days'];
        $isCompleted = $daysClaimed >= $duration;

        if ($isCompleted) {
            db_execute(
                "UPDATE user_products SET days_claimed = ?, total_earned = ?, last_claim_at = NOW(),
                 next_claim_at = NULL, mining_state = 'done_today', mining_finished_at = NOW(),
                 status = 'completed' WHERE id = ?",
                'idi', [$daysClaimed, $totalEarned, $userProductId]
            );
        } else {
            db_execute(
                "UPDATE user_products SET days_claimed = ?, total_earned = ?, last_claim_at = NOW(),
                 mining_state = 'done_today' WHERE id = ?",
                'idi', [$daysClaimed, $totalEarned, $userProductId]
            );
        }

        wallet_credit($userId, 'balance', $amount, TX_PROFIT, [
            'reference_type' => 'user_product',
            'reference_id' => $userProductId,
            'count_total_profit' => true,
            'description' => 'Profit ' . $up['product_name'] . ' (Hari ke-' . $daysClaimed . ')',
        ]);
        tx_record($userId, TX_PROFIT, $amount, 'user_product', $userProductId, 'Profit ' . $up['product_name']);

        $returned = 0;
        if ($isCompleted) {
            $refund = (float)$up['paid_from_balance'];
            if ($refund > 0) {
                wallet_credit($userId, 'balance', $refund, TX_RETURN_CAPITAL, [
                    'reference_type' => 'user_product',
                    'reference_id' => $userProductId,
                    'description' => 'Pengembalian modal ' . $up['product_name'],
                ]);
                tx_record($userId, TX_RETURN_CAPITAL, $refund, 'user_product', $userProductId, 'Refund modal');
                $returned = $refund;
            }
            notif_push($userId, 'Paket Selesai',
                $up['product_name'] . ' selesai. Modal & profit total sudah di saldo.',
                'success', '/pages/my_packages.php');
        }

        // Activity feed + quest + streak
        feed_push($userId, 'mining_claim', $amount);
        quest_progress($userId, 'claim_mining', 1);

        // Mining streak
        $lastMiningDate = $up['last_mining_date'];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $streak = 1;
        if ($lastMiningDate === $yesterday) {
            $u2 = db_fetch("SELECT mining_streak FROM users WHERE id = ?", 'i', [$userId]);
            $streak = (int)($u2['mining_streak'] ?? 0) + 1;
        }
        db_execute("UPDATE users SET mining_streak = ? WHERE id = ?", 'ii', [$streak, $userId]);
        achievement_check($userId, 'mining_streak', $streak);
        achievement_check($userId, 'mining_count', 1);

        $db->commit();
        return [
            'ok' => true,
            'amount' => $amount,
            'days_claimed' => $daysClaimed,
            'total_days' => $duration,
            'completed' => $isCompleted,
            'capital_returned' => $returned,
        ];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Cron daily reset (00:01): untuk paket aktif yang TIDAK mining hari kemarin,
 * advance days_claimed +1 dan mark missed.
 */
function mining_apply_daily_reset(): array
{
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    // Paket aktif yang last_mining_date < yesterday (artinya kemarin tidak mining)
    $rows = db_fetch_all(
        "SELECT * FROM user_products WHERE status = 'active'
         AND (last_mining_date IS NULL OR last_mining_date < ?)
         AND days_claimed < duration_days",
        's', [$yesterday]
    );
    $count = 0;
    foreach ($rows as $up) {
        // Insert missed log untuk yesterday
        db_execute(
            "INSERT IGNORE INTO mining_logs (user_id, user_product_id, amount, claim_date, status)
             VALUES (?, ?, 0, ?, 'missed')",
            'iis',
            [(int)$up['user_id'], (int)$up['id'], $yesterday]
        );
        $newDaysClaimed = (int)$up['days_claimed'] + 1;
        $duration = (int)$up['duration_days'];
        $completed = $newDaysClaimed >= $duration;
        if ($completed) {
            // refund capital tetap dilakukan
            db_execute(
                "UPDATE user_products SET days_claimed = ?, mining_state = 'idle', status = 'completed' WHERE id = ?",
                'ii', [$newDaysClaimed, (int)$up['id']]
            );
            $refund = (float)$up['paid_from_balance'];
            if ($refund > 0) {
                wallet_credit((int)$up['user_id'], 'balance', $refund, TX_RETURN_CAPITAL, [
                    'reference_type' => 'user_product',
                    'reference_id' => (int)$up['id'],
                    'description' => 'Pengembalian modal ' . $up['product_name'] . ' (paket selesai dengan beberapa hari missed)',
                ]);
            }
        } else {
            db_execute(
                "UPDATE user_products SET days_claimed = ?, mining_state = 'idle' WHERE id = ?",
                'ii', [$newDaysClaimed, (int)$up['id']]
            );
        }
        $count++;
    }
    // Reset state untuk paket yang sudah mining hari kemarin
    db_execute(
        "UPDATE user_products SET mining_state = 'idle' WHERE status = 'active' AND mining_state = 'done_today'"
    );
    return ['processed' => $count];
}

function mining_history_for_user(int $userId, ?int $userProductId = null, int $limit = 60): array
{
    $where = "ml.user_id = ?";
    $types = 'i';
    $params = [$userId];
    if ($userProductId) {
        $where .= " AND ml.user_product_id = ?";
        $types .= 'i';
        $params[] = $userProductId;
    }
    return db_fetch_all(
        "SELECT ml.*, up.product_name FROM mining_logs ml
         LEFT JOIN user_products up ON up.id = ml.user_product_id
         WHERE {$where} ORDER BY ml.claim_date DESC, ml.id DESC LIMIT ?",
        $types . 'i',
        array_merge($params, [$limit])
    );
}

function package_claim_profit(int $userProductId, int $userId): array
{
    return mining_finalize($userProductId, $userId, true);
}

function user_packages_claimable_now(int $userId): array
{
    return db_fetch_all(
        "SELECT up.* FROM user_products up
         JOIN mining_logs ml ON ml.user_product_id = up.id AND ml.claim_date = CURDATE() AND ml.status = 'mining'
         WHERE up.user_id = ? AND up.status = 'active'
           AND ml.finished_at <= NOW()",
        'i', [$userId]
    );
}

/**
 * Validate voucher functions reused from old (rebuild).
 */
function voucher_validate_for_product(string $code, int $userId, array $product): array
{
    $code = strtoupper(trim($code));
    if ($code === '') return ['ok' => false, 'message' => 'Kosongkan jika tidak pakai voucher', 'discount' => 0, 'final' => (float)$product['price']];
    $v = db_fetch("SELECT * FROM vouchers WHERE code = ? LIMIT 1", 's', [$code]);
    if (!$v) return ['ok' => false, 'message' => 'Voucher tidak ditemukan', 'discount' => 0, 'final' => (float)$product['price']];
    if ($v['type'] !== 'product_discount') {
        return ['ok' => false, 'message' => 'Voucher bukan untuk pembelian produk', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ($v['status'] !== 'active') return ['ok' => false, 'message' => 'Voucher tidak aktif', 'discount' => 0, 'final' => (float)$product['price']];
    if ($v['expires_at'] && strtotime($v['expires_at']) < time()) {
        return ['ok' => false, 'message' => 'Voucher kedaluwarsa', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ((int)$v['max_uses'] > 0 && (int)$v['used_count'] >= (int)$v['max_uses']) {
        return ['ok' => false, 'message' => 'Voucher sudah habis', 'discount' => 0, 'final' => (float)$product['price']];
    }
    $u = db_fetch("SELECT vip_level FROM users WHERE id = ?", 'i', [$userId]);
    $vipLevel = (int)$u['vip_level'];
    if ($vipLevel < (int)$v['min_vip']) {
        return ['ok' => false, 'message' => 'Voucher hanya untuk VIP ' . (int)$v['min_vip'] . ' ke atas', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ($vipLevel > (int)$v['max_vip']) {
        return ['ok' => false, 'message' => 'Voucher tidak berlaku untuk VIP Anda', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ((float)$product['price'] < (float)$v['min_purchase']) {
        return ['ok' => false, 'message' => 'Min pembelian Rp ' . number_format((float)$v['min_purchase'], 0, ',', '.'), 'discount' => 0, 'final' => (float)$product['price']];
    }
    $used = db_fetch("SELECT COUNT(*) AS c FROM user_vouchers WHERE user_id = ? AND voucher_id = ?",
        'ii', [$userId, (int)$v['id']]);
    if ((int)$v['max_per_user'] > 0 && (int)($used['c'] ?? 0) >= (int)$v['max_per_user']) {
        return ['ok' => false, 'message' => 'Anda sudah pernah pakai voucher ini', 'discount' => 0, 'final' => (float)$product['price']];
    }
    $price = (float)$product['price'];
    $discount = $v['value_type'] === 'percent'
        ? round($price * ((float)$v['value'] / 100), 2)
        : min((float)$v['value'], $price);
    $final = max(0, $price - $discount);
    return ['ok' => true, 'message' => 'Voucher diterapkan: -' . format_rp($discount),
        'discount' => $discount, 'final' => $final, 'voucher' => $v];
}

function voucher_redeem_cash(int $userId, string $code): array
{
    $code = strtoupper(trim($code));
    if ($code === '') return ['ok' => false, 'message' => 'Masukkan kode'];
    $v = db_fetch("SELECT * FROM vouchers WHERE code = ? LIMIT 1", 's', [$code]);
    if (!$v) return ['ok' => false, 'message' => 'Voucher tidak ditemukan'];
    if ($v['type'] !== 'cash_redeem') return ['ok' => false, 'message' => 'Voucher bukan tipe redeem'];
    if ($v['status'] !== 'active') return ['ok' => false, 'message' => 'Voucher tidak aktif'];
    if ($v['expires_at'] && strtotime($v['expires_at']) < time()) return ['ok' => false, 'message' => 'Kedaluwarsa'];
    if ((int)$v['max_uses'] > 0 && (int)$v['used_count'] >= (int)$v['max_uses']) return ['ok' => false, 'message' => 'Voucher habis'];
    $u = db_fetch("SELECT vip_level FROM users WHERE id = ?", 'i', [$userId]);
    if ((int)$u['vip_level'] < (int)$v['min_vip']) return ['ok' => false, 'message' => 'Hanya untuk VIP ' . (int)$v['min_vip'] . ' ke atas'];
    if ((int)$u['vip_level'] > (int)$v['max_vip']) return ['ok' => false, 'message' => 'Tidak berlaku untuk VIP Anda'];
    $used = db_fetch("SELECT COUNT(*) AS c FROM user_vouchers WHERE user_id = ? AND voucher_id = ?", 'ii', [$userId, (int)$v['id']]);
    if ((int)$v['max_per_user'] > 0 && (int)($used['c'] ?? 0) >= (int)$v['max_per_user']) return ['ok' => false, 'message' => 'Anda sudah pernah klaim'];

    $amount = (float)$v['value'];
    $wallet = $v['wallet_target'] ?: 'balance';

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        wallet_credit($userId, $wallet, $amount, TX_VOUCHER_REDEEM, [
            'reference_type' => 'voucher',
            'reference_id' => (int)$v['id'],
            'description' => 'Redeem voucher ' . $code,
        ]);
        db_execute("UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?", 'i', [(int)$v['id']]);
        db_execute(
            "INSERT INTO user_vouchers (user_id, voucher_id, voucher_code, type, value, discount_amount, reference_type)
             VALUES (?, ?, ?, ?, ?, ?, 'redeem')",
            'iissdd',
            [$userId, (int)$v['id'], $code, 'cash_redeem', $amount, $amount]
        );
        tx_record($userId, TX_VOUCHER_REDEEM, $amount, 'voucher', (int)$v['id'], 'Redeem voucher ' . $code);
        $db->commit();
        return ['ok' => true, 'message' => 'Berhasil! Rp ' . number_format($amount, 0, ',', '.') . ' masuk saldo.'];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Gagal: ' . $e->getMessage()];
    }
}
