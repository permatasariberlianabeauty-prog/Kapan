<?php
/**
 * NOXARA - Setup & Server Check
 *
 * SECURITY:
 * Halaman ini butuh token. Edit SETUP_TOKEN di config/config.php sebelum upload.
 * Akses: /setup_check.php?token=YOUR_TOKEN
 *
 * Setelah selesai cek server, HAPUS atau RENAME file ini!
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/constants.php';

$tokenIn = $_GET['token'] ?? $_POST['token'] ?? '';
if ($tokenIn === '' || !hash_equals(SETUP_TOKEN, $tokenIn)) {
    http_response_code(403);
    echo '<h1>403 Forbidden</h1><p>Akses ditolak. Token tidak valid.</p>';
    echo '<p>Cara akses: /setup_check.php?token=YOUR_SETUP_TOKEN</p>';
    echo '<p>Token diset di <code>config/config.php</code>, konstanta <code>SETUP_TOKEN</code>.</p>';
    exit;
}

$results = [];

// 1. PHP version
$results[] = [
    'name' => 'PHP Version',
    'expected' => '>= 8.2',
    'actual' => PHP_VERSION,
    'pass' => version_compare(PHP_VERSION, '8.2.0', '>='),
];

// 2. MySQLi extension
$results[] = [
    'name' => 'MySQLi extension',
    'expected' => 'enabled',
    'actual' => extension_loaded('mysqli') ? 'enabled' : 'disabled',
    'pass' => extension_loaded('mysqli'),
];

// 3. Other extensions
foreach (['json', 'mbstring', 'session', 'fileinfo'] as $ext) {
    $results[] = [
        'name' => 'PHP ext: ' . $ext,
        'expected' => 'enabled',
        'actual' => extension_loaded($ext) ? 'enabled' : 'disabled',
        'pass' => extension_loaded($ext),
    ];
}

// 4. Folder permissions
$folders = ['uploads', 'logs', 'backups', 'uploads/avatars', 'uploads/products', 'uploads/banners'];
foreach ($folders as $f) {
    $path = ROOT_PATH . '/' . $f;
    $exists = is_dir($path);
    $writable = is_writable($path);
    $results[] = [
        'name' => 'Folder ' . $f,
        'expected' => 'writable',
        'actual' => !$exists ? 'tidak ada' : ($writable ? 'OK (writable)' : 'TIDAK writable'),
        'pass' => $exists && $writable,
    ];
}

// 5. Database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int)DB_PORT);
    $dbOk = !$conn->connect_error;
    $dbMsg = $dbOk ? 'Terhubung ke ' . DB_NAME . ' di ' . DB_HOST : $conn->connect_error;
} catch (Throwable $e) {
    $dbOk = false;
    $dbMsg = $e->getMessage();
}
$results[] = [
    'name' => 'Database connection',
    'expected' => 'connected',
    'actual' => $dbMsg,
    'pass' => $dbOk,
];

// 6. Tables exist (sample)
if ($dbOk) {
    $needed = ['users', 'user_wallets', 'products', 'admin_users', 'vip_levels'];
    $missing = [];
    foreach ($needed as $tb) {
        $r = $conn->query("SHOW TABLES LIKE '{$tb}'");
        if (!$r || $r->num_rows === 0) $missing[] = $tb;
    }
    $results[] = [
        'name' => 'Tabel database utama',
        'expected' => 'lengkap',
        'actual' => empty($missing) ? 'OK' : 'Hilang: ' . implode(', ', $missing),
        'pass' => empty($missing),
    ];
}

// 7. BASE_URL
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$detectedBaseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$results[] = [
    'name' => 'BASE_URL',
    'expected' => 'detected',
    'actual' => (defined('BASE_URL_MANUAL') && BASE_URL_MANUAL ? BASE_URL_MANUAL : $detectedBaseUrl),
    'pass' => true,
];

$allPass = !in_array(false, array_column($results, 'pass'), true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NOXARA - Setup Check</title>
<style>
body { background:#0A0E1A; color:#EAF1FF; font-family: system-ui, sans-serif; margin:0; padding:24px; }
.box { max-width:760px; margin:0 auto; }
h1 { font-weight:800; background:linear-gradient(135deg,#00D4FF,#7B2FFF); -webkit-background-clip:text; background-clip:text; -webkit-text-fill-color:transparent; }
table { width:100%; border-collapse:collapse; background:#0F1629; border:1px solid rgba(255,255,255,.06); border-radius:12px; overflow:hidden; }
th, td { padding:10px 14px; text-align:left; border-bottom:1px solid rgba(255,255,255,.06); font-size:14px; }
th { background:#141C36; font-size:12px; text-transform:uppercase; letter-spacing:.05em; }
tr:last-child td { border-bottom:0; }
.pass { color:#2DD881; font-weight:700; }
.fail { color:#FF4D6D; font-weight:700; }
.summary { padding:16px; border-radius:12px; margin:14px 0; font-weight:700; }
.summary.ok { background:rgba(45,216,129,.1); color:#2DD881; border:1px solid rgba(45,216,129,.3); }
.summary.bad { background:rgba(255,77,109,.1); color:#FF4D6D; border:1px solid rgba(255,77,109,.3); }
code { background:#141C36; padding:2px 6px; border-radius:4px; }
.warn { padding:10px 14px; background:rgba(255,183,43,.1); border:1px solid rgba(255,183,43,.3); border-radius:10px; color:#FFB72B; font-size:13px; margin-top:14px; }
</style>
</head>
<body>
<div class="box">
  <h1>NOXARA - Setup Check</h1>
  <p>Versi: <?= htmlspecialchars(ASSET_VERSION) ?> &middot; Waktu: <?= date('d M Y H:i:s') ?></p>

  <div class="summary <?= $allPass ? 'ok' : 'bad' ?>">
    <?= $allPass ? '✅ Semua check passed. Server siap melayani NOXARA.' : '⚠️ Ada beberapa item yang gagal. Perbaiki dulu sebelum lanjut.' ?>
  </div>

  <table>
    <thead><tr><th>Item</th><th>Expected</th><th>Actual</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($results as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['name']) ?></td>
        <td><?= htmlspecialchars($r['expected']) ?></td>
        <td><?= htmlspecialchars((string)$r['actual']) ?></td>
        <td><?= $r['pass'] ? '<span class="pass">✓ PASS</span>' : '<span class="fail">✗ FAIL</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="warn">
    🔒 <strong>PENTING:</strong> Setelah selesai cek server, <strong>HAPUS file <code>setup_check.php</code></strong> atau ganti <code>SETUP_TOKEN</code> di <code>config/config.php</code> untuk keamanan.
  </div>

  <p style="margin-top:24px;"><a href="<?= htmlspecialchars($detectedBaseUrl) ?>" style="color:#00D4FF;">→ Buka NOXARA</a></p>
</div>
</body>
</html>
