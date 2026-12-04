CREATE TABLE IF NOT EXISTS pazarama_products (
	id_product INT UNSIGNED NOT NULL,
	remote_code VARCHAR(120) NOT NULL,
	sale_price DECIMAL(15,2) NOT NULL DEFAULT 0,
	list_price DECIMAL(15,2) NOT NULL DEFAULT 0,
	PRIMARY KEY (id_product),
	UNIQUE KEY uq_remote_code (remote_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;