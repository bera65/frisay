<?php

class AutoSeo
{
	/** @return array<string, array{label_key: string, tokens: array<int, string>}> */
	public static function types(): array
	{
		return [
			'product' => [
				'label_key' => 'Products',
				'tokens' => ['{NAME}', '{CATEGORY}', '{BRAND}', '{PRICE}', '{SITE}'],
			],
			'category' => [
				'label_key' => 'Categories',
				'tokens' => ['{NAME}', '{PARENT}', '{SITE}'],
			],
			'brand' => [
				'label_key' => 'Brands',
				'tokens' => ['{NAME}', '{SITE}'],
			],
		];
	}

	public static function isType(string $type): bool
	{
		return isset(self::types()[$type]);
	}

	public static function template(string $type, string $field, string $lang): string
	{
		if (!self::isType($type) || ($field !== 'title' && $field !== 'desc') || !self::isLang($lang)) {
			return '';
		}

		$value = trim((string) Settings::get(self::settingKey($type, $field, $lang)));

		if ($value === '' && $lang === Lang::getDefault()) {
			$value = trim((string) Settings::get('AUTO_SEO_' . strtoupper($type) . '_' . ($field === 'title' ? 'TITLE' : 'DESC')));
		}

		return $value;
	}

	public static function isLang(string $lang): bool
	{
		return in_array(strtolower(trim($lang)), Lang::getAvailable(), true);
	}

	/** @return array{name: string, url: string, values: array<string, string>, fallback: bool} */
	public static function sample(string $type, string $lang): array
	{
		$rows = self::rows($type, 1, $lang);

		if ($rows === []) {
			$price = class_exists('Currency') ? Currency::formatFromShop(1299) : '1.299,00 TL';

			return [
				'name' => 'Nokia 3310',
				'url' => self::siteUrl(),
				'fallback' => true,
				'values' => [
					'NAME' => 'Nokia 3310',
					'CATEGORY' => 'Telefon',
					'BRAND' => 'Nokia',
					'PRICE' => $price,
					'PARENT' => '',
					'SITE' => trim((string) Settings::get('SITE_NAME')),
				],
			];
		}

		$row = $rows[0];

		return [
			'name' => $row['name'],
			'url' => $row['url'],
			'fallback' => false,
			'values' => $row['values'],
		];
	}

	/** @return array{success: bool, message: string, updated?: int, skipped?: int} */
	public static function apply(string $type, string $titleTemplate, string $descTemplate, string $scope, string $lang): array
	{
		if (class_exists('Admin', false) && Admin::isDemoMode()) {
			return ['success' => false, 'message' => adminT('Demo mode: some edits are not allowed')];
		}

		$lang = strtolower(trim($lang));

		if (!self::isType($type) || !self::isLang($lang)) {
			return ['success' => false, 'message' => adminT('Invalid request')];
		}

		$titleTemplate = self::cleanTemplate($titleTemplate);
		$descTemplate = self::cleanTemplate($descTemplate);
		$scope = $scope === 'all' ? 'all' : 'empty';

		if ($titleTemplate === '' && $descTemplate === '') {
			return ['success' => false, 'message' => adminT('Enter a meta title or description template')];
		}

		Settings::set(self::settingKey($type, 'title', $lang), $titleTemplate);
		Settings::set(self::settingKey($type, 'desc', $lang), $descTemplate);

		$updated = 0;
		$skipped = 0;

		foreach (self::rows($type, 0, $lang) as $row) {
			$nextTitle = $titleTemplate === ''
				? $row['title']
				: self::render($titleTemplate, $row['values'], 255);
			$nextDesc = $descTemplate === ''
				? $row['description']
				: self::render($descTemplate, $row['values'], 512);

			if ($scope === 'empty') {
				if ($row['title'] !== '') {
					$nextTitle = $row['title'];
				}

				if ($row['description'] !== '') {
					$nextDesc = $row['description'];
				}
			}

			if ($nextTitle === $row['title'] && $nextDesc === $row['description']) {
				$skipped++;
				continue;
			}

			if (!self::write($type, $row, $nextTitle, $nextDesc, $lang)) {
				$skipped++;
				continue;
			}

			$updated++;
		}

		if ($updated > 0 && class_exists('Performance')) {
			Performance::clearPageCache();
		}

		return [
			'success' => true,
			'message' => sprintf(adminT('%d records updated, %d skipped'), $updated, $skipped),
			'updated' => $updated,
			'skipped' => $skipped,
		];
	}

