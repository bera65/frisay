<?php

require_once __DIR__ . '/marketplace/bootstrap.php';

class Marketplace
{
	/** @return array<string, MarketplaceProvider> */
	public static function providers(): array
	{
		$providers = [];

		foreach (Module::getEnabledNames() as $name) {
			$module = Module::getInstance($name);
			if ($module instanceof MarketplaceProvider && $module->getMarketplaceKey() === $name) {
				$providers[$name] = $module;
			}
		}

		return $providers;
	}

	public static function provider(string $platform): ?MarketplaceProvider
	{
		return self::providers()[$platform] ?? null;
	}

	/** send=0 ile kapatılır: pazaryerine stok/fiyat push yok, yalnızca FShop stok düşer */
	private static bool $allowMarketplaceStockPush = true;

	public static function setAllowMarketplaceStockPush(bool $allow): void
	{
		self::$allowMarketplaceStockPush = $allow;
	}

	public static function allowMarketplaceStockPush(): bool
	{
		return self::$allowMarketplaceStockPush;
	}

	public static function ensureSchema(): void
	{
		MarketplaceTables::ensureSchema();
	}

	public static function isEnabled(): bool
	{
		return true;
	}

	public static function platforms(): array
	{
		$platforms = [];

		foreach (self::providers() as $key => $provider) {
			$platforms[$key] = ['label' => $provider->getMarketplaceLabel(), 'active' => true];
		}

		if (in_array('fiyattrend', Module::getEnabledNames(), true)) {
			$platforms['fiyattrend'] = ['label' => 'FiyatTrend', 'active' => true, 'settings_only' => true];
		}

		return $platforms;
	}

	/** @return string[] */
	public static function orderPlatformKeys(): array
	{
		return array_keys(self::providers());
	}

	/** @return array<string, string> */
	public static function questionPlatforms(): array
	{
		$platforms = [];
		foreach (self::providers() as $key => $provider) {
			if ($provider->supportsMarketplaceQuestions()) {
				$platforms[$key] = $provider->getMarketplaceLabel();
			}
		}

		return $platforms;
	}

	public static function isOrderPlatform(string $key): bool
	{
		return in_array($key, self::orderPlatformKeys(), true);
	}

	public static function isValidOrderPlatformFilter(string $platform): bool
	{
		return $platform === 'all' || self::isOrderPlatform($platform);
	}

	public static function isSettingsOnly(string $key): bool
	{
		return !empty(self::platforms()[$key]['settings_only']);
	}

	public static function platformList(): array
	{
		$list = [];

		foreach (self::platforms() as $key => $platform) {
			$list[] = [
				'key' => $key,
				'label' => $platform['label'],
				'active' => !empty($platform['active']),
				'settings_only' => !empty($platform['settings_only']),
				'configured' => self::isPlatformConfigured($key),
				'settings_url' => isset($platform['settings_only']) ? self::settingsUrl($key) : self::provider($key)->getMarketplaceSettingsUrl(),
			];
		}

		return $list;
	}

	public static function isPlatformActive(string $key): bool
	{
		return !empty(self::platforms()[$key]['active']);
	}

	public static function isPlatformConfigured(string $key): bool
	{
		if ($key === 'fiyattrend') {
			return self::isPlatformActive($key) && trim((string) Settings::get('TRENDYOL_FIYATTREND_TOKEN')) !== '';
		}

		$provider = self::provider($key);

		return $provider !== null && $provider->isMarketplaceConfigured();
	}

	public static function syncOrdersForPlatform(string $platform, ?string $start = null, ?string $end = null): array
	{
		$provider = self::provider($platform);

		return $provider === null
			? ['ok' => false, 'message' => 'Pazaryeri modülü kurulu veya etkin değil.']
			: $provider->syncMarketplaceOrders($start, $end);
	}

	public static function syncQuestionsForPlatform(string $platform, ?string $status = null): array
	{
		$provider = self::provider($platform);

		return $provider === null
			? ['ok' => false, 'message' => 'Pazaryeri modülü kurulu veya etkin değil.']
			: $provider->syncMarketplaceQuestions($status);
	}

