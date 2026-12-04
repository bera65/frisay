<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceSettingsModule.php';

class FriSayModule extends MarketplaceSettingsModule
{
	public string $name = 'frisay';
	public string $title = 'FriSay Entegrasyonu';
	public string $description = 'FriSay mağaza ayarları ve sipariş senkronizasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace',
		'icon' => 'store',
		'capabilities' => ['Sipariş senkronizasyonu'],
	];

	protected string $marketplaceLabel = 'FriSay';
	protected string $orderService = Frisay\OrderService::class;
	protected string $productService = Frisay\ProductSyncService::class;
	protected string $mappingTable = 'frisay_products';
	protected array $mappingCodeColumns = ['stock_code', 'barcode'];
	protected array $mappingIdColumns = ['remote_id'];
	protected string $sendProductMethod = 'sendProduct';
	protected string $marketplaceAdminService = Frisay\FrisayAdminPages::class;

	protected array $settingsFields = [
		'FRISAY_API_URL' => ['API URL', 'url', true],
		'FRISAY_API_KEY' => ['API Anahtarı', 'password', true],
	];
}
