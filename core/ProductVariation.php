<?php

class ProductVariation
{
	private static bool $schemaReady = false;

	public static function ensureSchema(): void
	{
		if (self::$schemaReady) {
			return;
		}

		self::$schemaReady = true;

		$table = DB::execute("SHOW TABLES LIKE 'product_variations'");

		if (empty($table)) {
			DB::execute(
				"CREATE TABLE `product_variations` (
					`id_variation` int(11) NOT NULL AUTO_INCREMENT,
					`id_product` int(11) NOT NULL,
					`sku` varchar(64) NOT NULL DEFAULT '',
					`barcode` varchar(64) NOT NULL DEFAULT '',
					`options_json` varchar(1024) NOT NULL DEFAULT '{}',
					`price` decimal(20,2) DEFAULT NULL,
					`stock` decimal(12,3) NOT NULL DEFAULT 0.000,
					`active` tinyint(1) NOT NULL DEFAULT 1,
					PRIMARY KEY (`id_variation`),
					KEY `id_product` (`id_product`),
					UNIQUE KEY `product_sku` (`id_product`, `sku`)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
			);
		} else {
			$stockCol = DB::execute("SHOW COLUMNS FROM `product_variations` LIKE 'stock'");
			$stockType = strtolower((string) ($stockCol[0]['Type'] ?? ''));
			if ($stockType !== '' && strpos($stockType, 'decimal') === false) {
				DB::execute(
					'ALTER TABLE `product_variations` MODIFY COLUMN `stock` decimal(12,3) NOT NULL DEFAULT 0.000'
				);
			}
		}

		$col = DB::execute("SHOW COLUMNS FROM `order_detail` LIKE 'id_variation'");

		if (empty($col)) {
			DB::execute(
				"ALTER TABLE `order_detail`
				 ADD COLUMN `id_variation` int(11) NOT NULL DEFAULT 0 AFTER `id_product`,
				 ADD COLUMN `variation_label` varchar(255) NOT NULL DEFAULT '' AFTER `product_name`"
			);
		}
	}

	public static function hasVariations(int $idProduct): bool
	{
		self::ensureSchema();

		if ($idProduct <= 0) {
			return false;
		}

		return (int) DB::getValue(
			'SELECT COUNT(*) FROM product_variations WHERE id_product = ? AND active = 1 LIMIT 1',
			[$idProduct]
		) > 0;
	}

	public static function getTotalStock(int $idProduct): int
	{
		self::ensureSchema();

		return (int) DB::getValue(
			'SELECT COALESCE(SUM(stock), 0) FROM product_variations WHERE id_product = ? AND active = 1',
			[$idProduct]
		);
	}

	/** @return array<int, array<string, mixed>> */
	public static function getByProduct(int $idProduct, bool $activeOnly = false): array
	{
		self::ensureSchema();

		if ($idProduct <= 0) {
			return [];
		}

		$sql = 'SELECT * FROM product_variations WHERE id_product = ?';

		if ($activeOnly) {
			$sql .= ' AND active = 1';
		}

		$sql .= ' ORDER BY id_variation ASC';

		$rows = DB::execute($sql, [$idProduct]) ?: [];
		$list = [];

		foreach ($rows as $row) {
			$list[] = self::normalizeRow($row);
		}

		return $list;
	}

	public static function getById(int $idVariation): ?array
	{
		self::ensureSchema();

		if ($idVariation <= 0) {
			return null;
		}

		$row = DB::getRowSafe('product_variations', 'id_variation = ?', [$idVariation]);

		return $row ? self::normalizeRow($row) : null;
	}

	public static function getEffectivePrice(array $variation, float $basePrice): float
	{
		if (isset($variation['price']) && $variation['price'] !== null && $variation['price'] !== '') {
			return max(0.0, (float) $variation['price']);
		}

		return max(0.0, $basePrice);
	}

	public static function formatLabel(array $variation): string
	{
		$options = is_array($variation['options'] ?? null) ? $variation['options'] : [];
		$parts = [];

		foreach ($options as $name => $value) {
			$name = trim((string) $name);
			$value = trim((string) $value);

			if ($name === '' || $value === '') {
				continue;
			}

			$parts[] = $name . ': ' . $value;
		}

		return implode(', ', $parts);
	}

