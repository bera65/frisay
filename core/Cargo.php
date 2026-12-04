<?php

class Cargo
{
	public const SESSION_KEY = 'checkout_id_cargo';
	public const DESTINATION_CITY_SESSION_KEY = 'checkout_cargo_city';

	public static function ensureSchema(): void
	{
		$companies = DB::execute("SHOW TABLES LIKE 'cargo_companies'");

		if (empty($companies)) {
			DB::execute(
				"CREATE TABLE `cargo_companies` (
					`id_cargo` int(11) NOT NULL AUTO_INCREMENT,
					`name` varchar(128) NOT NULL,
					`tracking_url` varchar(512) NOT NULL DEFAULT '',
					`cities` text NULL,
					`active` tinyint(1) NOT NULL DEFAULT 1,
					`is_default` tinyint(1) NOT NULL DEFAULT 0,
					`position` int(11) NOT NULL DEFAULT 0,
					`date_add` datetime NOT NULL,
					`date_upd` datetime NOT NULL,
					PRIMARY KEY (`id_cargo`),
					KEY `active` (`active`),
					KEY `is_default` (`is_default`)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
			);
		}

		if (!self::companyColumnExists('cities')) {
			DB::execute("ALTER TABLE `cargo_companies` ADD COLUMN `cities` text NULL AFTER `tracking_url`");
		}

		$rates = DB::execute("SHOW TABLES LIKE 'cargo_rates'");

		if (empty($rates)) {
			DB::execute(
				"CREATE TABLE `cargo_rates` (
					`id_rate` int(11) NOT NULL AUTO_INCREMENT,
					`id_cargo` int(11) NOT NULL,
					`min_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
					`max_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
					`min_desi` decimal(12,2) NOT NULL DEFAULT 0.00,
					`max_desi` decimal(12,2) NOT NULL DEFAULT 0.00,
					`rate_type` varchar(16) NOT NULL DEFAULT 'amount',
					`cities` text NULL,
					`fee` decimal(20,2) NOT NULL DEFAULT 0.00,
					`position` int(11) NOT NULL DEFAULT 0,
					PRIMARY KEY (`id_rate`),
					KEY `id_cargo` (`id_cargo`)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
			);
		}

		// Existing installations receive the new conditions without replacing their price rules.
		foreach ([
			'min_desi' => "decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `max_amount`",
			'max_desi' => "decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `min_desi`",
			'rate_type' => "varchar(16) NOT NULL DEFAULT 'amount' AFTER `max_desi`",
			'cities' => "text NULL AFTER `rate_type`",
		] as $column => $definition) {
			if (!self::rateColumnExists($column)) {
				DB::execute("ALTER TABLE `cargo_rates` ADD COLUMN `" . $column . "` " . $definition);
			}
		}
	}

	/** @return array<int, array<string, mixed>> */
	public static function getList(bool $activeOnly = false): array
	{
		self::ensureSchema();

		$sql = 'SELECT * FROM cargo_companies';

		if ($activeOnly) {
			$sql .= ' WHERE active = 1';
		}

		$sql .= ' ORDER BY position ASC, name ASC, id_cargo ASC';

		$rows = DB::execute($sql) ?: [];

		foreach ($rows as &$row) {
			$row = self::hydrate($row);
		}
		unset($row);

		return $rows;
	}

	/** Delivery-city restriction for a carrier. An empty list means nationwide. */
	public static function isAvailableForCity(array $cargo, string $city): bool
	{
		$cities = self::cityList((string) ($cargo['cities'] ?? ''));
		$city = self::normalizeCity($city);
		return $cities === [] || $city === '' || in_array($city, $cities, true);
	}

	/** @return array<string, mixed>|null */
	public static function getById(int $id): ?array
	{
		self::ensureSchema();

		if ($id <= 0) {
			return null;
		}

		$row = DB::getRowSafe('cargo_companies', 'id_cargo = ?', [$id]);

		return is_array($row) ? self::hydrate($row) : null;
	}

