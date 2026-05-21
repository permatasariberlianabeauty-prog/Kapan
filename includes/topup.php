<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Topup QRIS via Cashify integration.
 */

function qris_settings_get(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $r = db_fetch("SELECT * FROM qris_settings ORDER BY id ASC LIMIT 1");
    if (!$r) {
        // sane defaults
        $r = [
            'provider' => 'cashify',
            'api_base_url' => 'https://cashify.my.id/api',
            'api_key' => '',
            'qris_id' => '',
            'package_ids' => 'com.orderkuota.app',
            'qr_render_url' => 'https://larabert-qrgen.hf.space/v1/create-qr-code',
            'qr_size' => '500x500',
            'qr_style' => 2,
            'qr_color' => '00D4FF',
            'min_amount' => 10000,
            'max_amount' => 50000000,
            'qr_lifetime_minutes' => 15,
            'polling_interval_seconds' => 5,
            'use_unique_code' => 1,
            'service_fee_percent' => 0,
            'service_fee_fixed' => 0,
            'enabled' => 1,
        ];
    }
    $cache = $r;
    return $cache;
}

function cashify_call(string $endpoint, array $payload, ?string $method = 'POST'): array
{
    $cfg = qris_settings_get();
    if (empty($cfg['api_key']) || empty($cfg['qris_id'])) {
        return ['ok' => false, 'http' => 0, 'message' => 'QRIS belum dikonfigurasi (api_key/qris_id kosong)'];
    }
    $url = rtrim($cfg['api_base_url'], '/') . '/' . ltrim($endpoint, '/');
    $headers = [
        'x-license-key: ' . $cfg['api_key'],
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    $ch = curl_init();
    if ($method === 'GET') {
        if ($payload) $url .= '?' . http_build_query($payload);
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
    } else {
        $body = json_encode($payload);
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
    }
    $raw = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'http' => $http, 'message' => 'CURL error: ' . $err, 'raw' => null];
    }
    $data = json_decode($raw, true);
    if ($data === null) {
        return ['ok' => false, 'http' => $http, 'message' => 'Invalid JSON', 'raw' => $raw];
    }
    return ['ok' => true, 'http' => $http, 'data' => $data, 'raw' => $raw];
}

function topup_validate_voucher(string $code, int $userId, float $amount): array
{
    $code = strtoupper(trim($code));
    if ($code === '') return ['ok' => false, 'message' => '', 'discount' => 0, 'bonus' => 0];
    $v = db_fetch("SELECT * FROM vouchers WHERE code = ? LIMIT 1", 's', [$code]);
    if (!$v) return ['ok' => false, 'message' => 'Voucher tidak ditemukan', 'discount' => 0, 'bonus' => 0];
    if ($v['type'] !== 'topup_bonus') {
        return ['ok' => false, 'message' => 'Voucher bukan untuk topup', 'discount' => 0, 'bonus' => 0];
    }
    if ($v['status'] !== 'active') return ['ok' => false, 'message' => 'Voucher tidak aktif', 'discount' => 0, 'bonus' => 0];
    if ($v['expires_at'] && strtotime($v['expires_at']) < time()) {
        return ['ok' => false, 'message' => 'Voucher kedaluwarsa', 'discount' => 0, 'bonus' => 0];
    }
    if ((int)$v['max_uses'] > 0 && (int)$v['used_count'] >= (int)$v['max_uses']) {
        return ['ok' => false, 'message' => 'Voucher habis', 'discount' => 0, 'bonus' => 0];
    }
    $u = db_fetch("SELECT vip_level FROM users WHERE id = ?", 'i', [$userId]);
    $vipLevel = (int)$u['vip_level'];
    if ($vipLevel < (int)$v['min_vip']) {
        return ['ok' => false, 'message' => 'Voucher hanya untuk VIP ' . (int)$v['min_vip'] . ' ke atas. Naikkan VIP Anda.', 'discount' => 0, 'bonus' => 0];
    }
    if ($vipLevel > (int)$v['max_vip']) {
        return ['ok' => false, 'message' => 'Voucher tidak berlaku untuk VIP Anda', 'discount' => 0, 'bonus' => 0];
    }
    if ($amount < (float)$v['min_purchase']) {
        return ['ok' => false, 'message' => 'Minimum topup Rp ' . number_format((float)$v['min_purchase'], 0, ',', '.'), 'discount' => 0, 'bonus' => 0];
    }
    $used = db_fetch("SELECT COUNT(*) AS c FROM user_vouchers WHERE user_id = ? AND voucher_id = ?",
        'ii', [$userId, (int)$v['id']]);
    if ((int)$v['max_per_user'] > 0 && (int)($used['c'] ?? 0) >= (int)$v['max_per_user']) {
        return ['ok' => false, 'message' => 'Anda sudah pernah pakai voucher ini', 'discount' => 0, 'bonus' => 0];
    }
    $bonus = $v['value_type'] === 'percent'
        ? round($amount * ((float)$v['value'] / 100), 2)
        : (float)$v['value'];
    return ['ok' => true, 'message' => 'Voucher diterapkan: bonus Rp ' . number_format($bonus, 0, ',', '.'), 'bonus' => $bonus, 'voucher' => $v];
}

