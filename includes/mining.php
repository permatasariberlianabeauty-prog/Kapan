<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Mining helpers - klaim profit harian, pengembalian modal saat selesai.
 */

function user_active_packages(int $userId): array
{
    return db_fetch_all(
        "SELECT * FROM user_products WHERE user_id = ? AND status = 'active' ORDER BY id DESC",
        'i', [$userId]
    );
}

function user_packages_claimable_now(int $userId): array
{
    return db_fetch_all(
        "SELECT * FROM user_products
         WHERE user_id = ? AND status = 'active'
           AND (next_claim_at IS NULL OR next_claim_at <= NOW())
         ORDER BY id ASC",
        'i', [$userId]
    );
}

function package_claim_profit(int $userProductId, int $userId): array
{
    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $up = db_fetch("SELECT * FROM user_products WHERE id = ? AND user_id = ? FOR UPDATE", 'ii', [$userProductId, $userId]);
        if (!$up) {
            throw new RuntimeException('Paket tidak ditemukan');
        }
        if ($up['status'] !== 'active') {
            throw new RuntimeException('Paket tidak aktif');
        }
        if ($up['next_claim_at'] !== null && strtotime($up['next_claim_at']) > time()) {
            $next = strtotime($up['next_claim_at']);
            throw new RuntimeException('Belum waktunya klaim. Coba lagi nanti.');
        }

        $today = date('Y-m-d');
        // Pastikan belum klaim hari ini
        $exists = db_fetch("SELECT id FROM mining_logs WHERE user_product_id = ? AND claim_date = ?",
            'is', [$userProductId, $today]);
        if ($exists) {
            throw new RuntimeException('Sudah klaim hari ini');
        }

        $amount = (float)$up['daily_profit'];

        // Insert log
        db_execute("INSERT INTO mining_logs (user_id, user_product_id, amount, claim_date) VALUES (?, ?, ?, ?)",
            'iids', [$userId, $userProductId, $amount, $today]);

        $daysClaimed = (int)$up['days_claimed'] + 1;
        $totalEarned = (float)$up['total_earned'] + $amount;
        $duration = (int)$up['duration_days'];
        $isCompleted = $daysClaimed >= $duration;
        $nextClaim = $isCompleted ? null : date('Y-m-d H:i:s', strtotime('+24 hours'));

        if ($isCompleted) {
            db_execute(
                "UPDATE user_products SET days_claimed = ?, total_earned = ?, last_claim_at = NOW(),
                 next_claim_at = NULL, status = 'completed' WHERE id = ?",
                'idi', [$daysClaimed, $totalEarned, $userProductId]
            );
        } else {
            db_execute(
                "UPDATE user_products SET days_claimed = ?, total_earned = ?, last_claim_at = NOW(),
                 next_claim_at = ? WHERE id = ?",
                'idsi', [$daysClaimed, $totalEarned, $nextClaim, $userProductId]
            );
        }

        // Credit profit ke balance utama
        wallet_credit($userId, 'balance', $amount, TX_PROFIT, [
            'reference_type'     => 'user_product',
            'reference_id'       => $userProductId,
            'count_total_profit' => true,
            'description'        => 'Profit harian ' . $up['product_name'] . ' (Hari ke-' . $daysClaimed . ')',
        ]);
        tx_record($userId, TX_PROFIT, $amount, 'user_product', $userProductId, 'Profit harian ' . $up['product_name']);

        // Jika paket selesai, kembalikan modal
        $returned = 0.0;
        if ($isCompleted) {
            $capital = (float)$up['purchase_price'] - (float)$up['discount_amount'];
            // Sudah dipotong saat beli (paid_from_balance + paid_from_bonus). Pengembalian modal
            // berdasar paid_from_balance (saldo utama saja), karena bonus gak boleh balik jadi balance.
            // Refund ke balance hanya bagian yang berasal dari balance saat pembelian.
            $refundAmount = (float)$up['paid_from_balance'];
            if ($refundAmount > 0) {
                wallet_credit($userId, 'balance', $refundAmount, TX_RETURN_CAPITAL, [
                    'reference_type' => 'user_product',
                    'reference_id'   => $userProductId,
                    'description'    => 'Pengembalian modal ' . $up['product_name'],
                ]);
                tx_record($userId, TX_RETURN_CAPITAL, $refundAmount, 'user_product', $userProductId,
                    'Pengembalian modal ' . $up['product_name']);
                $returned = $refundAmount;
            }
            notif_push($userId, 'Paket Selesai', $up['product_name'] . ' telah selesai. Modal dan total profit sudah masuk saldo utama.', 'success', '/pages/my_packages.php');
        }

        $db->commit();

        return [
            'ok' => true,
            'amount' => $amount,
            'days_claimed' => $daysClaimed,
            'total_days' => $duration,
            'completed' => $isCompleted,
            'capital_returned' => $returned,
            'next_claim_at' => $nextClaim,
        ];
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * Validate voucher and return discount info.
 * Returns ['ok' => bool, 'message' => string, 'discount' => float, 'final' => float, 'voucher' => array|null]
 */
function voucher_validate_for_product(string $code, int $userId, array $product): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'message' => 'Kosongkan jika tidak pakai voucher', 'discount' => 0, 'final' => (float)$product['price']];
    }
    $v = db_fetch("SELECT * FROM vouchers WHERE code = ? LIMIT 1", 's', [$code]);
    if (!$v) return ['ok' => false, 'message' => 'Voucher tidak ditemukan', 'discount' => 0, 'final' => (float)$product['price']];
    if ($v['type'] !== 'product_discount') {
        return ['ok' => false, 'message' => 'Voucher bukan untuk pembelian produk', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ($v['status'] !== 'active') {
        return ['ok' => false, 'message' => 'Voucher tidak aktif', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ($v['expires_at'] && strtotime($v['expires_at']) < time()) {
        return ['ok' => false, 'message' => 'Voucher sudah kedaluwarsa', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ((int)$v['max_uses'] > 0 && (int)$v['used_count'] >= (int)$v['max_uses']) {
        return ['ok' => false, 'message' => 'Voucher sudah habis dipakai', 'discount' => 0, 'final' => (float)$product['price']];
    }
    $u = db_fetch("SELECT vip_level FROM users WHERE id = ?", 'i', [$userId]);
    $vipLevel = (int)$u['vip_level'];
    if ($vipLevel < (int)$v['min_vip']) {
        return ['ok' => false, 'message' => 'Voucher hanya berlaku untuk VIP ' . (int)$v['min_vip'] . ' ke atas. Upgrade VIP Anda untuk menggunakannya.', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ($vipLevel > (int)$v['max_vip']) {
        return ['ok' => false, 'message' => 'Voucher tidak berlaku untuk VIP Anda', 'discount' => 0, 'final' => (float)$product['price']];
    }
    if ((float)$product['price'] < (float)$v['min_purchase']) {
        return ['ok' => false, 'message' => 'Minimal pembelian Rp ' . number_format((float)$v['min_purchase'], 0, ',', '.'), 'discount' => 0, 'final' => (float)$product['price']];
    }
    if (!empty($v['applicable_products'])) {
        $allowed = array_filter(array_map('trim', explode(',', $v['applicable_products'])));
        if ($allowed && !in_array((string)$product['id'], $allowed, true)) {
            return ['ok' => false, 'message' => 'Voucher tidak berlaku untuk produk ini', 'discount' => 0, 'final' => (float)$product['price']];
        }
    }
    // Cek pemakaian per user
    $used = db_fetch("SELECT COUNT(*) AS c FROM user_vouchers WHERE user_id = ? AND voucher_id = ?",
        'ii', [$userId, (int)$v['id']]);
    if ((int)$v['max_per_user'] > 0 && (int)($used['c'] ?? 0) >= (int)$v['max_per_user']) {
        return ['ok' => false, 'message' => 'Anda sudah pernah memakai voucher ini', 'discount' => 0, 'final' => (float)$product['price']];
    }

    $price = (float)$product['price'];
    $discount = $v['value_type'] === 'percent'
        ? round($price * ((float)$v['value'] / 100), 2)
        : min((float)$v['value'], $price);
    $final = max(0, $price - $discount);

    return [
        'ok' => true,
        'message' => 'Voucher diterapkan: ' . ($v['name'] ?? $v['code']),
        'discount' => $discount,
        'final' => $final,
        'voucher' => $v,
    ];
}

/**
 * Validate cash_redeem voucher (saldo gratis).
 */
function voucher_redeem_cash(int $userId, string $code): array
{
    $code = strtoupper(trim($code));
    if ($code === '') return ['ok' => false, 'message' => 'Masukkan kode voucher'];

    $v = db_fetch("SELECT * FROM vouchers WHERE code = ? LIMIT 1", 's', [$code]);
    if (!$v) return ['ok' => false, 'message' => 'Voucher tidak ditemukan'];
    if ($v['type'] !== 'cash_redeem') return ['ok' => false, 'message' => 'Voucher bukan untuk redeem saldo'];
    if ($v['status'] !== 'active') return ['ok' => false, 'message' => 'Voucher tidak aktif'];
    if ($v['expires_at'] && strtotime($v['expires_at']) < time()) return ['ok' => false, 'message' => 'Voucher sudah kedaluwarsa'];
    if ((int)$v['max_uses'] > 0 && (int)$v['used_count'] >= (int)$v['max_uses']) return ['ok' => false, 'message' => 'Voucher sudah habis'];

    $u = db_fetch("SELECT vip_level FROM users WHERE id = ?", 'i', [$userId]);
    $vipLevel = (int)$u['vip_level'];
    if ($vipLevel < (int)$v['min_vip']) {
        return ['ok' => false, 'message' => 'Voucher hanya berlaku untuk VIP ' . (int)$v['min_vip'] . ' ke atas. Upgrade VIP Anda untuk menggunakannya.'];
    }
    if ($vipLevel > (int)$v['max_vip']) return ['ok' => false, 'message' => 'Voucher tidak berlaku untuk VIP Anda'];

    $used = db_fetch("SELECT COUNT(*) AS c FROM user_vouchers WHERE user_id = ? AND voucher_id = ?", 'ii', [$userId, (int)$v['id']]);
    if ((int)$v['max_per_user'] > 0 && (int)($used['c'] ?? 0) >= (int)$v['max_per_user']) {
        return ['ok' => false, 'message' => 'Anda sudah pernah klaim voucher ini'];
    }

    $amount = (float)$v['value'];
    $wallet = $v['wallet_target'] ?: 'bonus_balance';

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
