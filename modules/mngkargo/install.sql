CREATE TABLE IF NOT EXISTS `mngkargo_shipments` (
  `id_order` INT NOT NULL,
  `reference` VARCHAR(32) NOT NULL,
  `width` DECIMAL(8,2) NOT NULL,
  `height` DECIMAL(8,2) NOT NULL,
  `depth` DECIMAL(8,2) NOT NULL,
  `weight` DECIMAL(8,2) NOT NULL,
  `cod_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `confirmed` TINYINT NOT NULL DEFAULT 0,
  `delivered` TINYINT NOT NULL DEFAULT 0,
  `tracking_number` VARCHAR(64) NOT NULL DEFAULT '',
  `status_text` VARCHAR(255) NOT NULL DEFAULT '',
  `checked_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_order`),
  UNIQUE KEY `mngkargo_reference` (`reference`),
  KEY `mngkargo_poll` (`delivered`, `checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
