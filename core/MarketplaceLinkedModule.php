<?php

require_once __DIR__ . '/MarketplaceSettingsModule.php';
require_once __DIR__ . '/MarketplaceOrderStock.php';
require_once __DIR__ . '/marketplace/bootstrap.php';

abstract class MarketplaceLinkedModule extends MarketplaceSettingsModule
{
	protected string $adapterClass;
	protected array $credentialKeys = [];
	protected array $mappingCodeColumns = ['remote_code'];
	protected array $listingCodeColumns = ['remote_code'];
	protected bool $showOrderProfitSettings = true;
	private $adapterInstance;

	abstract protected function normalizeOrder(array $raw): array;

	protected function adapter()
	{
		if ($this->adapterInstance === null) {
			$credentials = [];
			foreach ($this->credentialKeys as $field => $setting) {
				$credentials[$field] = (string) Settings::get($setting);
			}
			$this->adapterInstance = new $this->adapterClass($credentials);
		}
		return $this->adapterInstance;
	}

	public function isMarketplaceConfigured(): bool
	{
		return $this->adapter()->isConfigured();
	}

	public function syncMarketplaceOrders(?string $start = null, ?string $end = null): array
	{
		if (!$this->isMarketplaceConfigured()) {
			return ['ok' => false, 'message' => $this->getMarketplaceLabel() . ' API ayarları eksik.'];
		}
		$count = 0;
		try {
			foreach ($this->adapter()->fetchOrders(['date_from' => $start, 'date_to' => $end]) as $raw) {
				$this->saveOrder($raw);
				$count++;
			}
			return ['ok' => true, 'count' => $count, 'message' => $count . ' sipariş senkronize edildi.'];
		} catch (Throwable $e) {
			return ['ok' => false, 'count' => $count, 'message' => $e->getMessage()];
		}
	}

	public function previewMarketplaceOrder(string $orderNumber): array
	{
		try {
			$items = $this->adapter()->fetchOrdersByNumber($orderNumber);
			if ($items === []) {
				throw new RuntimeException($this->adapter()->lastError() ?: 'Sipariş bulunamadı.');
			}
			return ['ok' => true, 'payload' => count($items) === 1 ? $items[0] : $items];
		} catch (RuntimeException $e) {
			return ['ok' => false, 'message' => $e->getMessage()];
		}
	}

	public function importMarketplaceOrder(string $orderNumber): array
	{
		$count = 0;
		try {
			foreach ($this->adapter()->fetchOrdersByNumber($orderNumber) as $raw) {
				$this->saveOrder($raw);
				$count++;
			}
			return ['ok' => $count > 0, 'count' => $count, 'message' => $count > 0 ? 'Sipariş aktarıldı.' : ($this->adapter()->lastError() ?: 'Sipariş bulunamadı.')];
		} catch (Throwable $e) {
			return ['ok' => false, 'count' => $count, 'message' => $e->getMessage()];
		}
	}

	private function saveOrder(array $raw): void
	{
		$row = $this->normalizeOrder($raw);
		if ($row['order_number'] === '') {
			throw new RuntimeException('API yanıtında sipariş numarası bulunamadı.');
		}
		$row['shipment_package_id'] = $row['shipment_package_id'] ?: $row['order_number'];
		$row['raw_json'] = json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
		MarketplaceOrderStock::save($this->name, $row);
	}

