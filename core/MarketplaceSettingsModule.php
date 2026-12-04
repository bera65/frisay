<?php

require_once __DIR__ . '/ModuleBase.php';
require_once __DIR__ . '/MarketplaceProvider.php';

abstract class MarketplaceSettingsModule extends ModuleBase implements MarketplaceProvider
{
	protected array $settingsFields = [];
	protected bool $showOrderProfitSettings = false;
	protected string $marketplaceLabel = '';
	protected string $orderService = '';
	protected string $productService = '';
	protected string $questionService = '';
	protected string $marketplaceAdminService = '';
	protected string $mappingTable = '';
	protected array $mappingCodeColumns = [];
	protected array $mappingIdColumns = [];
	protected array $listingCodeColumns = [];
	protected string $sendProductMethod = 'sync';
	protected int $questionFirstPage = 0;
	protected ?string $defaultQuestionStatus = null;
	protected bool $numericQuestionId = true;

	public function getMarketplaceKey(): string
	{
		return $this->name;
	}

	public function getMarketplaceLabel(): string
	{
		return $this->marketplaceLabel !== '' ? $this->marketplaceLabel : $this->title;
	}

	public function getMarketplaceSettingsUrl(): string
	{
		return Admin::url($this->getAdminSlug());
	}

	public function isMarketplaceConfigured(): bool
	{
		return $this->productService !== '' && ($this->productService)::isConfigured();
	}

	public function syncMarketplaceOrders(?string $start = null, ?string $end = null): array
	{
		return $this->orderService !== ''
			? ($this->orderService)::syncOrders($start, $end)
			: ['ok' => false, 'message' => 'Sipariş senkronizasyonu desteklenmiyor.'];
	}

	public function supportsMarketplaceQuestions(): bool
	{
		return $this->questionService !== '';
	}

	public function syncMarketplaceQuestions(?string $status = null): array
	{
		if (!$this->supportsMarketplaceQuestions()) {
			return ['ok' => false, 'message' => 'Soru senkronizasyonu desteklenmiyor.'];
		}

		return ($this->questionService)::syncQuestions($this->questionFirstPage, 50, $status ?? $this->defaultQuestionStatus);
	}

	public function answerMarketplaceQuestion(string $questionId, string $text): array
	{
		if (!$this->supportsMarketplaceQuestions()) {
			return ['ok' => false, 'message' => 'Soru yanıtlama desteklenmiyor.'];
		}

		return ($this->questionService)::answer($this->numericQuestionId ? (int) $questionId : $questionId, $text);
	}

	public function fetchMarketplaceOrderDetail(string $orderNumber): ?array
	{
		return null;
	}

	public function getMarketplaceOrderLineUnitPrice(array $line): ?float
	{
		return null;
	}

	public function importMarketplaceOrder(string $orderNumber): array
	{
		return $this->orderService !== '' && is_callable([$this->orderService, 'importByOrderNumber'])
			? ($this->orderService)::importByOrderNumber($orderNumber)
			: ['ok' => false, 'message' => 'Sipariş numarasıyla içe aktarma desteklenmiyor.'];
	}

	public function previewMarketplaceOrder(string $orderNumber): array
	{
		return $this->orderService !== '' && is_callable([$this->orderService, 'previewByOrderNumber'])
			? ($this->orderService)::previewByOrderNumber($orderNumber)
			: ['ok' => false, 'message' => 'Sipariş API önizlemesi desteklenmiyor.'];
	}

	public function cancelMarketplaceOrder(array $order, array $lines): array
	{
		return $this->orderService !== '' && is_callable([$this->orderService, 'cancelOnMarketplace'])
			? ($this->orderService)::cancelOnMarketplace($order, $lines)
			: ['ok' => false, 'message' => 'Pazaryerinde iptal desteklenmiyor.'];
	}

