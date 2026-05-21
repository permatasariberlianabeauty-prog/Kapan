<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) json_response(['ok' => false, 'message' => 'Unauthorized'], 401);
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'message' => 'POST only']);
csrf_require();

$action = clean_input($_GET['action'] ?? ($_POST['action'] ?? ''));
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($action === 'claim_checkin') {
    $r = checkin_claim((int)$user['id']);
    json_response($r + ['ok' => $r['ok'] ?? false, 'message' => isset($r['amount']) ? 'Berhasil klaim Rp ' . number_format($r['amount'], 0, ',', '.') : ($r['message'] ?? '')]);
}

if ($action === 'spin') {
    $isPaid = !empty($body['paid']);
    $r = spin_play((int)$user['id'], $isPaid);
    if ($r['ok']) {
        $r['message'] = 'Anda dapat: ' . ($r['prize']['label'] ?? format_rp($r['amount']));
    }
    json_response($r);
}

if ($action === 'claim_quest') {
    $questId = (int)($body['quest_id'] ?? 0);
    $r = quest_claim((int)$user['id'], $questId);
    if ($r['ok']) $r['message'] = 'Berhasil klaim Rp ' . number_format($r['amount'], 0, ',', '.');
    json_response($r);
}

if ($action === 'mystery_box') {
    $isPaid = !empty($body['paid']);
    $cost = (float)($body['cost'] ?? 0);
    $r = mystery_box_open((int)$user['id'], $isPaid, $cost);
    if ($r['ok']) $r['message'] = 'Anda dapat: ' . ($r['prize']['label'] ?? format_rp($r['amount']));
    json_response($r);
}

if ($action === 'coin_hunt_finish') {
    $coins = (int)($body['coins'] ?? 0);
    $r = coin_hunt_finish((int)$user['id'], $coins);
    if ($r['ok']) $r['message'] = 'Coin Hunt: dapat Rp ' . number_format($r['amount'], 0, ',', '.');
    json_response($r);
}

if ($action === 'progress_quest') {
    // util untuk ping progress quest tertentu (e.g. saat user buka halaman produk)
    $code = clean_input($body['code'] ?? '');
    if ($code !== '') quest_progress((int)$user['id'], $code, 1);
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'message' => 'Action tidak dikenal']);
