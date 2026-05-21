-- =====================================================
-- NOXARA - Database Schema
-- Import via phpMyAdmin / aaPanel / mysql CLI
-- Database harus sudah dibuat (kosong) sebelum import
-- =====================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- =====================================================
-- ADMIN USERS
-- Default: superadmin / Admin@123456
-- =====================================================
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `role` ENUM('superadmin','cs','finance') NOT NULL DEFAULT 'cs',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME DEFAULT NULL,
  `last_login_ip` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USERS (members)
-- =====================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `pin` VARCHAR(255) DEFAULT NULL,
  `full_name` VARCHAR(100) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `vip_level` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `referral_code` VARCHAR(20) NOT NULL,
  `referred_by` INT UNSIGNED DEFAULT NULL,
  `total_topup` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_purchase` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `last_login_at` DATETIME DEFAULT NULL,
  `last_login_ip` VARCHAR(45) DEFAULT NULL,
  `pin_locked_until` DATETIME DEFAULT NULL,
  `failed_login_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `withdraw_locked_until` DATETIME DEFAULT NULL,
  `status` ENUM('active','blocked','frozen') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`),
  UNIQUE KEY `uniq_email` (`email`),
  UNIQUE KEY `uniq_phone` (`phone`),
  UNIQUE KEY `uniq_referral_code` (`referral_code`),
  KEY `idx_referred_by` (`referred_by`),
  KEY `idx_vip_level` (`vip_level`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USER WALLETS
-- =====================================================
CREATE TABLE IF NOT EXISTS `user_wallets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `balance` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `bonus_balance` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_withdraw` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_profit` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_referral` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_investment` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_wallet` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USER SESSIONS
-- =====================================================
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `session_id` VARCHAR(128) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_activity_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_session_user` (`user_id`),
  KEY `idx_session_id` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- LOGIN LOGS
-- =====================================================
CREATE TABLE IF NOT EXISTS `user_login_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('success','failed','locked') NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_user` (`user_id`),
  KEY `idx_login_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VIP LEVELS (0-3)
-- =====================================================
CREATE TABLE IF NOT EXISTS `vip_levels` (
  `level` TINYINT UNSIGNED NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `min_topup` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `min_withdraw` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `withdraw_fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `max_withdraw_per_day` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `description` TEXT DEFAULT NULL,
  `badge_color` VARCHAR(20) NOT NULL DEFAULT '#7B2FFF',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VIP CODES (kode redeem upgrade VIP)
-- =====================================================
CREATE TABLE IF NOT EXISTS `vip_codes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `target_vip_level` TINYINT UNSIGNED NOT NULL,
  `max_uses` INT UNSIGNED NOT NULL DEFAULT 1,
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATETIME DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vip_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BANK ACCOUNTS (user)
-- =====================================================
CREATE TABLE IF NOT EXISTS `bank_accounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `bank_code` VARCHAR(20) NOT NULL,
  `bank_name` VARCHAR(50) NOT NULL,
  `account_number` VARCHAR(30) NOT NULL,
  `account_name` VARCHAR(100) NOT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bank_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- WITHDRAWALS