function topup_create(int $userId, float $amount, string $voucherCode = ''): array
{
    $cfg = qris_settings_get();
    if (!$cfg['enabled']) return ['ok' => false, 'message' => 'Topup sedang dinonaktifkan'];
    if ($amount < (float)$cfg['min_amount']) {
        return ['ok' => false, 'message' => 'Minimum topup Rp ' . number_format((float)$cfg['min_amount'], 0, ',', '.')];
    }
    if ($amount > (float)$cfg['max_amount']) {
        return ['ok' => false, 'message' => 'Maksimum topup Rp ' . number_format((float)$cfg['max_amount'], 0, ',', '.')];
    }

    // Voucher
    $bonus = 0;
    $voucher = null;
    if ($voucherCode !== '') {
        $vr = topup_validate_voucher($voucherCode, $userId, $amount);
        if (!$vr['ok']) return ['ok' => false, 'message' => 'Voucher: ' . $vr['message']];
        $bonus = (float)$vr['bonus'];
        $voucher = $vr['voucher'];
    }

    // Call Cashify generate
    $packageIds = array_filter(array_map('trim', explode(',', $cfg['package_ids'])));
    if (empty($packageIds)) $packageIds = ['com.orderkuota.app'];
    $payload = [
        'id' => $cfg['qris_id'],
        'amount' => (int)$amount,
        'useUniqueCode' => (bool)$cfg['use_unique_code'],
        'packageIds' => array_values($packageIds),
        'expiredInMinutes' => (int)$cfg['qr_lifetime_minutes'],
    ];
    $resp = cashify_call('/generate/qris', $payload, 'POST');
    if (!$resp['ok']) return ['ok' => false, 'message' => 'Gagal generate QR: ' . ($resp['message'] ?? 'unknown')];
    $data = $resp['data']['data'] ?? null;
    if (!$data || empty($data['qr_string']) || empty($data['transactionId'])) {
        return ['ok' => false, 'message' => 'Response Cashify tidak valid', 'raw' => $resp['raw'] ?? null];
    }

    $totalAmount = (float)($data['totalAmount'] ?? $amount);
    $uniqueNominal = (float)($data['uniqueNominal'] ?? 0);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+' . (int)$cfg['qr_lifetime_minutes'] . ' minutes'));
    $refCode = 'TUP' . strtoupper(bin2hex(random_bytes(5)));

    $r = db_execute(
        "INSERT INTO topups (user_id, ref_code, amount, unique_nominal, total_amount, voucher_code, bonus_amount, provider, provider_trx_id, qr_string, qr_image_url, package_ids, status, expires_at, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)",
        'isdddsdssssssss',
        [
            $userId, $refCode, (float)$amount, $uniqueNominal, $totalAmount,
            $voucherCode ?: null, $bonus,
            $cfg['provider'], $data['transactionId'],
            $data['qr_string'], '',
            implode(',', $packageIds),
            $expiresAt, client_ip(), user_agent(),
        ]
    );
    $topupId = (int)$r['insert_id'];

    // QR rendered URL via larabert
    $qrImg = rtrim($cfg['qr_render_url'], '/') . '?size=' . urlencode($cfg['qr_size']) .
             '&style=' . (int)$cfg['qr_style'] .
             '&color=' . urlencode($cfg['qr_color']) .
             '&data=' . urlencode($data['qr_string']);
    db_execute("UPDATE topups SET qr_image_url = ? WHERE id = ?", 'si', [$qrImg, $topupId]);

    return [
        'ok' => true,
        'topup_id' => $topupId,
        'ref_code' => $refCode,
        'qr_string' => $data['qr_string'],
        'qr_image_url' => $qrImg,
        'transaction_id' => $data['transactionId'],
        'amount' => (float)$amount,
        'unique_nominal' => $uniqueNominal,
        'total_amount' => $totalAmount,
        'bonus_amount' => $bonus,
        'expires_at' => $expiresAt,
    ];
}

