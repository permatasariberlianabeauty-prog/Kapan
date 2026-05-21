<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Backup helper - simple metadata logger.
 * Untuk backup database aktual, gunakan fitur backup aaPanel/cPanel/mysqldump.
 * Lihat PANDUAN_VPS_AAPANEL.md.
 */

function backup_log(int $adminId, string $filename, int $sizeBytes, string $status = 'success', ?string $note = null): void
{
    db_execute(
        "INSERT INTO backup_logs (filename, size_bytes, created_by, status, note) VALUES (?, ?, ?, ?, ?)",
        'siiss',
        [$filename, $sizeBytes, $adminId, $status, $note]
    );
}

function backup_list(int $limit = 50): array
{
    return db_fetch_all("SELECT * FROM backup_logs ORDER BY created_at DESC LIMIT ?", 'i', [$limit]);
}
