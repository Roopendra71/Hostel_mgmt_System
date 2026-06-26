-- StayNest hostel management database
-- Database name matches config.php: nebulanest

CREATE DATABASE IF NOT EXISTS `nebulanest`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `nebulanest`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `email_verification_otps`;
DROP TABLE IF EXISTS `hostel_reviews`;
DROP TABLE IF EXISTS `hostel_bookings`;
DROP TABLE IF EXISTS `hostels`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `gender` ENUM('male', 'female') DEFAULT NULL,
    `role` ENUM('student', 'owner', 'admin') NOT NULL DEFAULT 'student',
    `password_hash` VARCHAR(255) NOT NULL,
    `email_verified_at` DATETIME DEFAULT NULL,
    `email_verification_token` VARCHAR(64) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_users_email` (`email`),
    UNIQUE KEY `uniq_users_email_verification_token` (`email_verification_token`),
    KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hostels` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_id` INT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(180) NOT NULL,
    `state_name` VARCHAR(120) NOT NULL,
    `city` VARCHAR(120) NOT NULL,
    `area` VARCHAR(120) NOT NULL,
    `facilities` TEXT NOT NULL,
    `contact_detail` VARCHAR(190) NOT NULL,
    `address` TEXT NOT NULL,
    `room_image` VARCHAR(255) DEFAULT NULL,
    `room_images` LONGTEXT DEFAULT NULL,
    `available_rooms` INT UNSIGNED NOT NULL DEFAULT 1,
    `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
    `price` DECIMAL(10,2) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_hostels_owner` (`owner_id`),
    KEY `idx_hostels_city_area` (`city`, `area`),
    KEY `idx_hostels_created_at` (`created_at`),
    CONSTRAINT `fk_hostels_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hostel_bookings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `hostel_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `rooms_requested` INT UNSIGNED NOT NULL DEFAULT 1,
    `move_in_date` DATE NOT NULL,
    `note` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_hostel_bookings_user` (`user_id`),
    KEY `idx_hostel_bookings_hostel` (`hostel_id`),
    KEY `idx_hostel_bookings_status` (`status`),
    CONSTRAINT `fk_hostel_bookings_hostel`
        FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_hostel_bookings_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hostel_reviews` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `hostel_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_hostel_reviews_hostel_user` (`hostel_id`, `user_id`),
    KEY `idx_hostel_reviews_hostel` (`hostel_id`),
    KEY `idx_hostel_reviews_user` (`user_id`),
    CONSTRAINT `fk_hostel_reviews_hostel`
        FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_hostel_reviews_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `chk_hostel_reviews_rating`
        CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `otp_hash` VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_password_resets_user_created` (`user_id`, `created_at`),
    KEY `idx_password_resets_expires` (`expires_at`),
    CONSTRAINT `fk_password_resets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_verification_otps` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `otp_hash` VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email_verification_otps_user_created` (`user_id`, `created_at`),
    KEY `idx_email_verification_otps_expires` (`expires_at`),
    CONSTRAINT `fk_email_verification_otps_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `hostels` (`owner_id`, `name`, `state_name`, `city`, `area`, `facilities`, `contact_detail`, `address`, `room_image`, `available_rooms`, `approval_status`, `price`) VALUES
(NULL, 'Sunrise Haven Hostel', 'Gujarat', 'Ahmedabad', 'Navrangpura', 'Wi-Fi, Meals, Laundry, Study Room', '+91 98765 21001', '12 Sunrise Lane, Navrangpura, Ahmedabad', NULL, 6, 'approved', 7200.00),
(NULL, 'Greenfield Stay', 'Gujarat', 'Ahmedabad', 'Vastrapur', 'Wi-Fi, Parking, RO Water, Security', '+91 98765 21002', '44 Greenfield Road, Vastrapur, Ahmedabad', NULL, 4, 'approved', 6800.00),
(NULL, 'Metro Nest Hostel', 'Maharashtra', 'Pune', 'Shivajinagar', 'Wi-Fi, Attached Bath, Housekeeping, Study Hall', '+91 98765 21003', '9 Metro Street, Shivajinagar, Pune', NULL, 5, 'approved', 8500.00),
(NULL, 'Royal Corner Hostel', 'Rajasthan', 'Jaipur', 'Malviya Nagar', 'Wi-Fi, Meals, CCTV, Power Backup', '+91 98765 21004', '21 Royal Corner, Malviya Nagar, Jaipur', NULL, 3, 'approved', 7600.00),
(NULL, 'City Lights Stay', 'Karnataka', 'Bengaluru', 'Indiranagar', 'Wi-Fi, AC Rooms, Laundry, Lounge', '+91 98765 21005', '88 Lake View Road, Indiranagar, Bengaluru', NULL, 7, 'approved', 9800.00),
(NULL, 'Scholar Den Hostel', 'Madhya Pradesh', 'Indore', 'Vijay Nagar', 'Wi-Fi, Library, Meals, Security', '+91 98765 21006', '15 Scholar Avenue, Vijay Nagar, Indore', NULL, 4, 'approved', 7000.00),
(NULL, 'Blue Orchid Hostel', 'Telangana', 'Hyderabad', 'Madhapur', 'Wi-Fi, Gym, Laundry, Housekeeping', '+91 98765 21007', '32 Orchid Plaza, Madhapur, Hyderabad', NULL, 5, 'approved', 9300.00),
(NULL, 'Campus Comforts', 'Tamil Nadu', 'Chennai', 'Adyar', 'Wi-Fi, Meals, Study Area, Parking', '+91 98765 21008', '7 Campus Road, Adyar, Chennai', NULL, 6, 'approved', 6900.00),
(NULL, 'Urban Harbor Hostel', 'Delhi', 'New Delhi', 'Mukherjee Nagar', 'Wi-Fi, Meals, RO Water, Security', '+91 98765 21009', '101 Urban Harbor, Mukherjee Nagar, New Delhi', NULL, 4, 'approved', 7400.00),
(NULL, 'Student Square Living', 'West Bengal', 'Kolkata', 'Salt Lake', 'Wi-Fi, Laundry, Common Room, CCTV', '+91 98765 21010', '56 Student Square, Salt Lake, Kolkata', NULL, 5, 'approved', 7100.00);