	public static function runProductAction(string $platform, string $action, int $idProduct, array $arguments = []): array
	{
		$provider = self::provider($platform);

		return $provider === null
			? ['ok' => false, 'message' => 'Pazaryeri modülü kurulu veya etkin değil.']
			: $provider->runMarketplaceProductAction($action, $idProduct, $arguments);
	}

	public static function getRecentOrders(string $platform, int $limit = 50): array
	{
		return self::isOrderPlatform($platform) ? MarketplaceTables::getRecentOrders($platform, $limit) : [];
	}

	public static function handleAdminPosts(string $adminToken): string
	{
		if (\Tools::isSubmit('syncMarketplaceOrders')) {
			$postToken = (string) \Tools::getValue('token');

			if (!hash_equals($adminToken, $postToken)) {
				return 'Geçersiz istek';
			}

			$platform = trim((string) \Tools::getValue('marketplace_platform', 'trendyol'));
			$start = trim((string) \Tools::getValue('start_date'));
			$end = trim((string) \Tools::getValue('end_date'));
			$syncStart = $start !== '' ? $start : null;
			$syncEnd = $end !== '' ? $end : null;

			if ($platform === 'all') {
				$messages = [];

				foreach (self::orderPlatformKeys() as $key) {
					if (!self::isPlatformConfigured($key)) {
						continue;
					}

					$result = self::syncOrdersForPlatform($key, $syncStart, $syncEnd);
					$messages[] = (string) ($result['message'] ?? (self::platforms()[$key]['label'] . ' siparişleri senkronize edildi'));
				}

				return $messages === []
					? 'Yapılandırılmış pazaryeri yok'
					: implode(' · ', $messages);
			}

			$result = self::syncOrdersForPlatform($platform, $syncStart, $syncEnd);

			return (string) ($result['message'] ?? 'Siparişler senkronize edildi');
		}

		if (Tools::isSubmit('answerMarketplaceQuestion')) {
			if ($adminToken === '' || !hash_equals($adminToken, (string) Tools::getValue('token'))) {
				return 'Geçersiz istek';
			}

			$provider = self::provider((string) Tools::getValue('marketplace_platform'));
			if ($provider === null || !$provider->supportsMarketplaceQuestions()) {
				return 'Soru yanıtlama desteklenmiyor.';
			}

			$result = $provider->answerMarketplaceQuestion(
				(string) Tools::getValue('question_id'),
				(string) Tools::getValue('answer_text')
			);

			return (string) $result['message'];
		}

		foreach (self::providers() as $provider) {
			$flash = $provider->handleMarketplaceAdminPosts($adminToken);
			if ($flash !== '') {
				return $flash;
			}
		}

		return '';
	}

	public static function isTrendyolConfigured(): bool
	{
		return self::isPlatformConfigured('trendyol');
	}

	/** @return array<string, mixed> */
	public static function commonUrls(): array
	{
		$domain = rtrim((string) Settings::get('DOMAIN'), '/') . '/';
		$api = rtrim($domain, '/') . '/api/marketplace.php';
		$adminJs = rtrim((string) ($GLOBALS['adminCssDir'] ?? $domain . 'templates/admin/css/'), '/');
		$adminJs = preg_replace('#/css/?$#', '/js', $adminJs) ?: rtrim($domain, '/') . '/templates/admin/js';

		return [
			'syncUrl' => $api . '?action=sync',
			'priceUrl' => $api . '?action=update-price',
			'unlinkUrl' => $api . '?action=unlink',
			'refreshUrl' => $api . '?action=refresh',
			'brandsUrl' => $api . '?action=brands',
			'categoriesUrl' => $api . '?action=categories',
			'attributesUrl' => $api . '?action=attributes',
			'importUrl' => $api . '?action=import-product',
			'linkExistingUrl' => $api . '?action=link-existing',
			'updateStockUrl' => $api . '?action=update-stock',
			'salePauseUrl' => $api . '?action=sale-pause',
			'assetsJsUrl' => $adminJs . '/marketplace-admin.js',
			'importJsUrl' => $adminJs . '/marketplace-import.js',
			'settingsUrl' => Admin::url('marketplace-settings'),
			'productsUrl' => Admin::url('marketplace-products'),
			'ordersUrl' => Admin::url('marketplace-orders'),
			'questionsUrl' => Admin::url('marketplace-questions'),
			'logsUrl' => Admin::url('marketplace-logs'),
			'helpUrl' => Admin::url('marketplace-help'),
			'cronOrdersUrl' => $api . '?action=cron&type=orders&token=' . urlencode((string) Settings::get('SHOP_TOKEN')),
			'cronQuestionsUrl' => $api . '?action=cron&type=questions&token=' . urlencode((string) Settings::get('SHOP_TOKEN')),
		];
	}

