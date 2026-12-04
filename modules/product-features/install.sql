CREATE TABLE IF NOT EXISTS `feature_group` (
  `id_group` int(11) NOT NULL AUTO_INCREMENT,
  `position` int(11) NOT NULL DEFAULT 0,
  `filterable` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `feature_group_lang` (
  `id_group` int(11) NOT NULL,
  `lang` varchar(5) NOT NULL,
  `name` varchar(80) NOT NULL,
  PRIMARY KEY (`id_group`, `lang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_feature` (
  `id_feature` int(11) NOT NULL AUTO_INCREMENT,
  `id_product` int(11) NOT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `filterable` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_feature`),
  KEY `id_product` (`id_product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_feature_lang` (
  `id_feature` int(11) NOT NULL,
  `lang` varchar(5) NOT NULL,
  `name` varchar(80) NOT NULL,
  `value` varchar(180) NOT NULL,
  PRIMARY KEY (`id_feature`, `lang`),
  KEY `feature_filter` (`lang`, `name`, `value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
