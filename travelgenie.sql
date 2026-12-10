-- ============================================================================
-- TravelGenie - AI-Powered Smart Travel Planning Platform
-- Relational MySQL Database Schema & Demonstration Seed Data
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `travelgenie`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `travelgenie`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `reported_content`;
DROP TABLE IF EXISTS `user_activity_logs`;
DROP TABLE IF EXISTS `ai_conversations`;
DROP TABLE IF EXISTS `saved_destinations`;
DROP TABLE IF EXISTS `group_invitations`;
DROP TABLE IF EXISTS `group_members`;
DROP TABLE IF EXISTS `expenses`;
DROP TABLE IF EXISTS `budgets`;
DROP TABLE IF EXISTS `itinerary_items`;
DROP TABLE IF EXISTS `itinerary_days`;
DROP TABLE IF EXISTS `itinerary_categories`;
DROP TABLE IF EXISTS `trip_preferences`;
DROP TABLE IF EXISTS `trips`;
DROP TABLE IF EXISTS `attractions`;
DROP TABLE IF EXISTS `destinations`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `app_settings`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. USERS
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `preferred_currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `preferred_travel_style` ENUM('Budget', 'Standard', 'Premium', 'Luxury') NOT NULL DEFAULT 'Standard',
  `travel_interests` TEXT DEFAULT NULL,
  `remember_token_hash` VARCHAR(255) DEFAULT NULL,
  `remember_expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. PASSWORD RESET TOKENS