-- =====================================================
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `fee` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `net_amount` DECIMAL(18,2) NOT NULL,
  `vip_level` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `bank_code` VARCHAR(20) NOT NULL,
  `bank_name` VARCHAR(50) NOT NULL,
  `account_number` VARCHAR(30) NOT NULL,
  `account_name` VARCHAR(100) NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `admin_note` TEXT DEFAULT NULL,
  `processed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_wd_user` (`user_id`),
  KEY `idx_wd_status` (`status`),
  KEY `idx_wd_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TRANSACTIONS (high-level: pembelian, withdraw, dll)
-- =====================================================
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(40) NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'completed',
  `reference_type` VARCHAR(40) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tx_user` (`user_id`),
  KEY `idx_tx_type` (`type`),
  KEY `idx_tx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TRANSACTION LEDGER (audit trail per perubahan saldo)
-- =====================================================
CREATE TABLE IF NOT EXISTS `transaction_ledger` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `wallet_type` ENUM('balance','bonus_balance') NOT NULL,
  `transaction_type` VARCHAR(40) NOT NULL,
  `direction` ENUM('in','out') NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `balance_before` DECIMAL(18,2) NOT NULL,
  `balance_after` DECIMAL(18,2) NOT NULL,
  `reference_type` VARCHAR(40) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ledger_user` (`user_id`),
  KEY `idx_ledger_type` (`transaction_type`),
  KEY `idx_ledger_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- PRODUCT CATEGORIES
-- =====================================================
CREATE TABLE IF NOT EXISTS `product_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `slug` VARCHAR(60) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(40) NOT NULL DEFAULT 'mining',
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- PRODUCTS (paket mining)
-- =====================================================
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `code` VARCHAR(40) NOT NULL,
  `price` DECIMAL(18,2) NOT NULL,
  `daily_profit` DECIMAL(18,2) NOT NULL,
  `duration_days` INT UNSIGNED NOT NULL DEFAULT 30,
  `total_profit` DECIMAL(18,2) NOT NULL,
  `roi_percent` DECIMAL(6,2) NOT NULL DEFAULT 0,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `min_vip` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_per_user` INT UNSIGNED NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_prod_code` (`code`),
  KEY `idx_prod_cat` (`category_id`),
  KEY `idx_prod_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USER PRODUCTS (paket aktif user)
-- =====================================================
CREATE TABLE IF NOT EXISTS `user_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(80) NOT NULL,
  `purchase_price` DECIMAL(18,2) NOT NULL,
  `daily_profit` DECIMAL(18,2) NOT NULL,
  `duration_days` INT UNSIGNED NOT NULL,
  `days_claimed` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_earned` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `last_claim_at` DATETIME DEFAULT NULL,
  `next_claim_at` DATETIME DEFAULT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `voucher_code` VARCHAR(50) DEFAULT NULL,
  `discount_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `paid_from_balance` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `paid_from_bonus` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `status` ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_up_user` (`user_id`),
  KEY `idx_up_status` (`status`),
  KEY `idx_up_next_claim` (`next_claim_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- MINING LOGS (klaim profit harian)
-- =====================================================
CREATE TABLE IF NOT EXISTS `mining_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `user_product_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `claim_date` DATE NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_claim_per_day` (`user_product_id`,`claim_date`),
  KEY `idx_ml_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- REFERRALS (relasi)
