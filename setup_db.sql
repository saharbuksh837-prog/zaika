-- ZAIKA Restaurant - Complete 10-Table Relational Reservation Database
-- Database: zaika2_db

CREATE DATABASE IF NOT EXISTS `zaika2_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `zaika2_db`;

-- 1. Table: table_options
CREATE TABLE IF NOT EXISTS `table_options` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `table_name` VARCHAR(100) NOT NULL,
  `seats` INT(11) NOT NULL,
  `table_count` INT(11) NOT NULL DEFAULT 1,
  `is_custom` TINYINT(1) NOT NULL DEFAULT 0,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_table_options_name` (`table_name`),
  KEY `idx_table_options_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `table_options` (`table_name`, `seats`, `table_count`, `is_custom`, `status`) VALUES
  ('Single Person', 1, 1, 0, 1),
  ('Couple', 2, 1, 0, 1),
  ('2 Seats', 2, 1, 0, 1),
  ('3 Seats', 3, 1, 0, 1),
  ('Overall Table', 6, 1, 0, 1),
  ('2 Tables', 8, 2, 0, 1),
  ('3 Tables', 12, 3, 0, 1),
  ('Customize for Party', 10, 4, 1, 1);

-- 2. Table: restaurant_tables (10 individual restaurant tables)
CREATE TABLE IF NOT EXISTS `restaurant_tables` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `table_number` INT(11) NOT NULL,
  `seating_capacity` INT(11) NOT NULL,
  `zone` VARCHAR(100) NOT NULL DEFAULT 'Main Dining Hall',
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `booking_status` VARCHAR(20) NOT NULL DEFAULT 'AVAILABLE',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_restaurant_table_number` (`table_number`),
  KEY `idx_restaurant_tables_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `restaurant_tables` (`table_number`, `seating_capacity`, `zone`, `status`) VALUES
  (1, 2, 'Window Corner', 1),
  (2, 2, 'Cozy Alcove', 1),
  (3, 4, 'Main Dining Hall', 1),
  (4, 4, 'Garden View', 1),
  (5, 4, 'Family Hall', 1),
  (6, 6, 'Center Lounge', 1),
  (7, 6, 'Royal Family Section', 1),
  (8, 8, 'Heritage Wing', 1),
  (9, 8, 'Grand Celebration Area', 1),
  (10, 10, 'VIP Private Suite', 1);

-- 3. Table: booking_sessions (60-minute automatic expiry)
CREATE TABLE IF NOT EXISTS `booking_sessions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `session_id` VARCHAR(128) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_booking_sessions_sid` (`session_id`),
  KEY `idx_booking_sessions_ip_status` (`ip_address`, `status`),
  KEY `idx_booking_sessions_expires` (`expires_at`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Table: bookings
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(50) NOT NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `table_option_id` INT(11) NOT NULL,
  `restaurant_table_id` INT(11) NULL DEFAULT NULL,
  `table_number` INT(11) NULL DEFAULT NULL,
  `custom_persons` INT(11) NULL DEFAULT NULL,
  `booking_date` DATE NOT NULL,
  `booking_time` TIME NOT NULL,
  `food_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Confirmed',
  `session_id` VARCHAR(128) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_bookings_code` (`booking_code`),
  KEY `idx_bookings_ip_status` (`ip_address`, `status`),
  KEY `idx_bookings_phone_status` (`phone`, `status`),
  KEY `idx_bookings_slot` (`table_option_id`, `booking_date`, `booking_time`),
  KEY `idx_bookings_table_slot` (`table_number`, `booking_date`, `booking_time`),
  KEY `idx_bookings_restaurant_table` (`restaurant_table_id`),
  KEY `idx_bookings_session` (`session_id`),
  CONSTRAINT `fk_bookings_table_option`
    FOREIGN KEY (`table_option_id`) REFERENCES `table_options` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bookings_restaurant_table`
    FOREIGN KEY (`restaurant_table_id`) REFERENCES `restaurant_tables` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bookings_session`
    FOREIGN KEY (`session_id`) REFERENCES `booking_sessions` (`session_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Table: reserved_slots