	public static function urls(): array
	{
		$urls = self::commonUrls();
		$domain = rtrim((string) Settings::get('DOMAIN'), '/') . '/';
		$api = rtrim($domain, '/') . '/api/marketplace.php';
		$token = urlencode((string) Settings::get('SHOP_TOKEN'));

		$urls['cronOrdersUrlHb'] = $api . '?action=cron&type=orders&platform=hepsiburada&token=' . $token;
		$urls['cronQuestionsUrlHb'] = $api . '?action=cron&type=questions&platform=hepsiburada&token=' . $token;
		$urls['cronOrdersUrlN11'] = $api . '?action=cron&type=orders&platform=n11&token=' . $token;
		$urls['cronQuestionsUrlN11'] = $api . '?action=cron&type=questions&platform=n11&token=' . $token;
		$urls['cronOrdersUrlPs'] = $api . '?action=cron&type=orders&platform=prestashop&token=' . $token;
		$urls['cronOrdersUrlFrisay'] = $api . '?action=cron&type=orders&platform=frisay&token=' . $token;

		$urls['exportOrdersUrl'] = $api . '?action=export-orders';
		$urls['orderActionUrl'] = $api . '?action=order-action';

		return $urls;
	}

	public static function settingsUrl(string $platform = 'trendyol'): string
	{
		$path = 'marketplace-settings';

		if ($platform !== '') {
			$path .= '?platform=' . rawurlencode($platform);
		}

		return Admin::url($path);
	}

	public static function adminAssets(): array
	{
		global $adminCssDir, $domain;

		$jsBase = rtrim((string) ($adminCssDir ?? $domain . 'templates/admin/css/'), '/');
		$jsBase = preg_replace('#/css/?$#', '/js', $jsBase) ?: $domain . 'templates/admin/js/';

		return [
			'css' => [],
			'js' => [
				$domain . 'templates/admin/js/marketplace-admin.js?v=' . filemtime(__DIR__ . '/../templates/admin/js/marketplace-admin.js'),
			],
		];
	}

	public static function renderProductPanelHtml(int $idProduct, string $platform = 'trendyol'): string
	{
		$provider = self::provider($platform);

		return $idProduct > 0 && $provider !== null ? $provider->renderMarketplaceProductPanelHtml($idProduct) : '';
	}

	public static function catalogCriteria(string $query, string $filter, array $catalogFilters = []): array
	{
		$where = [];
		$params = [];

		$providers = self::providers();
		if ($query !== '') {
			$search = ['p.product_name LIKE ?', 'p.barcode LIKE ?', 'p.stock_code LIKE ?'];
			$params = array_fill(0, 3, '%' . $query . '%');
			foreach ($providers as $provider) {
				$criteria = $provider->getMarketplaceCatalogSearch($query);
				if ($criteria !== []) {
					$search[] = $criteria[0];
					$params = array_merge($params, $criteria[1]);
				}
			}
			$where[] = '(' . implode(' OR ', $search) . ')';
		}

		if (($catalogFilters['stock_code'] ?? '') !== '') {
			$where[] = 'p.stock_code LIKE ?';
			$params[] = '%' . $catalogFilters['stock_code'] . '%';
		}
		foreach (['category' => 'id_category', 'brand' => 'id_brand'] as $key => $column) {
			if (!empty($catalogFilters[$key])) {
				$where[] = 'p.' . $column . ' = ?';
				$params[] = (int) $catalogFilters[$key];
			}
		}
		if (in_array($catalogFilters['active'] ?? null, ['0', '1'], true)) {
			$where[] = 'p.active = ?';
			$params[] = (int) $catalogFilters['active'];
		}

		if ($filter === 'linked' || $filter === 'unlinked') {
			$conditions = [];
			foreach ($providers as $provider) {
				$condition = $provider->getMarketplaceCatalogLinkCondition();
				if ($condition !== null) {
					$conditions[] = $condition;
				}
			}
			$links = $conditions === [] ? '0 = 1' : implode(' OR ', $conditions);
			$where[] = ($filter === 'unlinked' ? 'NOT ' : '') . '(' . $links . ')';
		}

		return [$where === [] ? '' : ' WHERE ' . implode(' AND ', $where), $params];
	}