-- =====================================================
CREATE TABLE IF NOT EXISTS `referrals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `upline_id` INT UNSIGNED NOT NULL,
  `level` TINYINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ref` (`user_id`,`upline_id`,`level`),
  KEY `idx_ref_upline` (`upline_id`,`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- COMMISSIONS (record bonus referral)
-- =====================================================
CREATE TABLE IF NOT EXISTS `commissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `from_user_id` INT UNSIGNED NOT NULL,
  `level` TINYINT UNSIGNED NOT NULL,
  `percent` DECIMAL(6,3) NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `source` VARCHAR(40) NOT NULL DEFAULT 'product_purchase',
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_com_user` (`user_id`),
  KEY `idx_com_from` (`from_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- COMMISSION SETTINGS (persen per level)
-- =====================================================
CREATE TABLE IF NOT EXISTS `commission_settings` (
  `level` TINYINT UNSIGNED NOT NULL,
  `percent` DECIMAL(6,3) NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VOUCHERS (3 jenis: product_discount, topup_bonus, cash_redeem)
-- =====================================================
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(100) DEFAULT NULL,
  `type` ENUM('product_discount','topup_bonus','cash_redeem') NOT NULL,
  `value_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `value` DECIMAL(18,2) NOT NULL,
  `min_vip` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_vip` TINYINT UNSIGNED NOT NULL DEFAULT 99,
  `max_uses` INT UNSIGNED NOT NULL DEFAULT 0,
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `max_per_user` INT UNSIGNED NOT NULL DEFAULT 1,
  `min_purchase` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `applicable_products` TEXT DEFAULT NULL,
  `wallet_target` ENUM('balance','bonus_balance') NOT NULL DEFAULT 'bonus_balance',
  `expires_at` DATETIME DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_voucher_code` (`code`),
  KEY `idx_voucher_type` (`type`),
  KEY `idx_voucher_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USER VOUCHERS (riwayat pemakaian)
-- =====================================================
CREATE TABLE IF NOT EXISTS `user_vouchers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `voucher_id` INT UNSIGNED NOT NULL,
  `voucher_code` VARCHAR(50) NOT NULL,
  `type` VARCHAR(30) NOT NULL,
  `value` DECIMAL(18,2) NOT NULL,
  `discount_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `reference_type` VARCHAR(40) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `used_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_uv_user` (`user_id`),
  KEY `idx_uv_voucher` (`voucher_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ADS (Fase 2 - skeleton)
-- =====================================================
CREATE TABLE IF NOT EXISTS `ads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `reward_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 30,
  `daily_limit` INT UNSIGNED NOT NULL DEFAULT 5,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ad_watches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `ad_id` INT UNSIGNED NOT NULL,
  `reward_amount` DECIMAL(18,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aw_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ad_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_name` VARCHAR(60) NOT NULL,
  `value` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ad_setting` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DAILY REWARDS (Fase 2 - skeleton)
-- =====================================================
CREATE TABLE IF NOT EXISTS `daily_reward_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `reset_streak_after_miss` TINYINT(1) NOT NULL DEFAULT 1,
  `wallet_target` ENUM('balance','bonus_balance') NOT NULL DEFAULT 'bonus_balance',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_reward_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `day_number` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `is_special` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_day` (`day_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_daily_claims` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `claim_date` DATE NOT NULL,
  `day_number` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_claim` (`user_id`,`claim_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- MISSIONS (Fase 2 - skeleton)
-- =====================================================
CREATE TABLE IF NOT EXISTS `missions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `target_value` INT UNSIGNED NOT NULL DEFAULT 1,
  `reward_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `mission_type` VARCHAR(40) NOT NULL DEFAULT 'daily',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_missions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `mission_id` INT UNSIGNED NOT NULL,
  `progress` INT UNSIGNED NOT NULL DEFAULT 0,
  `completed` TINYINT(1) NOT NULL DEFAULT 0,
  `claimed` TINYINT(1) NOT NULL DEFAULT 0,
  `claimed_at` DATETIME DEFAULT NULL,
  `period_key` VARCHAR(20) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_um` (`user_id`,`mission_id`,`period_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CHAT (Fase 2 - skeleton)
-- =====================================================
CREATE TABLE IF NOT EXISTS `chat_rooms` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `last_message` TEXT DEFAULT NULL,
  `unread_user` INT UNSIGNED NOT NULL DEFAULT 0,
  `unread_admin` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_activity_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_chat_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` INT UNSIGNED NOT NULL,
  `sender_type` ENUM('user','admin') NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `attachment` VARCHAR(255) DEFAULT NULL,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cm_room` (`room_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- NOTIFICATIONS
-- =====================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(40) NOT NULL DEFAULT 'info',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `is_broadcast` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  KEY `idx_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_name` VARCHAR(60) NOT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_notif_key` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BANNERS
-- =====================================================
CREATE TABLE IF NOT EXISTS `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `position` VARCHAR(40) NOT NULL DEFAULT 'home_slider',
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ANNOUNCEMENTS / PLATFORM INFO / CONTACT / MARQUEE
-- =====================================================
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `content` TEXT NOT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `platform_info` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_name` VARCHAR(60) NOT NULL,
  `value` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_platform_key` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `whatsapp_number` VARCHAR(30) DEFAULT NULL,
  `whatsapp_group` VARCHAR(255) DEFAULT NULL,
  `telegram` VARCHAR(255) DEFAULT NULL,
  `email_support` VARCHAR(120) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `marquee_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `text` TEXT NOT NULL,
  `speed` INT UNSIGNED NOT NULL DEFAULT 50,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- POPUP SETTINGS
-- =====================================================
CREATE TABLE IF NOT EXISTS `popup_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `popup_key` VARCHAR(60) NOT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `title` VARCHAR(150) DEFAULT NULL,
  `message` TEXT DEFAULT NULL,
  `type` ENUM('success','error','warning','info') NOT NULL DEFAULT 'info',
  `image` VARCHAR(255) DEFAULT NULL,
  `button_text` VARCHAR(50) DEFAULT NULL,
  `button_link` VARCHAR(255) DEFAULT NULL,
  `display_mode` ENUM('always','once_session','once_day') NOT NULL DEFAULT 'once_session',
  `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_popup_key` (`popup_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SETTINGS (key-value generic)
-- =====================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_name` VARCHAR(80) NOT NULL,
  `value` TEXT DEFAULT NULL,
  `category` VARCHAR(40) NOT NULL DEFAULT 'general',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_setting_key` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- LEADERBOARD CACHE
-- =====================================================
CREATE TABLE IF NOT EXISTS `leaderboard_cache` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `score` DECIMAL(18,2) NOT NULL,
  `period` VARCHAR(20) NOT NULL DEFAULT 'all_time',
  `rank_position` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lb_period_rank` (`period`,`rank_position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ADMIN LOGS
-- =====================================================
CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `action` VARCHAR(80) NOT NULL,
  `target_type` VARCHAR(40) DEFAULT NULL,
  `target_id` BIGINT UNSIGNED DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CRON LOGS
-- =====================================================
CREATE TABLE IF NOT EXISTS `cron_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_name` VARCHAR(60) NOT NULL,
  `status` ENUM('success','failed','running') NOT NULL,
  `output` TEXT DEFAULT NULL,
  `duration_ms` INT UNSIGNED NOT NULL DEFAULT 0,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finished_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cron_job` (`job_name`,`started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- PASSWORD RESETS
-- =====================================================
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token` VARCHAR(120) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `requested_by_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_reset_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BACKUP LOGS
-- =====================================================
CREATE TABLE IF NOT EXISTS `backup_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `filename` VARCHAR(255) NOT NULL,
  `size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('success','failed') NOT NULL DEFAULT 'success',
  `note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- LEGAL PAGES
-- =====================================================
CREATE TABLE IF NOT EXISTS `legal_pages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `content` LONGTEXT DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_legal_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ADMIN SECURITY LOGS (login admin & sensitive actions)
-- =====================================================
CREATE TABLE IF NOT EXISTS `admin_security_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  `event` VARCHAR(60) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `metadata` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_asl_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- WALLET ADJUSTMENTS (koreksi saldo manual oleh admin)
-- =====================================================
CREATE TABLE IF NOT EXISTS `wallet_adjustments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `admin_id` INT UNSIGNED NOT NULL,
  `wallet_type` ENUM('balance','bonus_balance') NOT NULL,
  `action` ENUM('add','deduct') NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `balance_before` DECIMAL(18,2) NOT NULL,
  `balance_after` DECIMAL(18,2) NOT NULL,
  `reason` TEXT NOT NULL,
  `count_as_topup` TINYINT(1) NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_wa_user` (`user_id`),
  KEY `idx_wa_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- =====================================================
-- SEED DATA
-- =====================================================
-- =====================================================

-- Admin default (password: Admin@123456)
INSERT INTO `admin_users` (`username`,`password`,`full_name`,`email`,`role`,`status`) VALUES
('superadmin','$2b$10$MS5S3M870PQ4g2kPJkoPHO6bOSPwNbg4zjxE3Ghs1aqZMCE/Yvvk2','Super Admin','admin@noxara.page','superadmin','active');

-- VIP Levels (0 sampai 3)
INSERT INTO `vip_levels` (`level`,`name`,`min_topup`,`min_withdraw`,`withdraw_fee_percent`,`max_withdraw_per_day`,`description`,`badge_color`) VALUES
(0,'VIP 0',0.00,100000.00,10.00,5000000.00,'Member baru. Tanpa syarat isi ulang.','#9CA3AF'),
(1,'VIP 1',50000.00,50000.00,5.00,10000000.00,'Total isi ulang minimal Rp 50.000','#00D4FF'),
(2,'VIP 2',150000.00,30000.00,3.00,30000000.00,'Total isi ulang minimal Rp 150.000','#7B2FFF'),
(3,'VIP 3',1000000.00,0.00,0.00,100000000.00,'Total isi ulang minimal Rp 1.000.000 - tanpa min WD, fee gratis','#FFD700');

-- Commission Settings (3 level)
INSERT INTO `commission_settings` (`level`,`percent`,`enabled`) VALUES
(1,3.000,1),
(2,1.500,1),
(3,0.750,1);

-- Product Categories (3 kategori)
INSERT INTO `product_categories` (`id`,`name`,`slug`,`description`,`icon`,`sort_order`,`status`) VALUES
(1,'Mining Pemula','stone','Paket modal kecil cocok untuk pemula','stone',1,'active'),
(2,'Mining Menengah','iron','Paket modal sedang dengan ROI lebih tinggi','iron',2,'active'),
(3,'Mining Premium','gold','Paket eksklusif modal besar','gold',3,'active');

-- Products (15 produk, semua durasi 30 hari)
INSERT INTO `products` (`category_id`,`name`,`code`,`price`,`daily_profit`,`duration_days`,`total_profit`,`roi_percent`,`description`,`min_vip`,`sort_order`,`status`) VALUES
-- STONE
(1,'STONE I','STONE-I',50000.00,2250.00,30,67500.00,35.00,'Cocok untuk pemula. Modal terjangkau, profit harian stabil 30 hari.',0,1,'active'),
(1,'STONE II','STONE-II',150000.00,7000.00,30,210000.00,40.00,'Naik kelas dari Stone I. Profit harian lebih besar.',0,2,'active'),
(1,'STONE III','STONE-III',300000.00,14500.00,30,435000.00,45.00,'Pilihan favorit pemula. Balik modal lebih cepat.',0,3,'active'),
(1,'STONE IV','STONE-IV',500000.00,25000.00,30,750000.00,50.00,'Modal sedang dengan ROI 50% dalam 30 hari.',0,4,'active'),
(1,'STONE V','STONE-V',1000000.00,53000.00,30,1590000.00,59.00,'Top tier kategori Stone. Profit harian lumayan besar.',0,5,'active'),
-- IRON
(2,'IRON I','IRON-I',2500000.00,137500.00,30,4125000.00,65.00,'Mulai serius berinvestasi. ROI 65% dalam 30 hari.',0,6,'active'),
(2,'IRON II','IRON-II',5000000.00,283000.00,30,8490000.00,69.80,'Modal menengah, target ROI 70%.',0,7,'active'),
(2,'IRON III','IRON-III',10000000.00,583000.00,30,17490000.00,74.90,'Mining intensif untuk hasil maksimal.',0,8,'active'),
(2,'IRON IV','IRON-IV',20000000.00,1200000.00,30,36000000.00,80.00,'Profit harian 1.2 juta selama 30 hari.',1,9,'active'),
(2,'IRON V','IRON-V',35000000.00,2158000.00,30,64740000.00,85.00,'Top tier Iron. Bonus VIP otomatis.',1,10,'active'),
-- GOLD
(3,'GOLD I','GOLD-I',60000000.00,3800000.00,30,114000000.00,90.00,'Eksklusif. Profit 3.8 juta per hari.',2,11,'active'),
(3,'GOLD II','GOLD-II',120000000.00,7800000.00,30,234000000.00,95.00,'Premium tier. ROI 95%.',2,12,'active'),
(3,'GOLD III','GOLD-III',250000000.00,16700000.00,30,501000000.00,100.40,'High roller. Modal balik 100% sebulan.',2,13,'active'),
(3,'GOLD IV','GOLD-IV',500000000.00,35000000.00,30,1050000000.00,110.00,'Tier eksekutif. ROI 110%.',3,14,'active'),
(3,'GOLD V','GOLD-V',1000000000.00,73300000.00,30,2199000000.00,119.90,'Tier tertinggi. Khusus investor kelas atas.',3,15,'active');

-- Settings (general)
INSERT INTO `settings` (`key_name`,`value`,`category`) VALUES
('site_name','NOXARA','general'),
('site_tagline','Invest Smarter, Grow Faster','general'),
('site_logo','','general'),
('maintenance_mode','0','general'),
('maintenance_message','Website sedang dalam perbaikan. Mohon tunggu.','general'),
('register_enabled','1','auth'),
('register_bonus_enabled','1','auth'),
('register_bonus_amount','10000','auth'),
('register_bonus_wallet','bonus_balance','auth'),
('referral_required_on_register','0','auth'),
('withdraw_enabled','1','withdraw'),
('withdraw_open_hour','08','withdraw'),
('withdraw_close_hour','22','withdraw'),
('withdraw_pin_change_lock_hours','24','withdraw'),
('withdraw_max_pending_per_user','1','withdraw'),
('hero_member_count','284750','stats'),
('hero_payout_total','15800000000','stats'),
('hero_rating','4.9','stats'),
('hero_year','2024','stats'),
('upload_max_size','5242880','upload'),
('upload_allowed_ext','jpg,jpeg,png,webp','upload');

-- Popup Settings
INSERT INTO `popup_settings` (`popup_key`,`enabled`,`title`,`message`,`type`,`button_text`,`button_link`,`display_mode`) VALUES
('welcome',1,'Selamat Datang di NOXARA','Halo investor cerdas! Bergabunglah ke grup WhatsApp kami untuk update profit harian, info paket terbaru, dan tips investasi.','info','Gabung Grup WhatsApp','https://chat.whatsapp.com/PLACEHOLDER','once_session'),
('login_success',1,'Login Berhasil','Selamat datang kembali!','success',NULL,NULL,'always'),
('register_success',1,'Pendaftaran Berhasil','Akun Anda berhasil dibuat. Silakan login.','success',NULL,NULL,'always'),
('purchase_success',1,'Pembelian Berhasil','Paket Anda sudah aktif. Profit pertama bisa diklaim besok.','success',NULL,NULL,'always'),
('claim_success',1,'Klaim Berhasil','Profit telah masuk ke saldo Anda.','success',NULL,NULL,'always'),
('withdraw_submitted',1,'Penarikan Diajukan','Permintaan penarikan Anda sedang diproses admin.','info',NULL,NULL,'always');

-- Daily Reward Settings
INSERT INTO `daily_reward_settings` (`enabled`,`reset_streak_after_miss`,`wallet_target`) VALUES (1,1,'bonus_balance');

INSERT INTO `daily_reward_items` (`day_number`,`amount`,`is_special`) VALUES
(1,500.00,0),(2,1000.00,0),(3,1500.00,0),(4,2000.00,0),
(5,2500.00,0),(6,3000.00,0),(7,5000.00,1);

-- Contact Settings
INSERT INTO `contact_settings` (`whatsapp_number`,`whatsapp_group`,`telegram`,`email_support`,`address`) VALUES
('6281234567890','https://chat.whatsapp.com/PLACEHOLDER','https://t.me/noxara','support@noxara.page','Jakarta, Indonesia');

-- Platform Info
INSERT INTO `platform_info` (`key_name`,`value`) VALUES
('about','NOXARA adalah platform investasi mining digital yang dirancang mobile-first untuk pengguna Indonesia.'),
('established','2024'),
('total_users_display','284.750+'),
('total_payout_display','Rp 15.8M+'),
('rating_display','4.9 / 5');

-- Marquee
INSERT INTO `marquee_settings` (`text`,`speed`,`enabled`) VALUES
('Selamat datang di NOXARA - Invest Smarter, Grow Faster | Bonus Rp 10.000 untuk member baru | VIP 3 fee withdraw GRATIS!',50,1);

-- Legal Pages
INSERT INTO `legal_pages` (`slug`,`title`,`content`,`status`) VALUES
('terms','Syarat & Ketentuan','<h2>Syarat &amp; Ketentuan NOXARA</h2><p>Dengan menggunakan layanan NOXARA, Anda menyetujui syarat &amp; ketentuan berikut...</p><p><strong>Disclaimer:</strong> NOXARA bukan produk investasi yang berlisensi OJK. Setiap investasi memiliki risiko. Pengguna bertanggung jawab atas keputusan investasi masing-masing.</p>','active'),
('privacy','Kebijakan Privasi','<h2>Kebijakan Privasi NOXARA</h2><p>Kami berkomitmen melindungi privasi Anda...</p>','active'),
('faq','FAQ','<h2>Pertanyaan Umum</h2><p><strong>Apa itu NOXARA?</strong><br>Platform investasi mining digital.</p><p><strong>Bagaimana cara mulai?</strong><br>Daftar akun, pilih paket, beli, klaim profit harian.</p>','active'),
('about','Tentang Kami','<h2>Tentang NOXARA</h2><p>NOXARA berdiri sejak 2024 untuk memberikan akses investasi yang mudah dan transparan.</p>','active');

-- Notification Settings
INSERT INTO `notification_settings` (`key_name`,`enabled`) VALUES
('purchase',1),('profit_claim',1),('withdraw',1),('referral',1),('admin_adjust',1),('vip_upgrade',1);

-- Sample voucher (opsional, demo)
INSERT INTO `vouchers` (`code`,`name`,`type`,`value_type`,`value`,`min_vip`,`max_vip`,`max_uses`,`max_per_user`,`min_purchase`,`wallet_target`,`status`) VALUES
('HEMAT5','Diskon 5% Beli Produk','product_discount','percent',5.00,0,99,1000,1,0,'balance','active'),
('TOPUP10','Bonus Top Up 10%','topup_bonus','percent',10.00,1,99,500,1,50000,'bonus_balance','active'),
('FREE10K','Saldo Gratis Rp 10.000','cash_redeem','fixed',10000.00,0,99,100,1,0,'bonus_balance','active');
