CREATE TABLE IF NOT EXISTS `trendyol_products` (
	`id_product` int(11) NOT NULL,
	`barcode` varchar(64) NOT NULL DEFAULT '',
	`content_id` varchar(64) NOT NULL DEFAULT '',
	`product_url` varchar(512) NOT NULL DEFAULT '',
	`brand_id` int(11) NOT NULL DEFAULT 0,
	`category_id` int(11) NOT NULL DEFAULT 0,
	`attributes_json` text NULL,
	`sale_price` decimal(20,2) NOT NULL DEFAULT 0.00,
	`list_price` decimal(20,2) NOT NULL DEFAULT 0.00,
	`quantity` int(11) NOT NULL DEFAULT 0,
	`approved` tinyint(1) NOT NULL DEFAULT 0,
	`batch_request_id` varchar(128) NOT NULL DEFAULT '',
	`last_status` varchar(32) NOT NULL DEFAULT '',
	`last_error` text NULL,
	`last_sync_at` datetime NULL,
	`date_add` datetime NOT NULL,
	`date_upd` datetime NOT NULL,
	PRIMARY KEY (`id_product`),
	KEY `barcode` (`barcode`),
	KEY `content_id` (`content_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trendyol_category_map` (
	`id_category` int(11) NOT NULL,
	`trendyol_category_id` int(11) NOT NULL DEFAULT 0,
	`trendyol_category_name` varchar(512) NOT NULL DEFAULT '',
	`attributes_json` text NULL,
	`date_upd` datetime NOT NULL,
	PRIMARY KEY (`id_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trendyol_product_items` (
	`id` int(11) NOT NULL AUTO_INCREMENT,
	`id_product` int(11) NOT NULL,
	`id_variation` int(11) NOT NULL DEFAULT 0,
	`barcode` varchar(64) NOT NULL DEFAULT '',
	`stock_code` varchar(100) NOT NULL DEFAULT '',
	`sale_price` decimal(20,2) NOT NULL DEFAULT 0.00,
	`list_price` decimal(20,2) NOT NULL DEFAULT 0.00,
	`quantity` int(11) NOT NULL DEFAULT 0,
	`date_upd` datetime NOT NULL,
	PRIMARY KEY (`id`),
	UNIQUE KEY `product_variation` (`id_product`, `id_variation`),
	KEY `barcode` (`barcode`),
	KEY `id_product` (`id_product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