	public static function render(string $template, array $values, int $limit): string
	{
		$replace = [];

		foreach ($values as $token => $value) {
			$replace['{' . $token . '}'] = $value;
		}

		$text = strtr($template, $replace);
		$text = trim((string) preg_replace('/\s+/u', ' ', $text));

		if ($limit > 0 && mb_strlen($text) > $limit) {
			$text = rtrim(mb_substr($text, 0, $limit));
		}

		return $text;
	}

	/** @return array<int, array<string, mixed>> */
	private static function rows(string $type, int $limit, string $lang): array
	{
		$sql = self::sql($type);
		$params = array_fill(0, self::langSlots($type), $lang);

		if ($limit > 0) {
			$sql .= ' LIMIT ' . (int) $limit;
		}

		$raw = DB::execute($sql, $params) ?: [];
		$rows = [];

		foreach ($raw as $row) {
			$rows[] = self::normalize($type, $row, $lang);
		}

		return $rows;
	}

	private static function langSlots(string $type): int
	{
		if ($type === 'product') {
			return 3;
		}

		return $type === 'category' ? 2 : 1;
	}

	private static function sql(string $type): string
	{
		if ($type === 'category') {
			return 'SELECT c.id_category AS id, c.category_name AS name, c.category_link AS link,
					c.meta_title, c.meta_description,
					COALESCE(NULLIF(TRIM(plang.category_name), \'\'), p.category_name) AS parent_name,
					cl.category_name AS lang_name, cl.meta_title AS lang_title, cl.meta_description AS lang_desc,
					cl.id_category AS lang_id
				FROM categories c
				LEFT JOIN categories p ON p.id_category = c.id_parent AND c.id_parent > 0
				LEFT JOIN category_lang cl ON cl.id_category = c.id_category AND cl.lang = ?
				LEFT JOIN category_lang plang ON plang.id_category = p.id_category AND plang.lang = ?
				ORDER BY c.id_category ASC';
		}

		if ($type === 'brand') {
			return 'SELECT b.id_brand AS id, b.brand_name AS name, b.brand_link AS link,
					b.meta_title, b.meta_description,
					bl.brand_name AS lang_name, bl.meta_title AS lang_title, bl.meta_description AS lang_desc,
					bl.id_brand AS lang_id
				FROM brands b
				LEFT JOIN brand_lang bl ON bl.id_brand = b.id_brand AND bl.lang = ?
				ORDER BY b.id_brand ASC';
		}

		return 'SELECT p.id_product AS id, p.product_name AS name, p.product_link AS link, p.price,
				p.meta_title, p.meta_description, c.category_link,
				COALESCE(NULLIF(TRIM(clang.category_name), \'\'), c.category_name) AS category_name,
				COALESCE(NULLIF(TRIM(blang.brand_name), \'\'), b.brand_name) AS brand_name,
				pl.product_name AS lang_name, pl.meta_title AS lang_title, pl.meta_description AS lang_desc,
				pl.id_product AS lang_id
			FROM products p
			INNER JOIN categories c ON c.id_category = p.id_category
			INNER JOIN brands b ON b.id_brand = p.id_brand
			LEFT JOIN product_lang pl ON pl.id_product = p.id_product AND pl.lang = ?
			LEFT JOIN category_lang clang ON clang.id_category = c.id_category AND clang.lang = ?
			LEFT JOIN brand_lang blang ON blang.id_brand = b.id_brand AND blang.lang = ?
			ORDER BY p.id_product ASC';
	}

	/** @param array<string, mixed> $row @return array<string, mixed> */
	private static function normalize(string $type, array $row, string $lang): array
	{
		$isDefault = $lang === Lang::getDefault();
		$langName = trim((string) ($row['lang_name'] ?? ''));
		$name = $langName !== '' ? $langName : trim((string) ($row['name'] ?? ''));
		$langTitle = trim((string) ($row['lang_title'] ?? ''));
		$langDesc = trim((string) ($row['lang_desc'] ?? ''));
		$title = $langTitle !== '' ? $langTitle : ($isDefault ? trim((string) ($row['meta_title'] ?? '')) : '');
		$description = $langDesc !== '' ? $langDesc : ($isDefault ? trim((string) ($row['meta_description'] ?? '')) : '');
		$site = trim((string) Settings::get('SITE_NAME'));
		$values = [
			'NAME' => $name,
			'SITE' => $site,
			'CATEGORY' => trim((string) ($row['category_name'] ?? '')),
			'BRAND' => trim((string) ($row['brand_name'] ?? '')),
			'PARENT' => trim((string) ($row['parent_name'] ?? '')),
			'PRICE' => '',
		];

		if ($type === 'category') {
			$values['CATEGORY'] = $name;
		}

		if ($type === 'brand') {
			$values['BRAND'] = $name;
		}

		if ($type === 'product' && class_exists('Currency')) {
			$values['PRICE'] = Currency::formatFromShop((float) ($row['price'] ?? 0));
		}

		$url = self::siteUrl();

		if ($type === 'product' && class_exists('Seo')) {
			$url = Seo::productUrl([
				'category_link' => (string) ($row['category_link'] ?? ''),
				'product_link' => (string) ($row['link'] ?? ''),
				'id_product' => (int) ($row['id'] ?? 0),
			], $lang);
		} elseif ($type === 'category' && class_exists('Seo')) {
			$url = Seo::categoryUrl(['category_link' => (string) ($row['link'] ?? '')], $lang);
		} elseif ($type === 'brand' && class_exists('Seo')) {
			$url = Seo::brandUrl(['brand_link' => (string) ($row['link'] ?? '')], $lang);
		}

		return [
			'id' => (int) ($row['id'] ?? 0),
			'name' => $name,
			'title' => $title,
			'description' => $description,
			'has_lang' => $row['lang_id'] !== null && $row['lang_id'] !== '',
			'link' => trim((string) ($row['link'] ?? '')),
			'url' => $url,
			'values' => $values,
		];
	}

	/** @param array<string, mixed> $row */
	private static function write(string $type, array $row, string $title, string $description, string $lang): bool
	{
		$id = (int) $row['id'];
		$map = [
			'product' => ['products', 'id_product', 'product_lang', 'product_name', 'product_link'],
			'category' => ['categories', 'id_category', 'category_lang', 'category_name', 'category_link'],
			'brand' => ['brands', 'id_brand', 'brand_lang', 'brand_name', 'brand_link'],
		];

		if (!isset($map[$type]) || $id <= 0) {
			return false;
		}

		[$table, $idField, $langTable, $nameField, $linkField] = $map[$type];
		$data = [
			'meta_title' => $title,
			'meta_description' => $description,
		];
		$isDefault = $lang === Lang::getDefault();

		if ($isDefault && DB::update($table, $data, '`' . $idField . '` = :where_id', ['where_id' => $id]) === false) {
			return false;
		}

		if (!empty($row['has_lang'])) {
			return DB::update(
				$langTable,
				$data,
				'`' . $idField . '` = :where_id AND `lang` = :where_lang',
				['where_id' => $id, 'where_lang' => $lang]
			) !== false;
		}

		$link = trim((string) ($row['link'] ?? ''));

		if ($link === '' && class_exists('Tools')) {
			$link = Tools::createSlug((string) ($row['name'] ?? ''));
		}

		if ($link === '') {
			return $isDefault;
		}

		$columns = [$idField, 'lang', $nameField, $linkField, 'meta_title', 'meta_description'];
		$values = [$id, $lang, (string) ($row['name'] ?? ''), $link, $title, $description];

		if ($type === 'product') {
			$columns[] = 'short_description';
			$columns[] = 'description';
			$values[] = '';
			$values[] = '';
		}

		$sql = 'INSERT INTO `' . $langTable . '` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')';

		return DB::execute($sql, $values) !== false || $isDefault;
	}

	private static function cleanTemplate(string $value): string
	{
		$value = trim(strip_tags($value));
		$value = str_replace(["\r", "\n"], ' ', $value);

		return mb_substr($value, 0, 300);
	}

	private static function settingKey(string $type, string $field, string $lang): string
	{
		$code = strtoupper(str_replace('-', '_', $lang));

		return 'AUTO_SEO_' . strtoupper($type) . '_' . ($field === 'title' ? 'TITLE' : 'DESC') . '_' . $code;
	}

	private static function siteUrl(): string
	{
		global $domain;

		return rtrim((string) ($domain ?: Settings::get('DOMAIN')), '/');
	}
}
