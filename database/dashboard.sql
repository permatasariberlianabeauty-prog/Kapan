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



-- =====================================================
-- NOXARA v2 - ADDITIONAL TABLES
-- =====================================================
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- TOPUPS - Riwayat isi ulang via QRIS
-- =====================================================
CREATE TABLE IF NOT EXISTS `topups` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `ref_code` VARCHAR(40) NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `unique_nominal` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(18,2) NOT NULL,
  `voucher_code` VARCHAR(50) DEFAULT NULL,
  `bonus_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `provider` VARCHAR(40) NOT NULL DEFAULT 'cashify',
  `provider_trx_id` VARCHAR(120) DEFAULT NULL,
  `qr_string` TEXT DEFAULT NULL,
  `qr_image_url` TEXT DEFAULT NULL,
  `package_ids` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','paid','expired','cancelled','failed') NOT NULL DEFAULT 'pending',
  `expires_at` DATETIME DEFAULT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `last_check_at` DATETIME DEFAULT NULL,
  `check_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_topup_ref` (`ref_code`),
  UNIQUE KEY `uniq_topup_provider_trx` (`provider`, `provider_trx_id`),
  KEY `idx_topup_user` (`user_id`),
  KEY `idx_topup_status` (`status`),
  KEY `idx_topup_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- QRIS SETTINGS
-- =====================================================
CREATE TABLE IF NOT EXISTS `qris_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `provider` VARCHAR(40) NOT NULL DEFAULT 'cashify',
  `api_base_url` VARCHAR(255) NOT NULL DEFAULT 'https://cashify.my.id/api',
  `api_key` VARCHAR(255) NOT NULL,
  `qris_id` VARCHAR(80) NOT NULL,
  `package_ids` VARCHAR(255) NOT NULL DEFAULT 'com.orderkuota.app',
  `qr_render_url` VARCHAR(255) NOT NULL DEFAULT 'https://larabert-qrgen.hf.space/v1/create-qr-code',
  `qr_size` VARCHAR(20) NOT NULL DEFAULT '500x500',
  `qr_style` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `qr_color` VARCHAR(10) NOT NULL DEFAULT '00D4FF',
  `min_amount` DECIMAL(18,2) NOT NULL DEFAULT 10000,
  `max_amount` DECIMAL(18,2) NOT NULL DEFAULT 50000000,
  `qr_lifetime_minutes` INT UNSIGNED NOT NULL DEFAULT 15,
  `polling_interval_seconds` INT UNSIGNED NOT NULL DEFAULT 5,
  `use_unique_code` TINYINT(1) NOT NULL DEFAULT 1,
  `service_fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `service_fee_fixed` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DAILY CHECK-INS (R1: Login streak 7 hari)
-- =====================================================
CREATE TABLE IF NOT EXISTS `daily_checkins` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `claim_date` DATE NOT NULL,
  `day_in_streak` TINYINT UNSIGNED NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_checkin_user_date` (`user_id`,`claim_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_checkin_settings` (
  `day_number` TINYINT UNSIGNED NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `is_special` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`day_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SPIN WHEEL (R2)