	/** @return array<string, mixed>|null */
	public static function getByName(string $name): ?array
	{
		self::ensureSchema();

		$name = trim($name);

		if ($name === '') {
			return null;
		}

		$row = DB::getRowSafe('cargo_companies', 'name = ?', [$name]);

		return is_array($row) ? self::hydrate($row) : null;
	}

	/** @return array<string, mixed>|null */
	public static function getDefault(): ?array
	{
		self::ensureSchema();

		$row = DB::getRowSafe('cargo_companies', 'active = 1 AND is_default = 1');

		if (is_array($row)) {
			return self::hydrate($row);
		}

		$list = self::getList(true);

		return $list[0] ?? null;
	}

	public static function setDefaultId(int $id): bool
	{
		self::ensureSchema();

		if ($id <= 0) {
			DB::execute('UPDATE cargo_companies SET is_default = 0');

			return true;
		}

		$cargo = self::getById($id);

		if (!$cargo || empty($cargo['active'])) {
			return false;
		}

		DB::execute('UPDATE cargo_companies SET is_default = 0');
		DB::update('cargo_companies', ['is_default' => 1], 'id_cargo = :id_cargo', ['id_cargo' => $id]);

		return true;
	}

	/** @return array<int, array<string, mixed>> */
	public static function getRates(int $idCargo): array
	{
		self::ensureSchema();

		if ($idCargo <= 0) {
			return [];
		}

		$rows = DB::execute(
			'SELECT * FROM cargo_rates WHERE id_cargo = ? ORDER BY position ASC, min_amount ASC, id_rate ASC',
			[$idCargo]
		) ?: [];

		foreach ($rows as &$row) {
			$row['id_rate'] = (int) $row['id_rate'];
			$row['id_cargo'] = (int) $row['id_cargo'];
			$row['min_amount'] = (float) $row['min_amount'];
			$row['max_amount'] = (float) $row['max_amount'];
			$row['min_desi'] = (float) ($row['min_desi'] ?? 0);
			$row['max_desi'] = (float) ($row['max_desi'] ?? 0);
			$row['rate_type'] = in_array((string) ($row['rate_type'] ?? 'amount'), ['amount', 'desi'], true)
				? (string) $row['rate_type']
				: 'amount';
			$row['cities'] = self::normalizeCities((string) ($row['cities'] ?? ''));
			$row['fee'] = (float) $row['fee'];
			$row['position'] = (int) $row['position'];
			$row['label'] = self::formatRateLabel($row['min_amount'], $row['max_amount'], $row['fee']);
		}
		unset($row);

		return $rows;
	}

	public static function getSelectedId(): int
	{
		return (int) ($_SESSION[self::SESSION_KEY] ?? 0);
	}

	public static function setSelectedId(int $id): bool
	{
		if ($id <= 0) {
			unset($_SESSION[self::SESSION_KEY]);

			return true;
		}

		$cargo = self::getById($id);

		if (!$cargo || empty($cargo['active'])) {
			return false;
		}

		$_SESSION[self::SESSION_KEY] = $id;

		return true;
	}

	public static function getDestinationCity(): string
	{
		return self::normalizeCity((string) ($_SESSION[self::DESTINATION_CITY_SESSION_KEY] ?? ''));
	}

	public static function setDestinationCity(string $city): void
	{
		$city = self::normalizeCity($city);

		if ($city === '') {
			unset($_SESSION[self::DESTINATION_CITY_SESSION_KEY]);
			return;
		}

		$_SESSION[self::DESTINATION_CITY_SESSION_KEY] = $city;
	}

