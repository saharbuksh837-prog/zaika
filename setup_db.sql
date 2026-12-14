-- ZAIKA Restaurant - Book a Table Database Setup
-- Database: zaikaa_db

CREATE DATABASE IF NOT EXISTS `zaikaa_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `zaikaa_db`;

-- 1. Tables table (Table 1 to Table 10)
CREATE TABLE IF NOT EXISTS `tables` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `table_number` INT(11) NOT NULL,
  `seats` INT(11) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Available',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_table_number` (`table_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `tables` (`table_number`, `seats`, `status`) VALUES
  (1, 2, 'Available'),
  (2, 2, 'Available'),
  (3, 4, 'Available'),
  (4, 4, 'Available'),
  (5, 6, 'Available'),
  (6, 6, 'Available'),
  (7, 8, 'Available'),
  (8, 8, 'Available'),
  (9, 10, 'Available'),
  (10, 12, 'Available');

-- 2. User bookings table (user_input)
CREATE TABLE IF NOT EXISTS `user_input` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `table_id` INT(11) NOT NULL,
  `full_name` VARCHAR(255) NOT NULL,
  `phone_number` VARCHAR(50) NOT NULL,
  `date` VARCHAR(50) NOT NULL,
  `time` VARCHAR(50) NOT NULL,
  `guests` VARCHAR(50) NOT NULL,
  `session_id` VARCHAR(255) NOT NULL,
  `ipaddress` VARCHAR(45) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_input_phone_status` (`phone_number`, `status`),
  KEY `idx_user_input_ip_status` (`ipaddress`, `status`),
  KEY `idx_user_input_phone_ip_created` (`phone_number`, `ipaddress`, `created_at`),
  KEY `idx_user_input_table` (`table_id`),
  CONSTRAINT `fk_user_input_table` FOREIGN KEY (`table_id`) REFERENCES `tables` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Rate limiting & login/booking attempt tracking table (field_login_attempt)
CREATE TABLE IF NOT EXISTS `field_login_attempt` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `phone` VARCHAR(50) NOT NULL DEFAULT '',
  `session_id` VARCHAR(255) NOT NULL DEFAULT '',
  `ipaddress` VARCHAR(45) NOT NULL,
  `login_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `login_attempt` INT(11) NOT NULL DEFAULT 0,
  `block_count` INT(11) NOT NULL DEFAULT 0,
  `blocked_until` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_fla_phone_ip` (`phone`, `ipaddress`),
  KEY `idx_fla_session` (`session_id`),
  KEY `idx_fla_ip` (`ipaddress`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Booking update & cancellation requests table linked to original booking (user_input)
CREATE TABLE IF NOT EXISTS `booking_requests` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `phone_number` VARCHAR(50) NOT NULL,
  `request_type` ENUM('update', 'cancellation') NOT NULL,
  `message` TEXT NOT NULL,
  `requested_date` VARCHAR(50) NULL DEFAULT NULL,
  `requested_time` VARCHAR(50) NULL DEFAULT NULL,
  `requested_guests` VARCHAR(50) NULL DEFAULT NULL,
  `ipaddress` VARCHAR(45) NOT NULL,
  `request_status` VARCHAR(50) NOT NULL DEFAULT 'recorded',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_br_booking_id` (`booking_id`),
  KEY `idx_br_phone` (`phone_number`),
  CONSTRAINT `fk_booking_requests_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `user_input` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