	/** Admin form satırı → kayıt formatı */
	public static function formatFormRow(array $variation): array
	{
		$opts = is_array($variation['options'] ?? null) ? $variation['options'] : [];
		$keys = array_keys($opts);
		$vals = array_values($opts);

		return [
			'id_variation' => (int) ($variation['id_variation'] ?? 0),
			'option1_name' => (string) ($keys[0] ?? 'Renk'),
			'option1_value' => (string) ($vals[0] ?? ''),
			'option2_name' => (string) ($keys[1] ?? 'Beden'),
			'option2_value' => (string) ($vals[1] ?? ''),
			'sku' => (string) ($variation['sku'] ?? ''),
			'barcode' => (string) ($variation['barcode'] ?? ''),
			'price' => $variation['price'] !== null && $variation['price'] !== '' ? (string) $variation['price'] : '',
			'stock' => (int) ($variation['stock'] ?? 0),
			'active' => (int) ($variation['active'] ?? 1) === 1,
		];
	}

	/** POST variations[...] dizisini API/kayıt formatına çevirir */
	public static function parseFormRows(array $rows): array
	{
		$parsed = [];

		foreach ($rows as $row) {
			if (!is_array($row)) {
				continue;
			}

			$option1Name = trim((string) ($row['option1_name'] ?? ''));
			$option1Value = trim((string) ($row['option1_value'] ?? ''));
			$option2Name = trim((string) ($row['option2_name'] ?? ''));
			$option2Value = trim((string) ($row['option2_value'] ?? ''));

			if (!empty($row['options']) && is_array($row['options'])) {
				$optionIndex = 0;

				foreach ($row['options'] as $name => $value) {
					$optionIndex++;

					if ($optionIndex === 1) {
						$option1Name = trim((string) $name);
						$option1Value = trim((string) $value);
					} elseif ($optionIndex === 2) {
						$option2Name = trim((string) $name);
						$option2Value = trim((string) $value);
						break;
					}
				}
			}

			$sku = trim((string) ($row['sku'] ?? ''));
			$barcode = trim((string) ($row['barcode'] ?? ''));

			if ($option1Name === '') {
				$option1Name = 'Renk';
			}

			if ($option2Name === '') {
				$option2Name = 'Beden';
			}

			if ($option1Value === '' && $option2Value === '' && $sku === '' && $barcode === '') {
				continue;
			}

			$options = [];

			if ($option1Value !== '') {
				$options[$option1Name] = $option1Value;
			}

			if ($option2Value !== '') {
				$options[$option2Name] = $option2Value;
			}

			if ($options === []) {
				continue;
			}

			$price = null;

			if (isset($row['price']) && trim((string) $row['price']) !== '') {
				$price = max(0.0, (float) str_replace(',', '.', (string) $row['price']));
			}

			$parsed[] = [
				'id' => (int) ($row['id_variation'] ?? 0),
				'sku' => $sku,
				'barcode' => $barcode,
				'options' => $options,
				'price' => $price,
				'stock' => max(0, (int) ($row['stock'] ?? 0)),
				'active' => !empty($row['active']),
			];
		}

		return $parsed;
	}

