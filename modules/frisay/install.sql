CREATE TABLE IF NOT EXISTS `frisay_products` (
	`id_product` int(11) NOT NULL,
	`remote_id` int(11) NOT NULL DEFAULT 0,
	`stock_code` varchar(64) NOT NULL DEFAULT '',
	`barcode` varchar(64) NOT NULL DEFAULT '',
	`sale_price` decimal(20,2) NOT NULL DEFAULT 0.00,
	`quantity` int(11) NOT NULL DEFAULT 0,
	`last_status` varchar(32) NOT NULL DEFAULT '',
	`last_error` text NULL,
	`last_sync_at` datetime NULL,
	`date_add` datetime NOT NULL,
	`date_upd` datetime NOT NULL,
	PRIMARY KEY (`id_product`),
	KEY `remote_id` (`remote_id`),
	KEY `stock_code` (`stock_code`),
	KEY `barcode` (`barcode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
