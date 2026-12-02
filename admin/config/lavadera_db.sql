-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2026 at 03:26 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lavadera_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `laundry_orders`
--

CREATE TABLE `laundry_orders` (
  `order_id` int(11) NOT NULL,
  `tracking_no` varchar(32) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `machine_id` int(11) DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `weight_load` decimal(8,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `order_status` varchar(32) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `service_id` int(11) NOT NULL,
  `service_name` varchar(100) NOT NULL,
  `laundry_category` enum('clothes_pillowcases','blankets_comforters_bedcovers') DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `pricing_unit` enum('per_7kg','per_5kg','per_kg') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`service_id`, `service_name`, `laundry_category`, `price`, `pricing_unit`, `description`, `is_active`, `created_at`) VALUES
(1, 'Wash, Dry and Fold', 'clothes_pillowcases', 190.00, 'per_7kg', 'Clothes and thin pillowcases', 1, '2026-10-24 07:03:22'),
(2, 'Wash, Dry and Fold', 'blankets_comforters_bedcovers', 190.00, 'per_5kg', 'Blankets, comforters, and thin bed covers', 1, '2026-10-24 07:03:22'),
(3, 'Wash and Dry', 'clothes_pillowcases', 160.00, 'per_7kg', 'Clothes and thin pillowcases', 1, '2026-10-24 07:03:22'),
(4, 'Wash and Dry', 'blankets_comforters_bedcovers', 160.00, 'per_5kg', 'Blankets, comforters, and thin bed covers', 1, '2026-10-24 07:03:22'),
(5, 'Dry Only', NULL, 25.00, 'per_kg', 'Clothes, pillowcases, blankets, and bed covers', 1, '2026-10-24 07:03:22');

-- --------------------------------------------------------

--
-- Table structure for table `service_addons`
--

CREATE TABLE `service_addons` (
  `addon_id` int(11) NOT NULL,
  `addon_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_addons`
--

INSERT INTO `service_addons` (`addon_id`, `addon_name`, `price`, `is_active`, `created_at`) VALUES
(1, 'Extra Dry', 25.00, 1, '2026-10-24 07:03:44'),
(2, 'Extra Ariel', 20.00, 1, '2026-10-24 07:03:44'),
(3, 'Extra Downy', 20.00, 1, '2026-10-24 07:03:44'),
(4, 'Pickup and Delivery', 30.00, 1, '2026-10-24 07:03:44');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('contact_email', 'support@smartspin.com'),
('operating_hours', 'Mon - Sun: 8:00 AM - 8:00 PM'),
('payment_methods', 'Cash, GCash'),
('shop_name', 'support@lavadera.com');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(11) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `login_type` enum('local','google') NOT NULL DEFAULT 'local',
  `role` enum('admin','staff','customer') NOT NULL DEFAULT 'customer',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `google_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `address`, `password_hash`, `login_type`, `role`, `is_active`, `created_at`, `google_id`) VALUES
(1, 'Angelo Umandal', 'angelo@gmail.com', '09952142080', NULL, '$2y$10$EdsnGbBvkl8HctwVEu2oAutev9B5rjTXAZ/lcKJaWflDmN9xS.oR6', 'local', 'customer', 1, '2026-10-23 11:58:50', NULL),
(2, 'Laundry Admin', 'admin@lavadera.com', '09123456789', NULL, '$2y$10$/UnyD34/5fC29wEhNj0ASe.6GF8EFcTGtfEw2r7pEf7jgYwuygjb.', 'local', 'admin', 1, '2026-11-15 03:46:52', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `washing_machines`
--

CREATE TABLE `washing_machines` (
  `machine_id` int(11) NOT NULL,
  `machine_name` varchar(100) NOT NULL,
  `machine_type` varchar(20) NOT NULL DEFAULT 'Washer',
  `status` varchar(32) NOT NULL DEFAULT 'Available',
  `picture` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `laundry_orders`
--
ALTER TABLE `laundry_orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `uq_laundry_orders_tracking_no` (`tracking_no`),
  ADD KEY `idx_laundry_orders_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_laundry_orders_service` (`service_id`),
  ADD KEY `idx_laundry_orders_status` (`order_status`),
  ADD KEY `idx_laundry_orders_machine_schedule` (`machine_id`,`scheduled_at`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`);

--
-- Indexes for table `service_addons`
--
ALTER TABLE `service_addons`
  ADD PRIMARY KEY (`addon_id`),
  ADD UNIQUE KEY `addon_name` (`addon_name`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_users_google_id` (`google_id`);

--
-- Indexes for table `washing_machines`
--
ALTER TABLE `washing_machines`
  ADD PRIMARY KEY (`machine_id`),
  ADD UNIQUE KEY `uq_washing_machines_name` (`machine_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `laundry_orders`
--
ALTER TABLE `laundry_orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `service_addons`
--
ALTER TABLE `service_addons`
  MODIFY `addon_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `washing_machines`
--
ALTER TABLE `washing_machines`
  MODIFY `machine_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `laundry_orders`
--
ALTER TABLE `laundry_orders`
  ADD CONSTRAINT `fk_laundry_orders_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`),
  ADD CONSTRAINT `fk_laundry_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;
-- Initial public machine availability records.
INSERT INTO `washing_machines` (`machine_name`, `machine_type`, `status`, `picture`) VALUES
  ('Machine 01', 'Washer', 'Available', 'img/machine.png'),
  ('Machine 02', 'Washer', 'Available', 'img/machine.png'),
  ('Machine 03', 'Washer', 'Available', 'img/machine.png'),
  ('Machine 04', 'Washer', 'Available', 'img/machine.png');

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;




