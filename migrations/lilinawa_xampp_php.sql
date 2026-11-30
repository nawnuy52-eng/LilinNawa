-- ============================================================================
-- LILINNAWA DIGITAL INVITATION — XAMPP PHP NATIVE + MYSQL FULL DATABASE
-- Compatible with XAMPP (Apache + PHP 7.4/8.x + MySQL 8 / MariaDB 10.4+)
-- Demo Admin   : admin@lilinawa.com / admin123
-- Demo Customer: dimas.aditya@gmail.com / user123
-- ============================================================================
CREATE DATABASE IF NOT EXISTS `lilinawa_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lilinawa_db`;

-- ============================================================================
-- FINAL DATABASE SCHEMA: lilinawa_final_schema.sql
-- Project  : LilinNawa Digital Invitation (Full System — Regular + Custom Bespoke)
-- Engine   : MySQL 8.0+ / MariaDB 10.4+ (phpMyAdmin Ready)
-- Charset  : utf8mb4 / utf8mb4_unicode_ci (InnoDB)
-- Tables   : 24 Relasional Tables (Auth, Store, Catalog, Orders, Payment, Refund,
--            Custom Full Bespoke 9-Step, Chat CS, Notifications, Reviews, Invoices)
-- ============================================================================

SET NAMES utf8mb4;
SET TIME_ZONE = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `lilinawa_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lilinawa_db`;

