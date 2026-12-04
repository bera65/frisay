CREATE TABLE IF NOT EXISTS farmazon_products (
	id_product INT UNSIGNED NOT NULL,
	listing_id BIGINT UNSIGNED NOT NULL,
	sale_price DECIMAL(15,2) NULL,
	PRIMARY KEY (id_product),
	UNIQUE KEY uq_farmazon_listing (listing_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;