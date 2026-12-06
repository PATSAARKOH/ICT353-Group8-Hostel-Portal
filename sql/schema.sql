-- ============================================================================
-- HostelHub: Campus Hostel Room Booking & Maintenance Portal
-- Database Schema & Realistic Ghanaian Campus Seed Data (3NF)
-- ICT353 Software Engineering - Group Eight
-- Target: MySQL / MariaDB (XAMPP Port 3307)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `hostel_portal`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `hostel_portal`;

-- Drop tables in reverse dependency order for clean re-import
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `maintenance_tickets`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `hostels`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(25) NOT NULL,
    `student_id` VARCHAR(30) NULL DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('student', 'manager', 'admin') NOT NULL DEFAULT 'student',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_student_id` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Hostels Table
-- ----------------------------------------------------------------------------
CREATE TABLE `hostels` (
    `hostel_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `manager_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `location` VARCHAR(180) NOT NULL,
    `distance_km` DECIMAL(4,2) NOT NULL,
    `gender_policy` ENUM('Male', 'Female', 'Mixed') NOT NULL DEFAULT 'Mixed',
    `is_approved` BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (`hostel_id`),
    KEY `idx_hostels_manager` (`manager_id`),
    KEY `idx_hostels_approved` (`is_approved`),
    CONSTRAINT `fk_hostels_manager`
        FOREIGN KEY (`manager_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Rooms Table