	/** Checkout’ta seçili kargo yoksa varsayılanı oturuma yaz. */
	public static function ensureSelected(): int
	{
		$id = self::getSelectedId();

		if ($id > 0) {
			$cargo = self::getById($id);

			if ($cargo && !empty($cargo['active'])) {
				return $id;
			}
		}

		$configuredId = (int) Settings::get('DEFAULT_CARGO_ID');

		if ($configuredId > 0) {
			$configured = self::getById($configuredId);

			if ($configured && !empty($configured['active'])) {
				self::setSelectedId($configuredId);

				return $configuredId;
			}
		}

		$default = self::getDefault();

		if ($default) {
			$id = (int) $default['id_cargo'];
			self::setSelectedId($id);

			return $id;
		}

		self::setSelectedId(0);

		return 0;
	}

	/**
	 * Belirli kargo firmasının tutar, desi ve teslimat iline göre ücreti.
	 * İl tanımlı kurallar genel kurallardan önceliklidir.
	 */
	public static function getFeeForCargo(float $amount, int $idCargo, float $desi = 0.0, string $city = ''): float
	{
		self::ensureSchema();

		if ($idCargo <= 0) {
			return 0.0;
		}

		$cargo = self::getById($idCargo);

		if (!$cargo || empty($cargo['active'])) {
			return 0.0;
		}

		$rates = self::getRates($idCargo);

		if ($rates === []) {
			return 0.0;
		}

		$amount = max(0.0, $amount);
		$desi = max(0.0, $desi);
		$city = self::normalizeCity($city);
		$matched = null;

		foreach ($rates as $rate) {
			$type = (string) ($rate['rate_type'] ?? 'amount');
			$min = $type === 'desi' ? (float) ($rate['min_desi'] ?? 0) : (float) $rate['min_amount'];
			$max = $type === 'desi' ? (float) ($rate['max_desi'] ?? 0) : (float) $rate['max_amount'];
			$value = $type === 'desi' ? $desi : $amount;

			if ($value < $min || ($max > 0 && $value > $max)) {
				continue;
			}

			if ($matched === null || self::rateScore($rate) > self::rateScore($matched)) {
				$matched = $rate;
			}
		}

		if ($matched === null) {
			return 0.0;
		}

		return max(0.0, (float) $matched['fee']);
	}

	/**
	 * Sepet tutarına göre kargo ücreti.
	 * id verilmezse seçili / varsayılan kargo kullanılır; kargo yoksa null.
	 */
	public static function getFeeForAmount(float $amount, ?int $idCargo = null, float $desi = 0.0, string $city = ''): ?float
	{
		self::ensureSchema();

		if ($idCargo === null || $idCargo <= 0) {
			$idCargo = self::getSelectedId();
		}

		if ($idCargo <= 0) {
			$default = self::getDefault();
			$idCargo = $default ? (int) $default['id_cargo'] : 0;
		}

		if ($idCargo <= 0) {
			return null;
		}

		return self::getFeeForCargo($amount, $idCargo, $desi, $city);
	}

	/**
	 * Checkout kargo seçenekleri (aktif firmalar + güncel ücret).
	 *
	 * @return array<int, array{id_cargo:int,name:string,fee:float,fee_formatted:string,selected:bool}>
	 */
	public static function getCheckoutOptions(float $amount, ?array $cart = null, string $city = ''): array
	{
		self::ensureSchema();

		$selected = self::ensureSelected();
		$desi = self::getCartDesi($cart);
		$city = $city !== '' ? $city : self::getDestinationCity();
		$options = [];
		$hasSelected = false;

		foreach (self::getList(true) as $cargo) {
			$id = (int) $cargo['id_cargo'];

			if (!self::isAvailableForCity($cargo, $city)) {
				continue;
			}
			$fee = self::getFeeForCargo($amount, $id, $desi, $city);
			$options[] = [
				'id_cargo' => $id,
				'name' => (string) $cargo['name'],
				'fee' => $fee,
				'fee_formatted' => $fee > 0 ? Tools::displayPrice($fee) : translate('Free'),
				'selected' => $selected === $id,
			];
			$hasSelected = $hasSelected || $selected === $id;
		}

		if ($options !== [] && !$hasSelected) {
			$selected = (int) $options[0]['id_cargo'];
			self::setSelectedId($selected);
			$options[0]['selected'] = true;
		}

		return $options;
	}

