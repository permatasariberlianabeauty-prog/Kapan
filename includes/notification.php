<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Notification helpers
 */

function notif_push(?int $userId, string $title, string $message, string $type = 'info', ?string $link = null): int
{
    $r = db_execute(
        "INSERT INTO notifications (user_id, title, message, type, link, is_broadcast)
         VALUES (?, ?, ?, ?, ?, ?)",
        'issssi',
        [$userId, $title, $message, $type, $link, $userId === null ? 1 : 0]
    );
    return (int)$r['insert_id'];
}

function notif_broadcast(string $title, string $message, string $type = 'info', ?string $link = null): int
{
    return notif_push(null, $title, $message, $type, $link);
}

function notif_unread_count(int $userId): int
{
    $r = db_fetch(
        "SELECT COUNT(*) AS c FROM notifications
         WHERE (user_id = ? OR is_broadcast = 1) AND is_read = 0",
        'i', [$userId]
    );
    return (int)($r['c'] ?? 0);
}

function notif_list(int $userId, int $limit = 30): array
{
    return db_fetch_all(
        "SELECT * FROM notifications
         WHERE user_id = ? OR is_broadcast = 1
         ORDER BY created_at DESC LIMIT ?",
        'ii', [$userId, $limit]
    );
}

function notif_mark_read(int $userId, ?int $notifId = null): void
{
    if ($notifId !== null) {
        db_execute("UPDATE notifications SET is_read = 1, read_at = NOW()
                    WHERE id = ? AND (user_id = ? OR is_broadcast = 1)",
            'ii', [$notifId, $userId]);
    } else {
        db_execute("UPDATE notifications SET is_read = 1, read_at = NOW()
                    WHERE (user_id = ? OR is_broadcast = 1) AND is_read = 0",
            'i', [$userId]);
    }
}
