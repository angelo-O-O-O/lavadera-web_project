-- Run once against lavadera_db to enable service-first booking and onsite order tracking.
ALTER TABLE laundry_orders
    MODIFY weight_load DECIMAL(8,2) NULL,
    MODIFY total_price DECIMAL(10,2) NULL,
    ADD COLUMN delivery_method ENUM('Pickup','Delivery') NOT NULL DEFAULT 'Pickup' AFTER order_status,
    ADD COLUMN delivery_address TEXT NULL AFTER delivery_method,
    ADD COLUMN washer_machine_id INT(11) NULL AFTER delivery_address,
    ADD COLUMN dryer_machine_id INT(11) NULL AFTER washer_machine_id,
    ADD COLUMN needs_washer TINYINT(1) NOT NULL DEFAULT 1 AFTER dryer_machine_id,
    ADD COLUMN needs_dryer TINYINT(1) NOT NULL DEFAULT 1 AFTER needs_washer,
    ADD COLUMN needs_folding TINYINT(1) NOT NULL DEFAULT 0 AFTER needs_dryer,
    ADD COLUMN queue_lane VARCHAR(32) NULL AFTER needs_folding,
    ADD COLUMN queue_position INT(11) NULL AFTER queue_lane,
    ADD COLUMN confirmed_at DATETIME NULL AFTER queue_position,
    ADD KEY idx_laundry_orders_queue (order_status, queue_lane, queue_position, created_at),
    ADD KEY idx_laundry_orders_washer (washer_machine_id),
    ADD KEY idx_laundry_orders_dryer (dryer_machine_id);

UPDATE laundry_orders o
JOIN services s ON s.service_id=o.service_id
LEFT JOIN washing_machines m ON m.machine_id=o.machine_id
SET o.needs_washer=CASE WHEN LOWER(s.service_name) LIKE '%wash%' THEN 1 ELSE 0 END,
    o.needs_dryer=CASE WHEN LOWER(s.service_name) LIKE '%dry%' THEN 1 ELSE 0 END,
    o.needs_folding=CASE WHEN LOWER(s.service_name) LIKE '%fold%' THEN 1 ELSE 0 END,
    o.washer_machine_id=CASE WHEN LOWER(s.service_name) LIKE '%wash%' AND LOWER(m.machine_type)='washer' THEN o.machine_id ELSE NULL END,
    o.dryer_machine_id=CASE WHEN LOWER(s.service_name) LIKE '%dry%' AND LOWER(m.machine_type)='dryer' THEN o.machine_id ELSE NULL END;

CREATE TABLE laundry_order_addons (
    order_addon_id INT(11) NOT NULL AUTO_INCREMENT,
    order_id INT(11) NOT NULL,
    addon_id INT(11) NULL,
    addon_name VARCHAR(120) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_addon_id),
    KEY idx_laundry_order_addons_order (order_id),
    CONSTRAINT fk_laundry_order_addons_order FOREIGN KEY (order_id) REFERENCES laundry_orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_laundry_order_addons_addon FOREIGN KEY (addon_id) REFERENCES service_addons(addon_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
