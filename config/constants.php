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



// ============ v2 ADDITIONAL CONSTANTS ============
define('TX_TOPUP', 'topup');
define('TX_TOPUP_FEE', 'topup_fee');
define('TX_TOPUP_BONUS', 'topup_bonus');
define('TX_BONUS_CHECKIN', 'bonus_checkin');
define('TX_BONUS_SPIN', 'bonus_spin');
define('TX_BONUS_QUEST', 'bonus_quest');
define('TX_BONUS_MYSTERY', 'bonus_mystery');
define('TX_BONUS_COIN_HUNT', 'bonus_coin_hunt');
define('TX_BONUS_ACHIEVEMENT', 'bonus_achievement');
define('TX_BONUS_BIRTHDAY', 'bonus_birthday');
define('TX_BONUS_FIRST_TOPUP', 'bonus_first_topup');
define('TX_BONUS_CASHBACK', 'bonus_cashback');
define('TX_BONUS_LUCKY_DRAW', 'bonus_lucky_draw');
define('TX_BONUS_WATCH_EARN', 'bonus_watch_earn');
define('TX_MINING_START', 'mining_start');

define('MINING_DURATION_HOURS', 2);
define('MINING_RESET_HOUR', 0);
define('MINING_RESET_MINUTE', 1);

define('CAPTCHA_TYPE_SLIDER', 'slider');
define('CAPTCHA_TOLERANCE_PX', 8);
define('CAPTCHA_MIN_DRAG_MS', 300);
