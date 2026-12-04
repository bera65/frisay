<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceSettingsModule.php';

class PrestaShopModule extends MarketplaceSettingsModule
{
	public string $name = 'prestashop';
	public string $title = 'PrestaShop Entegrasyonu';
	public string $description = 'PrestaShop mağaza ayarları ve sipariş senkronizasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace',
		'icon' => 'store',
		'capabilities' => ['Sipariş senkronizasyonu'],
	];

	protected string $marketplaceLabel = 'PrestaShop';
	protected string $orderService = Prestashop\OrderService::class;
	protected string $productService = Prestashop\ProductSyncService::class;
	protected string $mappingTable = 'prestashop_products';
	protected array $mappingCodeColumns = ['reference', 'barcode'];
	protected array $mappingIdColumns = ['ps_product_id'];
	protected string $sendProductMethod = 'sendProduct';
	protected string $marketplaceAdminService = Prestashop\PrestashopAdminPages::class;

	protected array $settingsFields = [
		'PRESTASHOP_URL' => ['Mağaza URL', 'url', true],
		'PRESTASHOP_API_KEY' => ['Webservice API Anahtarı', 'password', true],
		'PRESTASHOP_LANG_ID' => ['Dil ID', 'numeric', false],
		'PRESTASHOP_DEFAULT_CATEGORY' => ['Varsayılan Kategori ID', 'numeric', false],
		'PRESTASHOP_TAX_GROUP' => ['Vergi Grubu ID', 'numeric', false],
		'PRESTASHOP_SHOP_ID' => ['Mağaza ID', 'numeric', false],
	];
}