CREATE TABLE IF NOT EXISTS `reserved_slots` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `booking_date` DATE NOT NULL,
  `booking_time` TIME NOT NULL,
  `table_option_id` INT(11) NOT NULL,
  `restaurant_table_id` INT(11) NULL DEFAULT NULL,
  `table_number` INT(11) NOT NULL DEFAULT 0,
  `reserved_count` INT(11) NOT NULL DEFAULT 1,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Reserved',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rs_table_date_time_status` (`table_number`, `booking_date`, `booking_time`, `status`),
  KEY `idx_reserved_slots_booking` (`booking_id`),
  KEY `idx_reserved_slots_lookup` (`table_option_id`, `booking_date`, `status`),
  KEY `idx_reserved_slots_rtable` (`restaurant_table_id`),
  CONSTRAINT `fk_reserved_slots_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_reserved_slots_table_option`
    FOREIGN KEY (`table_option_id`) REFERENCES `table_options` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_reserved_slots_restaurant_table`
    FOREIGN KEY (`restaurant_table_id`) REFERENCES `restaurant_tables` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 6. Table: booking_requests
CREATE TABLE IF NOT EXISTS `booking_requests` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `request_type` VARCHAR(30) NOT NULL,
  `message` TEXT NOT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_booking_requests_booking` (`booking_id`),
  KEY `idx_booking_requests_phone` (`phone`),
  KEY `idx_booking_requests_status` (`status`),
  CONSTRAINT `fk_booking_requests_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 7. Table: booking_settings
CREATE TABLE IF NOT EXISTS `booking_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_booking_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `booking_settings` (`setting_key`, `setting_value`) VALUES
  ('opening_hour', '12:00'),
  ('closing_hour', '23:00'),
  ('booking_duration_minutes', '60'),
  ('max_party_size', '50'),
  ('advance_booking_days', '30'),
  ('session_expiry_minutes', '60')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- 8. Table: menu_items (food catalog across 8 categories)
