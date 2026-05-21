<?php
/**
 * NOXARA - Main Configuration
 * Edit this file after upload to your VPS / hosting
 */

if (!defined('NOXARA')) { define('NOXARA', true); }

// ============ DATABASE ============
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'noxara_oke12');
define('DB_USER', 'noxara_Oke12');
define('DB_PASS', 'GANTI_PASSWORD_DATABASE');

// ============ SITE ============
// BASE_URL bisa diset manual atau dibiarkan otomatis (deteksi domain aktif).
// Jika diisi manual: 'https://noxara.page'
// Jika dibiarkan kosong, sistem akan mendeteksi otomatis.
define('BASE_URL_MANUAL', '');

// Versi asset untuk cache busting (ubah saat update CSS/JS)
define('ASSET_VERSION', '1.0.0');

// Timezone
define('APP_TIMEZONE', 'Asia/Jakarta');

// Mode: 'production' = error tidak ditampilkan ke user
//       'development' = error ditampilkan
define('APP_ENV', 'production');

// Maintenance mode (override DB setting). Set true untuk paksa maintenance.
define('FORCE_MAINTENANCE', false);

// ============ SECURITY ============
// Token random untuk akses setup_check.php (ganti setelah deploy)
define('SETUP_TOKEN', 'NOXARA_SETUP_GANTI_TOKEN_INI');

// Cookie name session
define('SESSION_NAME', 'NOXARA_SID');

// Bcrypt cost (10-12 cukup, makin tinggi makin lambat)
define('BCRYPT_COST', 10);

// Login rate limit
define('LOGIN_MAX_ATTEMPT', 5);
define('LOGIN_LOCK_MINUTES', 30);

// ============ UPLOAD ============
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5 MB
define('UPLOAD_ALLOWED_EXT', 'jpg,jpeg,png,webp');
