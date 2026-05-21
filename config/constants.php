<?php
if (!defined('NOXARA')) { exit('No direct access'); }

// ============ APP META ============
define('APP_NAME', 'NOXARA');
define('APP_TAGLINE', 'Invest Smarter, Grow Faster');
define('APP_LANG', 'id');

// ============ PATHS ============
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('BACKUPS_PATH', ROOT_PATH . '/backups');
define('LOGS_PATH', ROOT_PATH . '/logs');

// ============ TRANSACTION TYPES ============
define('TX_PURCHASE', 'purchase');
define('TX_PROFIT', 'profit');
define('TX_REFERRAL', 'referral');
define('TX_WITHDRAW', 'withdraw');
define('TX_WITHDRAW_REFUND', 'withdraw_refund');
define('TX_ADMIN_ADD', 'admin_add');
define('TX_ADMIN_DEDUCT', 'admin_deduct');
define('TX_BONUS_REGISTER', 'bonus_register');
define('TX_VOUCHER_REDEEM', 'voucher_redeem');
define('TX_RETURN_CAPITAL', 'return_capital');

define('DIR_IN', 'in');
define('DIR_OUT', 'out');

// ============ WALLET TYPES ============
define('WALLET_BALANCE', 'balance');
define('WALLET_BONUS', 'bonus_balance');

// ============ STATUS ============
define('STATUS_PENDING', 'pending');
define('STATUS_APPROVED', 'approved');
define('STATUS_REJECTED', 'rejected');
define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');
define('STATUS_COMPLETED', 'completed');

// ============ ADMIN ROLES ============
define('ROLE_SUPERADMIN', 'superadmin');
define('ROLE_CS', 'cs');
define('ROLE_FINANCE', 'finance');
