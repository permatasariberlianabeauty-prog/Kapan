<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) json_response(['ok' => false, 'message' => 'Unauthorized'], 401);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

csrf_require();

$user = current_user();
$action = clean_input($_GET['action'] ?? ($_POST['action'] ?? ''));
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($action === 'validate_voucher') {
    $code = strtoupper(clean_input($body['code'] ?? ''));
    $productId = (int)($body['product_id'] ?? 0);
    if ($code === '') json_response(['ok' => false, 'message' => 'Kode kosong']);
    if (!$productId) json_response(['ok' => false, 'message' => 'Produk tidak valid']);
    $product = db_fetch("SELECT * FROM products WHERE id = ? AND status='active'", 'i', [$productId]);
    if (!$product) json_response(['ok' => false, 'message' => 'Produk tidak ditemukan']);
    $r = voucher_validate_for_product($code, (int)$user['id'], $product);
    json_response($r);
}

if ($action === 'redeem_voucher') {
    $code = strtoupper(clean_input($body['code'] ?? ''));
    $r = voucher_redeem_cash((int)$user['id'], $code);
    json_response($r);
}

if ($action === 'balance') {
    $w = wallet_get((int)$user['id']);
    json_response([
        'ok' => true,
        'data' => [
            'balance' => (float)$w['balance'],
            'bonus_balance' => (float)$w['bonus_balance'],
            'total' => (float)$w['balance'] + (float)$w['bonus_balance'],
            'total_profit' => (float)$w['total_profit'],
            'total_referral' => (float)$w['total_referral'],
        ],
    ]);
}

json_response(['ok' => false, 'message' => 'Action tidak dikenal']);
