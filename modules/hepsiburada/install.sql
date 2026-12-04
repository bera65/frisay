CREATE TABLE IF NOT EXISTS `hepsiburada_products` (
	`id_product` int(11) NOT NULL,
	`merchant_sku` varchar(64) NOT NULL DEFAULT '',
	`hepsiburada_sku` varchar(64) NOT NULL DEFAULT '',
	`barcode` varchar(64) NOT NULL DEFAULT '',
	`sale_price` decimal(20,2) NOT NULL DEFAULT 0.00,
	`list_price` decimal(20,2) NOT NULL DEFAULT 0.00,
	`quantity` int(11) NOT NULL DEFAULT 0,
	`last_status` varchar(32) NOT NULL DEFAULT '',
	`last_error` text NULL,
	`last_sync_at` datetime NULL,
	`date_add` datetime NOT NULL,
	`date_upd` datetime NOT NULL,
	PRIMARY KEY (`id_product`),
	KEY `merchant_sku` (`merchant_sku`),
	KEY `hepsiburada_sku` (`hepsiburada_sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