-- =====================================================
CREATE TABLE IF NOT EXISTS `spin_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `free_spins_per_day` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `cost_extra_spin` DECIMAL(18,2) NOT NULL DEFAULT 5000,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spin_prizes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `probability` DECIMAL(5,2) NOT NULL,
  `color` VARCHAR(10) NOT NULL DEFAULT '00D4FF',
  `sort_order` INT NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spin_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `prize_id` INT UNSIGNED DEFAULT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `is_paid` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_spin_user` (`user_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DAILY QUEST (R3)
-- =====================================================
CREATE TABLE IF NOT EXISTS `quest_definitions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `target_type` VARCHAR(40) NOT NULL,
  `target_value` INT UNSIGNED NOT NULL DEFAULT 1,
  `reward_amount` DECIMAL(18,2) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_quest_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_quest_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `quest_id` INT UNSIGNED NOT NULL,
  `quest_date` DATE NOT NULL,
  `progress` INT UNSIGNED NOT NULL DEFAULT 0,
  `completed` TINYINT(1) NOT NULL DEFAULT 0,
  `claimed` TINYINT(1) NOT NULL DEFAULT 0,
  `claimed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_quest_date` (`user_id`,`quest_id`,`quest_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- MYSTERY BOX (R6)
-- =====================================================
CREATE TABLE IF NOT EXISTS `mystery_box_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `free_per_day` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `paid_options` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mystery_box_prizes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(18,2) NOT NULL,
  `probability` DECIMAL(5,2) NOT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mystery_box_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `box_type` ENUM('free','paid') NOT NULL DEFAULT 'free',
  `cost` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `prize_amount` DECIMAL(18,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mb_user` (`user_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- COIN HUNT GAME (G1)
-- =====================================================
CREATE TABLE IF NOT EXISTS `coin_hunt_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `max_per_day` DECIMAL(18,2) NOT NULL DEFAULT 2000,
  `min_per_coin` DECIMAL(18,2) NOT NULL DEFAULT 50,
  `max_per_coin` DECIMAL(18,2) NOT NULL DEFAULT 100,
  `session_duration_seconds` INT UNSIGNED NOT NULL DEFAULT 30,
  `coins_per_session` INT UNSIGNED NOT NULL DEFAULT 20,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coin_hunt_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `play_date` DATE NOT NULL,
  `coins_caught` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_coinhunt_user_date` (`user_id`,`play_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ACHIEVEMENTS (R4 Badges)
-- =====================================================
CREATE TABLE IF NOT EXISTS `achievements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(40) NOT NULL DEFAULT 'trophy',
  `target_type` VARCHAR(40) NOT NULL,
  `target_value` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `reward_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_achievement_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_achievements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `achievement_id` INT UNSIGNED NOT NULL,
  `progress` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `unlocked` TINYINT(1) NOT NULL DEFAULT 0,
  `unlocked_at` DATETIME DEFAULT NULL,
  `claimed` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_achievement` (`user_id`,`achievement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ACTIVITY FEED (live feed di home)
-- =====================================================
CREATE TABLE IF NOT EXISTS `activity_feed` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username_masked` VARCHAR(30) NOT NULL,
  `event_type` VARCHAR(40) NOT NULL,
  `amount` DECIMAL(18,2) DEFAULT NULL,
  `meta` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_feed_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- FLASH SALES (M1)
-- =====================================================
CREATE TABLE IF NOT EXISTS `flash_sales` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL,
  `start_at` DATETIME NOT NULL,
  `end_at` DATETIME NOT NULL,
  `quota` INT UNSIGNED NOT NULL DEFAULT 0,
  `used_quota` INT UNSIGNED NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- LUCKY DRAW (Saran A)
-- =====================================================
CREATE TABLE IF NOT EXISTS `lucky_draws` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `period_start` DATE NOT NULL,
  `period_end` DATE NOT NULL,
  `prize_top1` DECIMAL(18,2) NOT NULL DEFAULT 500000,
  `prize_top2` DECIMAL(18,2) NOT NULL DEFAULT 200000,
  `prize_top3` DECIMAL(18,2) NOT NULL DEFAULT 100000,
  `ticket_cost` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `auto_ticket` TINYINT(1) NOT NULL DEFAULT 1,
  `winners_drawn` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lucky_draw_tickets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `draw_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `ticket_count` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_winner` TINYINT(1) NOT NULL DEFAULT 0,
  `winner_rank` TINYINT UNSIGNED DEFAULT NULL,
  `prize_amount` DECIMAL(18,2) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_draw_user` (`draw_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- MINING SYSTEM v2 - kolom tambahan untuk user_products
-- =====================================================
ALTER TABLE `user_products`
  ADD COLUMN IF NOT EXISTS `mining_started_at` DATETIME DEFAULT NULL AFTER `next_claim_at`,
  ADD COLUMN IF NOT EXISTS `mining_finished_at` DATETIME DEFAULT NULL AFTER `mining_started_at`,
  ADD COLUMN IF NOT EXISTS `last_mining_date` DATE DEFAULT NULL AFTER `mining_finished_at`,
  ADD COLUMN IF NOT EXISTS `mining_state` ENUM('idle','mining','done_today','missed') NOT NULL DEFAULT 'idle' AFTER `last_mining_date`;

-- mining_logs sudah ada, tambah kolom status
ALTER TABLE `mining_logs`
  ADD COLUMN IF NOT EXISTS `status` ENUM('mining','done','missed') NOT NULL DEFAULT 'done' AFTER `claim_date`,
  ADD COLUMN IF NOT EXISTS `started_at` DATETIME DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `finished_at` DATETIME DEFAULT NULL AFTER `started_at`;

-- =====================================================
-- TEAM MEMBERS
-- =====================================================
CREATE TABLE IF NOT EXISTS `team_members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `position` VARCHAR(80) NOT NULL,
  `bio` TEXT DEFAULT NULL,
  `photo` VARCHAR(255) DEFAULT NULL,
  `linkedin` VARCHAR(255) DEFAULT NULL,
  `twitter` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- APP RELEASES (Download APK)
-- =====================================================
CREATE TABLE IF NOT EXISTS `app_releases` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `version` VARCHAR(40) NOT NULL,
  `download_url` VARCHAR(500) NOT NULL,
  `file_size_kb` INT UNSIGNED DEFAULT NULL,
  `changelog` TEXT DEFAULT NULL,
  `min_android_version` VARCHAR(20) DEFAULT NULL,
  `is_latest` TINYINT(1) NOT NULL DEFAULT 0,
  `released_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- COMMUNITY CHAT (S2)
-- =====================================================
CREATE TABLE IF NOT EXISTS `community_chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chat_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- WATCH & EARN (Saran B)
-- =====================================================
CREATE TABLE IF NOT EXISTS `watch_videos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `video_url` VARCHAR(500) NOT NULL,
  `thumbnail` VARCHAR(255) DEFAULT NULL,
  `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 30,
  `reward_amount` DECIMAL(18,2) NOT NULL DEFAULT 100,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `watch_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `video_id` INT UNSIGNED NOT NULL,
  `play_date` DATE NOT NULL,
  `reward_amount` DECIMAL(18,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_watch_user_date` (`user_id`,`play_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- FIRST TOPUP TRACKER
-- =====================================================
CREATE TABLE IF NOT EXISTS `first_topup_claims` (
  `user_id` INT UNSIGNED NOT NULL,
  `bonus_amount` DECIMAL(18,2) NOT NULL,
  `claimed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USERS - tambahan kolom v2
-- =====================================================
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `birthday` DATE DEFAULT NULL AFTER `phone`,
  ADD COLUMN IF NOT EXISTS `theme_pref` ENUM('dark','light','auto') NOT NULL DEFAULT 'dark' AFTER `avatar`,
  ADD COLUMN IF NOT EXISTS `sound_enabled` TINYINT(1) NOT NULL DEFAULT 1 AFTER `theme_pref`,
  ADD COLUMN IF NOT EXISTS `last_checkin_date` DATE DEFAULT NULL AFTER `sound_enabled`,
  ADD COLUMN IF NOT EXISTS `current_streak` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `last_checkin_date`,
  ADD COLUMN IF NOT EXISTS `mining_streak` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `current_streak`,
  ADD COLUMN IF NOT EXISTS `total_referral_pending` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `total_purchase`,
  ADD COLUMN IF NOT EXISTS `bonus_count_paid` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `total_referral_pending`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- SEED DATA v2
-- =====================================================

-- QRIS Settings (Cashify default)
INSERT INTO `qris_settings` (`provider`,`api_base_url`,`api_key`,`qris_id`,`package_ids`,`qr_style`,`qr_color`,`min_amount`,`max_amount`,`qr_lifetime_minutes`,`enabled`)
VALUES ('cashify','https://cashify.my.id/api','cashify_261885e5c5f830e68f929de05e3bfdf72e118d859edc5419472f79a813eed3ea','1b935c41-bf43-4075-8f57-56b6cbfa2d07','com.orderkuota.app',2,'00D4FF',10000,50000000,15,1);

-- Daily Check-in 7 hari (max Rp 2.000 di Day 7)
INSERT INTO `daily_checkin_settings` (`day_number`,`amount`,`is_special`) VALUES
(1,100.00,0),(2,200.00,0),(3,300.00,0),(4,500.00,0),(5,800.00,0),(6,1200.00,0),(7,2000.00,1);

-- Spin Settings
INSERT INTO `spin_settings` (`enabled`,`free_spins_per_day`,`cost_extra_spin`) VALUES (1,1,5000);

-- Spin Prizes (probability total 100%)
INSERT INTO `spin_prizes` (`label`,`amount`,`probability`,`color`,`sort_order`,`enabled`) VALUES
('Rp 100',100.00,30.00,'9CA3AF',1,1),
('Rp 200',200.00,25.00,'00D4FF',2,1),
('Rp 300',300.00,20.00,'7B2FFF',3,1),
('Rp 500',500.00,15.00,'2DD881',4,1),
('Rp 1.000',1000.00,8.00,'FFB72B',5,1),
('Rp 2.000',2000.00,2.00,'FFD700',6,1);

-- Quest Definitions (5 default quests)
INSERT INTO `quest_definitions` (`code`,`title`,`description`,`target_type`,`target_value`,`reward_amount`,`sort_order`,`enabled`) VALUES
('login_today','Login Hari Ini','Login ke akun NOXARA hari ini','login',1,100.00,1,1),
('claim_mining','Klaim Mining','Klaim profit mining minimal 1 paket hari ini','mining_claim',1,200.00,2,1),
('view_products','Lihat Halaman Produk','Buka halaman produk investasi','page_view',1,100.00,3,1),
('share_referral','Share Referral','Share kode referral via tombol share','referral_share',1,500.00,4,1),
('topup_min','Top Up Saldo','Lakukan top up minimal Rp 50.000','topup',50000,2000.00,5,1);

-- Mystery Box Settings & Prizes
INSERT INTO `mystery_box_settings` (`enabled`,`free_per_day`,`paid_options`) VALUES (1,1,'[5000,25000]');

INSERT INTO `mystery_box_prizes` (`label`,`amount`,`probability`,`enabled`) VALUES
('Rp 100',100.00,35.00,1),
('Rp 250',250.00,25.00,1),
('Rp 500',500.00,20.00,1),
('Rp 1.000',1000.00,12.00,1),
('Rp 1.500',1500.00,5.00,1),
('Rp 2.000',2000.00,3.00,1);

-- Coin Hunt
INSERT INTO `coin_hunt_settings` (`enabled`,`max_per_day`,`min_per_coin`,`max_per_coin`,`session_duration_seconds`,`coins_per_session`)
VALUES (1,2000.00,50.00,100.00,30,20);

-- Achievements
INSERT INTO `achievements` (`code`,`name`,`description`,`icon`,`target_type`,`target_value`,`reward_amount`,`sort_order`,`enabled`) VALUES
('first_login','Pendatang Baru','Login pertama kali','star',  'login_count',1,100,1,1),
('first_purchase','Investor Pemula','Beli paket pertama','rocket','purchase_count',1,500,2,1),
('first_mining','Miner Pemula','Klaim mining pertama','mining','mining_count',1,200,3,1),
('streak_7','Konsisten 7 Hari','Login 7 hari berturut-turut','flag','login_streak',7,1000,4,1),
('streak_30','Sebulan Aktif','Login 30 hari berturut-turut','crown','login_streak',30,2000,5,1),
('mining_30','Miner Tekun','30x mining','target','mining_count',30,2000,6,1),
('mining_streak_7','Mining Streak 7','Mining 7 hari berturut','zap','mining_streak',7,500,7,1),
('topup_first','First Top Up','Topup pertama','coin','topup_count',1,500,8,1),
('refer_1','Mengajak Teman','Punya 1 downline aktif','users','referral_count',1,500,9,1),
('refer_10','Influencer','Punya 10 downline','users','referral_count',10,2000,10,1),
('vip_1','VIP 1','Naik VIP 1','crown','vip_level',1,500,11,1),
('vip_2','VIP 2','Naik VIP 2','crown','vip_level',2,1000,12,1),
('vip_3','VIP 3 - Diamond','Mencapai VIP 3','gold','vip_level',3,2000,13,1);

-- Default Team Members
INSERT INTO `team_members` (`name`,`position`,`bio`,`sort_order`,`status`) VALUES
('Andika Pratama','CEO & Founder','Berpengalaman 10 tahun di bidang fintech dan investasi digital. Memimpin NOXARA dengan visi membuat investasi accessible untuk semua.',1,'active'),
('Sari Wijaya','Chief Operating Officer','Mengawasi operasional harian platform dan memastikan layanan berjalan lancar.',2,'active'),
('Budi Santoso','Head of Technology','Lead engineer dengan keahlian sistem keamanan & blockchain.',3,'active'),
('Dewi Lestari','Head of Marketing','Strategi pemasaran dan pengembangan komunitas investor NOXARA.',4,'active'),
('Rudi Hartono','Customer Success','Pemimpin tim customer support yang siap 24/7 melayani investor.',5,'active');

-- Default app release placeholder
INSERT INTO `app_releases` (`version`,`download_url`,`file_size_kb`,`changelog`,`min_android_version`,`is_latest`)
VALUES ('1.0.0','/uploads/app/noxara.apk',5120,'Versi awal NOXARA Android Application.','7.0',1);

-- First Lucky Draw
INSERT INTO `lucky_draws` (`name`,`description`,`period_start`,`period_end`,`prize_top1`,`prize_top2`,`prize_top3`,`auto_ticket`)
VALUES ('Lucky Draw Mingguan','Tiket otomatis untuk semua user aktif',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 7 DAY),500000,200000,100000,1);

-- Welcome popup default with image trigger
UPDATE `popup_settings` SET `image`='/assets/img/illustrations/welcome-mining.svg' WHERE `popup_key`='welcome';

-- Update settings tambahan v2
INSERT INTO `settings` (`key_name`,`value`,`category`) VALUES
('app_apk_url','/uploads/app/noxara.apk','general'),
('app_version','1.0.0','general'),
('first_topup_bonus_percent','50','promo'),
('first_topup_bonus_max','100000','promo'),
('cashback_saturday_percent','5','promo'),
('cashback_saturday_max','5000','promo'),
('cashback_sunday_percent','5','promo'),
('cashback_sunday_max','5000','promo'),
('birthday_bonus_amount','2000','promo'),
('mining_duration_hours','2','mining'),
('mining_reset_hour','0','mining'),
('mining_reset_minute','1','mining'),
('referral_share_text','Daftar di NOXARA pakai kode referral saya, dapat bonus saldo Rp 10.000! Yuk gabung','referral'),
('captcha_type','slider','security'),
('community_chat_enabled','1','feature'),
('community_chat_min_vip','0','feature'),
('hero_topup_total','28400000000','stats'),
('feed_max_items','20','feature'),
('logo_text','NOXARA','general')
ON DUPLICATE KEY UPDATE value=VALUES(value);