	/** @param array<string, mixed>|null $cart */
	public static function getCartDesi(?array $cart = null): float
	{
		if ($cart === null && class_exists('Cart')) {
			$cart = Cart::getSummary();
		}

		$total = 0.0;

		foreach ((array) ($cart['items'] ?? []) as $item) {
			if (!empty($item['is_virtual']) || (string) ($item['product_type'] ?? '') === 'virtual') {
				continue;
			}

			$desi = max(0.0, (float) ($item['desi'] ?? 0));
			$quantity = max(0.0, (float) ($item['qty'] ?? 0));
			$total += $desi * $quantity;
		}

		return round($total, 2);
	}

	/**
	 * Ürün / sepet bilgilendirmesi (varsayılan kargonun aralıklarından).
	 *
	 * @return array{free_shipping_min:float,shipping_fee:float}
	 */
	public static function getDisplayHints(): array
	{
		self::ensureSchema();

		$cargo = self::getDefault();

		if (!$cargo) {
			return [
				'free_shipping_min' => 0.0,
				'shipping_fee' => 0.0,
			];
		}

		$freeMin = 0.0;
		$shippingFee = 0.0;

		foreach (self::getRates((int) $cargo['id_cargo']) as $rate) {
			$fee = (float) $rate['fee'];
			$min = (float) $rate['min_amount'];

			if ($fee <= 0) {
				if ($min > 0 && ($freeMin <= 0 || $min < $freeMin)) {
					$freeMin = $min;
				}
			} elseif ($shippingFee <= 0 || $fee < $shippingFee) {
				$shippingFee = $fee;
			}
		}

		return [
			'free_shipping_min' => $freeMin,
			'shipping_fee' => $shippingFee,
		];
	}

	public static function resolveLogoUrl(string $name, ?int $idCargo = null): ?string
	{
		$name = trim($name);
		$candidates = [];

		if ($idCargo !== null && $idCargo > 0) {
			$candidates[] = (string) $idCargo;
		}

		if ($name !== '') {
			$candidates[] = self::logoSlug($name);
		}

		$candidates = array_values(array_unique(array_filter($candidates)));

		if ($candidates === []) {
			return null;
		}

		$dir = self::logoDir();
		$extensions = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
		$domain = rtrim((string) ($GLOBALS['domain'] ?? ''), '/');

		if ($domain === '') {
			return null;
		}

		foreach ($candidates as $slug) {
			foreach ($extensions as $ext) {
				$file = $dir . '/' . $slug . '.' . $ext;

				if (is_file($file)) {
					return $domain . '/img/cargos/' . $slug . '.' . $ext;
				}
			}
		}

		return null;
	}

	public static function logoDir(): string
	{
		$dir = dirname(__DIR__) . '/img/cargos';

		if (!is_dir($dir)) {
			@mkdir($dir, 0755, true);
		}

		$index = $dir . '/index.php';

		if (!is_file($index)) {
			@file_put_contents($index, "<?php\nhttp_response_code(403);\n");
		}

		return $dir;
	}

	/**
	 * @param array<string, mixed> $file $_FILES entry
	 * @return array{ok:bool,message:string,url?:string}
	 */
	public static function uploadLogo(int $idCargo, array $file): array
	{
		if ($idCargo <= 0 || !self::getById($idCargo)) {
			return ['ok' => false, 'message' => translate('Carrier record not found')];
		}

		if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
			return ['ok' => false, 'message' => translate('No file selected')];
		}

		if (!empty($file['error'])) {
			return ['ok' => false, 'message' => translate('File upload failed')];
		}

