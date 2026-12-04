<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/ModuleBase.php';

class ProductFeaturesModule extends ModuleBase
{
	public string $name = 'product-features';
	public string $title = 'Ürün Özellikleri';
	public string $version = '1.0.0';
	public string $description = 'RAM, kapasite, kamera gibi özellikler. Ürün sekmesinde ve kategori filtresinde görünür.';
	public string $author = 'FShop';

	public array $displayHooks = [
		'admin_product_tab' => 'Admin ürün düzenleme — Özellikler sekmesi',
		'admin_product_pane' => 'Admin ürün düzenleme — Özellikler içeriği',
		'product_tab' => 'Ürün sayfası sekme butonu',
		'product_tab_content' => 'Ürün sayfası sekme içeriği',
		'catalog_filters' => 'Kategori filtreleri',
	];

	public array $defaultDisplayHooks = [
		'admin_product_tab',
		'admin_product_pane',
		'product_tab',
		'product_tab_content',
		'catalog_filters',
	];

	public array $frontStylesheets = ['front.css'];

	public function install(): bool
	{
		$ok = $this->runSqlFile('install.sql');
		self::ensureSchema();

		return $ok;
	}

	public function uninstall(): bool
	{
		return $this->runSqlFile('uninstall.sql');
	}

	public function boot(): void
	{
		self::ensureSchema();

		Module::registerHook('product.updated', static function ($idProduct): void {
			self::saveFromProductForm((int) $idProduct);
		});

		Module::registerHook('product.deleted', static function ($idProduct): void {
			self::deleteByProduct((int) $idProduct);
		});

		Module::registerHook('catalog.filter.read', static function ($filter): void {
			if (!$filter instanceof CatalogFilter) {
				return;
			}

			$selected = self::selectedFromRequest();

			if ($selected !== []) {
				$filter->moduleQuery['feat'] = $selected;
			}
		});

		Module::registerHook('product.filter.sql', static function (&$sql, &$params): void {
			self::appendFilterSql($sql, $params);
		});
	}

	public static function ensureSchema(): void
	{
		static $ready = false;

		if ($ready) {
			return;
		}

		$ready = true;
		$module = new self();
		$module->runSqlFile('install.sql');

		$exists = (int) DB::getValue(
			'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
			['product_feature', 'id_group']
		);

		if ($exists === 0) {
			DB::execute('ALTER TABLE `product_feature` ADD COLUMN `id_group` int(11) NOT NULL DEFAULT 0 AFTER `id_product`');
			DB::execute('ALTER TABLE `product_feature` ADD KEY `id_group` (`id_group`)');
		}

		self::importLegacyGroups();
	}

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		self::ensureSchema();
		$flash = '';
		$flashType = 'success';
		$editId = max(0, (int) Tools::getValue('edit'));

		if (Tools::isSubmit('saveFeatureGroup')) {
			$saved = self::saveGroup((string) $adminToken);
			$flash = $saved['message'];
			$flashType = !empty($saved['success']) ? 'success' : 'danger';
			if (!empty($saved['success'])) {
				$editId = 0;
			}
		}

		if (Tools::isSubmit('deleteFeatureGroup')) {
			$deleted = self::deleteGroup((string) $adminToken, (int) Tools::getValue('id_group'));
			$flash = $deleted['message'];
			$flashType = !empty($deleted['success']) ? 'success' : 'danger';
			$editId = 0;
		}

		$searchQuery = $_GET['q'] ?? '';
		$searchQuery = is_string($searchQuery) ? trim($searchQuery) : '';
		$groups = self::groupAdminRows();
		if ($searchQuery !== '') {
			$groups = array_filter($groups, static function (array $group) use ($searchQuery): bool {
				foreach ($group['names'] as $name) {
					if (mb_stripos($name, $searchQuery, 0, 'UTF-8') !== false) {
						return true;
					}
				}
				return false;
			});
		}

