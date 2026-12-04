<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceSettingsModule.php';

class N11Module extends MarketplaceSettingsModule
{
	public string $name = 'n11';
	public string $title = 'N11 Entegrasyonu';
	public string $description = 'N11 mağaza ayarları ve sipariş ve soru senkronizasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace',
		'icon' => 'store',
		'capabilities' => ['Sipariş senkronizasyonu', 'Soru senkronizasyonu'],
	];

	protected string $marketplaceLabel = 'n11';
	protected string $orderService = N11\OrderService::class;
	protected string $productService = N11\ProductSyncService::class;
	protected string $mappingTable = 'n11_products';
	protected array $mappingCodeColumns = ['stock_code', 'barcode'];
	protected array $listingCodeColumns = ['stock_code'];
	protected string $marketplaceAdminService = N11\N11AdminPages::class;
	protected string $questionService = N11\QuestionService::class;
	protected ?string $defaultQuestionStatus = 'OPEN';

	protected bool $showOrderProfitSettings = true;
	protected array $settingsFields = [
		'N11_API_KEY' => ['API Anahtarı', 'password', true],
		'N11_API_SECRET' => ['API Sırrı', 'password', true],
	];

	public function recoverMarketplaceOrderDetails(array $raw, array $storedLines): array
	{
		return ['status' => N11\OrderService::packageStatus($raw), 'lines' => $storedLines];
	}

	public function getMarketplaceOrderTotalFromPayload(array $raw): ?float
	{
		return N11\OrderService::packageSaleTotal($raw);
	}
}