CREATE TABLE IF NOT EXISTS `menu_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_menu_items_name` (`name`),
  KEY `idx_menu_items_category` (`category`, `is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `menu_items` (`id`, `name`, `description`, `image`, `category`, `price`, `is_available`) VALUES
  (1, 'Chicken Tikka Pizza (Large)', 'Stone-baked crust topped with smoky Karachi chicken tikka, red onions, olives, and rich mozzarella cheese.', 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=600&q=80', 'Pizza', 1450.00, 1),
  (2, 'Creamy Malai Fajita Pizza', 'Loaded with marinated fajita chicken, bell peppers, sweet corn, and Zaika creamy garlic sauce.', 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=600&q=80', 'Pizza', 1550.00, 1),
  (3, 'Zinger Crunch Burger', 'Golden crispy spiced chicken fillet layered with crisp lettuce, cheddar cheese, and tangy mayo.', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=600&q=80', 'Burgers', 520.00, 1),
  (4, 'Smoky Double Beef Burger', 'Double flame-grilled beef patties with melted cheddar, caramelized onions, and smoky BBQ glaze.', 'https://images.unsplash.com/photo-1550547660-d9450f859349?auto=format&fit=crop&w=600&q=80', 'Burgers', 780.00, 1),
  (5, 'Loaded Masala Cheese Fries', 'Crispy golden fries smothered in melted cheddar sauce, jalapenos, and signature garlic dip.', 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=600&q=80', 'Fast Food', 420.00, 1),
  (6, 'Crispy BBQ Chicken Wings (8 Pcs)', 'Crunchy double-dipped wings tossed in tangy smoky barbecue glaze with ranch dip.', 'https://images.unsplash.com/photo-1567620832903-9fc6debc209f?auto=format&fit=crop&w=600&q=80', 'Fast Food', 650.00, 1),
  (7, 'Grilled Chicken Club Sandwich', 'Triple-decker toasted club sandwich packed with grilled chicken, fried egg, cheese, and fries.', 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?auto=format&fit=crop&w=600&q=80', 'Fast Food', 580.00, 1),
  (8, 'Chicken Malai Boti', 'Tender boneless chicken cubes marinated in cream, green chilli, and mild spices grilled on charcoal.', 'images/bbq.jfif', 'BBQ', 800.00, 1),
  (9, 'Beef Seekh Kabab Plate', 'Four juicy hand-minced beef seekh kababs roasted over live coals with fresh mint raita.', 'images/kabab.jfif', 'BBQ', 620.00, 1),
  (10, 'Royal BBQ Family Platter', 'Assorted seekh kabab, malai boti, chicken tikka, chutney, and freshly baked garlic naans.', 'images/platter bbq.jfif', 'BBQ', 2400.00, 1),
  (11, 'Charcoal Chicken Tikka', 'Classic Karachi-style smoky chicken tikka quarter brushed with butter and lemon.', 'images/tikka.jfif', 'BBQ', 480.00, 1),
  (12, 'Chicken Manchurian with Egg Fried Rice', 'Tender chicken bites simmered in sweet & spicy Manchurian sauce served with wok-tossed egg fried rice.', 'https://images.unsplash.com/photo-1585032226651-759b368d7246?auto=format&fit=crop&w=600&q=80', 'Chinese Food', 950.00, 1),
  (13, 'Special Chicken Chow Mein', 'Stir-fried noodles tossed with tender chicken strips, crunchy vegetables, soy, and chili oil.', 'https://images.unsplash.com/photo-1617093727343-374698b1b08d?auto=format&fit=crop&w=600&q=80', 'Chinese Food', 850.00, 1),
  (14, 'Szechuan Chili Dry Beef', 'Crispy seared beef strips glazed in bold Szechuan pepper sauce with green chilies and steamed rice.', 'https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=600&q=80', 'Chinese Food', 1150.00, 1),
  (15, 'Special ZAIKA Chicken Biryani', 'Aromatic long-grain basmati rice layered with saffron and spiced Karachi-style dum chicken.', 'images/chicken biryani.jpg', 'Pakistani Food', 450.00, 1),
  (16, 'Traditional Mutton Karahi (Full)', 'Fresh tender mutton cooked in a traditional iron karahi with ripe tomatoes, ginger, and green chillies.', 'images/mutton karahi.jfif', 'Pakistani Food', 1850.00, 1),
  (17, 'Chicken White Karahi', 'Silky creamy chicken karahi infused with crushed black pepper, yogurt, and roasted spices.', 'images/white karahi.jfif', 'Pakistani Food', 1400.00, 1),
  (18, 'Karachi Beef Dum Biryani', 'Rich slow-cooked spiced beef layered with fragrant basmati rice and crispy fried onions.', 'images/beef biryani.jfif', 'Pakistani Food', 550.00, 1),
  (19, 'Fresh Mango Shake', 'Chilled creamy Pakistani Chaunsa mango milkshake blended fresh to order.', 'images/mango.jfif', 'Drinks', 280.00, 1),
  (20, 'Mint Margarita', 'Refreshing crushed-ice fresh lime and mint cooler with a hint of black salt.', 'images/lime.jfif', 'Drinks', 250.00, 1),
  (21, 'Sweet Desi Lassi', 'Traditional chilled hand-churned yogurt drink topped with thick creamy malai.', 'images/lassi.jfif', 'Drinks', 260.00, 1),
  (22, 'Chilled Soft Drink', 'Ice-cold carbonated cola served with fresh lemon wedges.', 'images/cola.jfif', 'Drinks', 140.00, 1),
  (23, 'Shahi Badami Kheer', 'Slow-simmered cardamom rice pudding topped with roasted pistachios, almonds, and silver leaf.', 'https://images.unsplash.com/photo-1551024506-0bccd828d307?auto=format&fit=crop&w=600&q=80', 'Desserts', 350.00, 1),
  (24, 'Molten Chocolate Lava Cake', 'Warm rich dark chocolate cake with a molten center served alongside vanilla bean ice cream.', 'https://images.unsplash.com/photo-1624353365286-3f8d62daad51?auto=format&fit=crop&w=600&q=80', 'Desserts', 590.00, 1);

-- 9. Table: booking_food_items (linked via FKs to bookings and menu_items)
CREATE TABLE IF NOT EXISTS `booking_food_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `menu_item_id` INT(11) NOT NULL,
  `item_name` VARCHAR(150) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT(11) NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bfi_booking` (`booking_id`),
  KEY `idx_bfi_menu_item` (`menu_item_id`),
  CONSTRAINT `fk_bfi_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_bfi_menu_item`
    FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 10. Table: table_booking_attempts (IP-based rate limiting & 1-minute temporary blocking)
-- Uses booking_id (FK -> bookings) and ip_address; no signup_users_id required.
-- Persists independently of booking_sessions so hourly session resets never clear restrictions.
CREATE TABLE IF NOT EXISTS `table_booking_attempts` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `booking_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `booking_attempt` INT(11) NOT NULL DEFAULT 0,
  `blocked_until` TIMESTAMP NULL DEFAULT NULL,
  `block_reason` VARCHAR(50) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tba_ip_address` (`ip_address`),
  KEY `idx_tba_booking_id` (`booking_id`),
  KEY `idx_tba_blocked_until` (`blocked_until`),
  CONSTRAINT `fk_tba_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
