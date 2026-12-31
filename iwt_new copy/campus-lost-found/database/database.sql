-- ============================================================================
-- Dynamic Lost & Found Campus Board - Complete MySQL Database Schema & Seed
-- Database: campus_lost_found
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP / phpMyAdmin ready)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `campus_lost_found`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `campus_lost_found`;

DROP TABLE IF EXISTS `post_reports`;
DROP TABLE IF EXISTS `item_messages`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `claims`;
DROP TABLE IF EXISTS `items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `testimonials`;
DROP TABLE IF EXISTS `site_settings`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. Users Table (Students, Faculty, Administrators)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'faculty', 'admin') NOT NULL DEFAULT 'student',
  `campus_id` VARCHAR(50) DEFAULT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `avatar_path` VARCHAR(255) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_campus_id` (`campus_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Categories Table
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'tag',
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_active_order` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Items Table (Lost & Found Reports)
-- ----------------------------------------------------------------------------
CREATE TABLE `items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `type` ENUM('lost', 'found') NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(160) NOT NULL,
  `incident_date` DATE NOT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `brand_color` VARCHAR(120) DEFAULT NULL,
  `reward_or_note` VARCHAR(255) DEFAULT NULL,
  `contact_preference` ENUM('platform_claim', 'campus_desk') NOT NULL DEFAULT 'platform_claim',
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
  `status` ENUM('open', 'claimed', 'returned', 'closed') NOT NULL DEFAULT 'open',
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_items_user` (`user_id`),
  KEY `idx_items_category` (`category_id`),
  KEY `idx_items_type_status` (`type`, `approval_status`, `status`),
  KEY `idx_items_location` (`location`),
  KEY `idx_items_incident_date` (`incident_date`),
  KEY `idx_items_created_at` (`created_at`),
  CONSTRAINT `fk_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Claims Table (Ownership & Recovery Claims)
-- ----------------------------------------------------------------------------
CREATE TABLE `claims` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` INT UNSIGNED NOT NULL,
  `claimant_id` INT UNSIGNED NOT NULL,
  `claim_description` TEXT NOT NULL,
  `ownership_proof` TEXT NOT NULL,
  `proof_image_path` VARCHAR(255) DEFAULT NULL,
  `additional_info` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'returned') NOT NULL DEFAULT 'pending',
  `reviewer_id` INT UNSIGNED DEFAULT NULL,
  `reviewer_notes` TEXT DEFAULT NULL,
  `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
  `returned_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_claims_item` (`item_id`),
  KEY `idx_claims_claimant` (`claimant_id`),
  KEY `idx_claims_status` (`status`),
  KEY `idx_claims_reviewer` (`reviewer_id`),
  CONSTRAINT `fk_claims_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claims_claimant` FOREIGN KEY (`claimant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claims_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Item Messages Table (Private Platform Inquiries Without Exposing Contact Info)
