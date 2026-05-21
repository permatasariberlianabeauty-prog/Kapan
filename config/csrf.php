<?php
if (!defined('NOXARA')) { exit('No direct access'); }

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

function csrf_check(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return true;
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($token) || empty($_SESSION['_csrf'])) return false;
    return hash_equals($_SESSION['_csrf'], $token);
}

function csrf_require(): void
{
    if (!csrf_check()) {
        http_response_code(419);
        if ((($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json')
            || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'message' => 'Token CSRF tidak valid. Silakan refresh halaman.']);
        } else {
            echo 'Token CSRF tidak valid. Silakan kembali dan refresh halaman.';
        }
        exit;
    }
}
