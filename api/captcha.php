<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$action = clean_input($_GET['action'] ?? ($_POST['action'] ?? ''));

if ($action === 'create') {
    $c = captcha_create();
    json_response(['ok' => true, 'token' => $c['token'], 'target_x' => $c['target_x'], 'tolerance' => $c['tolerance']]);
}

if ($action === 'verify') {
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $token = clean_input($body['token'] ?? '');
    $dragX = (int)($body['drag_x'] ?? 0);
    $dragMs = (int)($body['drag_ms'] ?? 0);
    $ok = captcha_verify($token, $dragX, $dragMs);
    json_response(['ok' => $ok]);
}

json_response(['ok' => false, 'message' => 'Invalid action']);
