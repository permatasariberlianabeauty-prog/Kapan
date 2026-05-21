<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) json_response(['ok' => false, 'message' => 'Unauthorized'], 401);
$user = current_user();

if ($user['status'] === 'blocked') json_response(['ok' => false, 'message' => 'Akun terblokir'], 403);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'message' => 'POST only']);
csrf_require();

$action = clean_input($_GET['action'] ?? ($_POST['action'] ?? ''));
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($action === 'start_mining') {
    $upId = (int)($body['user_product_id'] ?? 0);
    if (!$upId) json_response(['ok' => false, 'message' => 'ID paket tidak valid']);
    json_response(mining_start($upId, (int)$user['id']));
}

if ($action === 'claim_one') {
    $upId = (int)($body['user_product_id'] ?? 0);
    if (!$upId) json_response(['ok' => false, 'message' => 'ID paket tidak valid']);
    $r = mining_finalize($upId, (int)$user['id'], true);
    if ($r['ok']) {
        $msg = 'Profit Rp ' . number_format($r['amount'], 0, ',', '.') . ' masuk saldo.';
        if ($r['completed']) $msg .= ' Paket selesai, modal dikembalikan.';
        $r['message'] = $msg;
    }
    json_response($r);
}

if ($action === 'claim_all') {
    $packages = user_packages_claimable_now((int)$user['id']);
    if (empty($packages)) json_response(['ok' => false, 'message' => 'Tidak ada profit yang siap diklaim']);
    $total = 0; $count = 0;
    foreach ($packages as $up) {
        try {
            $r = mining_finalize((int)$up['id'], (int)$user['id'], true);
            if ($r['ok']) { $total += $r['amount']; $count++; }
        } catch (Throwable $e) { continue; }
    }
    if ($count === 0) json_response(['ok' => false, 'message' => 'Gagal klaim']);
    json_response(['ok' => true, 'message' => "Klaim {$count} paket. Total " . format_rp($total) . " masuk saldo.", 'amount' => $total]);
}

if ($action === 'purchase') {
    $productId = (int)($body['product_id'] ?? 0);
    $voucherCode = strtoupper(clean_input($body['voucher_code'] ?? ''));
    $pin = clean_input($body['pin'] ?? '');
    if (!$productId) json_response(['ok' => false, 'message' => 'Produk tidak valid']);
    if (strlen($pin) !== 6) json_response(['ok' => false, 'message' => 'PIN harus 6 digit']);
    if (empty($user['pin'])) json_response(['ok' => false, 'message' => 'Buat PIN dulu di Keamanan']);
    if (!password_verify_safe($pin, $user['pin'])) json_response(['ok' => false, 'message' => 'PIN salah']);

    $product = db_fetch("SELECT * FROM products WHERE id = ? AND status='active'", 'i', [$productId]);
    if (!$product) json_response(['ok' => false, 'message' => 'Produk tidak ditemukan']);
    if ((int)$user['vip_level'] < (int)$product['min_vip']) {
        json_response(['ok' => false, 'message' => 'Hanya untuk VIP ' . (int)$product['min_vip'] . ' ke atas']);
    }

    $discount = 0; $finalPrice = (float)$product['price']; $voucher = null;
    if ($voucherCode !== '') {
        $vr = voucher_validate_for_product($voucherCode, (int)$user['id'], $product);
        if (!$vr['ok']) json_response(['ok' => false, 'message' => 'Voucher: ' . $vr['message']]);
        $discount = (float)$vr['discount']; $finalPrice = (float)$vr['final']; $voucher = $vr['voucher'];
    }

    $w = wallet_get((int)$user['id']);
    $totalAvail = (float)$w['balance'] + (float)$w['bonus_balance'];
    if ($totalAvail < $finalPrice) {
        json_response(['ok' => false, 'message' => 'Saldo kurang. Saldo: ' . format_rp($totalAvail) . ', Total: ' . format_rp($finalPrice)]);
    }

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime('+' . (int)$product['duration_days'] . ' days'));
        $r = db_execute(
            "INSERT INTO user_products (user_id, product_id, product_name, purchase_price, daily_profit, duration_days, start_date, end_date, voucher_code, discount_amount, paid_from_balance, paid_from_bonus, mining_state, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 'idle', 'active')",
            'iisddisssd',
            [(int)$user['id'], (int)$product['id'], $product['name'],
             $finalPrice, (float)$product['daily_profit'], (int)$product['duration_days'],
             $startDate, $endDate, $voucherCode ?: null, $discount]
        );
        $upId = (int)$r['insert_id'];
        $spent = wallet_spend_for_purchase((int)$user['id'], $finalPrice, (int)$product['id'], $upId, 'Beli ' . $product['name']);
        db_execute("UPDATE user_products SET paid_from_balance = ?, paid_from_bonus = ? WHERE id = ?",
            'ddi', [$spent['from_balance'], $spent['from_bonus'], $upId]);
        tx_record((int)$user['id'], TX_PURCHASE, $finalPrice, 'user_product', $upId, 'Beli ' . $product['name'] . ($voucherCode ? " (voucher {$voucherCode})" : ''));

        if ($voucher) {
            db_execute("UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?", 'i', [(int)$voucher['id']]);
            db_execute("INSERT INTO user_vouchers (user_id, voucher_id, voucher_code, type, value, discount_amount, reference_type, reference_id) VALUES (?, ?, ?, ?, ?, ?, 'user_product', ?)",
                'iissddi', [(int)$user['id'], (int)$voucher['id'], $voucherCode, 'product_discount', (float)$voucher['value'], $discount, $upId]);
        }

        referral_distribute((int)$user['id'], $finalPrice, $upId);
        feed_push((int)$user['id'], 'purchase', $finalPrice);
        achievement_check((int)$user['id'], 'purchase_count', 1);

        $db->commit();
        notif_push((int)$user['id'], 'Pembelian Berhasil', $product['name'] . '. Klik Mining untuk mulai.', 'success', '/pages/mining.php');
        json_response(['ok' => true, 'message' => 'Pembelian berhasil! Mulai mining di Mining Center.', 'data' => ['user_product_id' => $upId]]);
    } catch (Throwable $e) {
        $db->rollback();
        json_response(['ok' => false, 'message' => 'Gagal: ' . $e->getMessage()]);
    }
}

json_response(['ok' => false, 'message' => 'Action tidak dikenal']);