	public function countMarketplaceProductListings(): int
	{
		return $this->mappingTable === '' ? 0 : (int) DB::getValue("SELECT COUNT(*) FROM `{$this->mappingTable}`");
	}

	public function getMarketplaceProductListing(int $idProduct): ?array
	{
		$service = $this->productService;
		if ($service === '') {
			return null;
		}

		$mapping = $service::findMapping($idProduct);

		return $service::isLinked($mapping) ? $mapping : null;
	}

	public function getMarketplaceCatalogSearch(string $query): array
	{
		if ($this->mappingTable === '' || $this->mappingCodeColumns === []) {
			return [];
		}

		$conditions = array_map(static function (string $column): string {
			return "m.`{$column}` LIKE ?";
		}, $this->mappingCodeColumns);

		return [
			"EXISTS (SELECT 1 FROM `{$this->mappingTable}` m WHERE m.id_product = p.id_product AND ("
				. implode(' OR ', $conditions) . '))',
			array_fill(0, count($conditions), '%' . $query . '%'),
		];
	}

	public function getMarketplaceCatalogLinkCondition(): ?string
	{
		if ($this->mappingTable === '') {
			return null;
		}

		$conditions = [];
		foreach ($this->listingCodeColumns as $column) {
			$conditions[] = "TRIM(m.`{$column}`) <> ''";
		}
		foreach ($this->mappingIdColumns as $column) {
			$conditions[] = "m.`{$column}` > 0";
		}

		return $conditions === [] ? null : "EXISTS (SELECT 1 FROM `{$this->mappingTable}` m
			WHERE m.id_product = p.id_product AND (" . implode(' OR ', $conditions) . '))';
	}

	public function findMarketplaceProductId(string $code): int
	{
		foreach ($this->mappingIdColumns as $column) {
			if (ctype_digit($code)) {
				$id = (int) DB::getValue("SELECT id_product FROM `{$this->mappingTable}` WHERE `{$column}` = ? LIMIT 1", [(int) $code]);
				if ($id > 0) {
					return $id;
				}
			}
		}

		if ($this->mappingCodeColumns === []) {
			return 0;
		}

		$where = implode(' OR ', array_map(static function (string $column): string {
			return "`{$column}` = ?";
		}, $this->mappingCodeColumns));

		return (int) DB::getValue("SELECT id_product FROM `{$this->mappingTable}` WHERE {$where} LIMIT 1",
			array_fill(0, count($this->mappingCodeColumns), $code));
	}

	public function runMarketplaceProductAction(string $action, int $idProduct, array $arguments = []): array
	{
		$methods = [
			'sync' => $this->sendProductMethod,
			'link-existing' => 'linkExistingProduct',
			'update-price' => 'updatePriceStock',
			'unlink' => 'unlinkProduct',
			'refresh' => 'refreshFromTrendyol',
			'sale-pause' => 'setArchived',
		];
		$service = $this->productService;
		$method = $methods[$action] ?? '';
		if ($service === '' || !is_callable([$service, $method])) {
			return ['ok' => false, 'message' => 'Ürün işlemi desteklenmiyor.'];
		}

		$result = $service::$method($idProduct, ...$arguments);
		if ($action !== 'unlink' && $action !== 'sale-pause') {
			$result['mapping'] = $result['mapping'] ?? $service::findMapping($idProduct);
		}

		return $result;
	}

	public function syncMarketplaceStock(int $idProduct): ?array
	{
		$service = $this->productService;
		if ($service === '' || !$service::isLinked($service::findMapping($idProduct))) {
			return null;
		}

		return $service::updatePriceStock($idProduct);
	}

	public function handleMarketplaceAdminPosts(string $adminToken): string
	{
		return $this->marketplaceAdminService !== '' ? ($this->marketplaceAdminService)::handlePosts($adminToken) : '';
	}

	public function renderMarketplaceSettingsHtml(array $vars): ?string
	{
		global $smarty;

		$template = $this->getAdminTemplatePath('marketplace_settings');
		if ($this->marketplaceAdminService === '' || !is_file($template)) {
			return null;
		}

		$page = $smarty->createTemplate('file:' . $template);
		$page->assign(array_merge($vars, ($this->marketplaceAdminService)::settingsVars()));

		return $page->fetch();
	}

	public function renderMarketplaceProductPanelHtml(int $idProduct): string
	{
		global $smarty;

		$template = $this->getAdminTemplatePath('product_panel');
		if ($this->marketplaceAdminService === '' || !is_file($template)) {
			return '';
		}

		$vars = ($this->marketplaceAdminService)::productPanelVars($idProduct);
		$panel = $smarty->createTemplate('file:' . $template);
		$panel->assign($vars);

		return $panel->fetch();
	}

	public function install(): bool
	{
		require_once __DIR__ . '/marketplace/bootstrap.php';

		return $this->runSqlFile('install.sql') && MarketplaceTables::installSchema();
	}

	public function uninstall(): bool
	{
		return true;
	}

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		require_once __DIR__ . '/marketplace/bootstrap.php';

		$flash = '';
		$saved = false;

		if (isset($_POST['saveMarketplaceSettings'])) {
			$token = $_POST['token'] ?? null;
			if (empty($adminToken) || !is_string($token) || !hash_equals($adminToken, $token)) {
				$flash = 'Geçersiz istek.';
			} else {
				$flash = $this->saveSettings($saved);
			}
		}

		$fields = [];
		foreach ($this->settingsFields as $key => [$label, $type, $required]) {
			$value = (string) Settings::get($key);
			$secret = $type === 'password';
			$fields[] = [
				'key' => $key,
				'label' => $label,
				'type' => $type === 'numeric' ? 'text' : $type,
				'numeric' => $type === 'numeric',
				'value' => $secret ? '' : $value,
				'hasSecret' => $secret && $value !== '',
				'required' => $required && (!$secret || $value === ''),
			];
		}

		$urls = Marketplace::commonUrls();
		$platform = '&platform=' . rawurlencode($this->name);
		$smarty->assign([
			'marketplaceSettingsTitle' => $this->title,
			'marketplaceSettingsFields' => $fields,
			'marketplaceSettingsFlash' => $flash,
			'marketplaceSettingsSaved' => $saved,
			'marketplaceCronOrdersUrl' => $urls['cronOrdersUrl'] . $platform,
			'marketplaceCronQuestionsUrl' => $this->supportsMarketplaceQuestions() ? $urls['cronQuestionsUrl'] . $platform : '',
		]);
		if ($this->showOrderProfitSettings) {
			$smarty->assign(MarketplaceAdmin::profitSettingsVars($this->name, $adminToken ?? ''));
		}
	}

	private function saveSettings(bool &$saved): string
	{
		$values = [];

		foreach ($this->settingsFields as $key => [$label, $type, $required]) {
			$posted = $_POST[$key] ?? null;
			if (!is_string($posted)) {
				return 'Geçersiz alan: ' . $label;
			}

			$value = trim($posted);
			if ($type === 'password' && $value === '') {
				$value = (string) Settings::get($key);
			}
			if ($required && $value === '') {
				return 'Zorunlu alan: ' . $label;
			}
			if ($type === 'numeric' && $value !== '' && (!ctype_digit($value) || (int) $value < 1)) {
				return 'Pozitif bir sayı girin: ' . $label;
			}
			if ($type === 'url') {
				if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true)) {
					return 'Geçerli bir HTTP veya HTTPS adresi girin: ' . $label;
				}
				$value = rtrim($value, '/');
			}
			$values[$key] = $value;
		}

		foreach ($values as $key => $value) {
			if (!Settings::set($key, $value)) {
				return 'Mağaza ayarları kaydedilemedi.';
			}
		}

		$saved = true;
		return 'Mağaza ayarları kaydedildi.';
	}
}