function topup_check_status(int $topupId, int $userId = 0): array
{
    $where = "id = ?";
    $types = 'i';
    $params = [$topupId];
    if ($userId > 0) {
        $where .= " AND user_id = ?";
        $types .= 'i';
        $params[] = $userId;
    }
    $t = db_fetch("SELECT * FROM topups WHERE {$where} LIMIT 1", $types, $params);
    if (!$t) return ['ok' => false, 'message' => 'Topup tidak ditemukan'];
    if ($t['status'] === 'paid') {
        return ['ok' => true, 'status' => 'paid', 'amount' => (float)$t['total_amount'], 'data' => $t];
    }
    if ($t['status'] === 'cancelled' || $t['status'] === 'expired' || $t['status'] === 'failed') {
        return ['ok' => true, 'status' => $t['status'], 'data' => $t];
    }
    if (!empty($t['expires_at']) && strtotime($t['expires_at']) < time()) {
        // Mark expired
        db_execute("UPDATE topups SET status = 'expired' WHERE id = ?", 'i', [$topupId]);
        $t['status'] = 'expired';
    }

    if (empty($t['provider_trx_id'])) {
        return ['ok' => true, 'status' => $t['status'], 'data' => $t];
    }

    // Cek ke Cashify
    $resp = cashify_call('/generate/check-status', ['transactionId' => $t['provider_trx_id']], 'POST');
    db_execute("UPDATE topups SET last_check_at = NOW(), check_count = check_count + 1 WHERE id = ?", 'i', [$topupId]);

    if (!$resp['ok']) {
        return ['ok' => true, 'status' => $t['status'], 'data' => $t, 'note' => 'check failed'];
    }
    $remoteStatus = strtolower($resp['data']['data']['status'] ?? 'pending');

    if ($remoteStatus === 'paid' || $remoteStatus === 'success' || $remoteStatus === 'settled') {
        // SUCCESS — credit user
        $r = topup_mark_paid($topupId);
        return ['ok' => true, 'status' => 'paid', 'data' => $r['data'] ?? $t];
    }
    if ($remoteStatus === 'cancel' || $remoteStatus === 'cancelled') {
        db_execute("UPDATE topups SET status = 'cancelled', cancelled_at = NOW() WHERE id = ?", 'i', [$topupId]);
        return ['ok' => true, 'status' => 'cancelled', 'data' => $t];
    }
    if ($remoteStatus === 'expired') {
        db_execute("UPDATE topups SET status = 'expired' WHERE id = ?", 'i', [$topupId]);
        return ['ok' => true, 'status' => 'expired', 'data' => $t];
    }
    return ['ok' => true, 'status' => 'pending', 'data' => $t];
}

