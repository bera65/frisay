<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceSettingsModule.php';
require_once dirname(__DIR__, 2) . '/core/marketplace/bootstrap.php';

class FarmazonModule extends MarketplaceSettingsModule
{
	public string $name = 'farmazon';
	public string $title = 'Farmazon Entegrasyonu';
	public string $description = 'Farmazon satış siparişleri ve mevcut ilanların fiyat ve stok yönetimi';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace',
		'icon' => 'store',
		'capabilities' => ['Sipariş senkronizasyonu', 'İlan eşleme', 'Fiyat ve stok güncelleme'],
	];

	protected string $marketplaceLabel = 'Farmazon';
	protected string $orderService = Farmazon\OrderService::class;
	protected string $productService = Farmazon\ProductSyncService::class;
	protected string $mappingTable = 'farmazon_products';
	protected array $mappingIdColumns = ['listing_id'];
	protected bool $showOrderProfitSettings = true;
	protected array $settingsFields = [
		'FARMAZON_USERNAME' => ['Kullanıcı adı, e-posta veya GLN', 'text', true],
		'FARMAZON_PASSWORD' => ['Entegrasyon şifresi (flk_…)', 'password', true],
	];

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		parent::adminPage();
		$action = $_POST['farmazonAction'] ?? '';
		$result = null;
		if (is_string($action) && $action !== '') {
			$token = $_POST['token'] ?? null;
			$result = ['ok' => false, 'message' => 'Geçersiz istek.'];
			if (is_string($token) && !empty($adminToken) && hash_equals($adminToken, $token)) {
				switch ($action) {
					case 'test':
						$result = Farmazon\Api::test();
						break;
					case 'orders':
						$result = $this->syncMarketplaceOrders();
						break;
				}
			}
		}
		$smarty->assign('farmazonResult', $result);
	}

	public function handleMarketplaceAdminPosts(string $adminToken): string
	{
		$action = $_POST['farmazonListingAction'] ?? '';
		if (!in_array($action, ['link', 'fetch-price', 'send-price'], true)) {
			return '';
		}

		$token = $_POST['token'] ?? null;
		if ($adminToken === '' || !is_string($token) || !hash_equals($adminToken, $token)) {
			return 'Geçersiz istek.';
		}

		$productId = $_POST['id_product'] ?? '';
		if (!is_string($productId) || !ctype_digit($productId) || (int) $productId < 1) {
			return 'Geçerli bir FShop ürünü seçin.';
		}
		$idProduct = (int) $productId;
		if ($action === 'link') {
			$listingId = $_POST['farmazonListingId'] ?? '';
			if (!is_string($listingId) || !ctype_digit(trim($listingId))) {
				return 'Geçerli bir Farmazon ilan kimliği girin.';
			}
			$result = $this->runMarketplaceProductAction('link-existing', $idProduct, [trim($listingId)]);
		} elseif ($action === 'fetch-price') {
			$result = Farmazon\ProductSyncService::refreshPrice($idProduct);
		} else {
			$rawPrice = $_POST['farmazonSalePrice'] ?? '';
			if (!is_string($rawPrice) || ($rawPrice !== '' && !is_numeric($rawPrice))) {
				return 'Geçerli bir Farmazon satış fiyatı girin.';
			}
			$result = $this->runMarketplaceProductAction('update-price', $idProduct, [$rawPrice === '' ? null : (float) $rawPrice]);
		}

		return (string) $result['message'];
	}

	public function renderMarketplaceProductPanelHtml(int $idProduct): string
	{
		return $this->renderAdminTemplate('product_panel', array_merge(Marketplace::commonUrls(), [
			'id_product' => $idProduct,
			'configured' => $this->isMarketplaceConfigured(),
			'mapping' => $this->getMarketplaceProductListing($idProduct),
			'settingsUrl' => $this->getMarketplaceSettingsUrl(),
		]));
	}

	public function fetchMarketplaceOrderDetail(string $orderNumber): ?array
	{
		$result = Farmazon\OrderService::previewByOrderNumber($orderNumber);

		return $result['ok'] ? $result['payload'] : null;
	}

	public function getMarketplaceOrderTotalFromPayload(array $raw): ?float
	{
		return is_numeric($raw['orderPrice'] ?? null) ? (float) $raw['orderPrice'] : null;
	}

	public function getMarketplaceOrderLineUnitPrice(array $line): ?float
	{
		return isset($line['price']) ? (float) $line['price'] : null;
	}

	public function syncMarketplaceStock(int $idProduct): ?array
	{
		return Farmazon\ProductSyncService::syncStock($idProduct);
	}
}