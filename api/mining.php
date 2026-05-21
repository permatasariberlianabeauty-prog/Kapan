<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) {
    json_response(['ok' => false, 'message' => 'Unauthorized'], 401);
}

$user = current_user();
if (!$user || $user['status'] === 'blocked') {
    json_response(['ok' => false, 'message' => 'Akun tidak dapat melakukan aksi ini'], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

csrf_require();

$action = clean_input($_GET['action'] ?? ($_POST['action'] ?? ''));
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

try {
    if ($action === 'claim_all') {
        $packages = user_packages_claimable_now((int)$user['id']);
        if (empty($packages)) {
            json_response(['ok' => false, 'message' => 'Tidak ada paket yang siap diklaim']);
        }
        $totalAmount = 0.0;
        $count = 0;
        foreach ($packages as $up) {
            try {
                $r = package_claim_profit((int)$up['id'], (int)$user['id']);
                $totalAmount += $r['amount'];
                if (!empty($r['capital_returned'])) $totalAmount += $r['capital_returned'];
                $count++;
            } catch (Throwable $e) {
                continue;
            }
        }
        if ($count === 0) {
            json_response(['ok' => false, 'message' => 'Gagal klaim paket']);
        }
        json_response([
            'ok' => true,
            'message' => "Berhasil klaim {$count} paket. Total " . format_rp($totalAmount) . " masuk saldo utama.",
            'amount' => $totalAmount,
            'count' => $count,
        ]);
    }

    if ($action === 'claim_one') {
        $upId = (int)($body['user_product_id'] ?? 0);
        if (!$upId) json_response(['ok' => false, 'message' => 'ID paket tidak valid']);
        $r = package_claim_profit($upId, (int)$user['id']);
        $msg = 'Berhasil klaim ' . format_rp($r['amount']);
        if ($r['completed']) $msg .= '. Paket telah selesai dan modal dikembalikan.';
        json_response(['ok' => true, 'message' => $msg, 'data' => $r]);
    }

    if ($action === 'purchase') {
        $productId = (int)($body['product_id'] ?? 0);
        $voucherCode = strtoupper(clean_input($body['voucher_code'] ?? ''));
        $pin = clean_input($body['pin'] ?? '');

        if (!$productId) json_response(['ok' => false, 'message' => 'Produk tidak valid']);
        if (strlen($pin) !== 6) json_response(['ok' => false, 'message' => 'PIN harus 6 digit']);

        if (empty($user['pin'])) {
            json_response(['ok' => false, 'message' => 'Buat PIN transaksi terlebih dahulu di Keamanan']);
        }
        if (!password_verify_safe($pin, $user['pin'])) {
            json_response(['ok' => false, 'message' => 'PIN salah']);
        }

        $product = db_fetch("SELECT * FROM products WHERE id = ? AND status = 'active'", 'i', [$productId]);
        if (!$product) json_response(['ok' => false, 'message' => 'Produk tidak ditemukan/aktif']);

        if ((int)$user['vip_level'] < (int)$product['min_vip']) {
            json_response(['ok' => false, 'message' => 'Produk ini hanya untuk VIP ' . (int)$product['min_vip'] . ' ke atas']);
        }

        // Validasi voucher (jika ada)
        $discount = 0;
        $finalPrice = (float)$product['price'];
        $voucher = null;
        if ($voucherCode !== '') {
            $vRes = voucher_validate_for_product($voucherCode, (int)$user['id'], $product);
            if (!$vRes['ok']) {
                json_response(['ok' => false, 'message' => 'Voucher: ' . $vRes['message']]);
            }
            $discount = (float)$vRes['discount'];
            $finalPrice = (float)$vRes['final'];
            $voucher = $vRes['voucher'];
        }

        // Cek saldo total cukup
        $w = wallet_get((int)$user['id']);
        $totalAvailable = (float)$w['balance'] + (float)$w['bonus_balance'];
        if ($totalAvailable < $finalPrice) {
            json_response(['ok' => false, 'message' => 'Saldo total tidak cukup. Saldo: ' . format_rp($totalAvailable) . ', Total bayar: ' . format_rp($finalPrice)]);
        }

        $db = DB::getInstance();
        $db->begin_transaction();
        try {
            // Buat user_product
            $startDate = date('Y-m-d');
            $endDate = date('Y-m-d', strtotime("+" . (int)$product['duration_days'] . " days"));
            $r = db_execute(
                "INSERT INTO user_products
                 (user_id, product_id, product_name, purchase_price, daily_profit, duration_days, start_date, end_date,
                  voucher_code, discount_amount, paid_from_balance, paid_from_bonus, next_claim_at, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, DATE_ADD(NOW(), INTERVAL 24 HOUR), 'active')",
                'iisddisssd',
                [
                    (int)$user['id'], (int)$product['id'], $product['name'],
                    $finalPrice, (float)$product['daily_profit'], (int)$product['duration_days'],
                    $startDate, $endDate,
                    $voucherCode ?: null, $discount,
                ]
            );
            $userProductId = (int)$r['insert_id'];

            // Spend (bonus first, balance second)
            $spent = wallet_spend_for_purchase((int)$user['id'], $finalPrice, (int)$product['id'], $userProductId, 'Beli paket ' . $product['name']);

            db_execute("UPDATE user_products SET paid_from_balance = ?, paid_from_bonus = ? WHERE id = ?",
                'ddi', [$spent['from_balance'], $spent['from_bonus'], $userProductId]);

            tx_record((int)$user['id'], TX_PURCHASE, $finalPrice, 'user_product', $userProductId,
                'Beli ' . $product['name'] . ($voucherCode ? ' (voucher ' . $voucherCode . ')' : ''));

            // Voucher used
            if ($voucher) {
                db_execute("UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?", 'i', [(int)$voucher['id']]);
                db_execute(
                    "INSERT INTO user_vouchers (user_id, voucher_id, voucher_code, type, value, discount_amount, reference_type, reference_id)
                     VALUES (?, ?, ?, ?, ?, ?, 'user_product', ?)",
                    'iissddi',
                    [(int)$user['id'], (int)$voucher['id'], $voucherCode, 'product_discount', (float)$voucher['value'], $discount, $userProductId]
                );
            }

            // Komisi referral
            referral_distribute((int)$user['id'], $finalPrice, $userProductId);

            // Cek VIP upgrade berdasarkan total purchase (kumulatif)
            // Note: VIP utama dihitung dari total_topup, bukan total_purchase.
            // Tapi spec asli juga mention naik berdasar kumulatif pembelian. Di sini kita pakai topup saja.

            $db->commit();

            notif_push((int)$user['id'], 'Pembelian Berhasil',
                'Anda berhasil membeli ' . $product['name'] . '. Profit pertama bisa diklaim besok.',
                'success', '/pages/my_packages.php');

            json_response([
                'ok' => true,
                'message' => 'Pembelian berhasil! Profit pertama bisa diklaim besok.',
                'data' => ['user_product_id' => $userProductId, 'final_price' => $finalPrice]
            ]);
        } catch (Throwable $e) {
            $db->rollback();
            json_response(['ok' => false, 'message' => 'Gagal: ' . $e->getMessage()]);
        }
    }

    json_response(['ok' => false, 'message' => 'Action tidak dikenal']);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => $e->getMessage()], 500);
}