	/**
	 * Liste kartlarında varyasyonlu ürünün görünen fiyatı: stoktaki en ucuz kombinasyon.
	 *
	 * @param array<int, array<string, mixed>> $rows enrich edilmiş ürün satırları
	 * @return array<int, array<string, mixed>>
	 */
	public static function applyListDisplayPrices(array $rows): array
	{
		$ids = [];

		foreach ($rows as $row) {
			if (!empty($row['has_variations'])) {
				$ids[] = (int) ($row['id_product'] ?? 0);
			}
		}

		$ids = array_values(array_unique(array_filter($ids)));

		if ($ids === []) {
			return $rows;
		}

		self::ensureSchema();
		$placeholders = implode(',', array_fill(0, count($ids), '?'));
		$variations = DB::execute(
			'SELECT * FROM product_variations WHERE active = 1 AND id_product IN (' . $placeholders . ')',
			$ids
		) ?: [];
		$byProduct = [];

		foreach ($variations as $variation) {
			$normalized = self::normalizeRow($variation);
			$byProduct[(int) $normalized['id_product']][] = $normalized;
		}

		foreach ($rows as &$row) {
			$idProduct = (int) ($row['id_product'] ?? 0);
			$list = $byProduct[$idProduct] ?? [];

			if ($list === []) {
				continue;
			}

			$basePrice = (float) ($row['price'] ?? 0);
			$candidates = [];

			foreach ($list as $variation) {
				$stock = (int) ($variation['stock'] ?? 0);
				$candidates[] = [
					'price' => self::storefrontItemPrice($variation, $basePrice),
					'in_stock' => $stock > 0,
				];
			}

			$pool = array_values(array_filter(
				$candidates,
				static function (array $item): bool {
					return !empty($item['in_stock']);
				}
			));

			if ($pool === []) {
				$pool = $candidates;
			}

			usort(
				$pool,
				static function (array $a, array $b): int {
					return ((float) $a['price']) <=> ((float) $b['price']);
				}
			);

			$price = (float) ($pool[0]['price'] ?? $basePrice);
			$suffix = (string) ($row['price_unit_suffix'] ?? '');
			$oldPrice = self::storefrontOldPrice(
				$price,
				(float) ($row['price_before_group_discount'] ?? $basePrice),
				(float) ($row['old_price'] ?? 0),
				(string) ($row['variation_discount_mode'] ?? 'amount')
			);
			$row['price'] = $price;
			$row['price_formatted'] = Tools::displayPrice($price) . $suffix;
			$row['old_price'] = $oldPrice;
			$row['has_discount'] = $oldPrice > $price;
			$row['old_price_formatted'] = $row['has_discount'] ? Tools::displayPrice($oldPrice) . $suffix : '';

			$row = PriceVisibility::applyToRow($row);
		}
		unset($row);

		return $rows;
	}

