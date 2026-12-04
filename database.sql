-- Farm-X MySQL Database Schema & Sample Data
-- For import into XAMPP phpMyAdmin (Optional alternative to built-in SQLite)

CREATE DATABASE IF NOT EXISTS `farmx_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `farmx_db`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('farmer', 'buyer', 'both', 'admin') NOT NULL DEFAULT 'farmer',
  `buyer_type` ENUM('individual', 'bulk') DEFAULT 'individual',
  `business_name` VARCHAR(200) DEFAULT NULL,
  `gst_number` VARCHAR(50) DEFAULT NULL,
  `verification_status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
  `phone` VARCHAR(10),
  `farm_name` VARCHAR(200),
  `location` VARCHAR(200),
  `bio` TEXT,
  `avatar` TEXT,
  `rating` DECIMAL(3,2) DEFAULT 4.80,
  `reviews_count` INT DEFAULT 12,
  `is_verified` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Listings Table
CREATE TABLE IF NOT EXISTS `listings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `farmer_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `variety` VARCHAR(150),
  `description` TEXT,
  `quantity` DECIMAL(10,2) NOT NULL,
  `unit` VARCHAR(50) DEFAULT 'kg',
  `min_order_qty` DECIMAL(10,2) DEFAULT 1.00,
  `price_per_unit` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(10) DEFAULT '₹',
  `is_negotiable` TINYINT(1) DEFAULT 1,
  `farming_type` VARCHAR(100) DEFAULT '100% Organic',
  `harvest_date` DATE,
  `shelf_life_days` INT DEFAULT 14,
  `location` VARCHAR(255) NOT NULL,
  `district` VARCHAR(100),
  `state` VARCHAR(100),
  `pincode` VARCHAR(20),
  `status` ENUM('available', 'low_stock', 'sold_out') DEFAULT 'available',
  `approval_status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
  `admin_note` TEXT DEFAULT NULL,
  `images` TEXT,
  `featured` TINYINT(1) DEFAULT 0,
  `views_count` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`farmer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Conversations Table
CREATE TABLE IF NOT EXISTS `conversations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `listing_id` INT NULL,
  `farmer_id` INT NOT NULL,
  `buyer_id` INT NOT NULL,
  `last_message` TEXT,
  `last_message_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `conv_unique` (`farmer_id`, `buyer_id`, `listing_id`),
  FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`farmer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`buyer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Messages Table
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT NOT NULL,
  `sender_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `message_type` ENUM('text', 'offer', 'image', 'system') DEFAULT 'text',
  `offer_data` TEXT,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`conversation_id`) REFERENCES `conversations`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Offers Table
CREATE TABLE IF NOT EXISTS `offers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `listing_id` INT NOT NULL,
  `buyer_id` INT NOT NULL,
  `farmer_id` INT NOT NULL,
  `offered_price` DECIMAL(10,2) NOT NULL,
  `quantity` DECIMAL(10,2) NOT NULL,
  `unit` VARCHAR(50) NOT NULL,
  `note` TEXT,
  `status` ENUM('pending', 'accepted', 'countered', 'rejected') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`buyer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`farmer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Favorites Table
CREATE TABLE IF NOT EXISTS `favorites` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `listing_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_fav` (`user_id`, `listing_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
