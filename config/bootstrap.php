<?php
/**
 * NOXARA Bootstrap
 * Loads config, constants, database, session, csrf, helpers.
 * Include this from every entry point.
 */

if (!defined('NOXARA')) { define('NOXARA', true); }

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/constants.php';

// Error handling
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOGS_PATH . '/php_errors.log');
}

date_default_timezone_set(APP_TIMEZONE);

// Auto BASE_URL
if (!defined('BASE_URL')) {
    if (defined('BASE_URL_MANUAL') && BASE_URL_MANUAL !== '') {
        define('BASE_URL', rtrim(BASE_URL_MANUAL, '/'));
    } else {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        define('BASE_URL', $scheme . '://' . $host);
    }
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/wallet.php';
require_once ROOT_PATH . '/includes/ledger.php';
require_once ROOT_PATH . '/includes/vip.php';
require_once ROOT_PATH . '/includes/referral.php';
require_once ROOT_PATH . '/includes/notification.php';
require_once ROOT_PATH . '/includes/mining.php';
require_once ROOT_PATH . '/includes/upload.php';
require_once ROOT_PATH . '/includes/captcha.php';
require_once ROOT_PATH . '/includes/topup.php';
require_once ROOT_PATH . '/includes/activity_feed.php';
require_once ROOT_PATH . '/includes/achievement.php';
require_once ROOT_PATH . '/includes/daily_bonus.php';
