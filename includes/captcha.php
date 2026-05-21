<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Slider Captcha (server-side helpers)
 * Token: bin2hex random, simpan di session dengan target_x + tolerance + ttl
 */

function captcha_create(): array
{
    $token = bin2hex(random_bytes(16));
    // target_x: posisi target di track. Track ~ 280px - 36px - 8 = 236
    $targetX = random_int(140, 220);
    $tolerance = CAPTCHA_TOLERANCE_PX;
    if (!isset($_SESSION['_captcha'])) $_SESSION['_captcha'] = [];
    $_SESSION['_captcha'][$token] = [
        'target_x'  => $targetX,
        'tolerance' => $tolerance,
        'created_at' => time(),
        'used'      => false,
    ];
    // Cleanup old (>5 min)
    foreach ($_SESSION['_captcha'] as $t => $data) {
        if (time() - $data['created_at'] > 300) unset($_SESSION['_captcha'][$t]);
    }
    return [
        'token'     => $token,
        'target_x'  => $targetX,
        'tolerance' => $tolerance,
    ];
}

function captcha_verify(string $token, int $dragX = 0, int $dragMs = 0): bool
{
    if (empty($token)) return false;
    if (!isset($_SESSION['_captcha'][$token])) return false;
    $c = $_SESSION['_captcha'][$token];
    if ($c['used']) return false;
    if (time() - $c['created_at'] > 300) {
        unset($_SESSION['_captcha'][$token]);
        return false;
    }
    if ($dragMs < CAPTCHA_MIN_DRAG_MS) return false;
    if (abs($dragX - $c['target_x']) > $c['tolerance']) return false;
    $_SESSION['_captcha'][$token]['used'] = true;
    return true;
}

function captcha_render(): string
{
    $c = captcha_create();
    $token = $c['token'];
    $tx = $c['target_x'];
    $tol = $c['tolerance'];
    return '<div class="slider-captcha" data-token="' . e($token) . '" data-target="' . (int)$tx . '" data-tolerance="' . (int)$tol . '">
      <div class="slider-track">
        <div class="slider-fill"></div>
        <div class="slider-thumb">→</div>
        <div class="slider-text">Geser untuk verifikasi →</div>
      </div>
      <input type="hidden" name="captcha_token" value="' . e($token) . '">
      <input type="hidden" name="captcha_verified" value="">
      <input type="hidden" name="captcha_drag_x" value="">
      <input type="hidden" name="captcha_drag_ms" value="">
    </div>';
}

function captcha_check_post(): bool
{
    $token = $_POST['captcha_token'] ?? '';
    $verified = $_POST['captcha_verified'] ?? '';
    $dragX = (int)($_POST['captcha_drag_x'] ?? 0);
    $dragMs = (int)($_POST['captcha_drag_ms'] ?? 0);
    if ($verified !== '1') return false;
    return captcha_verify($token, $dragX, $dragMs);
}