	public static function pickDefaultStorefrontItem(array $items): ?array
	{
		if ($items === []) {
			return null;
		}

		$pool = array_values(array_filter(
			$items,
			static function (array $item): bool {
				return !empty($item['in_stock']);
			}
		));

		if ($pool === []) {
			$pool = $items;
		}

		usort(
			$pool,
			static function (array $a, array $b): int {
				return ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0));
			}
		);

		return $pool[0] ?? null;
	}

	private static function storefrontItemPrice(array $variation, float $basePriceGroupApplied): float
	{
		$hasOwnPrice = isset($variation['price'])
			&& $variation['price'] !== null
			&& $variation['price'] !== '';

		if ($hasOwnPrice) {
			$raw = max(0.0, (float) $variation['price']);

			return class_exists('GroupPricing', false)
				? GroupPricing::apply($raw)
				: $raw;
		}

		return max(0.0, $basePriceGroupApplied);
	}

	private static function storefrontOldPrice(float $price, float $basePrice, float $oldPrice, string $mode): float
	{
		if ($oldPrice <= $basePrice || $oldPrice <= 0) {
			return 0.0;
		}

		$referencePrice = $mode === 'percentage' && $basePrice > 0
			? $price * ($oldPrice / $basePrice)
			: $price + ($oldPrice - $basePrice);
		$referencePrice = round($referencePrice, 2);

		return $referencePrice > $price ? $referencePrice : 0.0;
	}

	/** Mağaza ürün sayfası için varyasyon verisi (özellik grupları: Renk, Beden …) */
	public static function getForStorefront(
		int $idProduct,
		float $basePrice,
		float $referenceOldPrice = 0.0,
		float $havalePercent = 0.0,
		?float $basePriceBeforeGroupDiscount = null,
		string $discountMode = 'amount'
	): array {
		self::ensureSchema();

		$variations = self::getByProduct($idProduct, true);

		if ($variations === []) {
			return [
				'has_variations' => false,
				'groups' => [],
				'items' => [],
			];
		}

		$groupOrder = [];
		$canonicalGroupNames = [];
		$groupValues = [];

		foreach ($variations as $variation) {
			$options = is_array($variation['options'] ?? null) ? $variation['options'] : [];

			foreach ($options as $name => $value) {
				$name = trim((string) $name);
				$value = trim((string) $value);

				if ($name === '' || $value === '') {
					continue;
				}

				$groupKey = mb_strtolower($name, 'UTF-8');

				if (!isset($canonicalGroupNames[$groupKey])) {
					$canonicalGroupNames[$groupKey] = $name;
					$groupOrder[] = $groupKey;
				}

				$canonName = $canonicalGroupNames[$groupKey];
				$valKey = self::normalizeOptionValueKey($value);

				if (!isset($groupValues[$canonName][$valKey])) {
					$groupValues[$canonName][$valKey] = $value;
				}
			}
		}

		$items = [];

		foreach ($variations as $variation) {
			$options = is_array($variation['options'] ?? null) ? $variation['options'] : [];
			$canonicalOptions = [];

			foreach ($options as $name => $value) {
				$name = trim((string) $name);
				$value = trim((string) $value);

				if ($name === '' || $value === '') {
					continue;
				}

				$groupKey = mb_strtolower($name, 'UTF-8');
				$canonName = $canonicalGroupNames[$groupKey] ?? $name;
				$valKey = self::normalizeOptionValueKey($value);
				$canonicalOptions[$canonName] = $groupValues[$canonName][$valKey] ?? $value;
			}

			if ($canonicalOptions === []) {
				continue;
			}

			$price = self::storefrontItemPrice($variation, $basePrice);
			$stock = max(0, (int) ($variation['stock'] ?? 0));
			$refOld = self::storefrontOldPrice(
				$price,
				$basePriceBeforeGroupDiscount ?? $basePrice,
				$referenceOldPrice,
				$discountMode
			);
			$hasDiscount = $refOld > $price;
			$havalePct = max(0.0, $havalePercent);

			$items[] = PriceVisibility::applyToRow([
				'id_variation' => (int) ($variation['id_variation'] ?? 0),
				'options' => $canonicalOptions,
				'sku' => (string) ($variation['sku'] ?? ''),
				'stock' => $stock,
				'price' => $price,
				'price_formatted' => Tools::displayPrice($price),
				'old_price' => $hasDiscount ? $refOld : 0.0,
				'has_discount' => $hasDiscount,
				'old_price_formatted' => $hasDiscount ? Tools::displayPrice($refOld) : '',
				'havale_price_formatted' => ($havalePct > 0 && $price > 0)
					? Tools::displayPrice($price * (1 - $havalePct / 100))
					: '',
				'in_stock' => $stock > 0,
			]);
		}

		$groupList = [];

		foreach ($groupOrder as $groupKey) {
			$name = $canonicalGroupNames[$groupKey];
			$values = array_values($groupValues[$name] ?? []);
			$values = self::sortGroupValues($name, $values);

			if ($values === []) {
				continue;
			}

			$groupList[] = [
				'name' => $name,
				'values' => $values,
			];
		}

		return [
			'has_variations' => $items !== [],
			'groups' => $groupList,
			'items' => $items,
		];
	}

	private static function normalizeOptionValueKey(string $value): string
	{
		return mb_strtolower(trim($value), 'UTF-8');
	}

	/** @param array<int, string> $values */
	private static function sortGroupValues(string $groupName, array $values): array
	{
		$nameLower = mb_strtolower($groupName, 'UTF-8');
		$isSize = strpos($nameLower, 'beden') !== false
			|| strpos($nameLower, 'size') !== false
			|| strpos($nameLower, 'ebat') !== false
			|| strpos($nameLower, 'numara') !== false;

		if (!$isSize) {
			sort($values, SORT_NATURAL | SORT_FLAG_CASE);

			return $values;
		}

		$sizeOrder = [
			'xxs' => 1,
			'xs' => 2,
			's' => 3,
			'm' => 4,
			'l' => 5,
			'xl' => 6,
			'xxl' => 7,
			'2xl' => 7,
			'3xl' => 8,
			'xxxl' => 8,
		];

		usort($values, static function (string $a, string $b) use ($sizeOrder): int {
			$ka = $sizeOrder[mb_strtolower(trim($a), 'UTF-8')] ?? 99;
			$kb = $sizeOrder[mb_strtolower(trim($b), 'UTF-8')] ?? 99;

			if ($ka !== $kb) {
				return $ka <=> $kb;
			}

			return strnatcasecmp($a, $b);
		});

		return $values;
	}

	/** @param array<int, array<string, mixed>> $variations */
	public static function saveForProduct(int $idProduct, array $variations, float $basePrice): ?array
	{
		self::ensureSchema();

		if ($idProduct <= 0) {
			return ['success' => false, 'message' => 'Geçersiz ürün'];
		}

		$keepIds = [];
		$seenSkus = [];

		foreach ($variations as $index => $item) {
			if (!is_array($item)) {
				return ['success' => false, 'message' => 'Varyasyon #' . ($index + 1) . ' geçersiz'];
			}

			$idVariation = (int) ($item['id'] ?? $item['id_variation'] ?? 0);
			$sku = trim((string) ($item['sku'] ?? $item['stock_code'] ?? ''));
			$barcode = trim((string) ($item['barcode'] ?? ''));
			$options = self::normalizeOptions($item['options'] ?? $item['attributes'] ?? []);
			$stock = max(0, (float) str_replace(',', '.', (string) ($item['stock'] ?? 0)));
			$stock = round($stock, 3);
			$active = !isset($item['active']) || filter_var($item['active'], FILTER_VALIDATE_BOOLEAN);
			$price = null;

			if (array_key_exists('price', $item) && $item['price'] !== '' && $item['price'] !== null) {
				$price = max(0.0, (float) str_replace(',', '.', (string) $item['price']));
			}

			if ($options === []) {
				return ['success' => false, 'message' => 'Varyasyon #' . ($index + 1) . ' için en az bir seçenek girin'];
			}

			if ($sku === '') {
				$sku = 'VAR-' . $idProduct . '-' . ($index + 1);
			}

			$skuKey = strtolower($sku);

			if (isset($seenSkus[$skuKey])) {
				return ['success' => false, 'message' => 'Tekrarlayan varyasyon SKU: ' . $sku];
			}

			$seenSkus[$skuKey] = true;

			$row = [
				'id_product' => $idProduct,
				'sku' => mb_substr($sku, 0, 64),
				'barcode' => mb_substr($barcode, 0, 64),
				'options_json' => json_encode($options, JSON_UNESCAPED_UNICODE),
				'price' => $price,
				'stock' => $stock,
				'active' => $active ? 1 : 0,
			];

			if ($idVariation > 0) {
				$existing = self::getById($idVariation);

				if (!$existing || (int) $existing['id_product'] !== $idProduct) {
					return ['success' => false, 'message' => 'Varyasyon bulunamadı: ' . $idVariation];
				}

				DB::update('product_variations', $row, 'id_variation = :where_id', ['where_id' => $idVariation]);
				$keepIds[] = $idVariation;
			} else {
				$newId = DB::insert('product_variations', $row);

				if (!$newId) {
					return ['success' => false, 'message' => 'Varyasyon kaydedilemedi'];
				}

				$keepIds[] = (int) $newId;
			}
		}

		$existingRows = self::getByProduct($idProduct);

		foreach ($existingRows as $existing) {
			$existingId = (int) ($existing['id_variation'] ?? 0);

			if ($existingId > 0 && !in_array($existingId, $keepIds, true)) {
				DB::execute('DELETE FROM product_variations WHERE id_variation = ?', [$existingId]);
			}
		}

		if ($keepIds !== []) {
			$totalStock = self::getTotalStock($idProduct);
			DB::update('products', ['stock' => $totalStock], 'id_product = :where_id', ['where_id' => $idProduct]);
		}

		return null;
	}

	public static function deleteByProduct(int $idProduct): void
	{
		self::ensureSchema();
		DB::execute('DELETE FROM product_variations WHERE id_product = ?', [$idProduct]);
	}

	public static function decreaseStock(int $idVariation, float $qty, int $idProduct = 0): bool
	{
		self::ensureSchema();

		$qty = round($qty, 3);

		if ($idVariation <= 0 || $qty <= 0) {
			return false;
		}

		global $db;

		$sql = 'UPDATE product_variations SET stock = stock - ? WHERE id_variation = ? AND stock >= ? AND active = 1';
		$params = [$qty, $idVariation, $qty];

		if ($idProduct > 0) {
			$sql .= ' AND id_product = ?';
			$params[] = $idProduct;
		}

		$oldProductStock = 0.0;

		if ($idProduct > 0) {
			$product = Product::getByIdAdmin($idProduct);
			$oldProductStock = (float) ($product['stock'] ?? 0);
		}

		$stmt = $db->prepare($sql);
		$stmt->execute($params);

		if ($stmt->rowCount() <= 0) {
			return false;
		}

		if ($idProduct > 0) {
			$totalStock = self::getTotalStock($idProduct);
			DB::update('products', ['stock' => $totalStock], 'id_product = :where_id', ['where_id' => $idProduct]);

			if (!class_exists('StockAnalysis', false)) {
				require_once dirname(__FILE__) . '/StockAnalysis.php';
			}

			StockAnalysis::touchStockEmptyAt($idProduct, $oldProductStock, (float) $totalStock);
		}

		return true;
	}

	/**
	 * @param list<int> $productIds
	 * @return array<int, list<array<string, mixed>>>
	 */
	public static function getMapByProductIds(array $productIds): array
	{
		self::ensureSchema();

		$productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));

		if ($productIds === []) {
			return [];
		}

		$placeholders = implode(',', array_fill(0, count($productIds), '?'));
		$rows = DB::execute(
			'SELECT * FROM product_variations WHERE id_product IN (' . $placeholders . ') ORDER BY id_product ASC, id_variation ASC',
			$productIds
		) ?: [];
		$map = [];

		foreach ($rows as $row) {
			$normalized = self::normalizeRow($row);
			$map[(int) $normalized['id_product']][] = $normalized;
		}

		return $map;
	}

	public static function getByProductSku(int $idProduct, string $sku): ?array
	{
		self::ensureSchema();

		$sku = trim($sku);

		if ($idProduct <= 0 || $sku === '') {
			return null;
		}

		$row = DB::getRowSafe('product_variations', 'id_product = ? AND sku = ?', [$idProduct, $sku]);

		return $row ? self::normalizeRow($row) : null;
	}

	public static function findUniqueBySku(string $sku): ?array
	{
		self::ensureSchema();

		$sku = trim($sku);

		if ($sku === '') {
			return null;
		}

		$rows = DB::execute('SELECT * FROM product_variations WHERE sku = ? LIMIT 2', [$sku]) ?: [];

		if (count($rows) !== 1) {
			return null;
		}

		return self::normalizeRow($rows[0]);
	}

	public static function findUniqueByBarcode(string $barcode): ?array
	{
		self::ensureSchema();

		$barcode = trim($barcode);

		if ($barcode === '') {
			return null;
		}

		$rows = DB::execute('SELECT * FROM product_variations WHERE barcode = ? LIMIT 2', [$barcode]) ?: [];

		if (count($rows) !== 1) {
			return null;
		}

		return self::normalizeRow($rows[0]);
	}

	/**
	 * Barkod veya stok kodu ile tekil varyasyon bulur (pazaryeri sipariş eşlemesi).
	 *
	 * @return array<string, mixed>|null
	 */
	public static function findByCode(string $code): ?array
	{
		$code = trim($code);

		if ($code === '') {
			return null;
		}

		$byBarcode = self::findUniqueByBarcode($code);

		if ($byBarcode) {
			return $byBarcode;
		}

		return self::findUniqueBySku($code);
	}

	/** İlk seçenek adı (Beden, Renk…) */
	public static function getAxis(int $idProduct): string
	{
		$rows = self::getByProduct($idProduct, true);

		if ($rows === []) {
			return '';
		}

		$keys = array_keys($rows[0]['options'] ?? []);

		return trim((string) ($keys[0] ?? ''));
	}

	/** "Renk: Kırmızı, Beden: M" → ['Renk' => 'Kırmızı', 'Beden' => 'M'] */
	public static function parseOptionsLabel(string $label): array
	{
		$label = trim($label);

		if ($label === '') {
			return [];
		}

		$parts = preg_split('/\s*(?:,|\/)\s*/u', $label) ?: [];
		$options = [];

		foreach ($parts as $part) {
			$part = trim((string) $part);

			if ($part === '') {
				continue;
			}

			$colon = mb_strpos($part, ':');

			if ($colon === false) {
				continue;
			}

			$name = trim(mb_substr($part, 0, $colon));
			$value = trim(mb_substr($part, $colon + 1));

			if ($name === '' || $value === '') {
				continue;
			}

			$options[$name] = $value;
		}

		return self::normalizeOptions($options);
	}

	public static function syncProductStock(int $idProduct): void
	{
		if ($idProduct <= 0) {
			return;
		}

		$totalStock = self::getTotalStock($idProduct);
		DB::update('products', ['stock' => $totalStock], 'id_product = :where_id', ['where_id' => $idProduct]);
	}

	/**
	 * Insert or update a single variation without deleting the others.
	 *
	 * @param array<string, mixed> $item
	 * @return array{success:bool,message?:string,created?:bool,id?:int}
	 */
	public static function upsertOne(int $idProduct, array $item): array
	{
		self::ensureSchema();

		if ($idProduct <= 0) {
			return ['success' => false, 'message' => 'Geçersiz ürün'];
		}

		$sku = trim((string) ($item['sku'] ?? $item['stock_code'] ?? ''));
		$barcode = trim((string) ($item['barcode'] ?? ''));
		$options = self::normalizeOptions($item['options'] ?? []);
		$idVariation = (int) ($item['id'] ?? $item['id_variation'] ?? 0);
		$existing = null;

		if ($idVariation > 0) {
			$existing = self::getById($idVariation);

			if (!$existing || (int) $existing['id_product'] !== $idProduct) {
				return ['success' => false, 'message' => 'Varyasyon bulunamadı: ' . $idVariation];
			}
		}

		if (!$existing && $sku !== '') {
			$existing = self::getByProductSku($idProduct, $sku);
		}

		if (!$existing && $options !== []) {
			foreach (self::getByProduct($idProduct) as $row) {
				if (self::optionsEqual($row['options'] ?? [], $options)) {
					$existing = $row;
					break;
				}
			}
		}

		if ($options === [] && $existing) {
			$options = is_array($existing['options'] ?? null) ? $existing['options'] : [];
		}

		if ($options === []) {
			return ['success' => false, 'message' => 'Varyasyon için seçenek girin (ör. Renk: Kırmızı, Beden: M)'];
		}

		if ($sku === '') {
			$sku = $existing
				? (string) ($existing['sku'] ?? '')
				: ('VAR-' . $idProduct . '-' . (count(self::getByProduct($idProduct)) + 1));
		}

		$price = $existing['price'] ?? null;

		if (array_key_exists('price', $item) && $item['price'] !== '' && $item['price'] !== null) {
			$price = max(0.0, (float) str_replace(',', '.', (string) $item['price']));
		}

		$stock = $existing ? (float) ($existing['stock'] ?? 0) : 0.0;

		if (array_key_exists('stock', $item) && $item['stock'] !== '' && $item['stock'] !== null) {
			$stock = max(0, round((float) str_replace(',', '.', (string) $item['stock']), 3));
		}

		$active = $existing ? ((int) ($existing['active'] ?? 1) === 1) : true;

		if (array_key_exists('active', $item) && $item['active'] !== '' && $item['active'] !== null) {
			$active = filter_var($item['active'], FILTER_VALIDATE_BOOLEAN)
				|| in_array(strtolower(trim((string) $item['active'])), ['1', 'aktif', 'yes', 'evet'], true);
		}

		if ($barcode === '' && $existing) {
			$barcode = (string) ($existing['barcode'] ?? '');
		}

		$row = [
			'id_product' => $idProduct,
			'sku' => mb_substr($sku, 0, 64),
			'barcode' => mb_substr($barcode, 0, 64),
			'options_json' => json_encode($options, JSON_UNESCAPED_UNICODE),
			'price' => $price,
			'stock' => $stock,
			'active' => $active ? 1 : 0,
		];

		if ($existing) {
			$idVariation = (int) $existing['id_variation'];
			DB::update('product_variations', $row, 'id_variation = :where_id', ['where_id' => $idVariation]);
			self::syncProductStock($idProduct);

			return ['success' => true, 'created' => false, 'id' => $idVariation];
		}

		$newId = DB::insert('product_variations', $row);

		if (!$newId) {
			return ['success' => false, 'message' => 'Varyasyon kaydedilemedi'];
		}

		self::syncProductStock($idProduct);

		return ['success' => true, 'created' => true, 'id' => (int) $newId];
	}

	/**
	 * @param array<string, mixed> $data
	 * @return array{success:bool,message?:string,id?:int,unchanged?:bool}
	 */
	public static function patchPriceStock(int $idVariation, array $data): array
	{
		$existing = self::getById($idVariation);

		if (!$existing) {
			return ['success' => false, 'message' => 'Varyasyon bulunamadı'];
		}

		$row = [];

		if (array_key_exists('price', $data) && $data['price'] !== '' && $data['price'] !== null) {
			$row['price'] = max(0.0, (float) str_replace(',', '.', (string) $data['price']));
		}

		if (array_key_exists('stock', $data) && $data['stock'] !== '' && $data['stock'] !== null) {
			$row['stock'] = max(0, round((float) str_replace(',', '.', (string) $data['stock']), 3));
		}

		if ($row === []) {
			return ['success' => true, 'unchanged' => true, 'id' => $idVariation];
		}

		if (DB::update('product_variations', $row, 'id_variation = :where_id', ['where_id' => $idVariation]) === false) {
			return ['success' => false, 'message' => 'Varyasyon güncellenemedi'];
		}

		if (isset($row['stock'])) {
			self::syncProductStock((int) $existing['id_product']);
		}

		return ['success' => true, 'id' => $idVariation];
	}

	/** @param array<string, string> $a */
	private static function optionsEqual(array $a, array $b): bool
	{
		$normalize = static function (array $opts): array {
			$out = [];

			foreach ($opts as $name => $value) {
				$key = mb_strtolower(trim((string) $name), 'UTF-8');
				$out[$key] = mb_strtolower(trim((string) $value), 'UTF-8');
			}

			ksort($out);

			return $out;
		};

		return $normalize($a) === $normalize($b);
	}

	public static function increaseStock(int $idVariation, float $qty, int $idProduct = 0): void
	{
		self::ensureSchema();

		$qty = round($qty, 3);

		if ($idVariation <= 0 || $qty <= 0) {
			return;
		}

		$sql = 'UPDATE product_variations SET stock = stock + ? WHERE id_variation = ?';
		$params = [$qty, $idVariation];

		if ($idProduct > 0) {
			$sql .= ' AND id_product = ?';
			$params[] = $idProduct;
		}

		DB::execute($sql, $params);

		if ($idProduct > 0) {
			$totalStock = self::getTotalStock($idProduct);
			DB::update('products', ['stock' => $totalStock], 'id_product = :where_id', ['where_id' => $idProduct]);
		}
	}

	/** @return array<string, mixed> */
	public static function formatForApi(array $variation): array
	{
		return [
			'id' => (int) ($variation['id_variation'] ?? 0),
			'id_variation' => (int) ($variation['id_variation'] ?? 0),
			'sku' => (string) ($variation['sku'] ?? ''),
			'barcode' => (string) ($variation['barcode'] ?? ''),
			'options' => is_array($variation['options'] ?? null) ? $variation['options'] : [],
			'price' => $variation['price'] !== null ? (float) $variation['price'] : null,
			'stock' => (int) ($variation['stock'] ?? 0),
			'active' => (int) ($variation['active'] ?? 0) === 1,
		];
	}

	/** @return array<string, string> */
	private static function normalizeOptions($options): array
	{
		if (!is_array($options)) {
			return [];
		}

		$normalized = [];

		foreach ($options as $key => $value) {
			if (is_array($value) && isset($value['name'], $value['value'])) {
				$name = trim((string) $value['name']);
				$val = trim((string) $value['value']);
			} else {
				$name = trim((string) $key);
				$val = trim((string) $value);
			}

			if ($name === '' || $val === '') {
				continue;
			}

			$normalized[$name] = $val;
		}

		return $normalized;
	}

	/** @param array<string, mixed> $row */
	private static function normalizeRow(array $row): array
	{
		$options = json_decode((string) ($row['options_json'] ?? '{}'), true);

		$row['options'] = is_array($options) ? $options : [];
		$row['id_variation'] = (int) ($row['id_variation'] ?? 0);
		$row['id_product'] = (int) ($row['id_product'] ?? 0);
		$row['stock'] = (int) ($row['stock'] ?? 0);
		$row['active'] = (int) ($row['active'] ?? 0);
		$row['price'] = $row['price'] !== null ? (float) $row['price'] : null;

		return $row;
	}
}
