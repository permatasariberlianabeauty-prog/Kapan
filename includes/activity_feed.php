<?php
if (!defined('NOXARA')) { exit('No direct access'); }

function feed_mask_username(string $username): string
{
    $u = preg_replace('/[^a-zA-Z0-9]/', '', $username);
    if (strlen($u) <= 2) return $u . '***';
    return substr($u, 0, 1) . str_repeat('*', max(2, strlen($u) - 2)) . substr($u, -1);
}

function feed_push(int $userId, string $eventType, float $amount = 0, ?string $meta = null): int
{
    $u = db_fetch("SELECT username FROM users WHERE id = ? LIMIT 1", 'i', [$userId]);
    $masked = $u ? feed_mask_username($u['username']) : 'User***';
    $r = db_execute(
        "INSERT INTO activity_feed (user_id, username_masked, event_type, amount, meta) VALUES (?, ?, ?, ?, ?)",
        'issds',
        [$userId, $masked, $eventType, $amount, $meta]
    );
    // Cap
    db_execute("DELETE FROM activity_feed WHERE id < (SELECT id FROM (SELECT id FROM activity_feed ORDER BY id DESC LIMIT 1 OFFSET 200) AS x)");
    return (int)$r['insert_id'];
}

function feed_push_system(string $username, string $eventType, float $amount = 0, ?string $meta = null): void
{
    db_execute(
        "INSERT INTO activity_feed (user_id, username_masked, event_type, amount, meta) VALUES (NULL, ?, ?, ?, ?)",
        'ssds',
        [$username, $eventType, $amount, $meta]
    );
}

function feed_get(int $limit = 20): array
{
    return db_fetch_all("SELECT * FROM activity_feed ORDER BY id DESC LIMIT ?", 'i', [$limit]);
}

function feed_label(array $f): string
{
    $masked = e($f['username_masked']);
    $amt = $f['amount'] ? format_rp((float)$f['amount']) : '';
    return match ($f['event_type']) {
        'topup'        => "{$masked} top up {$amt}",
        'mining_claim' => "{$masked} klaim mining {$amt}",
        'withdraw'     => "{$masked} tarik {$amt}",
        'purchase'     => "{$masked} beli paket {$amt}",
        'vip_up'       => "{$masked} naik VIP " . e((string)($f['meta'] ?? '')),
        'spin_win'     => "{$masked} menang spin {$amt}",
        'register'     => "{$masked} bergabung",
        'badge_unlock' => "{$masked} unlock " . e((string)($f['meta'] ?? '')),
        default        => "{$masked} aktivitas",
    };
}