	protected function orderRow(string $number, string $package, string $status, string $customer, float $total, string $date, array $lines, string $carrier = '', string $tracking = ''): array
	{
		$timestamp = is_numeric($date) ? (int) $date : strtotime($date);
		if ($timestamp > 9999999999) {
			$timestamp = (int) ($timestamp / 1000);
		}
		return [
			'order_number' => $number, 'shipment_package_id' => $package, 'status' => $status,
			'customer_name' => mb_substr($customer, 0, 255), 'total_price' => $total,
			'total_price_confirmed' => $total > 0, 'cargo_provider' => $carrier,
			'cargo_tracking_number' => $tracking, 'order_date' => $timestamp ? date('Y-m-d H:i:s', $timestamp) : null,
			'id_product' => (int) ($lines[0]['id_product'] ?? 0),
			'lines_json' => json_encode($lines, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
		];
	}

	protected function line(string $code, string $barcode, string $title, int $quantity, float $total): array
	{
		$id = $barcode !== '' ? $this->findMarketplaceProductId($barcode) : 0;
		if (!$id && $code !== '' && $code !== $barcode) {
			$id = $this->findMarketplaceProductId($code);
		}
		return [
			'id_product' => $id, 'stockCode' => $code ?: $barcode, 'barcode' => $barcode,
			'productName' => $title, 'quantity' => max(0, $quantity),
			'price' => $quantity > 0 ? $total / $quantity : 0, 'totalPrice' => $total,
		];
	}

	protected static function field(array $record, array $keys, string $default = ''): string
	{
		foreach ($keys as $key) {
			if (isset($record[$key]) && is_scalar($record[$key]) && trim((string) $record[$key]) !== '') {
				return trim((string) $record[$key]);
			}
		}
		return $default;
	}

	public function getMarketplaceProductListing(int $idProduct): ?array
	{
		$row = DB::getRowSafe($this->mappingTable, 'id_product = ?', [$idProduct]);
		return is_array($row) ? $row : null;
	}

	public function runMarketplaceProductAction(string $action, int $idProduct, array $arguments = []): array
	{
		$mapping = $this->getMarketplaceProductListing($idProduct);
		if ($action === 'unlink') {
			$ok = DB::execute("DELETE FROM {$this->mappingTable} WHERE id_product = ?", [$idProduct]);
			return ['ok' => $ok !== false, 'message' => $ok !== false ? 'Bağlantı kaldırıldı.' : 'Bağlantı kaldırılamadı.'];
		}
		if (!$this->isMarketplaceConfigured() || !($product = Product::getByIdAdmin($idProduct))) {
			return ['ok' => false, 'message' => 'Ürün veya pazaryeri bağlantı ayarları eksik.'];
		}
		if (in_array($action, ['link-existing', 'refresh'], true)) {
			$code = trim((string) ($arguments[0] ?? $mapping['remote_code'] ?? ''));
			$remote = $code !== '' ? $this->adapter()->findRemoteProduct($code) : null;
			$remoteCode = (string) ($remote['code'] ?? $remote['barcode'] ?? '');
			if ($remoteCode === '') {
				return ['ok' => false, 'message' => $this->adapter()->lastError() ?: 'Mağazaya ait ilan bulunamadı.'];
			}
			$sale = (float) ($remote['salePrice'] ?? 0);
			$list = max($sale, (float) ($remote['listPrice'] ?? 0));
			$saved = $mapping
				? DB::execute("UPDATE {$this->mappingTable} SET remote_code = ?, sale_price = ?, list_price = ? WHERE id_product = ?", [$remoteCode, $sale, $list, $idProduct])
				: DB::execute("INSERT INTO {$this->mappingTable} (remote_code, sale_price, list_price, id_product) VALUES (?, ?, ?, ?)", [$remoteCode, $sale, $list, $idProduct]);
			if ($saved === false) {
				$linked = $this->findMarketplaceProductId($remoteCode);
				return ['ok' => false, 'message' => $linked ? 'İlan #' . $linked . ' numaralı ürüne bağlı.' : 'İlan eşlemesi kaydedilemedi.'];
			}
			return ['ok' => true, 'message' => 'İlan bilgileri kaydedildi.', 'mapping' => $this->getMarketplaceProductListing($idProduct)];
		}
		if ($action === 'update-price' && $mapping) {
			return $this->sendListing($idProduct, $product, $mapping, $arguments[0] ?? null, $arguments[1] ?? null);
		}
		return ['ok' => false, 'message' => 'Bu işlem için önce mevcut ilanı ürüne bağlayın.'];
	}

	public function syncMarketplaceStock(int $idProduct): ?array
	{
		$mapping = $this->getMarketplaceProductListing($idProduct);
		$product = $mapping ? Product::getByIdAdmin($idProduct) : null;
		if (!$product || !$this->isMarketplaceConfigured()) {
			return null;
		}
		$adapter = $this->adapter();
		if (!method_exists($adapter, 'updateStock')) {
			return $this->sendListing($idProduct, $product, $mapping);
		}

		$ok = $adapter->updateStock($mapping['remote_code'], max(0, (int) Product::getStock($product)));
		$message = $ok ? 'Stok isteği pazaryerine iletildi.' : ($adapter->lastError() ?: 'Stok isteği reddedildi.');
		MarketplaceLog::write(MarketplaceLog::TYPE_STOCK_CHANGE, $message, $this->name, $mapping['remote_code'], $idProduct, ['ok' => $ok]);
		return ['ok' => $ok, 'message' => $message];
	}

	private function sendListing(int $idProduct, array $product, array $mapping, ?float $saleOverride = null, ?float $listOverride = null): array
	{
		$code = $mapping['remote_code'];
		$sale = $saleOverride ?? (float) $mapping['sale_price'];
		$list = max($sale, $listOverride ?? (float) $mapping['list_price']);
		if (!is_finite($sale) || !is_finite($list) || $sale <= 0) {
			$ok = false;
			$message = 'Önce bu pazaryeri için geçerli bir ilan fiyatı kaydedin.';
		} else {
			$stock = max(0, (int) Product::getStock($product));
			$ok = $this->adapter()->updateStockPrice($code, $list, $sale, $stock);
			$message = $ok ? 'Fiyat ve stok isteği pazaryerine iletildi.' : ($this->adapter()->lastError() ?: 'Pazaryeri fiyat ve stok isteğini reddetti.');
			if ($ok && ($saleOverride !== null || $listOverride !== null)) {
				DB::execute("UPDATE {$this->mappingTable} SET sale_price = ?, list_price = ? WHERE id_product = ? AND remote_code = ?", [$sale, $list, $idProduct, $code]);
			}
		}
		MarketplaceLog::write(MarketplaceLog::TYPE_PRICE_UPDATE, $message, $this->name, $code, $idProduct, ['ok' => $ok]);
		return ['ok' => $ok, 'message' => $message];
	}

	public function renderMarketplaceProductPanelHtml(int $idProduct): string
	{
		global $adminToken;

		return $this->renderAdminTemplate('product_panel', [
			'marketKey' => $this->name, 'marketLabel' => $this->getMarketplaceLabel(),
			'marketToken' => $adminToken, 'marketProductId' => $idProduct,
			'marketMapping' => $this->getMarketplaceProductListing($idProduct),
			'marketConfigured' => $this->isMarketplaceConfigured(), 'marketSettingsUrl' => $this->getMarketplaceSettingsUrl(),
		]);
	}

	public function handleMarketplaceAdminPosts(string $adminToken): string
	{
		if (($_POST['linkedMarketplace'] ?? null) !== $this->name) {
			return '';
		}
		$token = $_POST['token'] ?? null;
		$action = $_POST['linkedAction'] ?? '';
		$id = $_POST['id_product'] ?? '';
		if ($adminToken === '' || !is_string($token) || !hash_equals($adminToken, $token)
			|| !is_string($id) || !ctype_digit($id) || !in_array($action, ['link-existing', 'refresh', 'update-price', 'unlink'], true)) {
			return 'Geçersiz istek.';
		}
		$args = [];
		if ($action === 'link-existing') {
			$code = $_POST['remote_code'] ?? '';
			$args = [is_string($code) ? $code : ''];
		} elseif ($action === 'update-price') {
			$price = $_POST['sale_price'] ?? '';
			if (!is_string($price) || ($price !== '' && !is_numeric($price))) {
				return 'Geçerli bir satış fiyatı girin.';
			}
			$args = [$price === '' ? null : (float) $price];
		}
		return $this->runMarketplaceProductAction($action, (int) $id, $args)['message'];
	}

	public function supportsMarketplaceQuestions(): bool
	{
		return method_exists($this->adapter(), 'fetchQuestions');
	}

	public function syncMarketplaceQuestions(?string $status = null): array
	{
		if (!$this->supportsMarketplaceQuestions() || !$this->isMarketplaceConfigured()) {
			return ['ok' => false, 'message' => 'Soru servisi veya bağlantı ayarları eksik.'];
		}
		$count = 0;
		$filters = $this->name === 'idefix'
			? [['kind' => 'product'], ['kind' => 'order', 'status' => 'unanswered'], ['kind' => 'order', 'status' => 'answered']]
			: [[]];
		foreach ($filters as $filter) {
			for ($page = 1; ; $page++) {
				$result = $this->adapter()->fetchQuestions($filter + ['page' => $page, 'size' => 50]);
				if ($result['error'] !== '') {
					return ['ok' => false, 'count' => $count, 'message' => $result['error']];
				}
				foreach ($result['items'] as $question) {
					$row = $this->questionRow($question, $filter);
					if ($row !== null) {
						MarketplaceTables::upsertQuestion($this->name, $row);
						$count++;
					}
				}
				if ($result['items'] === [] || $page >= $result['totalPages']) {
					break;
				}
			}
		}
		return ['ok' => true, 'count' => $count, 'message' => $count . ' soru senkronize edildi.'];
	}

	protected function questionRow(array $question, array $filter): ?array
	{
		return null;
	}

	protected function question(string $id, string $text, string $product, string $barcode, string $answer, bool $answered, string $date, array $raw): ?array
	{
		if ($id === '' || $text === '') {
			return null;
		}
		$old = MarketplaceTables::findQuestion($this->name, $id);
		$answered = $answered || $answer !== '' || !empty($old['answered']);
		$timestamp = strtotime($date);
		return [
			'question_id' => $id, 'question_text' => $text, 'product_name' => $product,
			'barcode' => $barcode, 'id_product' => $barcode === '' ? 0 : $this->findMarketplaceProductId($barcode),
			'answer_text' => $answer ?: (string) ($old['answer_text'] ?? ''),
			'answered' => $answered ? 1 : 0, 'status' => $answered ? 'Answered' : 'Unanswered',
			'question_date' => $timestamp ? date('Y-m-d H:i:s', $timestamp) : null,
			'raw_json' => json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
		];
	}

	public function answerMarketplaceQuestion(string $questionId, string $text): array
	{
		$text = trim($text);
		if (!$this->supportsMarketplaceQuestions() || $text === '' || !MarketplaceTables::findQuestion($this->name, $questionId)) {
			return ['ok' => false, 'message' => 'Geçerli soru ve cevap gerekli.'];
		}
		if (!$this->adapter()->answerQuestion($questionId, $text)) {
			return ['ok' => false, 'message' => $this->adapter()->lastError() ?: 'Cevap gönderilemedi.'];
		}
		MarketplaceTables::updateQuestion($this->name, $questionId, ['answered' => 1, 'status' => 'Answered', 'answer_text' => $text]);
		return ['ok' => true, 'message' => 'Cevap gönderildi.'];
	}
}