	public static function enrichCatalogRow(array $row): array
	{
		$idProduct = (int) $row['id_product'];
		$row['edit_url'] = Admin::url('product?id=' . $idProduct);
		$cost = (float) ($row['cost'] ?? 0);
		$row['cost_formatted'] = Tools::displayPrice($cost);
		$row['stock'] = round((float) Product::getStock($row), 2);
		$row['stock_formatted'] = Tools::displayStock($row['stock']);
		$row['price_formatted'] = Tools::displayPrice((float) ($row['price'] ?? 0));
		$row['image_url'] = Product::getImageUrl(isset($row['id_image']) ? (int) $row['id_image'] : null);
		$row['vat'] = (float) ($row['vat'] ?? 20);
		$row['has_variations'] = class_exists('ProductVariation') && ProductVariation::hasVariations($idProduct);
		$row['stock_editable'] = !$row['has_variations'] && !Product::isPackProduct($row)
			&& !(VirtualProduct::isVirtualProduct($row) && VirtualProduct::getKind($row) === 'license');
		$row['variation_chips'] = [];

		foreach (ProductVariation::getByProduct($idProduct, true) as $variation) {
			$row['variation_chips'][] = [
				'id' => (int) $variation['id_variation'],
				'label' => ProductVariation::formatLabel($variation),
				'stock' => (float) ($variation['stock'] ?? 0),
				'stock_formatted' => Tools::displayStock($variation['stock'] ?? 0),
			];
		}

		$row['listings'] = [];
		$row['panels'] = [];
		foreach (self::providers() as $key => $provider) {
			$mapping = $provider->getMarketplaceProductListing($idProduct);
			$modalId = 'mp-modal-' . $key . '-' . $idProduct;
			$html = $provider->renderMarketplaceProductPanelHtml($idProduct);
			if ($html !== '') {
				$row['panels'][$key] = [
					'id' => $modalId,
					'label' => $provider->getMarketplaceLabel(),
					'html' => $html,
					'linked' => $mapping !== null,
				];
			}
			if ($mapping === null) {
				continue;
			}

			$price = (float) ($mapping['sale_price'] ?? 0);
			$status = strtolower((string) ($mapping['last_status'] ?? ''));

			$row['listings'][] = [
				'platform' => $key,
				'label' => $provider->getMarketplaceLabel(),
				'price_formatted' => $price > 0 ? number_format($price, 2, ',', '.') . ' ₺' : '—',
				'status' => $status === 'failed' ? 'closed' : (in_array($status, ['paused', 'pending'], true) ? $status : 'sale'),
				'product_url' => (string) ($mapping['product_url'] ?? ''),
				'modal_id' => $html === '' ? '' : $modalId,
			];
		}

		return $row;
	}

	/**
	 * @param int $idProduct FShop Product ID
	 * @param string|null $excludePlatform Platform key to skip
	 * @return array<string, array{ok: bool, message: string}>
	 */
	public static function syncProductStockAcrossPlatforms(int $idProduct, ?string $excludePlatform = null): array
	{
		$results = [];

		if ($idProduct <= 0 || !self::$allowMarketplaceStockPush) {
			return $results;
		}

		foreach (self::providers() as $platform => $provider) {
			if ($platform === $excludePlatform || !$provider->isMarketplaceConfigured()) {
				continue;
			}

			$result = $provider->syncMarketplaceStock($idProduct);
			if ($result !== null) {
				$results[$platform] = $result;
			}
		}

		return $results;
	}
}
