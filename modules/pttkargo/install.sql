CREATE TABLE IF NOT EXISTS `pttkargo_shipments` (
  `id_order` INT(11) NOT NULL,
  `barcode` VARCHAR(64) NOT NULL,
  `accepted` TINYINT(1) NOT NULL DEFAULT 0,
  `delivered` TINYINT(1) NOT NULL DEFAULT 0,
  `status_text` VARCHAR(255) NOT NULL DEFAULT '',
  `last_error` VARCHAR(255) NOT NULL DEFAULT '',
  `checked_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_order`),
  UNIQUE KEY `pttkargo_barcode` (`barcode`),
  KEY `pttkargo_poll` (`accepted`, `delivered`, `checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

