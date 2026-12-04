<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceSettingsModule.php';

class TrendyolModule extends MarketplaceSettingsModule
{
	public string $name = 'trendyol';
	public string $title = 'Trendyol Entegrasyonu';
	public string $version = '2.0.1';
	public string $description = 'Trendyol mağaza ayarları, sipariş ve soru senkronizasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace',
		'icon' => 'store',
		'capabilities' => ['Sipariş senkronizasyonu', 'Soru senkronizasyonu'],
	];

	protected string $marketplaceLabel = 'Trendyol';
	protected string $orderService = Trendyol\OrderService::class;
	protected string $productService = Trendyol\ProductSyncService::class;
	protected string $mappingTable = 'trendyol_products';
	protected array $mappingCodeColumns = ['barcode'];
	protected array $listingCodeColumns = ['barcode'];
	protected string $marketplaceAdminService = Trendyol\TrendyolAdminPages::class;
	protected string $questionService = Trendyol\QuestionService::class;

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		require_once dirname(__DIR__, 2) . '/core/marketplace/bootstrap.php';

		$merchantId = (string) Settings::get('TRENDYOL_MERCHANT_ID');
		$apiKey = (string) Settings::get('TRENDYOL_API_KEY');
		$apiSecret = (string) Settings::get('TRENDYOL_API_SECRET');
		$flash = '';
		$saved = false;

		if (isset($_POST['saveTrendyol'])) {
			$token = $_POST['token'] ?? null;
			$newMerchantId = $_POST['merchant_id'] ?? null;
			$newApiKey = $_POST['api_key'] ?? null;
			$newApiSecret = $_POST['api_secret'] ?? null;

			if (empty($adminToken) || !is_string($token) || !hash_equals($adminToken, $token)) {
				$flash = 'Geçersiz istek.';
			} elseif (!is_string($newMerchantId) || !is_string($newApiKey) || !is_string($newApiSecret)) {
				$flash = 'Mağaza bilgileri geçersiz.';
			} else {
				$newMerchantId = trim($newMerchantId);
				$newApiKey = trim($newApiKey);
				$newApiSecret = trim($newApiSecret);
				$newApiKey = $newApiKey === '' ? $apiKey : $newApiKey;
				$newApiSecret = $newApiSecret === '' ? $apiSecret : $newApiSecret;

				if (!ctype_digit($newMerchantId) || $newApiKey === '' || $newApiSecret === '') {
					$flash = 'Sayısal satıcı ID, API anahtarı ve API sırrı gerekli.';
				} else {
					$saved = Settings::set('TRENDYOL_MERCHANT_ID', $newMerchantId)
						&& Settings::set('TRENDYOL_API_KEY', $newApiKey)
						&& Settings::set('TRENDYOL_API_SECRET', $newApiSecret);
					$flash = $saved ? 'Trendyol API ayarları kaydedildi.' : 'Trendyol API ayarları kaydedilemedi.';
				}
			}
		}

		$urls = Marketplace::commonUrls();
		$smarty->assign([
			'trendyolFlash' => $flash,
			'trendyolSaved' => $saved,
			'trendyolMerchantId' => Settings::get('TRENDYOL_MERCHANT_ID'),
			'trendyolHasApiKey' => Settings::get('TRENDYOL_API_KEY') !== '',
			'trendyolHasApiSecret' => Settings::get('TRENDYOL_API_SECRET') !== '',
			'trendyolCronOrdersUrl' => $urls['cronOrdersUrl'],
			'trendyolCronQuestionsUrl' => $urls['cronQuestionsUrl'],
		]);
		$smarty->assign(MarketplaceAdmin::profitSettingsVars($this->name, $adminToken ?? ''));
	}
}
