<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * File upload helpers
 */

function upload_validate(array $file, ?string $allowedExtCsv = null, ?int $maxSize = null): array
{
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'File tidak terupload dengan benar'];
    }
    $allowed = explode(',', strtolower($allowedExtCsv ?? UPLOAD_ALLOWED_EXT));
    $allowed = array_map('trim', $allowed);
    $maxSize = $maxSize ?? UPLOAD_MAX_SIZE;

    if ((int)$file['size'] > $maxSize) {
        return ['ok' => false, 'message' => 'Ukuran file terlalu besar. Maks ' . round($maxSize / 1024 / 1024, 1) . ' MB'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'message' => 'Tipe file tidak diizinkan'];
    }

    // MIME check
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']) ?: '';
        finfo_close($finfo);
    }
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if ($mime && !in_array($mime, $allowedMime, true)) {
        return ['ok' => false, 'message' => 'MIME file tidak valid: ' . $mime];
    }

    // Reject suspicious extensions
    $bad = ['php', 'phtml', 'phar', 'js', 'html', 'htm', 'svg', 'exe', 'sh', 'py'];
    if (in_array($ext, $bad, true)) {
        return ['ok' => false, 'message' => 'Tipe file dilarang'];
    }

    return ['ok' => true, 'ext' => $ext, 'mime' => $mime];
}

function upload_save(array $file, string $subdir, ?string $allowedExtCsv = null, ?int $maxSize = null): array
{
    $check = upload_validate($file, $allowedExtCsv, $maxSize);
    if (!$check['ok']) return $check;

    $subdir = trim($subdir, '/');
    $dir = UPLOADS_PATH . '/' . $subdir;
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['ok' => false, 'message' => 'Gagal membuat folder upload'];
        }
    }

    $name = bin2hex(random_bytes(8)) . '.' . $check['ext'];
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'message' => 'Gagal memindahkan file'];
    }
    chmod($dest, 0644);

    return [
        'ok' => true,
        'path' => 'uploads/' . $subdir . '/' . $name,
        'url' => url('uploads/' . $subdir . '/' . $name),
    ];
}