-- ----------------------------------------------------------------------------
CREATE TABLE `item_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_item_messages_item` (`item_id`),
  KEY `idx_item_messages_receiver` (`receiver_id`, `is_read`),
  KEY `idx_item_messages_sender` (`sender_id`),
  CONSTRAINT `fk_messages_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Notifications Table
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `type` ENUM('info', 'success', 'warning', 'claim') NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Contact Messages Table
-- ----------------------------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('new', 'read', 'resolved') NOT NULL DEFAULT 'new',
  `admin_reply` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`),
  KEY `idx_contact_user` (`user_id`),
  CONSTRAINT `fk_contact_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Post Reports Table (Flagged Inappropriate / Duplicate Posts)
-- ----------------------------------------------------------------------------
CREATE TABLE `post_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` INT UNSIGNED NOT NULL,
  `reporter_id` INT UNSIGNED NOT NULL,
  `reason` VARCHAR(120) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `status` ENUM('open', 'reviewed', 'dismissed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_post_reports_status` (`status`),
  KEY `idx_post_reports_item` (`item_id`),
  CONSTRAINT `fk_post_reports_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_post_reports_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Site Settings Table
-- ----------------------------------------------------------------------------
CREATE TABLE `site_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Testimonials Table
-- ----------------------------------------------------------------------------
CREATE TABLE `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `author_name` VARCHAR(120) NOT NULL,
  `author_role` VARCHAR(120) NOT NULL,
  `quote` TEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA FOR TESTING & DEMONSTRATION
-- Default Passwords:
--   Admin  (admin@campus.edu)       : Admin@123
--   Users  (all sample accounts)    : User@123
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `campus_id`, `department`, `phone`, `bio`, `status`, `created_at`) VALUES
(1, 'Campus Security Admin', 'admin@campus.edu', '$2y$12$aRnii8heJQ5rB1mB3DxqGOBHt6WtXdVyEnNKNhWHAfUBoOM2xnieK', 'admin', 'ADM-001', 'Campus Security & Student Affairs', '+1 (555) 010-1000', 'Primary administrator managing campus lost & found verification and desk handovers.', 'active', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(2, 'Aarav Sharma', 'aarav.sharma@campus.edu', '$2y$12$WckqksjS2SEm80/9kpEt7.3Er6Hkq992PNr5NRhmW5iaHWq4LgQzq', 'student', 'CSE2024-042', 'Computer Science & Engineering', '+1 (555) 210-4411', 'B.Tech CSE junior. Often found studying in Central Library Level 2.', 'active', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3, 'Priya Patel', 'priya.patel@campus.edu', '$2y$12$WckqksjS2SEm80/9kpEt7.3Er6Hkq992PNr5NRhmW5iaHWq4LgQzq', 'student', 'ECE2023-118', 'Electronics & Communication', '+1 (555) 210-5522', 'Final-year ECE student and Robotics Club coordinator.', 'active', DATE_SUB(NOW(), INTERVAL 22 DAY)),
(4, 'Rohan Verma', 'rohan.verma@campus.edu', '$2y$12$WckqksjS2SEm80/9kpEt7.3Er6Hkq992PNr5NRhmW5iaHWq4LgQzq', 'student', 'ME2025-076', 'Mechanical Engineering', '+1 (555) 210-6633', 'Sophomore student living in North Hostel Block C.', 'active', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(5, 'Dr. Ananya Mehta', 'ananya.mehta@campus.edu', '$2y$12$WckqksjS2SEm80/9kpEt7.3Er6Hkq992PNr5NRhmW5iaHWq4LgQzq', 'faculty', 'FAC-CSE-14', 'Computer Science & Engineering', '+1 (555) 210-7744', 'Associate Professor, Systems & Database Lab.', 'active', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(6, 'Neha Gupta', 'neha.gupta@campus.edu', '$2y$12$WckqksjS2SEm80/9kpEt7.3Er6Hkq992PNr5NRhmW5iaHWq4LgQzq', 'student', 'MBA2025-019', 'School of Management', '+1 (555) 210-8855', 'MBA student and Student Council volunteer.', 'active', DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `description`, `is_active`, `sort_order`) VALUES
(1, 'Mobile Phones', 'mobile-phones', 'smartphone', 'Smartphones, feature phones, and protective cases.', 1, 1),
(2, 'Laptops', 'laptops', 'laptop', 'Laptops, MacBooks, tablets, and laptop sleeves.', 1, 2),
(3, 'Wallets', 'wallets', 'wallet', 'Wallets, cardholders, purses, and cash pouches.', 1, 3),
(4, 'ID Cards', 'id-cards', 'id-card', 'Student IDs, faculty badges, library cards, and access passes.', 1, 4),
(5, 'Books and Notebooks', 'books-and-notebooks', 'book', 'Textbooks, lab manuals, spiral notebooks, and binders.', 1, 5),
(6, 'Keys', 'keys', 'key', 'Hostel room keys, locker keys, vehicle keys, and keychains.', 1, 6),
(7, 'Bags', 'bags', 'bag', 'Backpacks, tote bags, messenger bags, and gym duffels.', 1, 7),
(8, 'Watches', 'watches', 'watch', 'Smartwatches, analog wristwatches, and fitness bands.', 1, 8),
(9, 'Electronics', 'electronics', 'headphones', 'Earbuds, calculators, power banks, chargers, and USB drives.', 1, 9),
(10, 'Other Items', 'other-items', 'package', 'Umbrellas, bottles, spectacles, lab coats, and miscellaneous items.', 1, 10);

INSERT INTO `items` (`id`, `user_id`, `category_id`, `type`, `title`, `description`, `location`, `incident_date`, `image_path`, `brand_color`, `reward_or_note`, `contact_preference`, `approval_status`, `status`, `views_count`, `created_at`) VALUES
(1, 2, 1, 'lost', 'iPhone 15 Pro in Navy Silicone Case', 'Left my phone on one of the charging desks on the second floor of the Central Library after the 4 PM algorithms study session. Lock screen shows a mountain wallpaper.', 'Central Library - 2nd Floor', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'uploads/items/sample-phone.png', 'Titanium Black / Navy Case', 'Urgent — contains campus authenticator app.', 'platform_claim', 'approved', 'open', 64, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 3, 2, 'found', 'Silver 14-inch MacBook Pro with Stickers', 'Found unattended inside Seminar Hall B-204 right after the Embedded Systems guest lecture. Handed safely to the department office and kept locked.', 'Engineering Block B - Room 204', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'uploads/items/sample-laptop.png', 'Silver / Minimalist Stickers', 'Will verify via serial number or login screen name.', 'campus_desk', 'approved', 'open', 89, DATE_SUB(NOW(), INTERVAL 20 HOUR)),
(3, 4, 3, 'lost', 'Brown Leather Bifold Wallet', 'Misplaced near the Main Cafeteria billing counter during lunch hour. Contains metro travel pass and a few receipts (no high cash).', 'Main Cafeteria', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'uploads/items/sample-wallet.png', 'Dark Brown Leather', 'Please message if spotted near cafeteria tables.', 'platform_claim', 'approved', 'open', 42, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 5, 4, 'found', 'Student ID Card — CSE Department (2024 Batch)', 'Picked up on the walkway outside the Computer Science Lab Annex. Card is in a clear lanyard holder with a blue campus strap.', 'CS Lab Annex Walkway', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'uploads/items/sample-idcard.png', 'Blue Lanyard / Clear Sleeve', 'Available at Faculty Room F-12 or via verified claim.', 'platform_claim', 'approved', 'claimed', 53, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 6, 9, 'found', 'Sony WH-1000XM5 Wireless Headphones in Case', 'Found on the front row bench of the Main Auditorium following the Entrepreneurship Club orientation.', 'Main Auditorium', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'uploads/items/sample-electronics.png', 'Matte Black with Gray Carry Case', 'Claimant must describe the sticker inside the case.', 'platform_claim', 'approved', 'open', 71, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(6, 2, 5, 'lost', 'Hardcover Operating Systems Textbook + Handwritten Notes', 'Silberschatz Dinosaur book with sticky tabs and two folded lab sheets tucked inside chapter 5. Left near Lecture Hall Complex C.', 'Lecture Hall Complex C', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'uploads/items/sample-book.png', 'Blue Hardcover / Yellow Sticky Tabs', 'My name initials are written on page 3.', 'platform_claim', 'approved', 'open', 31, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(7, 3, 6, 'found', 'Set of 3 Hostel Keys with Metal Carabiner', 'Found near the Sports Complex basketball court bleachers around 6:30 PM. Attached to a black anodized carabiner and brass tag.', 'Sports Complex - Basketball Court', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'uploads/items/sample-keys.png', 'Silver Keys / Black Carabiner', 'Describe the engraved room code on the brass tag.', 'campus_desk', 'approved', 'open', 27, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(8, 4, 7, 'lost', 'Charcoal Gray Laptop Backpack (15-inch)', 'Left on the shuttle bus stop bench outside Gate 2. Contains a scientific calculator, rain poncho, and charger pouch.', 'Main Gate 2 Shuttle Stop', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'uploads/items/sample-bag.png', 'Charcoal Gray / Orange Zipper Pulls', 'No laptop inside, mostly academic supplies.', 'platform_claim', 'approved', 'returned', 95, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(9, 5, 8, 'found', 'Silver Analog Chronograph Wristwatch', 'Found in the Faculty Lounge washroom sink tray. Kept safely in a padded envelope at the Security Desk.', 'Academic Block A - Faculty Lounge', DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'uploads/items/sample-watch.png', 'Stainless Steel / Navy Dial', 'Describe the engraving on the case back to claim.', 'campus_desk', 'approved', 'returned', 112, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(10, 6, 10, 'lost', 'Matte Navy Insulated Water Flask & Specs Case', 'Misplaced after evening yoga session at Student Activity Center Hall 1. Glasses case has a dark green cloth inside.', 'Student Activity Center', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'uploads/items/sample-other.png', 'Navy Flask / Black Hard Case', 'Prescription glasses inside are essential for classes.', 'platform_claim', 'approved', 'open', 19, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(11, 4, 9, 'lost', 'Casio fx-991EX Scientific Calculator', 'Left on Desk 14 in Exam Hall 3 right after the Thermodynamics mid-term quiz. Has a small white label strip on the back cover.', 'Engineering Block A - Exam Hall 3', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'uploads/items/sample-electronics.png', 'Black / Silver Metallic Buttons', 'Pending admin verification before going live.', 'platform_claim', 'pending', 'open', 4, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(12, 3, 7, 'found', 'Canvas Tote Bag with Lab Coat Inside', 'Found hanging on the coat hooks outside Chemistry Wet Lab 2. Contains a folded white lab coat and safety goggles.', 'Science Block - Chemistry Lab 2', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'uploads/items/sample-bag.png', 'Cream Canvas Tote', 'Awaiting admin moderation approval.', 'campus_desk', 'pending', 'open', 3, DATE_SUB(NOW(), INTERVAL 4 HOUR));

INSERT INTO `claims` (`id`, `item_id`, `claimant_id`, `claim_description`, `ownership_proof`, `proof_image_path`, `additional_info`, `status`, `reviewer_id`, `reviewer_notes`, `reviewed_at`, `returned_at`, `created_at`) VALUES
(1, 2, 2, 'This is my 14-inch MacBook Pro left right after the seminar. The lid has a monochrome GitHub octocat and Linux penguin sticker on the bottom right corner.', 'Serial ends in K9P4; user login name is "Aarav S." with dark mountain lock screen.', NULL, 'I can bring my original Apple Store invoice and student ID to verify.', 'pending', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(2, 4, 2, 'That is my CSE student ID card dropped while walking between labs.', 'Roll number CSE2024-042 printed on front; backside has a small barcode sticker from Central Library.', NULL, 'Happy to pick it up from Room F-12 tomorrow at 11 AM.', 'approved', 5, 'Verified student ID roll number matches claimant profile.', DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 8, 4, 'Confirmed recovery of my Charcoal Gray backpack from Student Security Desk after shuttle driver turned it in.', 'Matched exact Casio calculator and orange zipper tags inside front pocket.', NULL, 'Picked up at Main Gate Security Office.', 'returned', 1, 'Verified with Gate 2 security logbook and student ID.', DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 9, 6, 'Reported by Prof. Iyer who forgot his wristwatch in the Faculty Lounge.', 'Case back engraved with "2021 Excellence Award" and leather travel pouch.', NULL, 'Collected at Student Center Room 104.', 'returned', 1, 'Verified and signed out from Campus Security Desk.', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(5, 5, 4, 'Thought these might be my older Sony XM4 headphones lost last week.', 'Black headphones in oval zip case.', NULL, 'Let me know if they are XM4 or XM5.', 'rejected', 6, 'Found item is XM5 with a distinct custom sticker inside the lid that claimant could not identify.', DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO `item_messages` (`id`, `item_id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 3, 2, 'Hi Aarav, I saw a phone matching that navy case turned in at the Library Circulation Desk around 5:15 PM yesterday! Might be worth checking with them too.', 0, DATE_SUB(NOW(), INTERVAL 10 HOUR)),
(2, 5, 2, 6, 'Hi Neha, thanks for posting this! A friend in Mechanical lost black Sony headphones yesterday — I shared the listing link with him.', 1, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `link`, `type`, `is_read`, `created_at`) VALUES
(1, 2, 'New Message on Your Lost Item', 'Priya Patel sent a helpful note regarding "iPhone 15 Pro in Navy Silicone Case".', 'user/messages.php', 'info', 0, DATE_SUB(NOW(), INTERVAL 10 HOUR)),
(2, 2, 'Claim Approved for Student ID Card', 'Dr. Ananya Mehta approved your claim for "Student ID Card — CSE Department (2024 Batch)". View handover details in My Claims.', 'user/my-claims.php', 'success', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 3, 'New Ownership Claim Submitted', 'Aarav Sharma submitted a claim for "Silver 14-inch MacBook Pro with Stickers". Please review their proof.', 'user/review-claims.php?item_id=2', 'claim', 0, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(4, 1, 'Pending Item Reports Awaiting Review', '2 newly submitted item reports are waiting in the moderation queue.', 'admin/manage-items.php?approval=pending', 'warning', 0, DATE_SUB(NOW(), INTERVAL 4 HOUR));

INSERT INTO `contact_messages` (`id`, `user_id`, `name`, `email`, `subject`, `message`, `status`, `admin_reply`, `created_at`) VALUES
(1, 2, 'Aarav Sharma', 'aarav.sharma@campus.edu', 'Library Circulation Desk Coordination', 'Could the Library Ground Floor desk also be listed as an official drop-off location for evening lost items?', 'new', NULL, DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(2, NULL, 'Vikram Nair (Alumni Visitor)', 'vikram.nair@example.com', 'Lost Visitor Pass at Auditorium', 'I visited for the annual tech symposium and misplaced my visitor pass near Hall A.', 'resolved', 'Pass was recovered by Auditorium staff and logged at Main Gate Security.', DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO `post_reports` (`id`, `item_id`, `reporter_id`, `reason`, `details`, `status`, `created_at`) VALUES
(1, 6, 3, 'Possible Duplicate Listing', 'Saw a similar Operating Systems textbook note on the physical notice board in Block C; checking if already returned.', 'open', DATE_SUB(NOW(), INTERVAL 8 HOUR));

INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'CampusTrace'),
('campus_name', 'National Institute of Technology Campus'),
('support_email', 'lostfound@campus.edu'),
('support_phone', '+1 (555) 234-8910'),
('security_desk_location', 'Student Center Ground Floor, Room 104'),
('security_desk_hours', 'Mon–Sat, 8:00 AM – 8:00 PM'),
('require_item_approval', '0'),
('allow_registration', '1'),
('max_upload_mb', '5'),
('announcement_banner', 'Welcome to CampusTrace! Found an ID card or device? Report it in 60 seconds or drop it at Student Center Room 104.');

INSERT INTO `testimonials` (`id`, `author_name`, `author_role`, `quote`, `is_active`) VALUES
(1, 'Rohan Verma', 'Mechanical Engineering, 2nd Year', 'I lost my backpack at the Gate 2 shuttle stop before midterms. Within 24 hours, someone logged it on CampusTrace and I picked it up verified from Security.', 1),
(2, 'Dr. Ananya Mehta', 'Associate Professor, CSE', 'Instead of messy WhatsApp forwards and faded paper notices, our department now directs every found ID card and laptop straight to this board.', 1),
(3, 'Neha Gupta', 'MBA Student Council', 'The private ownership claim workflow protects student phone numbers while making verification quick and transparent for campus security.', 1);

SET FOREIGN_KEY_CHECKS = 1;