-- ----------------------------------------------------------------------------
CREATE TABLE `password_reset_tokens` (
  `token_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`token_id`),
  KEY `idx_prt_user` (`user_id`),
  KEY `idx_prt_token_hash` (`token_hash`),
  CONSTRAINT `fk_prt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. DESTINATIONS
-- ----------------------------------------------------------------------------
CREATE TABLE `destinations` (
  `destination_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `country` VARCHAR(100) NOT NULL,
  `state_region` VARCHAR(120) DEFAULT NULL,
  `category` VARCHAR(80) NOT NULL,
  `tags` VARCHAR(255) NOT NULL,
  `short_description` VARCHAR(320) NOT NULL,
  `overview` TEXT NOT NULL,
  `local_insights` TEXT DEFAULT NULL,
  `suggested_duration_days` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `estimated_daily_cost_inr` DECIMAL(10,2) NOT NULL DEFAULT 4500.00,
  `best_time_to_visit` VARCHAR(120) DEFAULT NULL,
  `latitude` DECIMAL(9,6) DEFAULT NULL,
  `longitude` DECIMAL(9,6) DEFAULT NULL,
  `image_url` VARCHAR(500) NOT NULL,
  `gallery_json` TEXT DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_sample` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`destination_id`),
  KEY `idx_dest_country_cat` (`country`, `category`),
  KEY `idx_dest_featured` (`is_featured`),
  FULLTEXT KEY `ft_dest_search` (`name`, `country`, `state_region`, `tags`, `short_description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. ATTRACTIONS
-- ----------------------------------------------------------------------------
CREATE TABLE `attractions` (
  `attraction_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `destination_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `description` TEXT NOT NULL,
  `estimated_duration_mins` SMALLINT UNSIGNED NOT NULL DEFAULT 120,
  `estimated_cost_inr` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `best_time_slot` ENUM('Morning', 'Afternoon', 'Evening') NOT NULL DEFAULT 'Morning',
  `latitude` DECIMAL(9,6) DEFAULT NULL,
  `longitude` DECIMAL(9,6) DEFAULT NULL,
  `image_url` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`attraction_id`),
  KEY `idx_attr_dest` (`destination_id`),
  KEY `idx_attr_cat` (`category`),
  CONSTRAINT `fk_attr_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. TRIPS
-- ----------------------------------------------------------------------------
CREATE TABLE `trips` (
  `trip_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `destination_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `country` VARCHAR(100) NOT NULL,
  `state_region` VARCHAR(120) DEFAULT NULL,
  `destination` VARCHAR(180) NOT NULL,
  `additional_destinations` TEXT DEFAULT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_days` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `adults_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `children_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `travellers_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `travel_style` ENUM('Budget', 'Standard', 'Premium', 'Luxury') NOT NULL DEFAULT 'Standard',
  `travel_pace` ENUM('Relaxed', 'Balanced', 'Fast-paced') NOT NULL DEFAULT 'Balanced',
  `status` ENUM('Draft', 'Upcoming', 'Ongoing', 'Completed') NOT NULL DEFAULT 'Upcoming',
  `is_group_trip` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` TEXT DEFAULT NULL,
  `ai_summary` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`trip_id`),
  KEY `idx_trips_user_status` (`user_id`, `status`),
  KEY `idx_trips_dates` (`start_date`, `end_date`),
  KEY `idx_trips_dest` (`destination_id`),
  CONSTRAINT `fk_trips_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trips_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. TRIP PREFERENCES
-- ----------------------------------------------------------------------------
CREATE TABLE `trip_preferences` (
  `preference_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trip_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `interests_json` TEXT NOT NULL,
  `spending_level` ENUM('Frugal', 'Moderate', 'Comfort', 'Indulgent') NOT NULL DEFAULT 'Moderate',
  `budget_mode` ENUM('total', 'per_person') NOT NULL DEFAULT 'total',
  `preferred_pace` ENUM('Relaxed', 'Balanced', 'Fast-paced') NOT NULL DEFAULT 'Balanced',
  `dietary_or_access_notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`preference_id`),
  UNIQUE KEY `uq_trip_user_pref` (`trip_id`, `user_id`),
  KEY `idx_tp_user` (`user_id`),
  CONSTRAINT `fk_tp_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. ITINERARY CATEGORIES
-- ----------------------------------------------------------------------------
CREATE TABLE `itinerary_categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `icon` VARCHAR(60) NOT NULL DEFAULT 'bi-geo-alt',
  `color_hex` VARCHAR(16) NOT NULL DEFAULT '#1769AA',
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_ic_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. ITINERARY DAYS
-- ----------------------------------------------------------------------------
CREATE TABLE `itinerary_days` (
  `day_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trip_id` INT UNSIGNED NOT NULL,
  `day_number` SMALLINT UNSIGNED NOT NULL,
  `date` DATE NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `summary` VARCHAR(300) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`day_id`),
  UNIQUE KEY `uq_trip_day_num` (`trip_id`, `day_number`),
  KEY `idx_iday_date` (`date`),
  CONSTRAINT `fk_iday_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. ITINERARY ITEMS
-- ----------------------------------------------------------------------------
CREATE TABLE `itinerary_items` (
  `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `day_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `activity_name` VARCHAR(180) NOT NULL,
  `place` VARCHAR(180) NOT NULL,
  `time` TIME NOT NULL DEFAULT '09:00:00',
  `end_time` TIME DEFAULT NULL,
  `estimated_duration_mins` SMALLINT UNSIGNED NOT NULL DEFAULT 90,
  `category` VARCHAR(60) NOT NULL DEFAULT 'Sightseeing',
  `estimated_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `latitude` DECIMAL(9,6) DEFAULT NULL,
  `longitude` DECIMAL(9,6) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `is_estimated` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`item_id`),
  KEY `idx_iitem_day_sort` (`day_id`, `sort_order`),
  KEY `idx_iitem_cat` (`category_id`),
  CONSTRAINT `fk_iitem_day` FOREIGN KEY (`day_id`) REFERENCES `itinerary_days` (`day_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_iitem_category` FOREIGN KEY (`category_id`) REFERENCES `itinerary_categories` (`category_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. BUDGETS
-- ----------------------------------------------------------------------------
CREATE TABLE `budgets` (
  `budget_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trip_id` INT UNSIGNED NOT NULL,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `per_person_budget` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `allocation_json` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`budget_id`),
  UNIQUE KEY `uq_budgets_trip` (`trip_id`),
  CONSTRAINT `fk_budgets_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. EXPENSES
-- ----------------------------------------------------------------------------
CREATE TABLE `expenses` (
  `expense_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `budget_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(160) NOT NULL,
  `category` ENUM('Transportation', 'Accommodation', 'Food', 'Activities', 'Shopping', 'Other') NOT NULL DEFAULT 'Other',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `expense_type` ENUM('estimated', 'actual') NOT NULL DEFAULT 'actual',
  `expense_date` DATE DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`expense_id`),
  KEY `idx_exp_budget_cat` (`budget_id`, `category`),
  KEY `idx_exp_type` (`expense_type`),
  KEY `idx_exp_user` (`user_id`),
  CONSTRAINT `fk_exp_budget` FOREIGN KEY (`budget_id`) REFERENCES `budgets` (`budget_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. GROUP MEMBERS
-- ----------------------------------------------------------------------------
CREATE TABLE `group_members` (
  `membership_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trip_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `role` ENUM('organiser', 'member') NOT NULL DEFAULT 'member',
  `joined_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`membership_id`),
  UNIQUE KEY `uq_gm_trip_user` (`trip_id`, `user_id`),
  KEY `idx_gm_user` (`user_id`),
  CONSTRAINT `fk_gm_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. GROUP INVITATIONS
-- ----------------------------------------------------------------------------
CREATE TABLE `group_invitations` (
  `invitation_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trip_id` INT UNSIGNED NOT NULL,
  `invited_by_user_id` INT UNSIGNED NOT NULL,
  `invited_user_id` INT UNSIGNED DEFAULT NULL,
  `invitee_email` VARCHAR(190) NOT NULL,
  `role` ENUM('organiser', 'member') NOT NULL DEFAULT 'member',
  `status` ENUM('pending', 'accepted', 'declined', 'revoked') NOT NULL DEFAULT 'pending',
  `invite_token` VARCHAR(64) NOT NULL,
  `message` VARCHAR(300) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `responded_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`invitation_id`),
  UNIQUE KEY `uq_gi_token` (`invite_token`),
  KEY `idx_gi_trip_status` (`trip_id`, `status`),
  KEY `idx_gi_email` (`invitee_email`),
  KEY `idx_gi_invited_user` (`invited_user_id`),
  CONSTRAINT `fk_gi_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gi_inviter` FOREIGN KEY (`invited_by_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gi_invitee` FOREIGN KEY (`invited_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. SAVED DESTINATIONS
-- ----------------------------------------------------------------------------
CREATE TABLE `saved_destinations` (
  `saved_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `destination_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`saved_id`),
  UNIQUE KEY `uq_sd_user_dest` (`user_id`, `destination_id`),
  KEY `idx_sd_dest` (`destination_id`),
  CONSTRAINT `fk_sd_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sd_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. AI CONVERSATIONS
-- ----------------------------------------------------------------------------
CREATE TABLE `ai_conversations` (
  `message_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `trip_id` INT UNSIGNED DEFAULT NULL,
  `sender` ENUM('user', 'assistant') NOT NULL,
  `mode` ENUM('live_ai', 'rule_based_demo') NOT NULL DEFAULT 'rule_based_demo',
  `message_text` TEXT NOT NULL,
  `structured_payload` LONGTEXT DEFAULT NULL,
  `is_saved` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `idx_ai_user_trip` (`user_id`, `trip_id`),
  CONSTRAINT `fk_ai_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ai_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. USER ACTIVITY LOGS
-- ----------------------------------------------------------------------------
CREATE TABLE `user_activity_logs` (
  `log_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action_type` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(60) DEFAULT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_ual_user_date` (`user_id`, `created_at`),
  KEY `idx_ual_action` (`action_type`),
  CONSTRAINT `fk_ual_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. REPORTED CONTENT
-- ----------------------------------------------------------------------------
CREATE TABLE `reported_content` (
  `report_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_user_id` INT UNSIGNED DEFAULT NULL,
  `entity_type` ENUM('destination', 'trip', 'user', 'comment', 'ai_output') NOT NULL DEFAULT 'destination',
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `status` ENUM('open', 'reviewed', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
  `admin_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`report_id`),
  KEY `idx_rc_status` (`status`),
  CONSTRAINT `fk_rc_reporter` FOREIGN KEY (`reporter_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. APPLICATION SETTINGS
-- ----------------------------------------------------------------------------
CREATE TABLE `app_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (DEMONSTRATION RECORDS)
-- ============================================================================

-- Demo users (password for both demo accounts: TravelGenie@2026)
INSERT INTO `users` (`user_id`, `name`, `email`, `phone`, `password_hash`, `role`, `status`, `preferred_currency`, `preferred_travel_style`, `travel_interests`) VALUES
(1, 'Aarav Sharma', 'demo@travelgenie.ai', '+91 98765 43210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'active', 'INR', 'Standard', '["Beaches","Adventure","Food","Culture"]'),
(2, 'Priya Nair', 'priya@travelgenie.ai', '+91 98201 11223', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'active', 'INR', 'Premium', '["Nature","Photography","Food","Relaxation"]'),
(3, 'TravelGenie Admin', 'admin@travelgenie.ai', '+91 90000 00001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', 'INR', 'Premium', '["Culture","Historical places","Food"]');

-- Itinerary categories
INSERT INTO `itinerary_categories` (`category_id`, `name`, `icon`, `color_hex`) VALUES
(1, 'Arrival & Transit', 'bi-airplane', '#1769AA'),
(2, 'Sightseeing', 'bi-binoculars', '#16A6A1'),
(3, 'Adventure', 'bi-compass', '#0D9488'),
(4, 'Food & Dining', 'bi-cup-hot', '#E5B85C'),
(5, 'Culture & Heritage', 'bi-bank', '#6366F1'),
(6, 'Relaxation', 'bi-sun', '#F59E0B'),
(7, 'Shopping', 'bi-bag', '#EC4899');

-- Curated sample destinations
INSERT INTO `destinations` (`destination_id`, `name`, `country`, `state_region`, `category`, `tags`, `short_description`, `overview`, `local_insights`, `suggested_duration_days`, `estimated_daily_cost_inr`, `best_time_to_visit`, `latitude`, `longitude`, `image_url`, `gallery_json`, `is_featured`, `is_sample`) VALUES
(1, 'Goa', 'India', 'Goa', 'Beaches', 'Beaches,Adventure,Food,Nightlife,Relaxation', 'Sun-drenched coastline blending Portuguese heritage, laid-back shacks, spice plantations, and vibrant coastal energy.', 'Goa offers two distinct rhythms: lively northern beaches around Baga, Anjuna, and Chapora, and tranquil southern coves such as Palolem and Agonda. Beyond the shoreline, Fontainhas in Panaji preserves colourful Latin Quarter lanes and centuries-old churches in Old Goa.', 'Rent a two-wheeler only with a valid licence and helmet; visit coastal forts near sunset for cooler temperatures; sample local Konkani fish curry and bebinca at family-run eateries.', 4, 4800.00, 'November to February', 15.299300, 74.124000, 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?auto=format&fit=crop&w=1000&q=80","https://images.unsplash.com/photo-1587922546307-776227941871?auto=format&fit=crop&w=1000&q=80"]', 1, 1),
(2, 'Jaipur', 'India', 'Rajasthan', 'Culture', 'Historical places,Culture,Shopping,Photography,Food', 'The Pink City of royal hilltop forts, intricate palaces, astronomical heritage, and bustling artisan bazaars.', 'Jaipur anchors India''s Golden Triangle with UNESCO-listed Amber Fort, the astronomical marvels of Jantar Mantar, the honeycomb facade of Hawa Mahal, and vibrant gemstone and textile markets.', 'Start Amber Fort visits early in the morning to avoid midday heat and queues; explore Johari and Bapu Bazaars on foot in the late afternoon.', 3, 4200.00, 'October to March', 26.912400, 75.787300, 'https://images.unsplash.com/photo-1477587458883-47145ed94245?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1477587458883-47145ed94245?auto=format&fit=crop&w=1000&q=80","https://images.unsplash.com/photo-1599661046289-e31897846e41?auto=format&fit=crop&w=1000&q=80"]', 1, 1),
(3, 'Manali', 'India', 'Himachal Pradesh', 'Adventure', 'Adventure,Nature,Photography,Relaxation', 'Alpine valleys, cedar forests, river rapids, and high mountain passes in the western Himalayas.', 'Nestled in the Kullu Valley along the Beas River, Manali is a gateway for Solang Valley adventure sports, Old Manali cafes, Hadimba Devi Temple, and scenic drives toward Atal Tunnel and Sissu.', 'Carry layered woollens even in spring; check weather advisories before heading toward high-altitude passes.', 5, 4500.00, 'March to June, December to February', 32.243200, 77.189200, 'https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?auto=format&fit=crop&w=1000&q=80"]', 1, 1),
(4, 'Alleppey & Munnar', 'India', 'Kerala', 'Nature', 'Nature,Relaxation,Food,Photography,Culture', 'Emerald tea-covered hills meeting palm-fringed backwaters and tranquil houseboat canals.', 'Combine the misty tea estates of Munnar with the serene waterways of Alappuzha (Alleppey). Ideal for travellers seeking slow-paced nature immersion, Ayurvedic wellness, and Malabar cuisine.', 'Book certified eco-friendly houseboats or shikaras for backwater cruises; visit Eravikulam National Park early for clearer valley views.', 5, 5200.00, 'September to March', 9.498100, 76.338800, 'https://images.unsplash.com/photo-1602216056096-3b40cc0c9944?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1602216056096-3b40cc0c9944?auto=format&fit=crop&w=1000&q=80"]', 1, 1),
(5, 'Bali', 'Indonesia', 'Bali', 'Beaches', 'Beaches,Nature,Spiritual tourism,Relaxation,Adventure', 'Volcanic ridges, terraced rice paddies, cliffside sea temples, and coral-rich island coves.', 'Bali balances Ubud''s cultural heartland—rice terraces, yoga retreats, and traditional crafts—with Uluwatu''s limestone cliffs and Nusa Penida''s dramatic coastlines.', 'Plan regional clusters (Ubud, Seminyak/Canggu, Uluwatu) by day to minimise cross-island traffic; bring modest attire for temple visits.', 6, 7500.00, 'April to October', -8.340500, 115.092000, 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&w=1000&q=80"]', 1, 1),
(6, 'Kyoto', 'Japan', 'Kansai', 'Culture', 'Culture,Historical places,Food,Photography,Spiritual tourism', 'Timeless wooden temples, bamboo groves, lantern-lit geisha districts, and seasonal culinary artistry.', 'As Japan''s historic imperial capital, Kyoto houses over a thousand shrines and temples including Fushimi Inari, Kinkaku-ji, and Kiyomizu-dera alongside Nishiki Market''s culinary stalls.', 'Visit major shrines before 7:30 AM for peaceful walks; use IC transit cards across buses and regional rail lines.', 5, 11500.00, 'March to May, October to November', 35.011600, 135.768100, 'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?auto=format&fit=crop&w=1000&q=80"]', 1, 1),
(7, 'Rishikesh', 'India', 'Uttarakhand', 'Spiritual tourism', 'Spiritual tourism,Adventure,Nature,Relaxation', 'Yoga capital at the Himalayan foothills offering Ganga river rafting, suspension bridges, and evening aarti.', 'Where the Ganges emerges from the Himalayas, Rishikesh merges tranquil ashram mornings with adrenaline-filled white-water rafting, forest trails, and riverside cafes.', 'Check seasonal rafting closures during heavy monsoon months; attend Triveni Ghat Ganga Aarti at dusk.', 3, 3400.00, 'September to November, February to May', 30.086900, 78.267600, 'https://images.unsplash.com/photo-1591017403286-fd8493524e1e?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1591017403286-fd8493524e1e?auto=format&fit=crop&w=1000&q=80"]', 0, 1),
(8, 'Interlaken & Zermatt', 'Switzerland', 'Bernese Oberland & Valais', 'Nature', 'Nature,Adventure,Photography,Relaxation', 'Glacier peaks, turquoise alpine lakes, scenic cogwheel railways, and crisp mountain trails.', 'Interlaken sits between Lakes Thun and Brienz as a hub for Jungfrau region excursions, while car-free Zermatt sits beneath the iconic pyramid of the Matterhorn.', 'Consider a regional Swiss rail pass if taking multiple mountain excursions; check live mountain visibility before ascending.', 5, 18500.00, 'June to September, December to March', 46.686300, 7.863200, 'https://images.unsplash.com/photo-1530122037265-a5f1f91d3b99?auto=format&fit=crop&w=1200&q=80', '["https://images.unsplash.com/photo-1530122037265-a5f1f91d3b99?auto=format&fit=crop&w=1000&q=80"]', 0, 1);

-- Curated sample attractions
INSERT INTO `attractions` (`attraction_id`, `destination_id`, `name`, `category`, `description`, `estimated_duration_mins`, `estimated_cost_inr`, `best_time_slot`, `latitude`, `longitude`) VALUES
(1, 1, 'Fort Aguada & Lighthouse', 'Culture & Heritage', '17th-century Portuguese coastal fort overlooking the Arabian Sea and Mandovi River confluence.', 90, 250.00, 'Morning', 15.492000, 73.773700),
(2, 1, 'Baga & Calangute Coastal Stretch', 'Adventure', 'Popular beachfront offering water sports options, parasailing, and coastal dining shacks.', 180, 1500.00, 'Afternoon', 15.555300, 73.751700),
(3, 1, 'Fontainhas Latin Quarter Walk', 'Culture & Heritage', 'Heritage neighbourhood in Panaji with ochre houses, art galleries, and bakeries.', 120, 400.00, 'Evening', 15.496700, 73.831500),
(4, 1, 'Palolem Crescent Bay', 'Relaxation', 'Scenic southern Goa bay ideal for kayaking, dolphin-spotting trips, and sunset views.', 180, 800.00, 'Afternoon', 15.010000, 74.023200),
(5, 1, 'Dudhsagar Spice Plantation Tour', 'Food & Dining', 'Guided walk through aromatic spice gardens paired with a traditional Goan lunch.', 150, 900.00, 'Morning', 15.398200, 74.015600),
(6, 2, 'Amber Fort & Sheesh Mahal', 'Culture & Heritage', 'Hilltop sandstone and marble fortress featuring ornate mirror halls and courtyard gardens.', 180, 550.00, 'Morning', 26.985500, 75.851300),
(7, 2, 'Hawa Mahal & City Palace', 'Sightseeing', 'Iconic five-storey wind palace and royal museum complex in the heart of Jaipur.', 150, 700.00, 'Afternoon', 26.923900, 75.826700),
(8, 2, 'Johari Bazaar Heritage Evening', 'Shopping', 'Historic market street renowned for tie-dye textiles, handicrafts, and street sweets.', 120, 1000.00, 'Evening', 26.919600, 75.825700),
(9, 3, 'Solang Valley Adventure Park', 'Adventure', 'Mountain meadow offering paragliding, zorbing, cable car rides, and snow activities in winter.', 210, 1800.00, 'Morning', 32.316100, 77.157300),
(10, 3, 'Hadimba Devi Cedar Temple', 'Culture & Heritage', '16th-century pagoda-style wooden shrine surrounded by towering deodar cedars.', 90, 100.00, 'Afternoon', 32.248400, 77.180600),
(11, 3, 'Old Manali Riverside Cafes', 'Food & Dining', 'Laid-back lane beside the Manalsu stream famous for mountain views and baked treats.', 120, 750.00, 'Evening', 32.254900, 77.184600),
(12, 4, 'Alleppey Backwater Shikara Cruise', 'Relaxation', 'Glide through coconut-lined canals and paddy fields aboard a traditional wooden boat.', 240, 2200.00, 'Morning', 9.498100, 76.338800),
(13, 4, 'Munnar Tea Museum & Plantations', 'Sightseeing', 'Rolling emerald tea estates with tastings and colonial-era processing history.', 150, 500.00, 'Afternoon', 10.088900, 77.059500),
(14, 5, 'Tegallalang Rice Terraces', 'Nature', 'Iconic emerald-tiered paddy valleys near Ubud with scenic ridge walks.', 150, 600.00, 'Morning', -8.431200, 115.279200),
(15, 5, 'Uluwatu Cliff Temple Sunset', 'Culture & Heritage', 'Dramatic clifftop sea temple overlooking Indian Ocean swells.', 150, 900.00, 'Evening', -8.829100, 115.084900),
(16, 6, 'Fushimi Inari Taisha', 'Culture & Heritage', 'Iconic hillside shrine renowned for thousands of vermilion torii gates.', 150, 0.00, 'Morning', 34.967100, 135.772700),
(17, 6, 'Arashiyama Bamboo Grove', 'Nature', 'Towering green bamboo pathways alongside riverside temples and tea houses.', 120, 500.00, 'Afternoon', 35.016800, 135.671300),
(18, 7, 'White-Water Rafting (Shivpuri)', 'Adventure', 'Guided 16 km Himalayan river rafting stretch down Grade II-III rapids.', 180, 1200.00, 'Morning', 30.136200, 78.389500),
(19, 8, 'Jungfraujoch Alpine Excursion', 'Sightseeing', 'High-altitude railway journey to panoramic glacier observatories.', 300, 9500.00, 'Morning', 46.547500, 7.985100);

-- Sample trip for Demo User (user_id = 1)
INSERT INTO `trips` (`trip_id`, `user_id`, `destination_id`, `title`, `country`, `state_region`, `destination`, `start_date`, `end_date`, `total_days`, `adults_count`, `children_count`, `travellers_count`, `travel_style`, `travel_pace`, `status`, `is_group_trip`, `notes`, `ai_summary`) VALUES
(1, 1, 1, 'Goa Coastal Escape with Friends', 'India', 'Goa', 'Goa', '2026-12-20', '2026-12-23', 4, 3, 0, 3, 'Standard', 'Balanced', 'Upcoming', 1, 'Demo group trip highlighting TravelGenie multi-agent planning, budget splitting, and day-wise coastal routes.', 'Rule-based demonstration plan combining North Goa heritage forts, water sports, spice gardens, and South Goa sunset coves within an estimated ₹20,000 per-person budget.');

INSERT INTO `trip_preferences` (`trip_id`, `user_id`, `interests_json`, `spending_level`, `budget_mode`, `preferred_pace`) VALUES
(1, 1, '["Beaches","Adventure","Food","Culture"]', 'Moderate', 'per_person', 'Balanced');

-- Sample itinerary days & items
INSERT INTO `itinerary_days` (`day_id`, `trip_id`, `day_number`, `date`, `title`, `summary`) VALUES
(1, 1, 1, '2026-12-20', 'Arrival & North Goa Coastal Heritage', 'Check-in, sunset fort views, and coastal Konkani dinner.'),
(2, 1, 2, '2026-12-21', 'Adventure & Beach Hopping', 'Morning water sports, afternoon seaside relaxation, and Anjuna sunset.'),
(3, 1, 3, '2026-12-22', 'Culture, Spice Gardens & Latin Quarter', 'Explore Panaji''s Fontainhas lanes and aromatic spice estates.'),
(4, 1, 4, '2026-12-23', 'South Goa Cove & Departure', 'Relaxed morning at Palolem Bay before departure.');

INSERT INTO `itinerary_items` (`day_id`, `category_id`, `activity_name`, `place`, `time`, `end_time`, `estimated_duration_mins`, `category`, `estimated_cost`, `latitude`, `longitude`, `notes`, `sort_order`, `is_estimated`) VALUES
(1, 1, 'Arrival & Hotel Check-in', 'Calangute / Candolim Stay', '11:00:00', '13:00:00', 120, 'Arrival & Transit', 1500.00, 15.515000, 73.765000, 'Estimated transfer & early refresh (illustrative).', 1, 1),
(1, 5, 'Fort Aguada & Lighthouse Walk', 'Fort Aguada, Sinquerim', '16:30:00', '18:00:00', 90, 'Culture & Heritage', 250.00, 15.492000, 73.773700, 'Golden hour sea views over the Mandovi estuary.', 2, 1),
(1, 4, 'Goan Coastal Dinner', 'Candolim Beachfront Shack', '20:00:00', '21:30:00', 90, 'Food & Dining', 1800.00, 15.518000, 73.762000, 'Sample local seafood thali and kokum coolers.', 3, 1),
(2, 3, 'Water Sports & Parasailing', 'Baga Beach', '09:30:00', '12:00:00', 150, 'Adventure', 2800.00, 15.555300, 73.751700, 'Estimated group water-activity package.', 1, 1),
(2, 6, 'Afternoon Beachside Cafe & Chill', 'Anjuna Cliffside', '14:30:00', '17:30:00', 180, 'Relaxation', 1400.00, 15.573600, 73.740700, 'Relaxed afternoon pace with ocean views.', 2, 1),
(3, 5, 'Fontainhas Latin Quarter Walk', 'Panaji Heritage District', '10:00:00', '12:00:00', 120, 'Culture & Heritage', 500.00, 15.496700, 73.831500, 'Guided heritage walk and local bakery stop.', 1, 1),
(3, 4, 'Spice Plantation & Traditional Lunch', 'Ponda Spice Estate', '13:30:00', '16:00:00', 150, 'Food & Dining', 1800.00, 15.398200, 74.015600, 'Includes plantation tour and Goan lunch.', 2, 1),
(4, 6, 'Morning Kayak & Cove Relaxation', 'Palolem Beach, South Goa', '09:00:00', '11:30:00', 150, 'Relaxation', 1200.00, 15.010000, 74.023200, 'Peaceful final morning before return transit.', 1, 1);

-- Sample budget & expenses
INSERT INTO `budgets` (`budget_id`, `trip_id`, `total`, `per_person_budget`, `currency`, `allocation_json`) VALUES
(1, 1, 60000.00, 20000.00, 'INR', '{"Transportation":15000,"Accommodation":18000,"Food":10800,"Activities":9600,"Shopping":4200,"Other":2400}');

INSERT INTO `expenses` (`budget_id`, `user_id`, `title`, `category`, `amount`, `expense_type`, `expense_date`, `notes`) VALUES
(1, 1, 'Round-trip Train / Flight Estimate', 'Transportation', 13500.00, 'estimated', '2026-12-20', 'Estimated group transit for 3 travellers'),
(1, 1, 'Boutique Coastal Villa (3 Nights)', 'Accommodation', 17400.00, 'actual', '2026-12-20', 'Confirmed sample group stay deposit'),
(1, 1, 'Local Scooter Rentals & Fuel', 'Transportation', 2400.00, 'estimated', '2026-12-21', 'Estimated 3-day local mobility'),
(1, 1, 'Coastal Dining & Spice Lunch', 'Food', 9200.00, 'estimated', '2026-12-21', 'Estimated meals across 4 days'),
(1, 1, 'Water Sports & Fort Entries', 'Activities', 5400.00, 'estimated', '2026-12-21', 'Estimated adventure and sightseeing fees'),
(1, 2, 'Beach Market Souvenirs Buffer', 'Shopping', 3000.00, 'estimated', '2026-12-22', 'Optional artisan shopping budget');

-- Group members & invitations
INSERT INTO `group_members` (`trip_id`, `user_id`, `role`) VALUES
(1, 1, 'organiser'),
(1, 2, 'member');

INSERT INTO `group_invitations` (`trip_id`, `invited_by_user_id`, `invited_user_id`, `invitee_email`, `role`, `status`, `invite_token`, `message`) VALUES
(1, 1, NULL, 'rohan.mehta@example.com', 'member', 'pending', 'demo_invite_token_goa_2026_abc123', 'Join our 4-day Goa coastal plan and share your preferences!');

-- Saved destinations
INSERT INTO `saved_destinations` (`user_id`, `destination_id`) VALUES
(1, 1),
(1, 3),
(1, 5);

-- Sample AI conversation
INSERT INTO `ai_conversations` (`user_id`, `trip_id`, `sender`, `mode`, `message_text`) VALUES
(1, 1, 'user', 'rule_based_demo', 'I want to visit Goa for 4 days with two friends. My budget is ₹20,000 per person. I love beaches, adventure and local food.'),
(1, 1, 'assistant', 'rule_based_demo', 'Demonstration Mode Response: I have structured a 4-day Goa coastal plan for 3 travellers (total ₹60,000 / ₹20,000 per person). It pairs North Goa water sports and Fort Aguada with Panaji''s Fontainhas heritage lanes, a spice plantation lunch, and a relaxed South Goa finale at Palolem.');

-- Sample activity logs
INSERT INTO `user_activity_logs` (`user_id`, `action_type`, `entity_type`, `entity_id`, `description`) VALUES
(1, 'trip_created', 'trip', 1, 'Created trip "Goa Coastal Escape with Friends"'),
(1, 'itinerary_generated', 'trip', 1, 'Generated 4-day itinerary using TravelGenie Orchestrator'),
(1, 'group_invite_sent', 'trip', 1, 'Invited priya@travelgenie.ai to join Goa Coastal Escape');

-- Application settings
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES
('platform_name', 'TravelGenie'),
('tagline', 'Your Journey. Our Intelligence.'),
('default_currency', 'INR'),
('ai_demo_mode_notice', 'Rule-based demonstration mode is active unless an external AI API key is configured in config/env.php.'),
('maps_demo_mode_notice', 'Interactive coordinate route map uses OpenStreetMap/Leaflet or coordinate preview when commercial Maps API keys are not configured.');
