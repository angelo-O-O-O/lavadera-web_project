-- Add the order and machine tables used by the client and admin dashboards.
-- Safe to run against an existing lavadera_db; it does not change existing rows.

CREATE TABLE IF NOT EXISTS `washing_machines` (
  `machine_id` int(11) NOT NULL AUTO_INCREMENT,
  `machine_name` varchar(100) NOT NULL,
  `machine_type` varchar(20) NOT NULL DEFAULT 'Washer',
  `status` varchar(32) NOT NULL DEFAULT 'Available',
  `picture` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`machine_id`),
  UNIQUE KEY `uq_washing_machines_name` (`machine_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `laundry_orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `tracking_no` varchar(32) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `machine_id` int(11) DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `weight_load` decimal(8,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `order_status` varchar(32) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uq_laundry_orders_tracking_no` (`tracking_no`),
  KEY `idx_laundry_orders_user_created` (`user_id`, `created_at`),
  KEY `idx_laundry_orders_service` (`service_id`),
  KEY `idx_laundry_orders_status` (`order_status`),
  KEY `idx_laundry_orders_machine_schedule` (`machine_id`, `scheduled_at`),
  CONSTRAINT `fk_laundry_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_laundry_orders_service`
    FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `admin_login_tokens` (
  `token_hash` char(64) NOT NULL,
  `user_id` int(11) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`token_hash`),
  KEY `idx_admin_login_tokens_expiry` (`expires_at`),
  CONSTRAINT `fk_admin_login_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add machine fields to databases created before machine types and pictures were tracked.
SET @machine_type_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'washing_machines' AND COLUMN_NAME = 'machine_type'
);
SET @machine_type_ddl = IF(@machine_type_exists = 0,
  'ALTER TABLE `washing_machines` ADD COLUMN `machine_type` varchar(20) NOT NULL DEFAULT ''Washer'' AFTER `machine_name`',
  'SELECT 1'
);
PREPARE machine_type_stmt FROM @machine_type_ddl;
EXECUTE machine_type_stmt;
DEALLOCATE PREPARE machine_type_stmt;

SET @machine_picture_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'washing_machines' AND COLUMN_NAME = 'picture'
);
SET @machine_picture_ddl = IF(@machine_picture_exists = 0,
  'ALTER TABLE `washing_machines` ADD COLUMN `picture` varchar(255) DEFAULT NULL AFTER `status`',
  'SELECT 1'
);
PREPARE machine_picture_stmt FROM @machine_picture_ddl;
EXECUTE machine_picture_stmt;
DEALLOCATE PREPARE machine_picture_stmt;

SET @sensor_last_seen_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'washing_machines' AND COLUMN_NAME = 'sensor_last_seen_at'
);
SET @sensor_last_seen_ddl = IF(@sensor_last_seen_exists = 0,
  'ALTER TABLE `washing_machines` ADD COLUMN `sensor_last_seen_at` datetime DEFAULT NULL AFTER `picture`',
  'SELECT 1'
);
PREPARE sensor_last_seen_stmt FROM @sensor_last_seen_ddl;
EXECUTE sensor_last_seen_stmt;
DEALLOCATE PREPARE sensor_last_seen_stmt;

SET @sensor_cycle_fields = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'washing_machines' AND COLUMN_NAME = 'sensor_vibration_active'
);
SET @sensor_cycle_ddl = IF(@sensor_cycle_fields = 0,
  'ALTER TABLE `washing_machines` ADD COLUMN `sensor_vibration_active` tinyint(1) NOT NULL DEFAULT 0, ADD COLUMN `cycle_started_at` datetime DEFAULT NULL, ADD COLUMN `cycle_finished_at` datetime DEFAULT NULL, ADD COLUMN `estimated_cycle_minutes` smallint unsigned DEFAULT NULL',
  'SELECT 1'
);
PREPARE sensor_cycle_stmt FROM @sensor_cycle_ddl;
EXECUTE sensor_cycle_stmt;
DEALLOCATE PREPARE sensor_cycle_stmt;

-- Older versions stored sensor connectivity in the operational status field.
-- Keep those machines unavailable until staff confirm their actual condition.
UPDATE `washing_machines` SET `status` = 'In Use' WHERE LOWER(`status`) = 'offline';

-- Register the four shop machines and assign the shared starter photo.
INSERT INTO `washing_machines` (`machine_name`, `machine_type`, `status`, `picture`) VALUES
  ('Machine 01', 'Washer', 'Available', 'img/machine.png'),
  ('Machine 02', 'Washer', 'Available', 'img/machine.png'),
  ('Machine 03', 'Washer', 'Available', 'img/machine.png'),
  ('Machine 04', 'Washer', 'Available', 'img/machine.png')
ON DUPLICATE KEY UPDATE `picture` = COALESCE(NULLIF(`picture`, ''), VALUES(`picture`));


-- Add optional machine selection and requested start time to existing orders.
SET @order_machine_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laundry_orders' AND COLUMN_NAME = 'machine_id'
);
SET @order_machine_ddl = IF(@order_machine_exists = 0,
  'ALTER TABLE `laundry_orders` ADD COLUMN `machine_id` int(11) DEFAULT NULL AFTER `service_id`',
  'SELECT 1'
);
PREPARE order_machine_stmt FROM @order_machine_ddl;
EXECUTE order_machine_stmt;
DEALLOCATE PREPARE order_machine_stmt;

SET @order_schedule_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laundry_orders' AND COLUMN_NAME = 'scheduled_at'
);
SET @order_schedule_ddl = IF(@order_schedule_exists = 0,
  'ALTER TABLE `laundry_orders` ADD COLUMN `scheduled_at` datetime DEFAULT NULL AFTER `machine_id`',
  'SELECT 1'
);
PREPARE order_schedule_stmt FROM @order_schedule_ddl;
EXECUTE order_schedule_stmt;
DEALLOCATE PREPARE order_schedule_stmt;

SET @order_machine_index_exists = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laundry_orders' AND INDEX_NAME = 'idx_laundry_orders_machine_schedule'
);
SET @order_machine_index_ddl = IF(@order_machine_index_exists = 0,
  'ALTER TABLE `laundry_orders` ADD KEY `idx_laundry_orders_machine_schedule` (`machine_id`, `scheduled_at`)',
  'SELECT 1'
);
PREPARE order_machine_index_stmt FROM @order_machine_index_ddl;
EXECUTE order_machine_index_stmt;
DEALLOCATE PREPARE order_machine_index_stmt;
