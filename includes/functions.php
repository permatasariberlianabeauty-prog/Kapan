<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * General helpers
 */

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function asset_url(string $path): string
{
    $version = defined('ASSET_VERSION') ? ASSET_VERSION : '1.0.0';
    $sep = (strpos($path, '?') === false) ? '?' : '&';
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/') . $sep . 'v=' . urlencode($version);
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function format_rp($amount, bool $withSymbol = true): string
{
    $amount = (float)$amount;
    $s = number_format($amount, 0, ',', '.');
    return $withSymbol ? 'Rp ' . $s : $s;
}

function format_number($amount, int $decimals = 0): string
{
    return number_format((float)$amount, $decimals, ',', '.');
}

function clean_input(?string $val): string
{
    return trim((string)$val);
}

function only_digits(?string $val): string
{
    return preg_replace('/\D+/', '', (string)$val);
}

function generate_referral_code(int $length = 8): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

function generate_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

function client_ip(): string
{
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = explode(',', $_SERVER[$k])[0];
            return trim($ip);
        }
    }
    return '0.0.0.0';
}

function user_agent(): string
{
    return substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
}

function flash_set(string $type, string $message, ?string $title = null): void
{
    $_SESSION['_flash'] = [
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'time' => time(),
    ];
}

function flash_get(): ?array
{
    if (empty($_SESSION['_flash'])) return null;
    $f = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $f;
}

function flash_render(): string
{
    $f = flash_get();
    if (!$f) return '';
    $t = e($f['type']);
    $title = $f['title'] !== null ? e($f['title']) : ucfirst($t);
    $msg = e($f['message']);
    return "<script>window.NOXARA_FLASH = {type:'{$t}',title:'{$title}',message:'{$msg}'};</script>";
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $rows = db_fetch_all("SELECT key_name, value FROM settings");
        foreach ($rows as $r) {
            $cache[$r['key_name']] = $r['value'];
        }
    }
    return $cache[$key] ?? $default;
}

function setting_set(string $key, $value): void
{
    $value = (string)$value;
    db_execute(
        "INSERT INTO settings (key_name, value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value)",
        'ss',
        [$key, $value]
    );
}

function popup_get(string $key): ?array
{
    return db_fetch("SELECT * FROM popup_settings WHERE popup_key = ? LIMIT 1", 's', [$key]);
}

function legal_get(string $slug): ?array
{
    return db_fetch("SELECT * FROM legal_pages WHERE slug = ? LIMIT 1", 's', [$slug]);
}

function contact_get(): ?array
{
    return db_fetch("SELECT * FROM contact_settings ORDER BY id ASC LIMIT 1");
}

function marquee_get(): ?array
{
    return db_fetch("SELECT * FROM marquee_settings WHERE enabled = 1 ORDER BY id DESC LIMIT 1");
}

function maintenance_active(): bool
{
    if (defined('FORCE_MAINTENANCE') && FORCE_MAINTENANCE) return true;
    return (string)setting('maintenance_mode', '0') === '1';
}

function admin_log(int $admin_id, string $action, ?string $target_type = null, $target_id = null, ?string $description = null): void
{
    db_execute(
        "INSERT INTO admin_logs (admin_id, action, target_type, target_id, description, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        'issssss',
        [
            $admin_id, $action, $target_type, $target_id !== null ? (string)$target_id : null,
            $description, client_ip(), user_agent()
        ]
    );
}

function safe_back_url(string $fallback = '/'): string
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === parse_url(BASE_URL, PHP_URL_HOST)) {
        return $ref;
    }
    return url($fallback);
}

function vip_label(int $level): string
{
    return 'VIP ' . max(0, min(3, $level));
}

function vip_color(int $level): string
{
    $row = db_fetch("SELECT badge_color FROM vip_levels WHERE level = ? LIMIT 1", 'i', [$level]);
    return $row['badge_color'] ?? '#7B2FFF';
}

function vip_progress_to_next(int $level, float $totalTopup): array
{
    $next = db_fetch("SELECT level, min_topup FROM vip_levels WHERE level > ? ORDER BY level ASC LIMIT 1", 'i', [$level]);
    if (!$next) {
        return ['next_level' => null, 'next_min' => 0, 'progress_percent' => 100, 'remaining' => 0];
    }
    $nextMin = (float)$next['min_topup'];
    $current = db_fetch("SELECT min_topup FROM vip_levels WHERE level = ? LIMIT 1", 'i', [$level]);
    $curMin = (float)($current['min_topup'] ?? 0);
    $range = max(1, $nextMin - $curMin);
    $progress = max(0, min(100, (($totalTopup - $curMin) / $range) * 100));
    return [
        'next_level' => (int)$next['level'],
        'next_min' => $nextMin,
        'progress_percent' => round($progress, 2),
        'remaining' => max(0, $nextMin - $totalTopup),
    ];
}

function nav_active(string $current, string $needle): string
{
    return $current === $needle ? ' active' : '';
}

function active_page(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    return basename($script, '.php');
}

function tx_label(string $type): string
{
    return match ($type) {
        TX_PURCHASE        => 'Pembelian Paket',
        TX_PROFIT          => 'Profit Harian',
        TX_REFERRAL        => 'Komisi Referral',
        TX_WITHDRAW        => 'Penarikan',
        TX_WITHDRAW_REFUND => 'Pengembalian Penarikan',
        TX_ADMIN_ADD       => 'Penyesuaian Admin (Tambah)',
        TX_ADMIN_DEDUCT    => 'Penyesuaian Admin (Kurang)',
        TX_BONUS_REGISTER  => 'Bonus Registrasi',
        TX_VOUCHER_REDEEM  => 'Voucher Redeem',
        TX_RETURN_CAPITAL  => 'Pengembalian Modal',
        default            => ucwords(str_replace('_', ' ', $type)),
    };
}

function bank_list(): array
{
    return [
        'BCA' => 'Bank BCA',
        'BRI' => 'Bank BRI',
        'BNI' => 'Bank BNI',
        'MANDIRI' => 'Bank Mandiri',
        'CIMB' => 'Bank CIMB Niaga',
        'DANA' => 'DANA',
        'OVO'  => 'OVO',
        'GOPAY' => 'GoPay',
        'SHOPEEPAY' => 'ShopeePay',
    ];
}

function time_humanize(?string $datetime): string
{
    if (!$datetime) return '-';
    $t = strtotime($datetime);
    $diff = time() - $t;
    if ($diff < 60) return $diff . ' detik lalu';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 7 * 86400) return floor($diff / 86400) . ' hari lalu';
    return date('d M Y', $t);
}

function date_id(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) return '-';
    $t = strtotime($datetime);
    return $withTime ? date('d/m/Y H:i', $t) : date('d/m/Y', $t);
}

function masked_phone(?string $phone): string
{
    $phone = (string)$phone;
    if (strlen($phone) < 6) return $phone;
    return substr($phone, 0, 3) . str_repeat('*', max(0, strlen($phone) - 6)) . substr($phone, -3);
}

function masked_account(?string $acc): string
{
    $acc = (string)$acc;
    if (strlen($acc) < 6) return $acc;
    return substr($acc, 0, 3) . str_repeat('*', max(0, strlen($acc) - 6)) . substr($acc, -3);
}
