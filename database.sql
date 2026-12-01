-- ============================================================
-- Royal Wedding Invitation & Admin Panel - Database Schema
-- Compatible with MySQL 5.7+ / 8.0+ / MariaDB (Hostinger Shared)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ------------------------------------------------------------
-- 1. Admin Users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL DEFAULT 'Wedding Admin',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin: username = admin, password = password (change immediately after first login!)
INSERT INTO `admin_users` (`username`, `password_hash`, `full_name`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Wedding Administrator');

-- ------------------------------------------------------------
-- 2. Site Settings (Key-Value store for theme, texts, SEO, toggles)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_lang', 'en'),
('bride_name', 'Zara Rahman'),
('groom_name', 'Ayaan Chowdhury'),
('bride_name_bn', 'জারা রহমান'),
('groom_name_bn', 'আয়ান চৌধুরী'),
('wedding_date', '2026-12-25 18:30:00'),
('wedding_date_display', 'December 25, 2026'),
('wedding_date_display_bn', '২৫ ডিসেম্বর, ২০২৬'),
('hero_subtitle', 'Together with their families, invite you to celebrate their royal union'),
('hero_subtitle_bn', 'পরিবারের সকলের পক্ষ থেকে আমাদের শুভ বিবাহ অনুষ্ঠানে আপনাকে সাদর আমন্ত্রণ'),
('save_the_date_label', 'Save the Date'),
('save_the_date_label_bn', 'শুভ বিবাহের দিনটি মনে রাখুন'),
('invitation_title', 'A Royal Invitation'),
('invitation_title_bn', 'আন্তরিক আমন্ত্রণপত্র'),
('invitation_message', 'Dear {guest_name},\n\nWith the blessings of the Almighty and our beloved elders, we joyfully invite you to grace the auspicious occasion of our wedding celebrations. Your presence, warmth, and prayers will make our special day truly unforgettable.\n\nWe eagerly look forward to celebrating with you!'),
('invitation_message_bn', 'প্রিয় {guest_name},\n\nসৃষ্টিকর্তার অশেষ কৃপায় ও গুরুজনদের আশীর্বাদে আমাদের শুভ বিবাহ অনুষ্ঠানে আপনার সাদর উপস্থিতি কামনা করছি। আপনার দোয়া ও ভালোবাসা আমাদের নতুন জীবনের পথচলাকে আরও সুন্দর ও স্মরণীয় করে তুলবে।\n\nআপনার উপস্থিতির প্রতীক্ষায় রইলাম!'),
('footer_thank_you', 'Thank you for being part of our forever. We cannot wait to celebrate with you!'),
('footer_thank_you_bn', 'আমাদের জীবনের এই সুন্দর মুহূর্তের সঙ্গী হওয়ার জন্য অসংখ্য ধন্যবাদ।'),
('contact_phone_1', '+880 1711-000001'),
('contact_phone_2', '+880 1811-000002'),
('whatsapp_number', '8801711000001'),
('color_maroon', '#6B0F1A'),
('color_gold', '#C9A227'),
('color_ivory', '#FFF8EC'),
('color_blush', '#E8B4B8'),
('color_brown', '#3B2A20'),
('font_script', 'Great Vibes'),
('font_body', 'Cormorant Garamond'),
('font_bangla', 'Hind Siliguri'),
('bg_music_url', ''),
('favicon_url', ''),
('og_image_url', ''),
('seo_title', 'Ayaan & Zara — Royal Wedding Invitation'),
('seo_description', 'You are cordially invited to the royal wedding celebration of Ayaan & Zara.'),
('lottie_hero_url', ''),
('section_order', '["hero","couple","invitation","timeline","events","venues","gallery","rsvp"]'),
('section_visibility', '{"hero":1,"couple":1,"invitation":1,"timeline":1,"events":1,"venues":1,"gallery":1,"rsvp":1}')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- ------------------------------------------------------------
-- 3. Couple Profiles
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `couple` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` ENUM('bride', 'groom') NOT NULL UNIQUE,
  `name` VARCHAR(120) NOT NULL,
  `name_bn` VARCHAR(120) NULL,
  `bio` TEXT NOT NULL,
  `bio_bn` TEXT NULL,
  `family_details` TEXT NOT NULL,
  `family_details_bn` TEXT NULL,
  `photo_url` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `couple` (`role`, `name`, `name_bn`, `bio`, `bio_bn`, `family_details`, `family_details_bn`, `photo_url`) VALUES
('bride', 'Zara Rahman', 'জারা রহমান',
 'An architect with a passion for classical music, heritage art, and timeless stories. She believes every detail holds a memory.',
 'স্থাপত্যবিদ্যা ও শাস্ত্রীয় সংগীতের অনুরাগী। ঐতিহ্য ও শিল্পকলার মাঝে জীবনের সৌন্দর্য খুঁজে পান।',
 'Daughter of Mr. Tariq Rahman & Mrs. Selina Rahman',
 'জনাব তারিক রহমান ও মিসেস সেলিনা রহমানের কন্যা',
 ''),
('groom', 'Ayaan Chowdhury', 'আয়ান চৌধুরী',
 'A technology entrepreneur who loves photography, classic literature, and discovering hidden culinary gems around the world.',
 'প্রযুক্তি উদ্যোক্তা, ভ্রমণ ও ফটোগ্রাফি ভালোবাসেন। সাহিত্যের প্রতি রয়েছে গভীর অনুরাগ।',
 'Son of Mr. Mahmud Chowdhury & Mrs. Farhana Chowdhury',
 'জনাব মাহমুদ চৌধুরী ও মিসেস ফারহানা চৌধুরীর পুত্র',
 '');

-- ------------------------------------------------------------
-- 4. Love Story Timeline
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `timeline` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `year_label` VARCHAR(50) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `title_bn` VARCHAR(150) NULL,
  `description` TEXT NOT NULL,
  `description_bn` TEXT NULL,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'heart',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `timeline` (`year_label`, `title`, `title_bn`, `description`, `description_bn`, `icon`, `sort_order`) VALUES
('2022', 'First Met in Dhaka', 'ঢাকায় প্রথম দেখা', 'A serendipitous meeting at an art exhibition in Dhanmondi turned a brief conversation into hours of laughter.', 'ধানমন্ডির এক শিল্প প্রদর্শনীতে আকস্মিক দেখা থেকে শুরু হয় আমাদের সুন্দর গল্প।', 'sparkles', 1),
('2023', 'First Coffee & Long Walks', 'প্রথম কফি ও দীর্ঘ আলাপ', 'Over warm cups of spiced chai and endless conversations, we realized how effortlessly our worlds aligned.', 'এক কাপ চায়ের আড্ডায় আমরা বুঝতে পারলাম আমাদের ভাবনাগুলো কতটা মিলে যায়।', 'coffee', 2),
('2025', 'The Royal Proposal', 'আংটি বদল ও প্রস্তাব', 'Under a canopy of golden fairy lights surrounded by family, Ayaan asked the question that began our forever.', 'পরিবারের সবার উপস্থিতিতে সোনালী আলোর নিচে শুরু হলো আমাদের নতুন অধ্যায়।', 'ring', 3),
('2026', 'Forever Begins', 'শুভ পরিণয়', 'With blessings from both families, we are ready to tie the knot and celebrate with everyone we love.', 'উভয় পরিবারের আশীর্বাদে আমরা একসাথে নতুন জীবন শুরু করতে যাচ্ছি।', 'heart', 4);

-- ------------------------------------------------------------
-- 5. Event Schedule
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `title_bn` VARCHAR(150) NULL,
  `event_date` VARCHAR(80) NOT NULL,
  `event_time` VARCHAR(80) NOT NULL,
  `dress_code` VARCHAR(150) NOT NULL,
  `dress_code_bn` VARCHAR(150) NULL,
  `description` TEXT NULL,
  `description_bn` TEXT NULL,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'calendar',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `events` (`title`, `title_bn`, `event_date`, `event_time`, `dress_code`, `dress_code_bn`, `description`, `description_bn`, `icon`, `sort_order`) VALUES
('Gaye Holud', 'গায়ে হলুদ', 'December 23, 2026', '4:00 PM — 10:00 PM', 'Marigold Yellow & Emerald Green', 'হলুদ ও সবুজ ঐতিহ্যবাহী পোশাক', 'An evening of vibrant marigolds, traditional folk melodies, turmeric blessings, and joyful dances.', 'গানের সুর, ফুলের সাজ ও আনন্দঘন পরিবেশে গায়ে হলুদের সন্ধ্যা।', 'sun', 1),
('Wedding Ceremony (Nikah)', 'শুভ বিবাহ (আকদ ও কাবিন)', 'December 25, 2026', '6:30 PM — 11:00 PM', 'Royal Maroon, Gold & Ivory', 'মেরুন, সোনালী ও আইভরি রাজকীয় পোশাক', 'The sacred union amidst floral chandeliers, prayers, and a grand royal feast.', 'গুরুজনদের দোয়া ও ঐতিহ্যবাহী রাজকীয় আয়োজনে শুভ বিবাহ।', 'crown', 2),
('Grand Reception (Walima)', 'বৌভাত ও সংবর্ধনা', 'December 27, 2026', '7:00 PM — 11:30 PM', 'Pastel Blush & Antique Gold', 'প্যাস্টেল ব্লাশ ও সোনালী পোশাক', 'A glittering evening celebrating the newlyweds with music, portraits, and fine dining.', 'নবদম্পতিকে শুভেচ্ছা জানাতে এক জাঁকজমকপূর্ণ সংবর্ধনা সন্ধ্যা।', 'sparkles', 3);

-- ------------------------------------------------------------
-- 6. Venues (Venue 1 & Venue 2)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `venues` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `venue_key` ENUM('venue_1', 'venue_2') NOT NULL UNIQUE,
  `name` VARCHAR(160) NOT NULL,
  `name_bn` VARCHAR(160) NULL,
  `address` TEXT NOT NULL,
  `address_bn` TEXT NULL,
  `event_datetime` VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `description_bn` TEXT NULL,
  `image_url` VARCHAR(255) NULL,
  `map_embed_url` TEXT NULL,
  `latitude` VARCHAR(40) NULL,
  `longitude` VARCHAR(40) NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `venues` (`venue_key`, `name`, `name_bn`, `address`, `address_bn`, `event_datetime`, `description`, `description_bn`, `image_url`, `map_embed_url`, `latitude`, `longitude`) VALUES
('venue_1', 'Royal Heritage Palace, Dhaka', 'রয়েল হেরিটেজ প্যালেস, ঢাকা',
 'Plot 45, Gulshan Avenue, Dhaka 1212, Bangladesh', 'প্লট ৪৫, গুলশান এভিনিউ, ঢাকা ১২১২',
 'December 25, 2026 • 6:30 PM',
 'Grand Mughal-inspired banquet hall featuring crystal chandeliers and lush courtyard gardens for the Wedding Ceremony.',
 'বিবাহ অনুষ্ঠানের জন্য সুসজ্জিত রাজকীয় হল ও বাগানবাড়ি।',
 '', '', '23.7925', '90.4078'),
('venue_2', 'Pearl Regency Ballroom, Chattogram', 'পার্ল রিজেন্সি বলরুম, চট্টগ্রাম',
 '18 Zakir Hossain Road, Nasirabad, Chattogram 4000', '১৮ জাকির হোসেন রোড, নাসিরাবাদ, চট্টগ্রাম',
 'December 27, 2026 • 7:00 PM',
 'An opulent chandelier ballroom hosting the Grand Reception & Walima dinner.',
 'বৌভাত ও সংবর্ধনা অনুষ্ঠানের জন্য অভিজাত বলরুম।',
 '', '', '22.3569', '91.7832');

-- ------------------------------------------------------------
-- 7. Guests (with Unique Token & Assigned Venue)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `guests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `relation` VARCHAR(100) NULL DEFAULT 'Family & Friends',
  `assigned_venue` ENUM('venue_1', 'venue_2', 'both') NOT NULL DEFAULT 'both',
  `unique_token` VARCHAR(64) NOT NULL UNIQUE,
  `max_guests` INT NOT NULL DEFAULT 2,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_guests_venue` (`assigned_venue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `guests` (`name`, `phone`, `relation`, `assigned_venue`, `unique_token`, `max_guests`) VALUES
('Rahim Uncle & Family', '+8801711111111', 'Bride Family', 'venue_1', 'rahim-uncle-7a9x2k', 4),
('Karim Chowdhury & Family', '+8801822222222', 'Groom Family', 'venue_2', 'karim-fam-4m8p1q', 3),
('Nadia & Tariq', '+8801933333333', 'University Friends', 'both', 'nadia-tariq-9z2w5v', 2);

-- ------------------------------------------------------------
-- 8. RSVPs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rsvps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id` INT UNSIGNED NULL,
  `guest_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `venue_choice` VARCHAR(30) NOT NULL DEFAULT 'both',
  `status` ENUM('yes', 'no', 'maybe') NOT NULL,
  `num_guests` INT UNSIGNED NOT NULL DEFAULT 1,
  `message` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rsvp_guest` (`guest_id`),
  CONSTRAINT `fk_rsvp_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rsvps` (`guest_id`, `guest_name`, `phone`, `venue_choice`, `status`, `num_guests`, `message`) VALUES
(1, 'Rahim Uncle & Family', '+8801711111111', 'venue_1', 'yes', 4, 'Cannot wait to bless you both!'),
(3, 'Nadia & Tariq', '+8801933333333', 'both', 'yes', 2, 'Wouldn\'t miss it for the world!');

-- ------------------------------------------------------------
-- 9. Gallery
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `image_url` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(200) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. Rate Limits (for Login & RSVP protection)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action_key` VARCHAR(80) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
  `window_start` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rate_action_ip` (`action_key`, `ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