		$smarty->assign([
			'flash' => $flash,
			'flashType' => $flashType,
			'featureLangs' => self::langOptions(),
			'featureGroups' => $groups,
			'searchQuery' => $searchQuery,
			'editGroup' => $editId > 0 ? self::groupForEdit($editId) : null,
		]);
	}

	public function renderAdminDisplayHook(string $hook, array $context = []): ?string
	{
		if ($hook === 'admin_product_tab') {
			$html = $this->renderAdminTemplate('admin_product_tab');

			return $html !== '' ? $html : null;
		}

		if ($hook !== 'admin_product_pane') {
			return null;
		}

		$idProduct = (int) ($context['id_product'] ?? 0);
		self::ensureSchema();

		$html = $this->renderAdminTemplate('admin_product_pane', [
			'featureRows' => $idProduct > 0 ? self::rowsForAdmin($idProduct) : [],
			'featureLangs' => self::langOptions(),
			'featureGroups' => self::groupOptions(),
			'featureAdminUrl' => class_exists('Admin', false) ? Admin::url('module-product-features') : '',
		]);

		return $html !== '' ? $html : null;
	}

	public function renderDisplayHook(string $hook, array $context = []): ?string
	{
		if ($hook === 'product_tab' || $hook === 'product_tab_content') {
			$idProduct = (int) ($context['id_product'] ?? 0);
			$items = $idProduct > 0 ? self::itemsForStorefront($idProduct) : [];

			if ($items === []) {
				return null;
			}

			$html = $this->renderFrontTemplate($hook, [
				'featureItems' => $items,
			]);

			return $html !== '' ? $html : null;
		}

		if ($hook !== 'catalog_filters') {
			return null;
		}

		$categoryIds = $context['category_ids'] ?? [];

		if (!is_array($categoryIds)) {
			return null;
		}

		$groups = self::facets($categoryIds);

		if ($groups === []) {
			return null;
		}

		$html = $this->renderFrontTemplate('catalog_filters', [
			'featureGroups' => $groups,
		]);

		return $html !== '' ? $html : null;
	}

	/** @return array<int, array{code: string, label: string}> */
	public static function langOptions(): array
	{
		$options = [];

		foreach (Lang::getAvailable() as $code) {
			$options[] = [
				'code' => $code,
				'label' => Lang::label($code),
			];
		}

		return $options;
	}

	/** @return array<int, array{id: int, name: string, filterable: int}> */
	public static function groupOptions(): array
	{
		$prefer = Lang::getDefault();
		$records = DB::execute(
			'SELECT g.id_group, g.filterable, g.position, gl.lang, gl.name
			 FROM feature_group g
			 LEFT JOIN feature_group_lang gl ON gl.id_group = g.id_group
			 ORDER BY g.position ASC, g.id_group ASC'
		) ?: [];
		$groups = [];

		foreach ($records as $record) {
			$id = (int) $record['id_group'];

			if (!isset($groups[$id])) {
				$groups[$id] = [
					'id' => $id,
					'name' => '',
					'filterable' => (int) $record['filterable'] === 1 ? 1 : 0,
				];
			}

			$name = trim((string) ($record['name'] ?? ''));

			if ($name === '') {
				continue;
			}

			if ($groups[$id]['name'] === '' || (string) $record['lang'] === $prefer) {
				$groups[$id]['name'] = $name;
			}
		}

		return array_values(array_filter($groups, static function (array $group): bool {
			return $group['name'] !== '';
		}));
	}

	/** @return array<int, array{id: int, filterable: int, position: int, names: array<string, string>, product_count: int}> */
	public static function groupAdminRows(): array
	{
		$records = DB::execute(
			'SELECT g.id_group, g.filterable, g.position, gl.lang, gl.name
			 FROM feature_group g
			 LEFT JOIN feature_group_lang gl ON gl.id_group = g.id_group
			 ORDER BY g.position ASC, g.id_group ASC'
		) ?: [];
		$counts = [];

		foreach (DB::execute('SELECT id_group, COUNT(*) AS total FROM product_feature WHERE id_group > 0 GROUP BY id_group') ?: [] as $count) {
			$counts[(int) $count['id_group']] = (int) $count['total'];
		}

		$rows = [];

		foreach ($records as $record) {
			$id = (int) $record['id_group'];

			if (!isset($rows[$id])) {
				$rows[$id] = [
					'id' => $id,
					'filterable' => (int) $record['filterable'] === 1 ? 1 : 0,
					'position' => (int) $record['position'],
					'names' => [],
					'product_count' => $counts[$id] ?? 0,
				];
			}

			$lang = (string) ($record['lang'] ?? '');

			if ($lang !== '') {
				$rows[$id]['names'][$lang] = (string) $record['name'];
			}
		}

		return array_values($rows);
	}

	/** @return array{id: int, filterable: int, names: array<string, string>}|null */
	public static function groupForEdit(int $idGroup): ?array
	{
		foreach (self::groupAdminRows() as $group) {
			if ((int) $group['id'] === $idGroup) {
				return $group;
			}
		}

		return null;
	}

	/** @return array{success: bool, message: string} */
	private static function saveGroup(string $token): array
	{
		if (!hash_equals($token, (string) Tools::getValue('token'))) {
			return ['success' => false, 'message' => adminT('Invalid request')];
		}

		$idGroup = (int) Tools::getValue('id_group');
		$posted = Tools::getValue('group_name');
		$posted = is_array($posted) ? $posted : [];
		$names = [];

		foreach (Lang::getAvailable() as $lang) {
			$name = self::cleanName((string) ($posted[$lang] ?? ''));

			if ($name !== '') {
				$names[$lang] = $name;
			}
		}

		if ($names === [] || !isset($names[Lang::getDefault()])) {
			return ['success' => false, 'message' => adminT('Enter a title in the default language')];
		}

		$filterable = Tools::getValue('filterable') ? 1 : 0;

		if ($idGroup > 0 && self::groupForEdit($idGroup) === null) {
			$idGroup = 0;
		}

		if ($idGroup > 0) {
			DB::update('feature_group', [
				'filterable' => $filterable,
			], 'id_group = :where_id', [
				'where_id' => $idGroup,
			]);
			DB::execute('DELETE FROM feature_group_lang WHERE id_group = ?', [$idGroup]);
		} else {
			$position = (int) DB::getValue('SELECT COALESCE(MAX(position), 0) + 1 FROM feature_group');
			$idGroup = (int) DB::insert('feature_group', [
				'position' => $position,
				'filterable' => $filterable,
			]);
		}

		if ($idGroup <= 0) {
			return ['success' => false, 'message' => adminT('Invalid request')];
		}

		foreach ($names as $lang => $name) {
			DB::execute(
				'INSERT INTO feature_group_lang (id_group, lang, name) VALUES (?, ?, ?)',
				[$idGroup, $lang, $name]
			);
			DB::execute(
				'UPDATE product_feature_lang fl
				 INNER JOIN product_feature f ON f.id_feature = fl.id_feature
				 SET fl.name = ?
				 WHERE f.id_group = ? AND fl.lang = ?',
				[$name, $idGroup, $lang]
			);
		}

		DB::execute('UPDATE product_feature SET filterable = ? WHERE id_group = ?', [$filterable, $idGroup]);

		return ['success' => true, 'message' => adminT('Feature title saved')];
	}

	/** @return array{success: bool, message: string} */
	private static function deleteGroup(string $token, int $idGroup): array
	{
		if (!hash_equals($token, (string) Tools::getValue('token')) || $idGroup <= 0) {
			return ['success' => false, 'message' => adminT('Invalid request')];
		}

		$used = (int) DB::getValue('SELECT COUNT(*) FROM product_feature WHERE id_group = ?', [$idGroup]);

		if ($used > 0) {
			return ['success' => false, 'message' => adminT('This title is used on products')];
		}

		DB::execute('DELETE FROM feature_group_lang WHERE id_group = ?', [$idGroup]);
		DB::execute('DELETE FROM feature_group WHERE id_group = ?', [$idGroup]);

		return ['success' => true, 'message' => adminT('Feature title deleted')];
	}

	private static function importLegacyGroups(): void
	{
		$existing = (int) DB::getValue('SELECT COUNT(*) FROM feature_group');

		if ($existing > 0) {
			return;
		}

		$records = DB::execute(
			'SELECT f.id_feature, f.filterable, fl.lang, fl.name
			 FROM product_feature f
			 INNER JOIN product_feature_lang fl ON fl.id_feature = f.id_feature
			 ORDER BY f.id_feature ASC'
		) ?: [];

		if ($records === []) {
			return;
		}

		$default = Lang::getDefault();
		$byFeature = [];

		foreach ($records as $record) {
			$id = (int) $record['id_feature'];

			if (!isset($byFeature[$id])) {
				$byFeature[$id] = [
					'filterable' => (int) $record['filterable'] === 1 ? 1 : 0,
					'names' => [],
				];
			}

			$byFeature[$id]['names'][(string) $record['lang']] = (string) $record['name'];
		}

		$map = [];
		$position = 1;

		foreach ($byFeature as $idFeature => $feature) {
			$key = $feature['names'][$default] ?? reset($feature['names']);
			$key = self::cleanName((string) $key);

			if ($key === '') {
				continue;
			}

			if (!isset($map[$key])) {
				$idGroup = (int) DB::insert('feature_group', [
					'position' => $position,
					'filterable' => $feature['filterable'],
				]);
				$position++;

				if ($idGroup <= 0) {
					continue;
				}

				foreach ($feature['names'] as $lang => $name) {
					$name = self::cleanName($name);

					if ($name === '') {
						continue;
					}

					DB::execute(
						'INSERT INTO feature_group_lang (id_group, lang, name) VALUES (?, ?, ?)',
						[$idGroup, $lang, $name]
					);
				}

				$map[$key] = $idGroup;
			}

			DB::execute('UPDATE product_feature SET id_group = ? WHERE id_feature = ?', [$map[$key], $idFeature]);
		}
	}

	/** @return array<int, array{filterable: int, names: array<string, string>}> */
	private static function groupsById(): array
	{
		$records = DB::execute(
			'SELECT g.id_group, g.filterable, gl.lang, gl.name
			 FROM feature_group g
			 INNER JOIN feature_group_lang gl ON gl.id_group = g.id_group'
		) ?: [];
		$groups = [];

		foreach ($records as $record) {
			$id = (int) $record['id_group'];

			if (!isset($groups[$id])) {
				$groups[$id] = [
					'filterable' => (int) $record['filterable'] === 1 ? 1 : 0,
					'names' => [],
				];
			}

			$groups[$id]['names'][(string) $record['lang']] = (string) $record['name'];
		}

		return $groups;
	}

	/** @return array<int, array{id: int, id_group: int, filterable: int, langs: array<string, array{name: string, value: string}>}> */
	public static function rowsForAdmin(int $idProduct): array
	{
		if ($idProduct <= 0) {
			return [];
		}

		$records = DB::execute(
			'SELECT f.id_feature, f.id_group, f.filterable, fl.lang, fl.name, fl.value
			 FROM product_feature f
			 LEFT JOIN product_feature_lang fl ON fl.id_feature = f.id_feature
			 WHERE f.id_product = ?
			 ORDER BY f.position ASC, f.id_feature ASC',
			[$idProduct]
		) ?: [];

		$rows = [];

		foreach ($records as $record) {
			$idFeature = (int) $record['id_feature'];

			if (!isset($rows[$idFeature])) {
				$rows[$idFeature] = [
					'id' => $idFeature,
					'id_group' => (int) $record['id_group'],
					'filterable' => (int) $record['filterable'] === 1 ? 1 : 0,
					'langs' => [],
				];
			}

			$lang = (string) ($record['lang'] ?? '');

			if ($lang !== '') {
				$rows[$idFeature]['langs'][$lang] = [
					'name' => (string) $record['name'],
					'value' => (string) $record['value'],
				];
			}
		}

		return array_values($rows);
	}

	/** @return array<int, array{name: string, value: string}> */
	public static function itemsForStorefront(int $idProduct): array
	{
		$items = self::itemsForLang($idProduct, Lang::current());

		if ($items === [] && Lang::current() !== Lang::getDefault()) {
			$items = self::itemsForLang($idProduct, Lang::getDefault());
		}

		return $items;
	}

	/** @return array<int, array{name: string, value: string}> */
	public static function itemsForLang(int $idProduct, string $lang): array
	{
		if ($idProduct <= 0 || $lang === '') {
			return [];
		}

		$rows = DB::execute(
			'SELECT fl.name, fl.value
			 FROM product_feature f
			 INNER JOIN product_feature_lang fl ON fl.id_feature = f.id_feature AND fl.lang = ?
			 WHERE f.id_product = ?
			 ORDER BY f.position ASC, f.id_feature ASC',
			[$lang, $idProduct]
		) ?: [];

		$items = [];

		foreach ($rows as $row) {
			$name = trim((string) ($row['name'] ?? ''));
			$value = trim((string) ($row['value'] ?? ''));

			if ($name === '' || $value === '') {
				continue;
			}

			$items[] = ['name' => $name, 'value' => $value];
		}

		return $items;
	}

	/**
	 * @param int[] $categoryIds
	 * @return array<int, array{name: string, selected: string, values: array<int, array{value: string, count: int}>}>
	 */
	public static function facets(array $categoryIds): array
	{
		$categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));

		if ($categoryIds === []) {
			return [];
		}

		$lang = Lang::current();
		$sql = 'SELECT fl.name, fl.value, COUNT(DISTINCT p.id_product) AS total
			 FROM product_feature f
			 INNER JOIN product_feature_lang fl ON fl.id_feature = f.id_feature AND fl.lang = ?
			 INNER JOIN products p ON p.id_product = f.id_product AND p.active = 1
			 WHERE f.filterable = 1';
		$params = [$lang];
		Product::appendInCategoriesSql($sql, $params, $categoryIds);
		$sql .= ' GROUP BY fl.name, fl.value ORDER BY fl.name ASC, fl.value ASC';
		$rows = DB::execute($sql, $params) ?: [];
		$selected = self::selectedFromRequest();
		$groups = [];

		foreach ($rows as $row) {
			$name = (string) ($row['name'] ?? '');
			$value = (string) ($row['value'] ?? '');

			if ($name === '' || $value === '') {
				continue;
			}

			if (!isset($groups[$name])) {
				$groups[$name] = [
					'name' => $name,
					'selected' => $selected[$name] ?? '',
					'values' => [],
				];
			}

			if (count($groups[$name]['values']) >= 30) {
				continue;
			}

			$groups[$name]['values'][] = [
				'value' => $value,
				'count' => (int) $row['total'],
			];
		}

		return array_values($groups);
	}

	/** @return array<string, string> */
	public static function selectedFromRequest(): array
	{
		$raw = Tools::getValue('feat');

		if (!is_array($raw)) {
			return [];
		}

		$selected = [];

		foreach ($raw as $name => $value) {
			$name = self::cleanName((string) $name);
			$value = self::cleanValue((string) $value);

			if ($name === '' || $value === '') {
				continue;
			}

			$selected[$name] = $value;

			if (count($selected) >= 12) {
				break;
			}
		}

		return $selected;
	}

	/** @param array<int, scalar> $params */
	public static function appendFilterSql(string &$sql, array &$params): void
	{
		$lang = Lang::current();

		foreach (self::selectedFromRequest() as $name => $value) {
			$sql .= ' AND EXISTS (
				SELECT 1 FROM product_feature ff
				INNER JOIN product_feature_lang flf ON flf.id_feature = ff.id_feature AND flf.lang = ?
				WHERE ff.id_product = p.id_product
				  AND ff.filterable = 1
				  AND flf.name = ?
				  AND flf.value = ?
			)';
			$params[] = $lang;
			$params[] = $name;
			$params[] = $value;
		}
	}

	public static function saveFromProductForm(int $idProduct): void
	{
		if ($idProduct <= 0 || (string) Tools::getValue('pf_form') !== '1') {
			return;
		}

		self::ensureSchema();
		$selected = Tools::getValue('pf_group');
		$values = Tools::getValue('pf_value');
		$ids = Tools::getValue('pf_id');
		$catalog = self::groupsById();

		if (!is_array($selected)) {
			$selected = [];
		}

		if (!is_array($values)) {
			$values = [];
		}

		if (!is_array($ids)) {
			$ids = [];
		}

		$langs = Lang::getAvailable();
		$fallbackLang = Lang::getDefault();
		$keep = [];
		$position = 0;

		foreach ($selected as $index => $rawGroup) {
			if (count($keep) >= 40) {
				continue;
			}

			$idGroup = (int) $rawGroup;

			if ($idGroup <= 0 || !isset($catalog[$idGroup])) {
				continue;
			}

			$langValues = isset($values[$index]) && is_array($values[$index]) ? $values[$index] : [];
			$groupNames = $catalog[$idGroup]['names'];
			$fallbackName = self::cleanName((string) ($groupNames[$fallbackLang] ?? reset($groupNames)));
			$pairs = [];

			foreach ($langs as $lang) {
				$name = self::cleanName((string) ($groupNames[$lang] ?? $fallbackName));
				$value = self::cleanValue((string) ($langValues[$lang] ?? ''));

				if ($name === '' || $value === '') {
					continue;
				}

				$pairs[$lang] = ['name' => $name, 'value' => $value];
			}

			if ($pairs === []) {
				continue;
			}

			$idFeature = (int) ($ids[$index] ?? 0);

			if ($idFeature > 0 && !self::belongsToProduct($idFeature, $idProduct)) {
				$idFeature = 0;
			}

			$filterable = (int) $catalog[$idGroup]['filterable'] === 1 ? 1 : 0;

			if ($idFeature > 0) {
				DB::update('product_feature', [
					'id_group' => $idGroup,
					'position' => $position,
					'filterable' => $filterable,
				], 'id_feature = :where_id AND id_product = :where_product', [
					'where_id' => $idFeature,
					'where_product' => $idProduct,
				]);
				DB::execute('DELETE FROM product_feature_lang WHERE id_feature = ?', [$idFeature]);
			} else {
				$idFeature = (int) DB::insert('product_feature', [
					'id_product' => $idProduct,
					'id_group' => $idGroup,
					'position' => $position,
					'filterable' => $filterable,
				]);
			}

			if ($idFeature <= 0) {
				continue;
			}

			foreach ($pairs as $lang => $pair) {
				DB::execute(
					'INSERT INTO product_feature_lang (id_feature, lang, name, value) VALUES (?, ?, ?, ?)',
					[$idFeature, $lang, $pair['name'], $pair['value']]
				);
			}

			$keep[] = $idFeature;
			$position++;
		}

		if ($keep === []) {
			self::deleteByProduct($idProduct);

			return;
		}

		$placeholders = implode(',', array_fill(0, count($keep), '?'));
		$params = $keep;
		$params[] = $idProduct;
		$stale = DB::execute(
			'SELECT id_feature FROM product_feature WHERE id_feature NOT IN (' . $placeholders . ') AND id_product = ?',
			$params
		) ?: [];

		foreach ($stale as $row) {
			self::deleteFeature((int) $row['id_feature']);
		}
	}

	public static function deleteByProduct(int $idProduct): void
	{
		if ($idProduct <= 0) {
			return;
		}

		$ids = DB::execute('SELECT id_feature FROM product_feature WHERE id_product = ?', [$idProduct]) ?: [];

		foreach ($ids as $row) {
			self::deleteFeature((int) $row['id_feature']);
		}
	}

	private static function belongsToProduct(int $idFeature, int $idProduct): bool
	{
		return (int) DB::getValue(
			'SELECT id_feature FROM product_feature WHERE id_feature = ? AND id_product = ?',
			[$idFeature, $idProduct]
		) === $idFeature;
	}

	private static function deleteFeature(int $idFeature): void
	{
		if ($idFeature <= 0) {
			return;
		}

		DB::execute('DELETE FROM product_feature_lang WHERE id_feature = ?', [$idFeature]);
		DB::execute('DELETE FROM product_feature WHERE id_feature = ?', [$idFeature]);
	}

	private static function cleanName(string $name): string
	{
		$name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)) ?? '');
		$length = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);

		if ($name === '' || $length > 80 || !preg_match('/^[\p{L}\p{N}\s\-_.+\/]+$/u', $name)) {
			return '';
		}

		return $name;
	}

	private static function cleanValue(string $value): string
	{
		$value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
		$length = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);

		if ($value === '' || $length > 180) {
			return '';
		}

		return $value;
	}
}