-- ----------------------------------------------------------------------------
CREATE TABLE `rooms` (
    `room_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `hostel_id` INT UNSIGNED NOT NULL,
    `room_number` VARCHAR(30) NOT NULL,
    `room_type` ENUM('1-in-1', '2-in-1', '3-in-1', '4-in-1') NOT NULL,
    `price_per_semester` DECIMAL(10,2) NOT NULL,
    `total_beds` INT UNSIGNED NOT NULL,
    `available_beds` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`room_id`),
    UNIQUE KEY `uq_rooms_hostel_number` (`hostel_id`, `room_number`),
    KEY `idx_rooms_type` (`room_type`),
    CONSTRAINT `fk_rooms_hostel`
        FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`hostel_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_rooms_beds`
        CHECK (`available_beds` <= `total_beds`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Bookings Table
-- ----------------------------------------------------------------------------
CREATE TABLE `bookings` (
    `booking_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `room_id` INT UNSIGNED NOT NULL,
    `paystack_reference` VARCHAR(100) NOT NULL,
    `amount_paid` DECIMAL(10,2) NOT NULL,
    `status` ENUM('Pending', 'Confirmed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `booked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`booking_id`),
    UNIQUE KEY `uq_bookings_paystack_ref` (`paystack_reference`),
    KEY `idx_bookings_student` (`student_id`),
    KEY `idx_bookings_room` (`room_id`),
    CONSTRAINT `fk_bookings_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_room`
        FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Maintenance Tickets Table
-- ----------------------------------------------------------------------------
CREATE TABLE `maintenance_tickets` (
    `ticket_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `room_id` INT UNSIGNED NOT NULL,
    `category` ENUM('Plumbing', 'Electrical', 'Carpentry', 'Other') NOT NULL,
    `description` TEXT NOT NULL,
    `priority` ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    `status` ENUM('Open', 'In Progress', 'Resolved') NOT NULL DEFAULT 'Open',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`ticket_id`),
    KEY `idx_tickets_student` (`student_id`),
    KEY `idx_tickets_room` (`room_id`),
    KEY `idx_tickets_status` (`status`),
    CONSTRAINT `fk_tickets_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_tickets_room`
        FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data (All demo passwords: Password123)
-- Bcrypt hash generated via PHP password_hash('Password123', PASSWORD_BCRYPT)
-- ============================================================================

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `student_id`, `password_hash`, `role`) VALUES
(1, 'Dr. Samuel Osei-Bonsu', 'admin@hostelhub.edu.gh', '0244100200', NULL, '$2y$10$Qd/I01ykWQfwtwfNZGHBFuzsNfsSNxqJsd3lqXItTYDHzyzMGYJSS', 'admin'),
(2, 'Kwame Mensah', 'kwame.mensah@hostelhub.edu.gh', '0244556677', NULL, '$2y$10$Qd/I01ykWQfwtwfNZGHBFuzsNfsSNxqJsd3lqXItTYDHzyzMGYJSS', 'manager'),
(3, 'Abena Osei-Tutu', 'abena.osei@hostelhub.edu.gh', '0208112233', NULL, '$2y$10$Qd/I01ykWQfwtwfNZGHBFuzsNfsSNxqJsd3lqXItTYDHzyzMGYJSS', 'manager'),
(4, 'Kofi Boateng', 'kofi.boateng@st.aamusted.edu.gh', '0551234567', '5240100440', '$2y$10$Qd/I01ykWQfwtwfNZGHBFuzsNfsSNxqJsd3lqXItTYDHzyzMGYJSS', 'student'),
(5, 'Ama Serwaa Akoto', 'ama.serwaa@st.aamusted.edu.gh', '0549876543', '5240100445', '$2y$10$Qd/I01ykWQfwtwfNZGHBFuzsNfsSNxqJsd3lqXItTYDHzyzMGYJSS', 'student');

-- 3 Approved Hostels near Campus (Tanoso / Kwadaso / Abuakwa, Kumasi)
INSERT INTO `hostels` (`hostel_id`, `manager_id`, `name`, `location`, `distance_km`, `gender_policy`, `is_approved`) VALUES
(1, 2, 'Opoku Ware Memorial Hostel', 'Tanoso Main Road, Kumasi', 0.45, 'Mixed', TRUE),
(2, 3, 'Queen Pokuaa Executive Lodge', 'Kwadaso Estate Junction, Kumasi', 1.20, 'Female', TRUE),
(3, 2, 'Asantehene Premier Annex', 'Abuakwa-Tanoso Bypass, Kumasi', 0.85, 'Male', TRUE);

-- 8 Rooms of Varying Capacities & Semester Prices (GHS)
-- Note: Room 1 (A-101) has 1 confirmed booking below, so available_beds = 1 out of 2.
INSERT INTO `rooms` (`room_id`, `hostel_id`, `room_number`, `room_type`, `price_per_semester`, `total_beds`, `available_beds`) VALUES
(1, 1, 'A-101', '2-in-1', 2800.00, 2, 1),
(2, 1, 'A-102', '1-in-1', 4200.00, 1, 1),
(3, 1, 'B-204', '4-in-1', 1650.00, 4, 3),
(4, 2, 'Q-105', '1-in-1', 4500.00, 1, 1),
(5, 2, 'Q-202', '2-in-1', 2950.00, 2, 2),
(6, 2, 'Q-301', '3-in-1', 2100.00, 3, 2),
(7, 3, 'P-108', '3-in-1', 1950.00, 3, 3),
(8, 3, 'P-210', '4-in-1', 1500.00, 4, 4);

-- 1 Confirmed Sample Booking (Kofi Boateng in Opoku Ware Memorial Hostel, Room A-101)
INSERT INTO `bookings` (`booking_id`, `student_id`, `room_id`, `paystack_reference`, `amount_paid`, `status`) VALUES
(1, 4, 1, 'HH_SEED2026A101', 2800.00, 'Confirmed');

-- 2 Sample Maintenance Tickets
INSERT INTO `maintenance_tickets` (`ticket_id`, `student_id`, `room_id`, `category`, `description`, `priority`, `status`) VALUES
(1, 4, 1, 'Plumbing', 'Washroom tap in Room A-101 is leaking continuously near the valve.', 'High', 'In Progress'),
(2, 4, 1, 'Electrical', 'Ceiling fan regulator switches off intermittently on speed 3.', 'Medium', 'Open');
