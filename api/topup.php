<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) json_response(['ok' => false, 'message' => 'Unauthorized'], 401);
$user = current_user();

$action = clean_input($_GET['action'] ?? ($_POST['action'] ?? ''));
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($action === 'validate_voucher') {
    $code = strtoupper(clean_input($body['code'] ?? ''));
    $amount = (float)($body['amount'] ?? 0);
    $r = topup_validate_voucher($code, (int)$user['id'], $amount);
    json_response($r);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_require();

if ($action === 'create') {
    $amount = (float)($body['amount'] ?? 0);
    $voucherCode = strtoupper(clean_input($body['voucher_code'] ?? ''));
    $r = topup_create((int)$user['id'], $amount, $voucherCode);
    json_response($r);
}

if ($action === 'status') {
    $topupId = (int)($_GET['id'] ?? ($body['id'] ?? 0));
    if (!$topupId) json_response(['ok' => false, 'message' => 'ID tidak valid']);
    $r = topup_check_status($topupId, (int)$user['id']);
    json_response($r);
}

if ($action === 'cancel') {
    $topupId = (int)($body['id'] ?? 0);
    if (!$topupId) json_response(['ok' => false, 'message' => 'ID tidak valid']);
    $r = topup_cancel($topupId, (int)$user['id']);
    json_response($r);
}

if ($action === 'recent') {
    $rows = db_fetch_all(
        "SELECT id, ref_code, amount, total_amount, bonus_amount, status, created_at, paid_at, expires_at
         FROM topups WHERE user_id = ? ORDER BY id DESC LIMIT 20",
        'i', [(int)$user['id']]
    );
    json_response(['ok' => true, 'data' => $rows]);
}

json_response(['ok' => false, 'message' => 'Action tidak dikenal']);