		if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
			return ['ok' => false, 'message' => translate('Logo must not exceed 2 MB')];
		}

		$finfo = finfo_open(FILEINFO_MIME_TYPE);
		$mime = $finfo ? (string) finfo_file($finfo, $file['tmp_name']) : '';

		if ($finfo) {
			finfo_close($finfo);
		}

		$allowed = ['image/jpeg', 'image/png', 'image/webp'];

		if (!in_array($mime, $allowed, true)) {
			return ['ok' => false, 'message' => translate('Only JPG, PNG or WEBP files are allowed')];
		}

		$dir = self::logoDir();
		self::deleteLogoFiles($idCargo);
		$targetPath = $dir . '/' . $idCargo . '.png';

		if ($mime === 'image/png') {
			if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
				return ['ok' => false, 'message' => translate('Logo could not be saved')];
			}
		} else {
			if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
				return ['ok' => false, 'message' => translate('GD is required to convert this logo; please upload a PNG file')];
			}

			$raw = @file_get_contents($file['tmp_name']);
			$img = is_string($raw) ? @imagecreatefromstring($raw) : false;

			if ($img === false) {
				return ['ok' => false, 'message' => translate('Image could not be read')];
			}

			imagesavealpha($img, true);
			$ok = @imagepng($img, $targetPath, 6);
			imagedestroy($img);

			if (!$ok) {
				return ['ok' => false, 'message' => translate('Logo could not be saved')];
			}
		}

		$url = self::resolveLogoUrl('', $idCargo);

		return [
			'ok' => true,
			'message' => translate('Carrier logo updated'),
			'url' => $url ?: '',
		];
	}

	public static function deleteLogoFiles(int $idCargo): void
	{
		if ($idCargo <= 0) {
			return;
		}

		$dir = self::logoDir();
		$slug = (string) $idCargo;

		foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
			$file = $dir . '/' . $slug . '.' . $ext;

			if (is_file($file)) {
				@unlink($file);
			}
		}
	}

	public static function buildTrackingUrl(string $trackingNumber, $cargo = null): string
	{
		$trackingNumber = trim($trackingNumber);

		if ($trackingNumber === '') {
			return '';
		}

		$company = null;

		if (is_array($cargo)) {
			$company = $cargo;
		} elseif (is_int($cargo) || (is_string($cargo) && ctype_digit($cargo))) {
			$company = self::getById((int) $cargo);
		} elseif (is_string($cargo) && trim($cargo) !== '') {
			$company = self::getByName(trim($cargo));
		}

		$base = '';

		if ($company) {
			$base = trim((string) ($company['tracking_url'] ?? ''));
		}

		if ($base === '') {
			return '';
		}

		if (strpos($base, '{code}') !== false) {
			return str_replace('{code}', rawurlencode($trackingNumber), $base);
		}

		return $base . $trackingNumber;
	}

	/**
	 * @param array{name:string,tracking_url?:string,cities?:string,active?:bool,is_default?:bool,position?:int} $data
	 * @param array<int, array{rate_type?:string,min_amount:float|string,max_amount:float|string,min_desi?:float|string,max_desi?:float|string,cities?:string,fee:float|string}> $rates
	 * @return array{ok:bool,message:string,id?:int}
	 */
	public static function save(?int $id, array $data, array $rates): array
	{
		self::ensureSchema();

		$name = trim((string) ($data['name'] ?? ''));

		if ($name === '') {
			return ['ok' => false, 'message' => translate('Carrier company name is required')];
		}

		$now = date('Y-m-d H:i:s');
		$row = [
			'name' => mb_substr($name, 0, 128),
			'tracking_url' => mb_substr(trim((string) ($data['tracking_url'] ?? '')), 0, 512),
			'cities' => self::normalizeCities((string) ($data['cities'] ?? '')),
			'active' => !empty($data['active']) ? 1 : 0,
			'is_default' => !empty($data['is_default']) ? 1 : 0,
			'position' => max(0, (int) ($data['position'] ?? 0)),
			'date_upd' => $now,
		];

		if ($id && self::getById($id)) {
			DB::update('cargo_companies', $row, 'id_cargo = :where_id', ['where_id' => $id]);
			$idCargo = $id;
		} else {
			$row['date_add'] = $now;
			DB::insert('cargo_companies', $row);
			$idCargo = (int) (DB::getValue(
				'SELECT id_cargo FROM cargo_companies WHERE name = ? ORDER BY id_cargo DESC LIMIT 1',
				[$row['name']]
			) ?: 0);
		}

		if ($idCargo <= 0) {
			return ['ok' => false, 'message' => translate('Carrier record could not be created')];
		}

		if (!empty($row['is_default'])) {
			DB::execute(
				'UPDATE cargo_companies SET is_default = 0 WHERE id_cargo != ?',
				[$idCargo]
			);
		}

		self::replaceRates($idCargo, $rates);

		return ['ok' => true, 'message' => translate('Carrier saved'), 'id' => $idCargo];
	}

	public static function setActive(int $id, bool $active): bool
	{
		self::ensureSchema();
		$cargo = self::getById($id);
		if (!$cargo) {
			return false;
		}
		$ok = DB::update('cargo_companies', [
			'active' => $active ? 1 : 0,
			'is_default' => $active ? (int) $cargo['is_default'] : 0,
			'date_upd' => date('Y-m-d H:i:s'),
		], 'id_cargo = :where_id', ['where_id' => $id]);
		return $ok !== false;
	}

	/** @return array{ok:bool,message:string} */
	public static function delete(int $id): array
	{
		self::ensureSchema();

		if ($id <= 0 || !self::getById($id)) {
			return ['ok' => false, 'message' => translate('Record not found')];
		}

		DB::execute('DELETE FROM cargo_rates WHERE id_cargo = ?', [$id]);
		DB::execute('DELETE FROM cargo_companies WHERE id_cargo = ?', [$id]);
		self::deleteLogoFiles($id);

		return ['ok' => true, 'message' => translate('Carrier deleted')];
	}

	/**
	 * @param array<int, array{rate_type?:mixed,min_amount?:mixed,max_amount?:mixed,min_desi?:mixed,max_desi?:mixed,cities?:mixed,fee?:mixed}> $rates
	 */
	private static function replaceRates(int $idCargo, array $rates): void
	{
		DB::execute('DELETE FROM cargo_rates WHERE id_cargo = ?', [$idCargo]);

		$position = 0;

		foreach ($rates as $rate) {
			$min = (float) str_replace(',', '.', (string) ($rate['min_amount'] ?? 0));
			$max = (float) str_replace(',', '.', (string) ($rate['max_amount'] ?? 0));
			$minDesi = (float) str_replace(',', '.', (string) ($rate['min_desi'] ?? 0));
			$maxDesi = (float) str_replace(',', '.', (string) ($rate['max_desi'] ?? 0));
			$type = (string) ($rate['rate_type'] ?? 'amount') === 'desi' ? 'desi' : 'amount';
			$fee = (float) str_replace(',', '.', (string) ($rate['fee'] ?? 0));

			if ($min < 0) {
				$min = 0;
			}

			if ($max < 0) {
				$max = 0;
			}

			if ($minDesi < 0) {
				$minDesi = 0;
			}

			if ($maxDesi < 0) {
				$maxDesi = 0;
			}

			if ($fee < 0) {
				$fee = 0;
			}

			$minRaw = trim((string) ($rate['min_amount'] ?? ''));
			$maxRaw = trim((string) ($rate['max_amount'] ?? ''));
			$minDesiRaw = trim((string) ($rate['min_desi'] ?? ''));
			$maxDesiRaw = trim((string) ($rate['max_desi'] ?? ''));
			$feeRaw = trim((string) ($rate['fee'] ?? ''));

			if ($minRaw === '' && $maxRaw === '' && $minDesiRaw === '' && $maxDesiRaw === '' && $feeRaw === '') {
				continue;
			}

			if ($type === 'amount') {
				$minDesi = 0;
				$maxDesi = 0;
			} else {
				$min = 0;
				$max = 0;
			}

			DB::insert('cargo_rates', [
				'id_cargo' => $idCargo,
				'min_amount' => $min,
				'max_amount' => $max,
				'min_desi' => $minDesi,
				'max_desi' => $maxDesi,
				'rate_type' => $type,
				'cities' => '',
				'fee' => $fee,
				'position' => $position++,
			]);
		}
	}

	private static function formatRateLabel(float $min, float $max, float $fee): string
	{
		$minLabel = Tools::displayPrice($min);
		$feeLabel = $fee > 0 ? Tools::displayPrice($fee) : translate('Free');

		if ($max <= 0) {
			return $minLabel . '+ → ' . $feeLabel;
		}

		return $minLabel . ' – ' . Tools::displayPrice($max) . ' → ' . $feeLabel;
	}

	private static function normalizeCity(string $city): string
	{
		$city = trim($city);
		$city = strtr($city, [
			'İ' => 'i', 'I' => 'i', 'ı' => 'i',
			'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g',
			'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o',
			'Ç' => 'c', 'ç' => 'c',
		]);
		$city = function_exists('mb_strtolower') ? mb_strtolower($city, 'UTF-8') : strtolower($city);
		$city = preg_replace('/\p{Mn}+/u', '', $city) ?: '';
		return preg_replace('/\s+/u', ' ', $city) ?: '';
	}

	private static function rateColumnExists(string $column): bool
	{
		global $db;

		try {
			$stmt = $db->prepare('SHOW COLUMNS FROM `cargo_rates` LIKE ?');
			$stmt->execute([$column]);
			return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
		} catch (Exception $e) {
			return false;
		}
	}

	private static function companyColumnExists(string $column): bool
	{
		global $db;

		try {
			$stmt = $db->prepare('SHOW COLUMNS FROM `cargo_companies` LIKE ?');
			$stmt->execute([$column]);
			return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
		} catch (Exception $e) {
			return false;
		}
	}

	private static function normalizeCities(string $cities): string
	{
		return implode(', ', self::cityList($cities));
	}

	/** @return array<int, string> */
	private static function cityList(string $cities): array
	{
		$parts = preg_split('/[,;\n\r]+/u', $cities) ?: [];
		$parts = array_map([self::class, 'normalizeCity'], $parts);
		return array_values(array_unique(array_filter($parts)));
	}

	/** @param array<string, mixed> $rate */
	private static function rateScore(array $rate): int
	{
		$score = 0;
		$min = (string) ($rate['rate_type'] ?? 'amount') === 'desi'
			? (float) ($rate['min_desi'] ?? 0)
			: (float) ($rate['min_amount'] ?? 0);
		$score += (int) round($min * 100);
		return $score;
	}

	/**
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	private static function hydrate(array $row): array
	{
		$row['id_cargo'] = (int) ($row['id_cargo'] ?? 0);
		$row['active'] = (int) ($row['active'] ?? 0);
		$row['is_default'] = (int) ($row['is_default'] ?? 0);
		$row['position'] = (int) ($row['position'] ?? 0);
		$row['cities'] = self::normalizeCities((string) ($row['cities'] ?? ''));
		$row['rates'] = self::getRates($row['id_cargo']);
		$row['logo_url'] = self::resolveLogoUrl((string) ($row['name'] ?? ''), $row['id_cargo']) ?? '';

		return $row;
	}

	private static function logoSlug(string $name): string
	{
		$name = mb_strtolower(trim($name), 'UTF-8');
		$name = preg_replace('/\s*(kargo|cargo)\s*/iu', ' ', $name);
		$ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);

		if (!is_string($ascii) || $ascii === '') {
			$ascii = $name;
		}

		$slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii));

		return trim((string) $slug, '-') ?: '';
	}
}