-- ============================================================================
-- 1. USERS (Autentikasi Admin & Pelanggan)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(140) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `address` TEXT DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL COMMENT 'Salted scrypt / password_hash() bcrypt/argon2id',
  `role` ENUM('admin','customer') NOT NULL DEFAULT 'customer',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. STORE SETTINGS (Profil Studio, Kontak WA, Bank, QRIS, Operasional)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `store_settings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `store_name` VARCHAR(140) NOT NULL DEFAULT 'LilinNawa',
  `tagline` VARCHAR(255) DEFAULT 'Digital Wedding & Event Invitation',
  `phone_whatsapp` VARCHAR(30) NOT NULL DEFAULT '081252200386',
  `email_official` VARCHAR(160) NOT NULL DEFAULT 'admin@lilinawa.com',
  `address_studio` TEXT DEFAULT NULL,
  `instagram` VARCHAR(100) DEFAULT '',
  `tiktok` VARCHAR(100) DEFAULT '',
  `bank_name` VARCHAR(80) NOT NULL DEFAULT 'BCA',
  `bank_account_no` VARCHAR(80) NOT NULL DEFAULT '',
  `bank_account_holder` VARCHAR(140) NOT NULL DEFAULT '',
  `bank_mandiri_no` VARCHAR(80) DEFAULT '',
  `bank_bri_no` VARCHAR(80) DEFAULT '',
  `qris_image_url` VARCHAR(500) DEFAULT '',
  `qris_active` TINYINT(1) NOT NULL DEFAULT 1,
  `operational_status` ENUM('buka','tutup') NOT NULL DEFAULT 'buka',
  `operational_hours_weekday` VARCHAR(80) DEFAULT '09:00 - 21:00 WIB',
  `operational_hours_weekend` VARCHAR(80) DEFAULT '10:00 - 18:00 WIB',
  `est_process_time` VARCHAR(80) DEFAULT '1.4 Hari (24 - 48 Jam)',
  `announcement_message` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. SERVICES (Master Layanan Reguler & Custom Full Bespoke)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `service_code` VARCHAR(60) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `type` ENUM('template','custom') NOT NULL DEFAULT 'custom',
  `price` BIGINT NOT NULL DEFAULT 0,
  `discount_price` BIGINT DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `features` TEXT DEFAULT NULL,
  `est_days` VARCHAR(80) DEFAULT 'Sesuai Kesepakatan Penawaran',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_code` (`service_code`),
  KEY `idx_services_type_active` (`type`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. FEATURES (Master Fitur Template Reguler)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `features` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_features_name` (`name`),
  KEY `idx_features_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. TEMPLATES (Katalog Template Undangan Reguler)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `templates` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'Pernikahan',
  `invitation_type` VARCHAR(100) DEFAULT 'Undangan Pernikahan',
  `display_type` VARCHAR(100) DEFAULT 'Digital Responsif',
  `design_style` VARCHAR(100) DEFAULT 'Floral Elegan',
  `price` BIGINT NOT NULL DEFAULT 0,
  `discount_price` BIGINT NOT NULL DEFAULT 0,
  `image_url` VARCHAR(500) DEFAULT '',
  `preview_url` VARCHAR(500) DEFAULT '',
  `description` TEXT DEFAULT NULL,
  `features` TEXT DEFAULT NULL COMMENT 'Snapshot string fitur (sinkron dengan template_features)',
  `sales_count` INT NOT NULL DEFAULT 0,
  `rating` DECIMAL(3,2) NOT NULL DEFAULT 5.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_templates_category_active` (`category`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. TEMPLATE FEATURES (Relasi Many-to-Many Template <-> Fitur)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `template_features` (
  `template_id` INT NOT NULL,
  `feature_id` INT NOT NULL,
  PRIMARY KEY (`template_id`, `feature_id`),
  KEY `idx_tf_feature_id` (`feature_id`),
  CONSTRAINT `fk_tf_template` FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tf_feature` FOREIGN KEY (`feature_id`) REFERENCES `features` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. ORDERS (Master Semua Pesanan: Template Reguler & Custom Full Bespoke)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT DEFAULT NULL,
  `template_id` INT DEFAULT NULL,
  `customer_name` VARCHAR(140) NOT NULL,
  `customer_phone` VARCHAR(40) NOT NULL,
  `customer_email` VARCHAR(160) DEFAULT '',
  `template_name` VARCHAR(160) NOT NULL,
  `type` ENUM('template','custom') NOT NULL DEFAULT 'template',
  `total_price` BIGINT NOT NULL DEFAULT 0,
  `status` ENUM('pilih_template','konsultasi','data_terkirim','diproses','undangan_jadi','dikirim','selesai','dibatalkan') NOT NULL DEFAULT 'pilih_template',
  `step_index` TINYINT NOT NULL DEFAULT 0 COMMENT 'Reguler: 0-5 (Step 1-6)',
  `payment_status` ENUM('pending','lunas') NOT NULL DEFAULT 'pending',
  `result_link` VARCHAR(500) DEFAULT '',
  `cancel_reason` VARCHAR(255) DEFAULT '',
  `cancel_details` TEXT DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `refund_status` ENUM('none','diajukan','evaluasi_admin','disetujui','diproses_transfer','selesai','ditolak') NOT NULL DEFAULT 'none',
  `refund_amount` BIGINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_user_id` (`user_id`),
  KEY `idx_orders_type_status` (`type`, `status`),
  KEY `idx_orders_payment_status` (`payment_status`),
  KEY `idx_orders_created_at` (`created_at`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_template` FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. ORDER EVENT DETAILS (Detail Acara Pesanan Reguler — Relasi 1:1 Orders)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `order_event_details` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `kategori_acara` VARCHAR(80) NOT NULL DEFAULT 'Pernikahan',
  `nama_acara` VARCHAR(200) NOT NULL DEFAULT '',
  `nama_mempelai_pria` VARCHAR(140) DEFAULT '',
  `nama_mempelai_wanita` VARCHAR(140) DEFAULT '',
  `nama_orang_tua` VARCHAR(255) DEFAULT '',
  `info_khusus_1` VARCHAR(160) DEFAULT '',
  `info_khusus_2` VARCHAR(160) DEFAULT '',
  `tanggal_acara` DATE DEFAULT NULL,
  `waktu_acara` VARCHAR(80) DEFAULT '',
  `lokasi_acara` VARCHAR(200) DEFAULT '',
  `alamat_lengkap` TEXT DEFAULT NULL,
  `link_google_maps` VARCHAR(500) DEFAULT '',
  `catatan_khusus` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_oed_order_id` (`order_id`),
  CONSTRAINT `fk_oed_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. INVOICES (Faktur Resmi Pesanan Reguler & Custom)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(50) NOT NULL,
  `order_id` INT NOT NULL,
  `subtotal` BIGINT NOT NULL DEFAULT 0,
  `discount_amount` BIGINT NOT NULL DEFAULT 0,
  `total_amount` BIGINT NOT NULL DEFAULT 0,
  `payment_status` ENUM('pending','lunas','dibatalkan') NOT NULL DEFAULT 'pending',
  `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_number` (`invoice_number`),
  UNIQUE KEY `uq_invoices_order_id` (`order_id`),
  CONSTRAINT `fk_invoices_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. REFUND REQUESTS (Refund Pesanan Template Reguler — Lock Mulai Step 4)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `refund_requests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT DEFAULT NULL,
  `customer_name` VARCHAR(140) NOT NULL,
  `customer_phone` VARCHAR(40) NOT NULL,
  `refund_amount` BIGINT NOT NULL DEFAULT 0,
  `bank_name` VARCHAR(80) NOT NULL,
  `account_number` VARCHAR(80) NOT NULL,
  `account_name` VARCHAR(140) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('diajukan','disetujui','diproses_transfer','selesai','ditolak') NOT NULL DEFAULT 'diajukan',
  `admin_notes` TEXT DEFAULT NULL,
  `transfer_proof` VARCHAR(180) DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rr_order_id` (`order_id`),
  KEY `idx_rr_status` (`status`),
  CONSTRAINT `fk_rr_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. REVIEWS (Ulasan Pelanggan & Balasan Admin)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT DEFAULT NULL,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT DEFAULT NULL,
  `customer_name` VARCHAR(140) NOT NULL,
  `template_name` VARCHAR(160) NOT NULL,
  `rating` TINYINT NOT NULL DEFAULT 5,
  `comment` TEXT NOT NULL,
  `admin_reply` TEXT DEFAULT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_rating` (`rating`),
  KEY `idx_reviews_published` (`is_published`),
  CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 12. INBOX MESSAGES (Live Chat Customer Support Admin <-> Pelanggan)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `inbox_messages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `room_id` VARCHAR(60) NOT NULL COMMENT 'Normalized phone room id: room-<digits>',
  `sender_role` ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  `sender_name` VARCHAR(140) NOT NULL,
  `sender_phone` VARCHAR(40) DEFAULT '',
  `order_number` VARCHAR(40) DEFAULT '',
  `message` TEXT NOT NULL,
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inbox_room_created` (`room_id`, `created_at`),
  KEY `idx_inbox_unread` (`sender_role`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 13. NOTIFICATIONS (Notifikasi Terpadu Admin <-> User)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `recipient_role` ENUM('admin','customer') NOT NULL,
  `user_id` INT DEFAULT NULL COMMENT 'NULL jika recipient_role = admin',
  `order_id` INT DEFAULT NULL,
  `type` ENUM('order','payment','refund','custom','chat','review','system') NOT NULL DEFAULT 'system',
  `title` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `target_url` VARCHAR(255) DEFAULT '',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_recipient_read` (`recipient_role`, `user_id`, `is_read`),
  KEY `idx_notif_created` (`created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 14. CUSTOM SERVICE SETTINGS (Konfigurasi Layanan Custom Full Bespoke)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_service_settings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `is_open` TINYINT(1) NOT NULL DEFAULT 1,
  `official_whatsapp` VARCHAR(30) NOT NULL DEFAULT '081252200386',
  `consultation_info` TEXT DEFAULT NULL,
  `estimated_work_time` VARCHAR(160) NOT NULL DEFAULT '3 - 5 Hari Kerja setelah pembayaran lunas & pengerjaan dimulai',
  `revision_policy` TEXT DEFAULT NULL,
  `payment_policy` TEXT DEFAULT NULL,
  `refund_policy` TEXT DEFAULT NULL,
  `additional_customer_info` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 15. CUSTOM FORM QUESTIONS (Pertanyaan Formulir Custom Dinamis)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_form_questions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `section` ENUM('informasi_pemesan','informasi_acara','konsep_desain','referensi_moodboard','catatan_khusus') NOT NULL DEFAULT 'informasi_acara',
  `event_type_scope` VARCHAR(60) NOT NULL DEFAULT 'all',
  `field_key` VARCHAR(80) NOT NULL,
  `label` VARCHAR(180) NOT NULL,
  `input_type` ENUM('text','textarea','date','dropdown','checkbox','radio','file','tel','email','url') NOT NULL DEFAULT 'text',
  `placeholder` VARCHAR(220) DEFAULT '',
  `options_json` TEXT DEFAULT NULL,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 10,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_custom_form_field_key` (`field_key`),
  KEY `idx_cfq_section_order` (`section`, `sort_order`),
  KEY `idx_cfq_event_scope` (`event_type_scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 16. CUSTOM CATALOG FEATURES (Fitur Tambahan Custom Dinamis)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_catalog_features` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(60) NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(40) NOT NULL DEFAULT 'sparkles',
  `category` VARCHAR(80) NOT NULL DEFAULT 'Interaksi & Tamu',
  `additional_price` BIGINT NOT NULL DEFAULT 0,
  `is_free` TINYINT(1) NOT NULL DEFAULT 0,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `is_selectable` TINYINT(1) NOT NULL DEFAULT 1,
  `is_supported` TINYINT(1) NOT NULL DEFAULT 1,
  `implementation_note` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 10,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_custom_feature_code` (`code`),
  KEY `idx_ccf_active_supported` (`is_active`, `is_supported`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 17. CUSTOM ORDER DETAILS (Detail 9-Tahap Pesanan Custom — Relasi 1:1 Orders)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_order_details` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `event_type` VARCHAR(80) NOT NULL,
  `event_type_other` VARCHAR(120) DEFAULT '',
  `event_name` VARCHAR(200) NOT NULL,
  `event_date` DATE NOT NULL,
  `event_time` VARCHAR(80) NOT NULL,
  `event_location` VARCHAR(200) NOT NULL,
  `event_address` TEXT NOT NULL,
  `event_extra_json` LONGTEXT DEFAULT NULL,
  `design_theme` VARCHAR(160) DEFAULT '',
  `color_palette` VARCHAR(160) DEFAULT '',
  `design_style` VARCHAR(120) DEFAULT 'Custom Bebas Konsep',
  `moodboard_notes` TEXT DEFAULT NULL,
  `reference_url` VARCHAR(500) DEFAULT '',
  `designer_notes` TEXT DEFAULT NULL,
  `requested_features_json` TEXT DEFAULT NULL,
  `other_features` TEXT DEFAULT NULL,
  `consultation_status` ENUM('pesanan_baru','belum_konsultasi','konsultasi_berlangsung','konsultasi_selesai') NOT NULL DEFAULT 'pesanan_baru',
  `consultation_notes` TEXT DEFAULT NULL,
  `custom_step` TINYINT NOT NULL DEFAULT 1 COMMENT '1-9 Tahapan Custom Full Bespoke',
  `custom_substatus` VARCHAR(60) NOT NULL DEFAULT 'menunggu_konsultasi',
  `step_timestamps_json` TEXT DEFAULT NULL,
  `estimated_features_total` BIGINT NOT NULL DEFAULT 0,
  `uploaded_reference_files_json` TEXT DEFAULT NULL,
  `approved_offer_id` INT DEFAULT NULL,
  `approved_offer_snapshot_json` LONGTEXT DEFAULT NULL,
  `offer_approved_at` DATETIME DEFAULT NULL,
  `offer_approved_by` INT DEFAULT NULL,
  `custom_payment_status` ENUM('belum_dibayar','menunggu_verifikasi','lunas','ditolak') NOT NULL DEFAULT 'belum_dibayar',
  `payment_method` VARCHAR(80) DEFAULT '',
  `payment_reference` VARCHAR(160) DEFAULT '',
  `payment_submitted_at` DATETIME DEFAULT NULL,
  `payment_verified_at` DATETIME DEFAULT NULL,
  `payment_verified_by` INT DEFAULT NULL,
  `payment_rejected_reason` TEXT DEFAULT NULL,
  `work_started_at` DATETIME DEFAULT NULL,
  `work_started_by` INT DEFAULT NULL,
  `design_approved_at` DATETIME DEFAULT NULL,
  `final_link` VARCHAR(500) DEFAULT '',
  `finalized_at` DATETIME DEFAULT NULL,
  `handed_over_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_custom_order_details_order_id` (`order_id`),
  KEY `idx_custom_step` (`custom_step`),
  KEY `idx_custom_payment_status` (`custom_payment_status`),
  CONSTRAINT `fk_custom_order_details_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 18. CUSTOM ORDER FORM SNAPSHOTS (Immutable Form Answers Snapshot)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_order_form_snapshots` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `question_id` INT DEFAULT NULL,
  `field_key` VARCHAR(80) NOT NULL,
  `section` VARCHAR(60) NOT NULL,
  `event_type_scope` VARCHAR(60) NOT NULL DEFAULT 'all',
  `question_label` VARCHAR(180) NOT NULL,
  `input_type` VARCHAR(30) NOT NULL,
  `answer_value` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cofs_order_id` (`order_id`),
  CONSTRAINT `fk_cofs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 19. CUSTOM ORDER FEATURE SNAPSHOTS (Immutable Feature Pricing Snapshot)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_order_feature_snapshots` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `feature_id` INT DEFAULT NULL,
  `feature_name` VARCHAR(140) NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT '',
  `additional_price` BIGINT NOT NULL DEFAULT 0,
  `is_free` TINYINT(1) NOT NULL DEFAULT 0,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `implementation_note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cofeat_order_id` (`order_id`),
  CONSTRAINT `fk_cofeat_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 20. CUSTOM OFFERS (Riwayat Penawaran Harga Custom Versioned)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_offers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `version` INT NOT NULL DEFAULT 1,
  `base_design_price` BIGINT NOT NULL DEFAULT 0,
  `additional_features_price` BIGINT NOT NULL DEFAULT 0,
  `other_fee` BIGINT NOT NULL DEFAULT 0,
  `discount_amount` BIGINT NOT NULL DEFAULT 0,
  `total_price` BIGINT NOT NULL DEFAULT 0,
  `estimated_duration` VARCHAR(120) NOT NULL DEFAULT '',
  `max_revisions` INT NOT NULL DEFAULT 2,
  `revision_terms` TEXT DEFAULT NULL,
  `agreed_facilities` TEXT DEFAULT NULL,
  `admin_notes` TEXT DEFAULT NULL,
  `status` ENUM('draft','dikirim','disetujui','revisi_diminta','ditolak','digantikan') NOT NULL DEFAULT 'dikirim',
  `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at` DATETIME DEFAULT NULL,
  `decided_by_user_id` INT DEFAULT NULL,
  `rejection_reason` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_custom_offers_order_id` (`order_id`),
  KEY `idx_custom_offers_status` (`status`),
  CONSTRAINT `fk_custom_offers_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 21. CUSTOM PREVIEWS (Upload Preview Desain Custom Versioned)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_previews` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `version` INT NOT NULL DEFAULT 1,
  `title` VARCHAR(160) NOT NULL DEFAULT 'Preview Desain',
  `image_url` VARCHAR(500) DEFAULT '',
  `preview_url` VARCHAR(500) DEFAULT '',
  `admin_notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_custom_previews_order_id` (`order_id`),
  CONSTRAINT `fk_custom_previews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 22. CUSTOM REVISIONS (Pengajuan & Progress Revisi Desain Custom)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_revisions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `revision_number` INT NOT NULL DEFAULT 1,
  `user_id` INT DEFAULT NULL,
  `notes` TEXT NOT NULL,
  `status` ENUM('diminta','dikerjakan','selesai') NOT NULL DEFAULT 'diminta',
  `admin_response` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_custom_revisions_order_id` (`order_id`),
  CONSTRAINT `fk_custom_revisions_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 23. CUSTOM STATUS LOGS (Audit Trail Lengkap Tahap 1-9)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_status_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `step` TINYINT NOT NULL DEFAULT 1,
  `status_label` VARCHAR(120) NOT NULL,
  `actor_role` ENUM('customer','admin','system') NOT NULL DEFAULT 'system',
  `note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_custom_status_logs_order_id` (`order_id`),
  CONSTRAINT `fk_custom_status_logs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 24. CUSTOM REFUND REQUESTS (Refund Khusus Custom Full Bespoke)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `custom_refund_requests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT DEFAULT NULL,
  `customer_name` VARCHAR(140) NOT NULL,
  `customer_phone` VARCHAR(40) NOT NULL,
  `refund_stage` ENUM('sebelum_pengerjaan','saat_pengerjaan') NOT NULL DEFAULT 'sebelum_pengerjaan',
  `requested_amount` BIGINT NOT NULL DEFAULT 0,
  `approved_amount` BIGINT NOT NULL DEFAULT 0,
  `bank_name` VARCHAR(80) NOT NULL,
  `account_number` VARCHAR(80) NOT NULL,
  `account_name` VARCHAR(140) NOT NULL,
  `reason` TEXT NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `policy_agreed` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('diajukan','evaluasi_admin','disetujui','diproses_transfer','selesai','ditolak') NOT NULL DEFAULT 'diajukan',
  `admin_notes` TEXT DEFAULT NULL,
  `transfer_proof` VARCHAR(180) DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_crr_order_id` (`order_id`),
  KEY `idx_crr_status` (`status`),
  CONSTRAINT `fk_crr_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- LIVE PREVIEW DATA EXPORT (24 Tables — Synchronized 2026-11-30T11:30:01.401Z)
-- ============================================================================

-- 1. Store Settings
INSERT IGNORE INTO `store_settings` (`id`, `store_name`, `tagline`, `phone_whatsapp`, `email_official`, `address_studio`, `instagram`, `tiktok`, `bank_name`, `bank_account_no`, `bank_account_holder`, `qris_image_url`, `qris_active`, `operational_status`, `operational_hours_weekday`, `operational_hours_weekend`, `est_process_time`, `announcement_message`) VALUES (1, 'LilinNawa Digital Invitation', 'Kreasi Undangan Digital Mewah, Praktis & Elegan', '081252200386', 'admin@lilinawa.com', 'Jl. Terusan Kiara Condong No. 45, Bandung, Jawa Barat', '@lilinawa.invitation', '@lilinawa_digital', 'BCA', '8691522003', 'LilinNawa Studio', 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=00020101021126570014ID.LINKAJA.WWW0118936009110021522003021522003865204581253033605802ID5915LILINNAWA+STUDIO6007BANDUNG6304D1B8', 1, 'buka', 'Senin - Sabtu: 08:00 - 21:00 WIB', 'Minggu: 09:00 - 17:00 WIB', '1.4 Hari (24 - 48 Jam)', 'Selamat datang di LilinNawa! Studio kami aktif melayani pembuatan undangan digital & custom.');

-- 2. Services
INSERT IGNORE INTO `services` (`id`, `service_code`, `title`, `type`, `price`, `discount_price`, `description`, `features`, `est_days`, `is_active`) VALUES (1, 'SRV-CUSTOM-BESPOKE', 'Custom Full Bespoke', 'custom', 0, NULL, 'Layanan pembuatan undangan digital eksklusif dari nol sesuai konsep, palet warna, gaya visual, dan kebutuhan acara Anda. Harga, fasilitas, estimasi pengerjaan, dan ketentuan revisi ditetapkan melalui penawaran resmi setelah konsultasi.', 'Desain 100% Bebas Konsep, Konsultasi WhatsApp & Chat Website, Penawaran Harga Transparan, Pembayaran Full Payment Setelah Penawaran Disetujui, Preview Desain & Revisi Terukur, Link Undangan Digital Final', 'Sesuai Kesepakatan Penawaran', 1);

-- 3. Template Master Features
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (1, 'Hitung Mundur', 1);
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (2, 'Google Maps', 1);
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (3, 'Galeri Foto', 1);
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (4, 'Background Musik', 1);
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (5, 'RSVP WhatsApp', 1);
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (6, 'Amplop Digital', 1);
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (7, 'Love Story', 1);
INSERT IGNORE INTO `features` (`id`, `name`, `is_active`) VALUES (8, 'Live Streaming', 1);

-- 4. Custom Service Settings
INSERT IGNORE INTO `custom_service_settings` (`id`, `is_open`, `official_whatsapp`, `consultation_info`, `estimated_work_time`, `revision_policy`, `payment_policy`, `refund_policy`, `additional_customer_info`) VALUES (1, 1, '081252200386', 'Konsultasi dilakukan secara interaktif melalui WhatsApp resmi LilinNawa dan Chat Website (Inbox CS) sebelum penawaran harga final ditetapkan.', '3 - 5 Hari Kerja setelah pembayaran Full Payment diverifikasi & Admin memulai pengerjaan', 'Kuota dan ketentuan revisi disepakati tertulis di dalam penawaran harga resmi sebelum pelanggan melakukan pembayaran.', 'Pembayaran menggunakan sistem Full Payment (100%) tanpa DP dan hanya dibuka setelah pelanggan menyetujui penawaran secara manual.', 'Sebelum pengerjaan dimulai (Step 1-4), pelanggan berhak mengajukan pembatalan dan refund penuh 100% jika sudah membayar. Setelah pengerjaan dimulai (Step 5-7), pengajuan refund khusus Custom tetap dapat diajukan untuk dievaluasi Admin berdasarkan progres desain yang telah dikerjakan.', 'Estimasi biaya tambahan fitur di formulir hanya bersifat gambaran awal dan bukan harga final. Harga akhir ditentukan oleh Admin setelah konsultasi.');

-- 5. Users
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `phone`, `address`, `password`, `role`, `created_at`) VALUES (1, 'Administrator LilinNawa', 'admin@lilinawa.com', '081252200386', 'Jl. Terusan Kiara Condong No. 45, Bandung, Jawa Barat', '$2y$10$lnNzQ0NbiGSo8dH8nNFchekVADIT2UVCdP.fIJDOzZazTAuO8ZujO', 'admin', '2026-11-30 11:30:01');
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `phone`, `address`, `password`, `role`, `created_at`) VALUES (2, 'Dimas Aditya', 'dimas.aditya@gmail.com', '081234567890', 'Jl. Sukajadi No. 45, Bandung, Jawa Barat', '$2y$10$vpKkT.2n2lKPUV/zgM2hnuqd1XIL/wFubgx.GfWYnkwfcaGZldWqq', 'customer', '2026-11-30 11:30:01');

-- 6. Templates
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (1, 'Elegant Maroon Royal', 'Pernikahan', 'Undangan Pernikahan', 'Digital Responsif', 'Floral Elegan', 150000, 99000, 'https://images.unsplash.com/photo-1519741497674-611481863552', 'https://demo-lilinawa.my.id/preview/elegant-maroon', 'Desain mewah maroon floral gold dengan nuansa romantis dan hangat.', 'Hitung Mundur • Google Maps • Galeri Foto • Background Musik • RSVP WhatsApp • Amplop Digital', 142, 5, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (2, 'Minimalist Sage Garden', 'Pernikahan', 'Undangan Pernikahan', 'Digital Responsif', 'Minimalis Botanical', 140000, 89000, 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc', 'https://demo-lilinawa.my.id/preview/sage-garden', 'Nuansa botanical sage green tenang dan estetik untuk momen sakral.', 'Hitung Mundur • Google Maps • Galeri Foto • RSVP WhatsApp • Amplop Digital • Love Story', 98, 4.9, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (3, 'Classic Monogram Luxe', 'Pernikahan', 'Undangan Pernikahan', 'Interaktif Fullscreen', 'Classic Monogram', 175000, 119000, 'https://images.unsplash.com/photo-1469371670807-013ccf25f16a', 'https://demo-lilinawa.my.id/preview/classic-monogram', 'Wax Seal Digital monogram premium berkelas dengan fitur lengkap.', 'Hitung Mundur • Google Maps • Galeri Foto • Background Musik • RSVP WhatsApp • Amplop Digital • Love Story • Live Streaming', 87, 5, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (4, 'Golden Sweet Seventeen', 'Ulang Tahun', 'Undangan Ulang Tahun', 'Digital Responsif', 'Modern Glam', 120000, 75000, 'https://images.unsplash.com/photo-1513151233558-d860c5398176', 'https://demo-lilinawa.my.id/preview/sweet-seventeen', 'Undangan ulang tahun ke-17 ceria dengan efek glitter dan musik pesta.', 'Hitung Mundur • Google Maps • Galeri Foto • Background Musik • RSVP WhatsApp', 64, 4.8, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (5, 'Neon Glow Birthday Bash', 'Ulang Tahun', 'Undangan Ulang Tahun', 'Interaktif Fullscreen', 'Modern Glam', 125000, 79000, 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30', 'https://demo-lilinawa.my.id/preview/neon-glow', 'Tema pesta modern seru dan interaktif dengan hitung mundur pesta.', 'Hitung Mundur • Google Maps • Background Musik • RSVP WhatsApp • Live Streaming', 45, 4.7, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (6, 'Bintang Nusantara Khitanan', 'Khitanan', 'Undangan Khitanan', 'Digital Responsif', 'Islami Nusantara', 100000, 69000, 'https://images.unsplash.com/photo-1576092768241-dec231879fc3', 'https://demo-lilinawa.my.id/preview/khitanan-nusantara', 'Tasyakuran khitanan buah hati hangat dan nuansa islami nusantara.', 'Hitung Mundur • Google Maps • Galeri Foto • Background Musik • Amplop Digital', 52, 5, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (7, 'Sweet Blessing Aqiqah', 'Aqiqah', 'Undangan Aqiqah', 'Minimalis Mobile-First', 'Pastel Lembut', 99000, 65000, 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4', 'https://demo-lilinawa.my.id/preview/aqiqah-blessing', 'Undangan syukuran aqiqah bayi dengan palet pastel lembut.', 'Hitung Mundur • Google Maps • Galeri Foto • RSVP WhatsApp • Amplop Digital', 38, 4.9, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (8, 'Golden Honor Graduation', 'Wisuda', 'Undangan Wisuda', 'Digital Responsif', 'Classic Monogram', 110000, 79000, 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1', 'https://demo-lilinawa.my.id/preview/golden-graduation', 'Undangan syukuran kelulusan & wisuda berkelas.', 'Hitung Mundur • Google Maps • Galeri Foto • Background Musik • RSVP WhatsApp', 40, 4.9, 1, '2026-11-30 11:30:01');
INSERT IGNORE INTO `templates` (`id`, `title`, `category`, `invitation_type`, `display_type`, `design_style`, `price`, `discount_price`, `image_url`, `preview_url`, `description`, `features`, `sales_count`, `rating`, `is_active`, `created_at`) VALUES (9, 'Corporate Gala & Exhibition', 'Syukuran & Acara', 'Undangan Syukuran & Acara', 'Digital Responsif', 'Korporat Profesional', 199000, 149000, 'https://images.unsplash.com/photo-1511578314322-379afb476865', 'https://demo-lilinawa.my.id/preview/corporate-gala', 'Undangan profesional seminar dan pameran resmi korporat.', 'Hitung Mundur • Google Maps • RSVP WhatsApp • Live Streaming', 29, 4.8, 1, '2026-11-30 11:30:01');

-- 7. Template Features Pivot
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (1, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (1, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (1, 3);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (1, 4);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (1, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (1, 6);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (2, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (2, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (2, 3);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (2, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (2, 6);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (2, 7);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 3);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 4);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 6);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 7);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (3, 8);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (4, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (4, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (4, 3);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (4, 4);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (4, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (5, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (5, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (5, 4);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (5, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (5, 8);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (6, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (6, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (6, 3);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (6, 4);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (6, 6);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (7, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (7, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (7, 3);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (7, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (7, 6);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (8, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (8, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (8, 3);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (8, 4);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (8, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (9, 1);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (9, 2);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (9, 5);
INSERT IGNORE INTO `template_features` (`template_id`, `feature_id`) VALUES (9, 8);

-- 8. Custom Form Questions
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (1, 'informasi_pemesan', 'all', 'customer_name', 'Nama Lengkap Pemesan', 'text', 'Masukkan nama lengkap Anda', '[]', 1, 1, 1, 10, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (2, 'informasi_pemesan', 'all', 'customer_phone', 'Nomor WhatsApp Aktif', 'tel', '08xxxxxxxxxx', '[]', 1, 1, 1, 20, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (3, 'informasi_pemesan', 'all', 'customer_email', 'Alamat Email Aktif', 'email', 'nama@email.com', '[]', 1, 1, 1, 30, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (4, 'informasi_acara', 'all', 'event_name', 'Nama Acara / Judul Undangan', 'text', 'Contoh: The Wedding of Raka & Nabila', '[]', 1, 1, 1, 10, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (5, 'informasi_acara', 'all', 'event_date', 'Tanggal Utama Acara', 'date', '', '[]', 1, 1, 1, 20, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (6, 'informasi_acara', 'all', 'event_time', 'Waktu Acara', 'text', 'Contoh: 09:00 - 14:00 WIB', '[]', 1, 1, 1, 30, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (7, 'informasi_acara', 'all', 'event_location', 'Nama Gedung / Lokasi Acara', 'text', 'Contoh: Hotel Pullman Bandung / Kediaman', '[]', 1, 1, 1, 40, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (8, 'informasi_acara', 'all', 'event_address', 'Alamat Lengkap Acara', 'textarea', 'Tuliskan alamat lengkap jalan, kecamatan, kota, dan patokan...', '[]', 1, 1, 1, 50, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (9, 'informasi_acara', 'Pernikahan', 'groom_name', 'Nama Mempelai Pria', 'text', 'Nama lengkap & gelar (opsional)', '[]', 1, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (10, 'informasi_acara', 'Pernikahan', 'bride_name', 'Nama Mempelai Wanita', 'text', 'Nama lengkap & gelar (opsional)', '[]', 1, 1, 0, 70, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (11, 'informasi_acara', 'Pernikahan', 'groom_parents', 'Nama Orang Tua Mempelai Pria', 'text', 'Bpk. ... & Ibu ...', '[]', 0, 1, 0, 80, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (12, 'informasi_acara', 'Pernikahan', 'bride_parents', 'Nama Orang Tua Mempelai Wanita', 'text', 'Bpk. ... & Ibu ...', '[]', 0, 1, 0, 90, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (13, 'informasi_acara', 'Pernikahan', 'akad_schedule', 'Jadwal & Lokasi Akad Nikah', 'text', 'Contoh: 20 Nov 2026, 08:00 WIB - Masjid Agung', '[]', 0, 1, 0, 100, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (14, 'informasi_acara', 'Pernikahan', 'resepsi_schedule', 'Jadwal & Lokasi Resepsi', 'text', 'Contoh: 20 Nov 2026, 11:00 WIB - Ballroom Hotel', '[]', 0, 1, 0, 110, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (15, 'informasi_acara', 'Lamaran', 'fiance_male', 'Nama Calon Mempelai Pria', 'text', 'Nama calon mempelai pria', '[]', 1, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (16, 'informasi_acara', 'Lamaran', 'fiance_female', 'Nama Calon Mempelai Wanita', 'text', 'Nama calon mempelai wanita', '[]', 1, 1, 0, 70, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (17, 'informasi_acara', 'Aqiqah', 'aqiqah_child_name', 'Nama Lengkap Anak', 'text', 'Nama buah hati', '[]', 1, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (18, 'informasi_acara', 'Aqiqah', 'aqiqah_parents_name', 'Nama Orang Tua', 'text', 'Bpk. ... & Ibu ...', '[]', 1, 1, 0, 70, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (19, 'informasi_acara', 'Aqiqah', 'aqiqah_child_gender', 'Jenis Kelamin Anak', 'radio', '', '["Laki-laki","Perempuan"]', 0, 1, 0, 80, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (20, 'informasi_acara', 'Ulang Tahun', 'birthday_person', 'Nama yang Berulang Tahun', 'text', 'Nama lengkap / panggilan', '[]', 1, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (21, 'informasi_acara', 'Ulang Tahun', 'birthday_age', 'Usia / Tema Perayaan', 'text', 'Contoh: Sweet 17th / Ulang Tahun ke-5', '[]', 1, 1, 0, 70, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (22, 'informasi_acara', 'Khitanan', 'khitan_child_name', 'Nama Anak Khitan', 'text', 'Nama lengkap anak', '[]', 1, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (23, 'informasi_acara', 'Khitanan', 'khitan_parents_name', 'Nama Orang Tua', 'text', 'Bpk. ... & Ibu ...', '[]', 0, 1, 0, 70, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (24, 'informasi_acara', 'Wisuda', 'graduate_name', 'Nama Wisudawan / Wisudawati', 'text', 'Nama lengkap & gelar', '[]', 1, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (25, 'informasi_acara', 'Wisuda', 'graduate_institution', 'Institusi Pendidikan / Fakultas', 'text', 'Contoh: Universitas Padjadjaran - Teknik Informatika', '[]', 1, 1, 0, 70, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (26, 'informasi_acara', 'Syukuran', 'syukuran_details', 'Rincian Tokoh / Tuan Rumah Syukuran', 'textarea', 'Tuliskan nama tuan rumah dan susunan singkat acara...', '[]', 0, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (27, 'informasi_acara', 'Acara Lainnya', 'other_event_details', 'Detail Tambahan Acara Lainnya', 'textarea', 'Tuliskan nama penyelenggara, dresscode, atau rincian acara...', '[]', 0, 1, 0, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (28, 'konsep_desain', 'all', 'design_style', 'Gaya Desain Utama', 'dropdown', '', '["Modern Minimalist","Elegant Luxury","Traditional Nusantara","Floral Romantic","Classic Monogram","Custom Bebas Konsep"]', 1, 1, 1, 10, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (29, 'konsep_desain', 'all', 'design_theme', 'Tema & Nuansa Desain', 'text', 'Contoh: Keraton Jawa Modern / Botanical Garden', '[]', 0, 1, 0, 20, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (30, 'konsep_desain', 'all', 'color_palette', 'Palet Warna Pilihan', 'text', 'Contoh: Maroon, Cream Ivory, Gold', '[]', 0, 1, 0, 30, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (31, 'referensi_moodboard', 'all', 'reference_url', 'Link Referensi (Pinterest / Google Drive / Instagram)', 'url', 'https://pinterest.com/... atau https://drive.google.com/...', '[]', 0, 1, 0, 10, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (32, 'referensi_moodboard', 'all', 'moodboard_file', 'Upload Gambar / Dokumen Referensi Desain (JPG, PNG, WEBP, PDF)', 'file', '', '[]', 0, 1, 0, 20, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (33, 'referensi_moodboard', 'all', 'moodboard_notes', 'Deskripsi Visual / Moodboard', 'text', 'Contoh: Ilustrasi watercolor venue, ornamen wax seal monogram', '[]', 0, 1, 0, 30, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_form_questions` (`id`, `section`, `event_type_scope`, `field_key`, `label`, `input_type`, `placeholder`, `options_json`, `is_required`, `is_active`, `is_system`, `sort_order`, `created_at`) VALUES (34, 'catatan_khusus', 'all', 'designer_notes', 'Catatan Khusus untuk Tim Desainer', 'textarea', 'Permintaan font, bahasa undangan (ID/EN), lagu latar, atau instruksi khusus lainnya...', '[]', 0, 1, 0, 10, '2026-11-30 11:30:01');

-- 9. Custom Catalog Features
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (1, 'FEAT-RSVP-WA', 'RSVP WhatsApp', 'Formulir konfirmasi kehadiran tamu terhubung langsung ke WhatsApp tuan rumah.', '💬', 'Interaksi & Tamu', 0, 1, 0, 1, 1, 'Integrasi tombol & template pesan deep-link wa.me otomatis sesuai jumlah tamu dan kehadiran.', 1, 10, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (2, 'FEAT-MAPS-WAZE', 'Google Maps & Waze', 'Embed peta interaktif lokasi acara beserta tombol navigasi sekali klik ke Google Maps dan Waze.', '📍', 'Lokasi & Jadwal', 0, 1, 0, 1, 1, 'Embed iframe peta & tautan koordinat langsung ke aplikasi Google Maps dan Waze.', 1, 20, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (3, 'FEAT-BGMUSIC', 'Musik Latar Custom', 'Pemutar audio otomatis saat undangan dibuka dengan lagu pilihan pelanggan.', '🎵', 'Media & Visual', 15000, 0, 0, 1, 1, 'Encoding & optimasi audio MP3/AAC dengan tombol kontrol play/pause floating.', 1, 30, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (4, 'FEAT-COUNTDOWN', 'Countdown Timer', 'Hitung mundur real-time menuju hari H acara beserta tombol simpan ke kalender.', '⏳', 'Lokasi & Jadwal', 0, 1, 0, 1, 1, 'Timer JavaScript real-time + file/link Google Calendar (.ics).', 1, 40, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (5, 'FEAT-AMPLOP-QRIS', 'Amplop Digital / QRIS', 'Kartu rekening multi-bank dengan tombol salin nomor rekening dan tampilan QRIS.', '🎁', 'Hadiah Digital', 25000, 0, 0, 1, 1, 'Modul amplop digital aman dengan copy-to-clipboard dan gambar QRIS terverifikasi.', 1, 50, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (6, 'FEAT-GALLERY', 'Galeri Foto Prewedding / Acara', 'Tampilan galeri foto responsif dengan lightbox zoom hingga 15 foto resolusi tinggi.', '🖼️', 'Media & Visual', 20000, 0, 0, 1, 1, 'Optimasi WebP + grid galeri responsif dan modal lightbox sentuh.', 1, 60, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (7, 'FEAT-LOVESTORY', 'Cerita Cinta & Rundown Acara', 'Timeline kisah perjalanan pasangan atau susunan rundown acara yang estetik.', '💌', 'Media & Visual', 25000, 0, 0, 1, 1, 'Penyusunan layout timeline bertahap dengan ilustrasi/foto pendukung.', 1, 70, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (8, 'FEAT-GUESTBOOK', 'Buku Tamu & Ucapan Digital', 'Kolom ucapan doa restu interaktif yang langsung tampil di halaman undangan.', '📖', 'Interaksi & Tamu', 30000, 0, 0, 1, 1, 'Endpoint penyimpanan ucapan tamu tervalidasi + moderasi dasar anti-spam.', 1, 80, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (9, 'FEAT-WAXSEAL', 'Animasi Wax Seal Monogram', 'Efek amplop pembuka mewah dengan segel lilin (wax seal) inisial custom.', '🕯️', 'Streaming & Eksklusif', 45000, 0, 0, 1, 1, 'Desain SVG monogram eksklusif + animasi transisi buka segel CSS/JS.', 1, 90, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (10, 'FEAT-VIDEOBG', 'Video Background Cover', 'Latar belakang video sinematik looping pada cover pembuka undangan.', '🎬', 'Media & Visual', 40000, 0, 0, 1, 1, 'Kompresi video MP4/WebM ringan dengan poster fallback untuk koneksi seluler.', 1, 100, '2026-11-30 11:30:01');
INSERT IGNORE INTO `custom_catalog_features` (`id`, `code`, `name`, `description`, `icon`, `category`, `additional_price`, `is_free`, `is_required`, `is_selectable`, `is_supported`, `implementation_note`, `is_active`, `sort_order`, `created_at`) VALUES (11, 'FEAT-LIVESTREAM', 'Live Streaming Embed', 'Integrasi tayangan langsung YouTube Live / Instagram Live / Zoom di halaman undangan.', '📡', 'Streaming & Eksklusif', 50000, 0, 0, 1, 1, 'Embed player YouTube Live / tombol join Zoom & Instagram Live terjadwal.', 1, 110, '2026-11-30 11:30:01');

-- 10. Orders
INSERT IGNORE INTO `orders` (`id`, `order_number`, `user_id`, `template_id`, `customer_name`, `customer_phone`, `customer_email`, `template_name`, `type`, `total_price`, `status`, `step_index`, `payment_status`, `result_link`, `cancel_reason`, `cancel_details`, `cancelled_at`, `refund_status`, `refund_amount`, `created_at`) VALUES (1, '#LN001', 2, 1, 'Dimas Aditya', '081234567890', 'dimas.aditya@gmail.com', 'Royal Java Gold', 'template', 149000, 'undangan_jadi', 4, 'lunas', 'https://lilinawa.my.id/u/dimas-anissa', NULL, NULL, NULL, 'none', 0, '2026-11-30 11:30:01');
INSERT IGNORE INTO `orders` (`id`, `order_number`, `user_id`, `template_id`, `customer_name`, `customer_phone`, `customer_email`, `template_name`, `type`, `total_price`, `status`, `step_index`, `payment_status`, `result_link`, `cancel_reason`, `cancel_details`, `cancelled_at`, `refund_status`, `refund_amount`, `created_at`) VALUES (2, '#LN002', 2, 2, 'Dimas Aditya', '081234567890', 'dimas.aditya@gmail.com', 'Minimalist Sage Garden', 'template', 99000, 'konsultasi', 1, 'pending', '', NULL, NULL, NULL, 'none', 0, '2026-11-30 11:30:01');
INSERT IGNORE INTO `orders` (`id`, `order_number`, `user_id`, `template_id`, `customer_name`, `customer_phone`, `customer_email`, `template_name`, `type`, `total_price`, `status`, `step_index`, `payment_status`, `result_link`, `cancel_reason`, `cancel_details`, `cancelled_at`, `refund_status`, `refund_amount`, `created_at`) VALUES (3, '#LN003', 2, 5, 'Dimas Aditya', '081234567890', 'dimas.aditya@gmail.com', 'Pastel Sweet Birthday', 'template', 89000, 'data_terkirim', 2, 'lunas', '', 'Perubahan tanggal / waktu acara keluarga', 'Mohon diproses refund ke rekening BCA di atas, terima kasih banyak admin.', NULL, 'diajukan', 89000, '2026-11-30 11:30:01');

-- 11. Order Event Details
INSERT IGNORE INTO `order_event_details` (`id`, `order_id`, `kategori_acara`, `nama_acara`, `nama_mempelai_pria`, `nama_mempelai_wanita`, `nama_orang_tua`, `info_khusus_1`, `info_khusus_2`, `tanggal_acara`, `waktu_acara`, `lokasi_acara`, `alamat_lengkap`, `link_google_maps`, `catatan_khusus`) VALUES (1, 1, 'Pernikahan', 'The Wedding of Dimas & Anissa', 'Dimas Aditya Pratama, S.T.', 'Anissa Rahmawati, S.Ked', 'Bpk. Hendra & Ibu Rina | Bpk. Gunawan & Ibu Maya', '', '', '2026-11-20', '08:00 - 10:00 WIB', 'Gedung Sasana Budaya Ganesha (Sabuga)', 'Jl. Tamansari No. 73, Kota Bandung, Jawa Barat', 'https://maps.google.com/?q=Sabuga+Bandung', 'Lagu latar Payung Teduh - Akad dan tema warna rose gold mewah.');
INSERT IGNORE INTO `order_event_details` (`id`, `order_id`, `kategori_acara`, `nama_acara`, `nama_mempelai_pria`, `nama_mempelai_wanita`, `nama_orang_tua`, `info_khusus_1`, `info_khusus_2`, `tanggal_acara`, `waktu_acara`, `lokasi_acara`, `alamat_lengkap`, `link_google_maps`, `catatan_khusus`) VALUES (2, 2, 'Pernikahan', 'Pernikahan Dimas & Anissa', 'Dimas Aditya', 'Anissa Rahmawati', '', '', '', '2026-12-15', '09:00 WIB', 'Bandung Creative Hub', 'Jl. Laswi No. 7, Kota Bandung', '', '');
INSERT IGNORE INTO `order_event_details` (`id`, `order_id`, `kategori_acara`, `nama_acara`, `nama_mempelai_pria`, `nama_mempelai_wanita`, `nama_orang_tua`, `info_khusus_1`, `info_khusus_2`, `tanggal_acara`, `waktu_acara`, `lokasi_acara`, `alamat_lengkap`, `link_google_maps`, `catatan_khusus`) VALUES (3, 3, 'Ulang Tahun', 'Sweet 17th Birthday Bash Anissa', '', '', '', 'Anissa Rahmawati', 'Ke-17 (Sweet Seventeen)', '2026-10-30', '18:30 WIB', 'The Parlor Cafe Bandung', 'Jl. Rancakendal Luhur No. 9, Dago, Bandung', '', '');

-- 12. Invoices
INSERT IGNORE INTO `invoices` (`id`, `invoice_number`, `order_id`, `subtotal`, `discount_amount`, `total_amount`, `payment_status`, `issued_at`, `paid_at`) VALUES (1, 'INV-001', 1, 149000, 0, 149000, 'lunas', '2026-11-30 11:30:01', '2026-11-30 11:30:01');
INSERT IGNORE INTO `invoices` (`id`, `invoice_number`, `order_id`, `subtotal`, `discount_amount`, `total_amount`, `payment_status`, `issued_at`, `paid_at`) VALUES (2, 'INV-002', 2, 99000, 0, 99000, 'pending', '2026-11-30 11:30:01', NULL);
INSERT IGNORE INTO `invoices` (`id`, `invoice_number`, `order_id`, `subtotal`, `discount_amount`, `total_amount`, `payment_status`, `issued_at`, `paid_at`) VALUES (3, 'INV-003', 3, 89000, 0, 89000, 'lunas', '2026-11-30 11:30:01', '2026-11-30 11:30:01');

-- 13. Regular Refund Requests
INSERT IGNORE INTO `refund_requests` (`id`, `order_id`, `order_number`, `user_id`, `customer_name`, `customer_phone`, `refund_amount`, `bank_name`, `account_number`, `account_name`, `reason`, `notes`, `status`, `admin_notes`, `transfer_proof`, `created_at`, `processed_at`) VALUES (1, 3, '#LN003', 2, 'Dimas Aditya', '081234567890', 89000, 'BCA', '8691522003', 'Dimas Aditya', 'Perubahan tanggal / waktu acara keluarga', 'Mohon diproses refund ke rekening BCA di atas, terima kasih banyak admin.', 'diajukan', '', '', '2026-11-30 11:30:01', NULL);

-- 15. Inbox Messages
INSERT IGNORE INTO `inbox_messages` (`id`, `room_id`, `sender_role`, `sender_name`, `sender_phone`, `order_number`, `message`, `is_admin`, `is_read`, `created_at`) VALUES (1, 'room-081234567890', 'admin', 'Admin LilinNawa', '081252200386', '#LN001', 'Halo Kak Dimas Aditya! Selamat datang di LilinNawa. Silakan tanyakan hal seputar katalog undangan atau konsultasi desain.', 1, 1, '2026-11-30 11:30:01');

-- 16. Notifications
INSERT IGNORE INTO `notifications` (`id`, `recipient_role`, `user_id`, `order_id`, `type`, `title`, `message`, `target_url`, `is_read`, `created_at`) VALUES (1, 'admin', NULL, NULL, 'refund', 'Pengajuan Refund Baru #LN003', 'Dimas Aditya mengajukan refund untuk pesanan #LN003 sebesar Rp 89.000.', '../MAIN_A/Order.php?tab=refund', 0, '2026-11-30 11:30:01');
INSERT IGNORE INTO `notifications` (`id`, `recipient_role`, `user_id`, `order_id`, `type`, `title`, `message`, `target_url`, `is_read`, `created_at`) VALUES (2, 'customer', 2, NULL, 'order', 'Undangan #LN001 Siap Direview', 'Desain undangan Royal Java Gold Anda sudah jadi. Silakan cek link undangan pada halaman Tracking.', '../Main_U/Status%20%26%20TrackingOrder.php?order=%23LN001', 0, '2026-11-30 11:30:01');

SET FOREIGN_KEY_CHECKS = 1;