function topup_mark_paid(int $topupId): array
{
    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $t = db_fetch("SELECT * FROM topups WHERE id = ? FOR UPDATE", 'i', [$topupId]);
        if (!$t) throw new RuntimeException('Topup not found');
        if ($t['status'] === 'paid') {
            $db->commit();
            return ['ok' => true, 'message' => 'Already paid', 'data' => $t];
        }
        $userId = (int)$t['user_id'];
        $totalAmount = (float)$t['total_amount'];
        $bonus = (float)$t['bonus_amount'];

        db_execute("UPDATE topups SET status='paid', paid_at=NOW() WHERE id = ?", 'i', [$topupId]);

        // Credit balance dengan totalAmount
        wallet_credit($userId, 'balance', $totalAmount, TX_TOPUP, [
            'reference_type' => 'topup',
            'reference_id' => $topupId,
            'description' => 'Top up via QRIS (ref ' . $t['ref_code'] . ')',
        ]);
        tx_record($userId, TX_TOPUP, $totalAmount, 'topup', $topupId, 'Top up Rp ' . number_format($totalAmount, 0, ',', '.'));

        // Credit bonus voucher (jika ada)
        if ($bonus > 0) {
            wallet_credit($userId, 'balance', $bonus, TX_TOPUP_BONUS, [
                'reference_type' => 'topup',
                'reference_id' => $topupId,
                'description' => 'Bonus voucher topup',
            ]);
            tx_record($userId, TX_TOPUP_BONUS, $bonus, 'topup', $topupId, 'Bonus voucher topup');

            // Mark voucher used
            if (!empty($t['voucher_code'])) {
                $v = db_fetch("SELECT id FROM vouchers WHERE code = ?", 's', [$t['voucher_code']]);
                if ($v) {
                    db_execute("UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?", 'i', [(int)$v['id']]);
                    db_execute(
                        "INSERT INTO user_vouchers (user_id, voucher_id, voucher_code, type, value, discount_amount, reference_type, reference_id)
                         VALUES (?, ?, ?, 'topup_bonus', 0, ?, 'topup', ?)",
                        'iisdi',
                        [$userId, (int)$v['id'], $t['voucher_code'], $bonus, $topupId]
                    );
                }
            }
        }

        // Update total_topup user
        db_execute("UPDATE users SET total_topup = total_topup + ? WHERE id = ?",
            'di', [$totalAmount, $userId]);

        // First topup bonus
        $isFirst = !db_fetch("SELECT user_id FROM first_topup_claims WHERE user_id = ?", 'i', [$userId]);
        if ($isFirst) {
            $pct = (float)setting('first_topup_bonus_percent', 50);
            $maxBonus = (float)setting('first_topup_bonus_max', 100000);
            $firstBonus = min($maxBonus, round($totalAmount * ($pct / 100), 2));
            if ($firstBonus > 0) {
                db_execute("INSERT INTO first_topup_claims (user_id, bonus_amount) VALUES (?, ?)
                            ON DUPLICATE KEY UPDATE bonus_amount = VALUES(bonus_amount)",
                    'id', [$userId, $firstBonus]);
                wallet_credit($userId, 'balance', $firstBonus, TX_BONUS_FIRST_TOPUP, [
                    'reference_type' => 'topup',
                    'reference_id' => $topupId,
                    'description' => 'Bonus First Topup ' . $pct . '%',
                ]);
                tx_record($userId, TX_BONUS_FIRST_TOPUP, $firstBonus, 'topup', $topupId, 'Bonus First Topup');
                notif_push($userId, 'Bonus First Top Up!', 'Selamat! Anda dapat bonus Rp ' . number_format($firstBonus, 0, ',', '.') . ' dari topup pertama.', 'success');
            }
        }

        // Cashback Day (Sabtu/Minggu)
        $dow = (int)date('w');
        if ($dow === 6 || $dow === 0) {
            $cbPct = (float)setting('cashback_saturday_percent', 5);
            $cbMax = (float)setting('cashback_saturday_max', 5000);
            $cbAmt = min($cbMax, round($totalAmount * ($cbPct / 100), 2));
            if ($cbAmt > 0) {
                wallet_credit($userId, 'balance', $cbAmt, TX_BONUS_CASHBACK, [
                    'reference_type' => 'topup',
                    'reference_id' => $topupId,
                    'description' => 'Cashback ' . ($dow===6?'Sabtu':'Minggu'),
                ]);
                tx_record($userId, TX_BONUS_CASHBACK, $cbAmt, 'topup', $topupId, 'Cashback Day');
            }
        }

        // Auto recalc VIP
        vip_recalculate($userId);

        // Activity feed
        feed_push($userId, 'topup', $totalAmount);

        // Notif
        notif_push($userId, 'Top Up Berhasil',
            'Top up Rp ' . number_format($totalAmount, 0, ',', '.') . ' berhasil masuk ke saldo.',
            'success', '/pages/dashboard.php');

        // Lucky draw auto ticket
        $activeDraw = db_fetch("SELECT id FROM lucky_draws WHERE period_start <= CURDATE() AND period_end >= CURDATE() AND winners_drawn = 0 ORDER BY id DESC LIMIT 1");
        if ($activeDraw) {
            db_execute("INSERT INTO lucky_draw_tickets (draw_id, user_id, ticket_count) VALUES (?, ?, 1)
                        ON DUPLICATE KEY UPDATE ticket_count = ticket_count + 1",
                'ii', [(int)$activeDraw['id'], $userId]);
        }

        // Trigger achievement check
        achievement_check($userId, 'topup_count', 1);

        $db->commit();
        $t = db_fetch("SELECT * FROM topups WHERE id = ?", 'i', [$topupId]);
        return ['ok' => true, 'data' => $t];
    } catch (Throwable $e) {
        $db->rollback();
        error_log('topup_mark_paid error: ' . $e->getMessage());
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

function topup_cancel(int $topupId, int $userId): array
{
    $t = db_fetch("SELECT * FROM topups WHERE id = ? AND user_id = ?", 'ii', [$topupId, $userId]);
    if (!$t) return ['ok' => false, 'message' => 'Topup tidak ditemukan'];
    if ($t['status'] !== 'pending') return ['ok' => false, 'message' => 'Status tidak pending'];

    if (!empty($t['provider_trx_id'])) {
        cashify_call('/generate/cancel-status', ['transactionId' => $t['provider_trx_id']], 'POST');
    }
    db_execute("UPDATE topups SET status='cancelled', cancelled_at=NOW() WHERE id = ?", 'i', [$topupId]);
    return ['ok' => true, 'message' => 'Topup dibatalkan'];
}
