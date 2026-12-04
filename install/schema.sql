-- FShop schema export 2026-07-21

CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(64) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id_category` int(11) NOT NULL AUTO_INCREMENT,
  `id_parent` int(11) NOT NULL DEFAULT 0,
  `category_name` varchar(64) NOT NULL,
  `category_link` varchar(128) NOT NULL,
  `meta_title` varchar(255) NOT NULL DEFAULT '',
  `meta_description` varchar(512) NOT NULL DEFAULT '',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `date_upd` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `show_on_home` tinyint(1) NOT NULL DEFAULT 0,
  `home_position` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_category`),
  KEY `category_link` (`category_link`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `brands` (
  `id_brand` int(11) NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(48) NOT NULL,
  `brand_link` varchar(64) NOT NULL,
  `meta_title` varchar(255) NOT NULL DEFAULT '',
  `meta_description` varchar(512) NOT NULL DEFAULT '',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `date_upd` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_brand`),
  KEY `brand_link` (`brand_link`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `suppliers` (
  `id_supplier` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_name` varchar(128) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `date_add` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_supplier`),
  KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id_product` int(11) NOT NULL AUTO_INCREMENT,
  `id_category` int(11) NOT NULL,
  `id_brand` int(11) NOT NULL,
  `id_supplier` int(11) NOT NULL DEFAULT 0,
  `product_name` varchar(128) NOT NULL,
  `short_description` varchar(512) NOT NULL DEFAULT '',
  `meta_title` varchar(255) NOT NULL DEFAULT '',
  `meta_description` varchar(512) NOT NULL DEFAULT '',
  `description` text NOT NULL,
  `product_link` varchar(128) NOT NULL,
  `price` decimal(20,2) NOT NULL DEFAULT 0.00,
  `pack_price_override` decimal(20,2) DEFAULT NULL,
  `cost` decimal(20,2) NOT NULL DEFAULT 0.00,
  `doviz` varchar(16) NOT NULL DEFAULT 'try',
  `doviz_price` decimal(20,2) NOT NULL DEFAULT 0.00,
  `doviz_old_price` decimal(20,2) NOT NULL DEFAULT 0.00,
  `doviz_cost` decimal(20,2) NOT NULL DEFAULT 0.00,
  `old_price` decimal(20,2) NOT NULL DEFAULT 0.00,
  `variation_discount_mode` varchar(10) NOT NULL DEFAULT 'amount',
  `vat` decimal(6,2) NOT NULL DEFAULT 20.00,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `date_upd` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `stock` decimal(12,2) NOT NULL DEFAULT 100.00,
  `stock_empty_at` datetime,
  `sale_unit` varchar(8) NOT NULL DEFAULT 'piece',
  `sale_qty_min` decimal(12,3) NOT NULL DEFAULT 1.000,
  `sale_qty_step` decimal(12,3) NOT NULL DEFAULT 1.000,
  `cargo_day` int(3) NOT NULL DEFAULT 0,
  `label` varchar(128) NOT NULL DEFAULT '',
  `product_video` varchar(256) NOT NULL DEFAULT '',
  `stock_code` varchar(64) NOT NULL DEFAULT '',
  `barcode` varchar(64) NOT NULL DEFAULT '',
  `desi` int(11) NOT NULL DEFAULT 1,
  `product_type` varchar(16) NOT NULL DEFAULT 'physical',
  `virtual_kind` varchar(16) NOT NULL DEFAULT '',
  `virtual_file` varchar(255) NOT NULL DEFAULT '',
  `virtual_file_name` varchar(255) NOT NULL DEFAULT '',
  `virtual_text` text DEFAULT NULL,
  PRIMARY KEY (`id_product`),
  KEY `id_category` (`id_category`),
  KEY `id_brand` (`id_brand`),
  KEY `id_supplier` (`id_supplier`),
  KEY `product_link` (`product_link`),
  KEY `barcode` (`barcode`),
  KEY `stock_code` (`stock_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_category` (
  `id_product` int(11) NOT NULL,
  `id_category` int(11) NOT NULL,
  PRIMARY KEY (`id_product`, `id_category`),
  KEY `id_category` (`id_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `images` (
  `id_image` int(11) NOT NULL AUTO_INCREMENT,
  `id_product` int(11) NOT NULL,
  `cover` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_image`),
  KEY `id_product` (`id_product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `user_full_name` varchar(128) NOT NULL DEFAULT '',
  `phone` varchar(20) NOT NULL,
  `email` varchar(128) NOT NULL DEFAULT '',
  `google_id` varchar(64) DEFAULT NULL,
  `password` varchar(255) NOT NULL DEFAULT '',
  `image` varchar(128) NOT NULL DEFAULT '',
  `login_code` varchar(64) NOT NULL DEFAULT '',
  `reset_token` varchar(64) NOT NULL DEFAULT '',
  `reset_expires` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `id_group` int(11) NOT NULL DEFAULT 0,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `google_id` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_groups` (
  `id_group` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL DEFAULT '',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customer_groups` (`name`, `discount_percent`, `is_default`, `active`) VALUES
('Default', 0.00, 1, 1);

CREATE TABLE `orders` (
  `id_order` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `reference` varchar(16) NOT NULL,
  `status` tinyint(2) NOT NULL DEFAULT 1,
  `cargo_company` varchar(64) NOT NULL DEFAULT '',
  `tracking_number` varchar(64) NOT NULL DEFAULT '',
  `package` tinyint(1) NOT NULL DEFAULT 0,
  `packed_at` datetime DEFAULT NULL,
  `payment_method` varchar(32) NOT NULL,
  `customer_name` varchar(128) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_email` varchar(128) NOT NULL DEFAULT '',
  `company_name` varchar(128) NOT NULL DEFAULT '',
  `tax_office` varchar(64) NOT NULL DEFAULT '',
  `tax_number` varchar(20) NOT NULL DEFAULT '',
  `address_city` varchar(64) NOT NULL,
  `address_district` varchar(64) NOT NULL,
  `address_text` text NOT NULL,
  `note` text NOT NULL,
  `coupon_code` varchar(32) NOT NULL DEFAULT '',
  `coupon_discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `promotion_name` varchar(128) NOT NULL DEFAULT '',
  `promotion_discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_discount_label` varchar(128) NOT NULL DEFAULT '',
  `manual_discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `manual_discount_type` varchar(16) NOT NULL DEFAULT '',
  `manual_discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(20,2) NOT NULL DEFAULT 0.00,
  `shipping` decimal(20,2) NOT NULL DEFAULT 0.00,
  `gift_wrap` tinyint(1) NOT NULL DEFAULT 0,
  `gift_wrap_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_restored` tinyint(1) NOT NULL DEFAULT 0,
  `total` decimal(20,2) NOT NULL DEFAULT 0.00,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  `date_delivered` datetime DEFAULT NULL,
  `invoice_type` varchar(8) NOT NULL DEFAULT '',
  `invoice_file` varchar(255) NOT NULL DEFAULT '',
  `invoice_url` varchar(512) NOT NULL DEFAULT '',
  `invoice_name` varchar(128) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_order`),
  KEY `id_user` (`id_user`),
  KEY `reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_detail` (
  `id_order_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_order` int(11) NOT NULL,
  `id_product` int(11) NOT NULL,
  `id_variation` int(11) NOT NULL DEFAULT 0,
  `product_name` varchar(128) NOT NULL,
  `variation_label` varchar(255) NOT NULL DEFAULT '',
  `price` decimal(20,2) NOT NULL,
  `qty` decimal(12,3) NOT NULL,
  `total` decimal(20,2) NOT NULL,
  `line_meta` text DEFAULT NULL,
  `virtual_delivery` text DEFAULT NULL,
  `download_token` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_order_detail`),
  KEY `id_order` (`id_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `favorites` (
  `id_favorite` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `id_product` int(11) NOT NULL,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_favorite`),
  UNIQUE KEY `user_product` (`id_user`,`id_product`),
  KEY `id_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `contact_messages` (
  `id_message` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL DEFAULT 0,
  `id_order` int(11) NOT NULL DEFAULT 0,
  `full_name` varchar(128) NOT NULL,
  `email` varchar(128) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `subject` varchar(128) NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `attachment_file` varchar(255) NOT NULL DEFAULT '',
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_message`),
  KEY `id_order` (`id_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_addresses` (
  `id_address` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `label` varchar(64) NOT NULL DEFAULT '',
  `full_name` varchar(128) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `company_name` varchar(128) NOT NULL DEFAULT '',
  `tax_office` varchar(64) NOT NULL DEFAULT '',
  `tax_number` varchar(20) NOT NULL DEFAULT '',
  `city` varchar(64) NOT NULL,
  `district` varchar(64) NOT NULL,
  `address_text` text NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_address`),
  KEY `id_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_notifications` (
  `id_notification` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `type` varchar(32) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `link` varchar(255) NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notification`),
  KEY `id_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupons` (
  `id_coupon` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(32) NOT NULL,
  `discount_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_cart` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_uses` int(11) NOT NULL DEFAULT 0,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `id_user` int(11) NOT NULL DEFAULT 0,
  `date_from` datetime DEFAULT NULL,
  `date_to` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_coupon`),
  UNIQUE KEY `code` (`code`),
  KEY `id_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admins` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(128) NOT NULL,
  `email` varchar(128) NOT NULL,
  `password` varchar(255) NOT NULL,
  `reset_token` varchar(64) NOT NULL DEFAULT '',
  `reset_expires` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `modules` (
  `id_module` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL,
  `version` varchar(16) NOT NULL DEFAULT '1.0.0',
  `active` tinyint(1) NOT NULL DEFAULT 0,
  `installed` tinyint(1) NOT NULL DEFAULT 0,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_module`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `module_display_hooks` (
  `id_hook` int(11) NOT NULL AUTO_INCREMENT,
  `module_name` varchar(64) NOT NULL,
  `hook_name` varchar(32) NOT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_hook`),
  UNIQUE KEY `module_hook` (`module_name`,`hook_name`),
  KEY `hook_name` (`hook_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `marketplace_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `platform` varchar(32) NOT NULL,
  `order_number` varchar(64) NOT NULL,
  `shipment_package_id` varchar(64) NOT NULL DEFAULT '',
  `status` varchar(64) NOT NULL DEFAULT '',
  `customer_name` varchar(255) NOT NULL DEFAULT '',
  `total_price` decimal(20,2) NOT NULL DEFAULT 0.00,
  `cargo_tracking_number` varchar(128) NOT NULL DEFAULT '',
  `cargo_provider` varchar(128) NOT NULL DEFAULT '',
  `id_product` int(11) NOT NULL DEFAULT 0,
  `lines_json` mediumtext NULL,
  `raw_json` mediumtext NULL,
  `stock_deducted` tinyint(1) NOT NULL DEFAULT 0,
  `order_date` datetime NULL,
  `last_sync_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_order_package` (`platform`,`order_number`,`shipment_package_id`),
  KEY `platform_status` (`platform`,`status`),
  KEY `order_date` (`order_date`),
  KEY `id_product` (`id_product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `marketplace_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `platform` varchar(32) NOT NULL,
  `question_id` varchar(64) NOT NULL,
  `product_name` varchar(255) NOT NULL DEFAULT '',
  `barcode` varchar(64) NOT NULL DEFAULT '',
  `id_product` int(11) NOT NULL DEFAULT 0,
  `question_text` text NULL,
  `answer_text` text NULL,
  `status` varchar(64) NOT NULL DEFAULT '',
  `answered` tinyint(1) NOT NULL DEFAULT 0,
  `customer_id` varchar(64) NOT NULL DEFAULT '',
  `raw_json` mediumtext NULL,
  `question_date` datetime NULL,
  `last_sync_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_question` (`platform`,`question_id`),
  KEY `platform_answered` (`platform`,`answered`),
  KEY `id_product` (`id_product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `marketplace_logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `platform` varchar(32) NOT NULL DEFAULT '',
  `event_type` varchar(64) NOT NULL,
  `event_label` varchar(128) NOT NULL DEFAULT '',
  `reference` varchar(128) NOT NULL DEFAULT '',
  `id_product` int(11) NOT NULL DEFAULT 0,
  `message` text NOT NULL,
  `meta_json` mediumtext NULL,
  `date_add` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `date_add` (`date_add`),
  KEY `event_type` (`event_type`),
  KEY `platform` (`platform`),
  KEY `reference` (`reference`),
  KEY `id_product` (`id_product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_logs` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_product` int(11) NOT NULL,
  `event_type` varchar(32) NOT NULL DEFAULT '',
  `message` varchar(512) NOT NULL DEFAULT '',
  `meta` text DEFAULT NULL,
  `id_admin` int(11) NOT NULL DEFAULT 0,
  `id_order` int(11) NOT NULL DEFAULT 0,
  `date_add` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `id_product` (`id_product`),
  KEY `date_add` (`date_add`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cms_pages`;
CREATE TABLE IF NOT EXISTS `cms_pages` (
  `id_cms` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(128) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `show_footer` tinyint(1) NOT NULL DEFAULT 1,
  `noindex` tinyint(1) NOT NULL DEFAULT 0,
  `position` int(11) NOT NULL DEFAULT 0,
  `date_add` datetime NOT NULL DEFAULT current_timestamp(),
  `date_upd` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_cms`),
  UNIQUE KEY `slug` (`slug`),
  KEY `active` (`active`),
  KEY `show_footer` (`show_footer`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cms_lang`;
CREATE TABLE IF NOT EXISTS `cms_lang` (
  `id_cms` int(11) NOT NULL,
  `lang` varchar(8) NOT NULL,
  `slug` varchar(128) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  `summary` varchar(512) NOT NULL DEFAULT '',
  `content` mediumtext DEFAULT NULL,
  `meta_title` varchar(255) NOT NULL DEFAULT '',
  `meta_description` varchar(512) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_cms`,`lang`),
  UNIQUE KEY `lang_slug` (`lang`,`slug`),
  KEY `lang` (`lang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO `settings` (`title`, `value`) VALUES
('DOMAIN', 'http://localhost/fshop/'),
('FOLDER', '/'),
('SITE_NAME', 'FriSay'),
('THEME', 'default'),
('DEFAULT_LANG', 'tr'),
('SHOP_LANGUAGES', 'tr,en'),
('ADMIN_DEFAULT_LANG', 'tr'),
('PRODUCT_LIMIT', '5000'),
('FREE_SHIPPING_MIN', '500'),
('SHIPPING_FEE', '79.90'),
('HAVALE', '3'),
('CARGO_DAY', '3'),
('MAIL_DRIVER', 'php'),
('GIFT_WRAP_ENABLED', '0'),
('GIFT_WRAP_FEE', '0'),
('FS_VERSION', '3.2.0');
('THEME_OPTIONS_default', '{\"font\":\"poppins\",\"container_width\":\"1320\",\"style\":\"style4\",\"home_slider\":\"on\",\"announcement\":\"\",\"show_featured\":\"1\",\"show_categories\":\"1\",\"show_products\":\"1\",\"show_deals\":\"1\",\"title_featured\":\"Yeni Sezon\",\"title_categories\":\"Kategoriler\",\"title_products\":\"Öne Çıkan Ürünler\",\"title_deals\":\"Fırsatlar\",\"feature1_image\":\"\",\"feature1_title\":\"\",\"feature1_link\":\"\",\"feature2_image\":\"\",\"feature2_title\":\"\",\"feature2_link\":\"\",\"feature3_image\":\"\",\"feature3_title\":\"\",\"feature3_link\":\"\"}');

INSERT INTO `cms_pages` (`id_cms`, `slug`, `active`, `show_footer`, `noindex`, `position`, `date_add`, `date_upd`) VALUES
(1, 'hakkimizda', 1, 1, 0, 0, '2026-11-06 13:59:03', '2026-11-06 13:59:03'),
(2, 'mesafeli-satis', 1, 1, 0, 1, '2026-11-06 13:59:03', '2026-11-06 13:59:03'),
(3, 'gizlilik', 1, 1, 0, 2, '2026-11-06 13:59:03', '2026-11-06 13:59:03'),
(4, 'iade-degisim', 1, 1, 0, 3, '2026-11-06 13:59:03', '2026-11-06 13:59:03'),
(5, 'odeme-kargo', 1, 1, 0, 4, '2026-11-06 13:59:03', '2026-11-06 13:59:03');
COMMIT;

INSERT INTO `cms_lang` (`id_cms`, `lang`, `slug`, `title`, `summary`, `content`, `meta_title`, `meta_description`) VALUES
(1, 'en', 'hakkimizda', 'Hakkımızda', 'FShop hakkında bilgi', '<p>FShop, açık kaynak e-ticaret altyapısı sunan bir yazılım mağazasıdır. Temalar, modüller ve dijital ürünler konusunda güvenilir alışveriş deneyimi hedefleriz.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Misyonumuz</h2>\r\n<p>Müşterilerimize lisanslı, orijinal yazılım ürünlerini hızlı ve güvenli şekilde ulaştırmak.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Neden FShop?</h2>\r\n<ul>\r\n	<li>%100 orijinal ürün garantisi</li>\r\n	<li>Hızlı dijital teslimat ve destek</li>\r\n	<li>Şeffaf fiyatlandırma ve kampanyalar</li>\r\n</ul>\r\n\r\n<p class=\"mb-0 mt-4\">Sorularınız için <a href=\"{$domain}contact\">iletişim</a> sayfamızdan bize ulaşabilirsiniz.</p>\r\n', '', ''),
(1, 'tr', 'hakkimizda', 'Hakkımızda', 'FShop hakkında bilgi', '<p>FShop, açık kaynak e-ticaret altyapısı sunan bir yazılım mağazasıdır. Temalar, modüller ve dijital ürünler konusunda güvenilir alışveriş deneyimi hedefleriz.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Misyonumuz</h2>\r\n<p>Müşterilerimize lisanslı, orijinal yazılım ürünlerini hızlı ve güvenli şekilde ulaştırmak.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Neden FShop?</h2>\r\n<ul>\r\n	<li>%100 orijinal ürün garantisi</li>\r\n	<li>Hızlı dijital teslimat ve destek</li>\r\n	<li>Şeffaf fiyatlandırma ve kampanyalar</li>\r\n</ul>\r\n\r\n<p class=\"mb-0 mt-4\">Sorularınız için <a href=\"{$domain}contact\">iletişim</a> sayfamızdan bize ulaşabilirsiniz.</p>\r\n', '', ''),
(2, 'en', 'mesafeli-satis', 'Mesafeli Satış Sözleşmesi', 'Mesafeli satış sözleşmesi ve ön bilgilendirme', '<p>Bu sözleşme, 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği kapsamında düzenlenmiştir.</p>\n<h2>1. Satıcı</h2>\n<p>\n<strong>Ünvan:</strong> {magaza_adi}<br>\n<strong>Adres:</strong> {magaza_adres} {magaza_sehir} / {magaza_ulke}<br>\n<strong>E-posta:</strong> {magaza_eposta}<br>\n<strong>Telefon:</strong> {magaza_telefon}<br>\n<strong>Site:</strong> {site_url}\n</p>\n<!--siparis-->\n<h2>2. Alıcı</h2>\n<p>\n<strong>Ad soyad:</strong> {musteri_adi}<br>\n<strong>E-posta:</strong> {musteri_eposta}<br>\n<strong>Telefon:</strong> {musteri_telefon}<br>\n<strong>Teslimat adresi:</strong> {musteri_adres}<br>\n<strong>Fatura ünvanı:</strong> {fatura_unvan}<br>\n<strong>Vergi dairesi / no:</strong> {vergi_dairesi} {vergi_no}\n</p>\n<h2>3. Sipariş</h2>\n<p>\n<strong>Sipariş no:</strong> {siparis_no}<br>\n<strong>Tarih:</strong> {siparis_tarihi}<br>\n<strong>Ödeme:</strong> {odeme_yontemi}<br>\n<strong>Kargo:</strong> {kargo_firmasi} {takip_no}\n</p>\n<h2>4. Ürünler ve bedel</h2>\n{urunler}\n<p>\n<strong>Ara toplam:</strong> {ara_toplam}<br>\n<strong>İndirim:</strong> {indirim}<br>\n<strong>Kargo:</strong> {kargo_ucreti}<br>\n<strong>Toplam:</strong> {toplam}\n</p>\n<!--/siparis-->\n<h2>5. Teslimat ve cayma</h2>\n<p>Ürünlerin temel nitelikleri ve vergiler dahil satış bedeli yukarıdadır. Cayma hakkı, kanunda belirtilen istisnalar saklı kalmak üzere 14 gündür.</p>', '', ''),
(2, 'tr', 'mesafeli-satis', 'Mesafeli Satış Sözleşmesi', 'Mesafeli satış sözleşmesi ve ön bilgilendirme', '<p>Bu sözleşme, 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği kapsamında düzenlenmiştir.</p>\n<h2>1. Satıcı</h2>\n<p>\n<strong>Ünvan:</strong> {magaza_adi}<br>\n<strong>Adres:</strong> {magaza_adres} {magaza_sehir} / {magaza_ulke}<br>\n<strong>E-posta:</strong> {magaza_eposta}<br>\n<strong>Telefon:</strong> {magaza_telefon}<br>\n<strong>Site:</strong> {site_url}\n</p>\n<!--siparis-->\n<h2>2. Alıcı</h2>\n<p>\n<strong>Ad soyad:</strong> {musteri_adi}<br>\n<strong>E-posta:</strong> {musteri_eposta}<br>\n<strong>Telefon:</strong> {musteri_telefon}<br>\n<strong>Teslimat adresi:</strong> {musteri_adres}<br>\n<strong>Fatura ünvanı:</strong> {fatura_unvan}<br>\n<strong>Vergi dairesi / no:</strong> {vergi_dairesi} {vergi_no}\n</p>\n<h2>3. Sipariş</h2>\n<p>\n<strong>Sipariş no:</strong> {siparis_no}<br>\n<strong>Tarih:</strong> {siparis_tarihi}<br>\n<strong>Ödeme:</strong> {odeme_yontemi}<br>\n<strong>Kargo:</strong> {kargo_firmasi} {takip_no}\n</p>\n<h2>4. Ürünler ve bedel</h2>\n{urunler}\n<p>\n<strong>Ara toplam:</strong> {ara_toplam}<br>\n<strong>İndirim:</strong> {indirim}<br>\n<strong>Kargo:</strong> {kargo_ucreti}<br>\n<strong>Toplam:</strong> {toplam}\n</p>\n<!--/siparis-->\n<h2>5. Teslimat ve cayma</h2>\n<p>Ürünlerin temel nitelikleri ve vergiler dahil satış bedeli yukarıdadır. Cayma hakkı, kanunda belirtilen istisnalar saklı kalmak üzere 14 gündür.</p>', '', ''),
(3, 'en', 'gizlilik', 'Gizlilik ve KVKK', 'Kişisel verilerin korunması ve gizlilik politikası', '<p>6698 sayılı Kişisel Verilerin Korunması Kanunu (KVKK) kapsamında kişisel verileriniz aşağıdaki ilkelere uygun işlenmektedir.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Toplanan Veriler</h2>\r\n<ul>\r\n	<li>Kimlik ve iletişim bilgileri (ad soyad, telefon, e-posta)</li>\r\n	<li>Teslimat ve fatura adresi</li>\r\n	<li>Sipariş ve ödeme bilgileri</li>\r\n	<li>Site kullanımına ilişkin teknik log kayıtları</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">Verilerin İşlenme Amaçları</h2>\r\n<ul>\r\n	<li>Sipariş süreçlerinin yürütülmesi</li>\r\n	<li>Müşteri destek hizmetlerinin sağlanması</li>\r\n	<li>Yasal yükümlülüklerin yerine getirilmesi</li>\r\n	<li>Site güvenliğinin sağlanması</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">Veri Güvenliği</h2>\r\n<p>Kişisel verileriniz yetkisiz erişime karşı teknik ve idari tedbirlerle korunur. Şifreler hash algoritmaları ile saklanır.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Haklarınız</h2>\r\n<p>KVKK madde 11 kapsamında verilerinize erişme, düzeltme, silme ve itiraz etme haklarına sahipsiniz. Taleplerinizi {$contactEmail|escape} adresine iletebilirsiniz.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Çerezler</h2>\r\n<p>Sitemiz oturum yönetimi, sepet ve güvenlik amacıyla zorunlu çerezler kullanır. Tarayıcı ayarlarınızdan çerez tercihlerinizi yönetebilirsiniz.</p>\r\n', '', ''),
(3, 'tr', 'gizlilik', 'Gizlilik ve KVKK', 'Kişisel verilerin korunması ve gizlilik politikası', '<p>6698 sayılı Kişisel Verilerin Korunması Kanunu (KVKK) kapsamında kişisel verileriniz aşağıdaki ilkelere uygun işlenmektedir.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Toplanan Veriler</h2>\r\n<ul>\r\n	<li>Kimlik ve iletişim bilgileri (ad soyad, telefon, e-posta)</li>\r\n	<li>Teslimat ve fatura adresi</li>\r\n	<li>Sipariş ve ödeme bilgileri</li>\r\n	<li>Site kullanımına ilişkin teknik log kayıtları</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">Verilerin İşlenme Amaçları</h2>\r\n<ul>\r\n	<li>Sipariş süreçlerinin yürütülmesi</li>\r\n	<li>Müşteri destek hizmetlerinin sağlanması</li>\r\n	<li>Yasal yükümlülüklerin yerine getirilmesi</li>\r\n	<li>Site güvenliğinin sağlanması</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">Veri Güvenliği</h2>\r\n<p>Kişisel verileriniz yetkisiz erişime karşı teknik ve idari tedbirlerle korunur. Şifreler hash algoritmaları ile saklanır.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Haklarınız</h2>\r\n<p>KVKK madde 11 kapsamında verilerinize erişme, düzeltme, silme ve itiraz etme haklarına sahipsiniz. Taleplerinizi {$contactEmail|escape} adresine iletebilirsiniz.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Çerezler</h2>\r\n<p>Sitemiz oturum yönetimi, sepet ve güvenlik amacıyla zorunlu çerezler kullanır. Tarayıcı ayarlarınızdan çerez tercihlerinizi yönetebilirsiniz.</p>\r\n', '', ''),
(4, 'en', 'iade-degisim', 'İade ve Değişim', 'İade ve değişim koşulları', '<h2 class=\"fs-6\">Cayma Hakkı</h2>\r\n<p>Mesafeli sözleşmelerde tüketici, ürünün kendisine veya gösterdiği adresteki kişiye tesliminden itibaren 14 gün içinde cayma hakkını kullanabilir.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">İade Koşulları</h2>\r\n<ul>\r\n	<li>Ürün kullanılmamış ve orijinal ambalajında olmalıdır</li>\r\n	<li>Dijital ürünlerde lisans aktivasyonu yapılmışsa iade kabul edilmeyebilir</li>\r\n	<li>İade talebi {$contactEmail|escape} veya iletişim formu üzerinden iletilmelidir</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">İade Süreci</h2>\r\n<ol>\r\n	<li>Sipariş numaranız ile iade talebi oluşturun</li>\r\n	<li>Talebiniz incelenir ve size dönüş yapılır</li>\r\n	<li>Onay sonrası ürün iadesi veya dijital iptal işlemi tamamlanır</li>\r\n	<li>Ödeme, 14 gün içinde iade edilir</li>\r\n</ol>\r\n\r\n<h2 class=\"fs-6 mt-4\">Değişim</h2>\r\n<p>Stok durumuna göre eşdeğer ürün ile değişim yapılabilir. Değişim talepleri için müşteri hizmetlerimizle iletişime geçin.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Hasarlı / Eksik Teslimat</h2>\r\n<p>Teslimat sonrası 48 saat içinde bildirilen hasarlı veya eksik ürünlerde ücretsiz değişim veya iade uygulanır.</p>\r\n', '', ''),
(4, 'tr', 'iade-degisim', 'İade ve Değişim', 'İade ve değişim koşulları', '<h2 class=\"fs-6\">Cayma Hakkı</h2>\r\n<p>Mesafeli sözleşmelerde tüketici, ürünün kendisine veya gösterdiği adresteki kişiye tesliminden itibaren 14 gün içinde cayma hakkını kullanabilir.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">İade Koşulları</h2>\r\n<ul>\r\n	<li>Ürün kullanılmamış ve orijinal ambalajında olmalıdır</li>\r\n	<li>Dijital ürünlerde lisans aktivasyonu yapılmışsa iade kabul edilmeyebilir</li>\r\n	<li>İade talebi {$contactEmail|escape} veya iletişim formu üzerinden iletilmelidir</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">İade Süreci</h2>\r\n<ol>\r\n	<li>Sipariş numaranız ile iade talebi oluşturun</li>\r\n	<li>Talebiniz incelenir ve size dönüş yapılır</li>\r\n	<li>Onay sonrası ürün iadesi veya dijital iptal işlemi tamamlanır</li>\r\n	<li>Ödeme, 14 gün içinde iade edilir</li>\r\n</ol>\r\n\r\n<h2 class=\"fs-6 mt-4\">Değişim</h2>\r\n<p>Stok durumuna göre eşdeğer ürün ile değişim yapılabilir. Değişim talepleri için müşteri hizmetlerimizle iletişime geçin.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Hasarlı / Eksik Teslimat</h2>\r\n<p>Teslimat sonrası 48 saat içinde bildirilen hasarlı veya eksik ürünlerde ücretsiz değişim veya iade uygulanır.</p>\r\n', '', ''),
(5, 'en', 'odeme-kargo', 'Ödeme ve Kargo', 'Ödeme yöntemleri ve kargo bilgileri', '<h2 class=\"fs-6\">Ödeme Yöntemleri</h2>\r\n<ul>\r\n	<li><strong>Havale / EFT:</strong> Sipariş sonrası banka bilgileri gösterilir. Açıklama alanına sipariş numaranızı yazınız.</li>\r\n	<li><strong>Kapıda Ödeme:</strong> Teslimat sırasında nakit veya kart ile ödeme.</li>\r\n</ul>\r\n<p>Havale ödemelerinde %3 indirim kampanyası geçerli olabilir. Güncel kampanyalar için <a href=\"{$domain}special\">Kampanyalar</a> sayfasına bakınız.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Kargo Bilgileri</h2>\r\n<ul>\r\n	<li>{$freeShippingMin|escape}₺ ve üzeri siparişlerde kargo ücretsizdir</li>\r\n	<li>Altındaki siparişlerde kargo bedeli sepette otomatik hesaplanır</li>\r\n	<li>Teslimat süresi bölgeye göre 1–5 iş günü arasında değişebilir</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">Kargo Takip</h2>\r\n<p>Siparişiniz kargoya verildikten sonra <a href=\"{$domain}truck\">Kargo Takip</a> sayfasından sipariş numaranız ile durumu sorgulayabilirsiniz.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Dijital Ürünler</h2>\r\n<p>Yazılım lisansları ve dijital içerikler, ödeme onayı sonrası e-posta veya hesabınızdaki sipariş detayı üzerinden teslim edilir.</p>\r\n', '', ''),
(5, 'tr', 'odeme-kargo', 'Ödeme ve Kargo', 'Ödeme yöntemleri ve kargo bilgileri', '<h2 class=\"fs-6\">Ödeme Yöntemleri</h2>\r\n<ul>\r\n	<li><strong>Havale / EFT:</strong> Sipariş sonrası banka bilgileri gösterilir. Açıklama alanına sipariş numaranızı yazınız.</li>\r\n	<li><strong>Kapıda Ödeme:</strong> Teslimat sırasında nakit veya kart ile ödeme.</li>\r\n</ul>\r\n<p>Havale ödemelerinde %3 indirim kampanyası geçerli olabilir. Güncel kampanyalar için <a href=\"{$domain}special\">Kampanyalar</a> sayfasına bakınız.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Kargo Bilgileri</h2>\r\n<ul>\r\n	<li>{$freeShippingMin|escape}₺ ve üzeri siparişlerde kargo ücretsizdir</li>\r\n	<li>Altındaki siparişlerde kargo bedeli sepette otomatik hesaplanır</li>\r\n	<li>Teslimat süresi bölgeye göre 1–5 iş günü arasında değişebilir</li>\r\n</ul>\r\n\r\n<h2 class=\"fs-6 mt-4\">Kargo Takip</h2>\r\n<p>Siparişiniz kargoya verildikten sonra <a href=\"{$domain}truck\">Kargo Takip</a> sayfasından sipariş numaranız ile durumu sorgulayabilirsiniz.</p>\r\n\r\n<h2 class=\"fs-6 mt-4\">Dijital Ürünler</h2>\r\n<p>Yazılım lisansları ve dijital içerikler, ödeme onayı sonrası e-posta veya hesabınızdaki sipariş detayı üzerinden teslim edilir.</p>\r\n', '', '');

