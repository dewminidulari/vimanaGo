-- ========================================================
-- VimanaGo Flight Booking System Database Schema & Seed Data
-- Database: `vimanago_db`
-- ========================================================

CREATE DATABASE IF NOT EXISTS `vimanago_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `vimanago_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for `user_role`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `user_role`;
CREATE TABLE `user_role` (
  `user_role_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_role_name` VARCHAR(50) NOT NULL,
  `role_name` VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(30) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `user_role_user_role_id` INT NOT NULL,
  CONSTRAINT `fk_users_user_role` FOREIGN KEY (`user_role_user_role_id`) REFERENCES `user_role` (`user_role_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `airlines`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `airlines`;
CREATE TABLE `airlines` (
  `airline_id` INT AUTO_INCREMENT PRIMARY KEY,
  `airline_name` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `airpots` (Airports)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `airpots`;
CREATE TABLE `airpots` (
  `airpot_id` INT AUTO_INCREMENT PRIMARY KEY,
  `airpot_name` VARCHAR(150) NOT NULL,
  `airpot_code` VARCHAR(10) NOT NULL UNIQUE,
  `city` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `flights`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `flights`;
CREATE TABLE `flights` (
  `flight_id` INT AUTO_INCREMENT PRIMARY KEY,
  `flight_name` VARCHAR(50) NOT NULL,
  `airlines_airline_id` INT NOT NULL,
  `departure_airport_id` INT NOT NULL,
  `arrival_airport_id` INT NOT NULL,
  `departure_time` DATETIME NOT NULL,
  `arrival_time` DATETIME NOT NULL,
  `duration` VARCHAR(50) NOT NULL,
  `total_seats` INT NOT NULL DEFAULT 150,
  `available_seats` INT NOT NULL DEFAULT 150,
  `price` DECIMAL(10,2) NOT NULL,
  `stops` INT NOT NULL DEFAULT 0,
  `baggage_allowance` VARCHAR(50) NOT NULL DEFAULT '30 kg',
  CONSTRAINT `fk_flights_airlines` FOREIGN KEY (`airlines_airline_id`) REFERENCES `airlines` (`airline_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_flights_dep_airport` FOREIGN KEY (`departure_airport_id`) REFERENCES `airpots` (`airpot_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_flights_arr_airport` FOREIGN KEY (`arrival_airport_id`) REFERENCES `airpots` (`airpot_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `booking_status`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `booking_status`;
CREATE TABLE `booking_status` (
  `booking_status_id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_status_name` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `bookings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `booking_id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_reference` VARCHAR(50) NOT NULL UNIQUE,
  `booking_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_passengers` INT NOT NULL DEFAULT 1,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `booking_status_booking_status_id` INT NOT NULL,
  `users_user_id` INT NOT NULL,
  `flights_flight_id` INT NOT NULL,
  CONSTRAINT `fk_bookings_booking_status` FOREIGN KEY (`booking_status_booking_status_id`) REFERENCES `booking_status` (`booking_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_users` FOREIGN KEY (`users_user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_flights` FOREIGN KEY (`flights_flight_id`) REFERENCES `flights` (`flight_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `gender`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `gender`;
CREATE TABLE `gender` (
  `gender_id` INT AUTO_INCREMENT PRIMARY KEY,
  `gender_type` VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `passengers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `passengers`;
CREATE TABLE `passengers` (
  `passenger_id` INT AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `passport_number` VARCHAR(50) NOT NULL,
  `age` INT DEFAULT NULL,
  `seat_number` VARCHAR(20) NOT NULL,
  `gender_gender_id` INT NOT NULL,
  `bookings_booking_id` INT NOT NULL,
  CONSTRAINT `fk_passengers_gender` FOREIGN KEY (`gender_gender_id`) REFERENCES `gender` (`gender_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_passengers_bookings` FOREIGN KEY (`bookings_booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `payment_status`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payment_status`;
CREATE TABLE `payment_status` (
  `payment_status_id` INT AUTO_INCREMENT PRIMARY KEY,
  `payment_status_name` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `payments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `payment_id` INT AUTO_INCREMENT PRIMARY KEY,
  `payment_method` VARCHAR(50) NOT NULL,
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_status_payment_status_id` INT NOT NULL,
  `bookings_booking_id` INT NOT NULL,
  CONSTRAINT `fk_payments_payment_status` FOREIGN KEY (`payment_status_payment_status_id`) REFERENCES `payment_status` (`payment_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_bookings` FOREIGN KEY (`bookings_booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;


-- ========================================================
-- SEED DATA
-- ========================================================

-- Roles: 1 = Traveler, 2 = Agent / Airline
INSERT INTO `user_role` (`user_role_id`, `user_role_name`, `role_name`) VALUES
(1, 'Traveler', 'Traveler'),
(2, 'Agent / Airline', 'Agent');

-- Genders: 1 = Female, 2 = Male, 3 = Other
INSERT INTO `gender` (`gender_id`, `gender_type`) VALUES
(1, 'Female'),
(2, 'Male'),
(3, 'Other');

-- Booking Statuses: 1 = Pending, 2 = Confirmed, 3 = Cancelled
INSERT INTO `booking_status` (`booking_status_id`, `booking_status_name`) VALUES
(1, 'Pending'),
(2, 'Confirmed'),
(3, 'Cancelled');

-- Payment Statuses: 1 = Pending, 2 = Completed, 3 = Failed
INSERT INTO `payment_status` (`payment_status_id`, `payment_status_name`) VALUES
(1, 'Pending'),
(2, 'Completed'),
(3, 'Failed');

-- Default Users (Password for both is: admin123 for agent, password123 for traveler)
-- Hashed with password_hash(..., PASSWORD_DEFAULT)
INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password`, `created_at`, `remember_token`, `user_role_user_role_id`) VALUES
(1, 'Kamal Perera', 'traveler@vimanago.com', '0771234567', '$2y$10$/28mDfAZvEqDFJuZVNI9lOlS2OthkI4sVLG7b1r68sRM2bbePVZK6', NOW(), NULL, 1),
(2, 'Admin Agent', 'agent@vimanago.com', '0712345678', '$2y$10$Z9ZXXh9vTaauVvYU9lpUoOGHC5WOeEreoWsHkth1yKQf79pvQvzbe', NOW(), NULL, 2);

-- Airlines
INSERT INTO `airlines` (`airline_id`, `airline_name`) VALUES
(1, 'SriLankan Airlines'),
(2, 'Emirates'),
(3, 'Singapore Airlines'),
(4, 'Qatar Airways'),
(5, 'Thai Airways'),
(6, 'FitsAir');

-- Airports (airpots)
INSERT INTO `airpots` (`airpot_id`, `airpot_name`, `airpot_code`, `city`) VALUES
(1, 'Bandaranaike International Airport', 'CMB', 'Colombo'),
(2, 'Dubai International Airport', 'DXB', 'Dubai'),
(3, 'Singapore Changi Airport', 'SIN', 'Singapore'),
(4, 'Suvarnabhumi Airport', 'BKK', 'Bangkok'),
(5, 'Heathrow Airport', 'LHR', 'London'),
(6, 'Mattala Rajapaksa International Airport', 'HRI', 'Hambantota'),
(7, 'Velana International Airport', 'MLE', 'Malé'),
(8, 'Hamad International Airport', 'DOH', 'Doha');

-- Sample Flights
INSERT INTO `flights` (`flight_id`, `flight_name`, `airlines_airline_id`, `departure_airport_id`, `arrival_airport_id`, `departure_time`, `arrival_time`, `duration`, `total_seats`, `available_seats`, `price`, `stops`, `baggage_allowance`) VALUES
(1, 'UL505', 1, 1, 5, '2026-12-01 02:45:00', '2026-12-01 09:30:00', '11h 15m', 280, 245, 285000.00, 0, '35 kg'),
(2, 'EK651', 2, 1, 2, '2026-12-01 09:55:00', '2026-12-01 13:10:00', '4h 45m', 350, 310, 64200.00, 0, '30 kg'),
(3, 'SQ469', 3, 1, 3, '2026-12-02 00:50:00', '2026-12-02 07:20:00', '4h 00m', 300, 280, 89500.00, 0, '30 kg'),
(4, 'TG308', 5, 1, 4, '2026-12-02 01:20:00', '2026-12-02 06:25:00', '3h 35m', 250, 220, 72000.00, 0, '30 kg'),
(5, 'QR663', 4, 1, 8, '2026-12-03 03:30:00', '2026-12-03 06:15:00', '5h 15m', 320, 290, 78500.00, 0, '32 kg'),
(6, 'UL101', 1, 1, 7, '2026-12-03 07:20:00', '2026-12-03 08:45:00', '1h 25m', 160, 140, 48000.00, 0, '25 kg'),
(7, '8D801', 6, 1, 2, '2026-12-04 18:30:00', '2026-12-04 22:15:00', '5h 15m', 180, 165, 54000.00, 0, '30 kg'),
(8, 'EK653', 2, 1, 2, '2026-12-05 20:35:00', '2026-12-05 23:55:00', '4h 50m', 350, 340, 68000.00, 0, '30 kg');

-- Sample Bookings
INSERT INTO `bookings` (`booking_id`, `booking_reference`, `booking_date`, `total_passengers`, `total_amount`, `booking_status_booking_status_id`, `users_user_id`, `flights_flight_id`) VALUES
(1, 'VG4A1B6D', '2026-11-20 14:32:00', 1, 64200.00, 2, 1, 2);

-- Sample Passenger
INSERT INTO `passengers` (`passenger_id`, `first_name`, `last_name`, `passport_number`, `age`, `seat_number`, `gender_gender_id`, `bookings_booking_id`) VALUES
(1, 'Kamal', 'Perera', 'N12345678', 32, '12A', 2, 1);

-- Sample Payment
INSERT INTO `payments` (`payment_id`, `payment_method`, `payment_date`, `amount`, `payment_status_payment_status_id`, `bookings_booking_id`) VALUES
(1, 'Card', '2026-11-20 14:35:00', 64200.00, 2, 1);
