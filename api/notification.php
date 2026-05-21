<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) json_response(['ok' => false, 'message' => 'Unauthorized'], 401);

$user = current_user();
$action = clean_input($_GET['action'] ?? '');

if ($action === 'unread_count') {
    json_response(['ok' => true, 'count' => notif_unread_count((int)$user['id'])]);
}

if ($action === 'list') {
    $rows = notif_list((int)$user['id'], (int)($_GET['limit'] ?? 30));
    json_response(['ok' => true, 'data' => $rows]);
}

if ($action === 'mark_read') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'message' => 'POST only']);
    csrf_require();
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $id = isset($body['id']) ? (int)$body['id'] : null;
    notif_mark_read((int)$user['id'], $id);
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'message' => 'Action tidak dikenal']);
