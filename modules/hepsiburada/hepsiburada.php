<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceSettingsModule.php';

class HepsiburadaModule extends MarketplaceSettingsModule
{
	public string $name = 'hepsiburada';
	public string $title = 'Hepsiburada Entegrasyonu';
	public string $description = 'Hepsiburada mağaza ayarları ve sipariş ve soru senkronizasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace',
		'icon' => 'store',
		'capabilities' => ['Sipariş senkronizasyonu', 'Soru senkronizasyonu'],
	];

	protected string $marketplaceLabel = 'Hepsiburada';
	protected string $orderService = Hepsiburada\OrderService::class;
	protected string $productService = Hepsiburada\ProductSyncService::class;
	protected string $mappingTable = 'hepsiburada_products';
	protected array $mappingCodeColumns = ['merchant_sku', 'hepsiburada_sku'];
	protected array $listingCodeColumns = ['merchant_sku', 'hepsiburada_sku'];
	protected string $marketplaceAdminService = Hepsiburada\HepsiburadaAdminPages::class;
	protected string $questionService = Hepsiburada\QuestionService::class;
	protected int $questionFirstPage = 1;
	protected bool $numericQuestionId = false;

	protected bool $showOrderProfitSettings = true;
	protected array $settingsFields = [
		'HEPSIBURADA_MERCHANT_ID' => ['Satıcı ID (Mağaza ID)', 'text', true],
		'HEPSIBURADA_API_KEY' => ['API Kullanıcı Adı', 'password', true],
		'HEPSIBURADA_API_PASS' => ['API Şifresi', 'password', true],
	];

	public function fetchMarketplaceOrderDetail(string $orderNumber): ?array
	{
		if ($orderNumber === '' || !$this->isMarketplaceConfigured()) {
			return null;
		}

		try {
			$result = Hepsiburada\ProductSyncService::api()->getOrderDetail($orderNumber);

			return is_array($result) && !Hepsiburada\ProductSyncService::isApiError($result) ? $result : null;
		} catch (Throwable $e) {
			return null;
		}
	}

	public function getMarketplaceOrderLineUnitPrice(array $line): ?float
	{
		return Hepsiburada\ProductSyncService::extractOrderLineSalePrice($line);
	}

	public function recoverMarketplaceOrderDetails(array $raw, array $storedLines): array
	{
		$lines = Hepsiburada\OrderService::orderLines($raw, $storedLines);

		return Hepsiburada\OrderService::orderDetails($raw, $lines) + ['lines' => $lines];
	}
}
