<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) json_response(['ok' => false, 'message' => 'Unauthorized'], 401);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'message' => 'POST only']);
csrf_require();

$user = current_user();
$action = clean_input($_GET['action'] ?? ($_POST['action'] ?? ''));
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($action === 'redeem_code') {
    $code = strtoupper(clean_input($body['code'] ?? ''));
    if ($code === '') json_response(['ok' => false, 'message' => 'Kode kosong']);
    $r = vip_redeem_code((int)$user['id'], $code);
    json_response($r);
}

if ($action === 'progress') {
    $u = current_user();
    $p = vip_progress_to_next((int)$u['vip_level'], (float)$u['total_topup']);
    json_response(['ok' => true, 'data' => array_merge($p, ['current_level' => (int)$u['vip_level']])]);
}

json_response(['ok' => false, 'message' => 'Action tidak dikenal']);
