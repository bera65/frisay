<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceLinkedModule.php';

class PazaramaModule extends MarketplaceLinkedModule
{
	public string $name = 'pazarama';
	public string $title = 'Pazarama Entegrasyonu';
	public string $description = 'Pazarama sipariş, ilan, stok ve soru entegrasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace', 'icon' => 'store',
		'capabilities' => ['Sipariş', 'İlan eşleme', 'Fiyat ve stok', 'Soru-cevap'],
	];

	protected string $marketplaceLabel = 'Pazarama';
	protected string $adapterClass = Pazarama\Adapter::class;
	protected string $mappingTable = 'pazarama_products';
	protected array $credentialKeys = ['client_id' => 'PAZARAMA_CLIENT_ID', 'client_secret' => 'PAZARAMA_CLIENT_SECRET'];
	protected array $settingsFields = [
		'PAZARAMA_CLIENT_ID' => ['Client ID', 'password', true],
		'PAZARAMA_CLIENT_SECRET' => ['Client Secret', 'password', true],
	];

	protected function normalizeOrder(array $raw): array
	{
		$states = [3=>'Created',12=>'Picking',16=>'Picking',5=>'Shipped',19=>'AtCollectionPoint',11=>'Delivered',
			14=>'UnDelivered',6=>'Cancelled',18=>'Cancelled',13=>'UnSupplied',7=>'Returned',8=>'Returned',9=>'Delivered',10=>'Returned'];
		$lines = [];
		$itemStates = [];
		$cargo = is_array($raw['cargo'] ?? null) ? $raw['cargo'] : [];
		foreach ($raw['items'] ?? $raw['orderItems'] ?? $raw['lines'] ?? $raw['orderLines'] ?? $raw['products'] ?? [] as $item) {
			$product = $item['product'] ?? [];
			$state = $states[(int) self::field($item, ['orderItemStatus','status'], '-1')] ?? '';
			$itemStates[] = $state;
			if (in_array($state, ['Cancelled','UnSupplied','Returned'], true)) {
				continue;
			}
			$qty = (int) self::field($item, ['quantity','qty','stockCount']);
			$total = (float) self::field($item, ['lineTotal','totalPrice','totalAmount'],
				(string) ($qty * (float) self::field($item, ['salePrice','unitPrice','price','listPrice','amount'])));
			$lines[] = $this->line(self::field($item, ['stockCode','sellerStockCode','merchantSku','sku','productCode','code'], self::field($product, ['stockCode','code','sku'])),
				self::field($item, ['barcode','productBarcode'], self::field($product, ['code','barcode'])),
				self::field($item, ['productName','name','title'], self::field($product, ['displayName','name'])), $qty, $total);
			if (!$cargo && is_array($item['cargo'] ?? null)) {
				$cargo = $item['cargo'];
			}
		}
		$status = $states[(int) self::field($raw, ['orderStatus','statusId','orderStatusId'], '-1')] ?? '';
		foreach (['Created','Picking','Shipped','AtCollectionPoint','UnDelivered','Delivered','Returned','UnSupplied','Cancelled'] as $candidate) {
			if (in_array($candidate, $itemStates, true)) {
				$status = $candidate;
				break;
			}
		}
		$number = self::field($raw, ['orderNumber','OrderNumber','orderNo','order_number']);
		$customer = $raw['customer'] ?? [];
		return $this->orderRow($number, $number, $status,
			self::field($raw, ['customerName','customerFullName','customerNameSurname'], self::field($customer, ['nameSurname','fullName'],
				trim(self::field($raw, ['customerFirstName']) . ' ' . self::field($raw, ['customerLastName'])))),
			(float) self::field($raw, ['orderAmount','totalAmount','totalPrice','grandTotal','amount'], (string) array_sum(array_column($lines, 'totalPrice'))),
			self::field($raw, ['orderDate','createdAt','orderCreatedDate','orderDateTime','createdDate']), $lines,
			self::field($raw, ['cargoCompany','cargoCompanyName','cargoProviderName','shipmentCompany'], self::field($cargo, ['companyName','name'])),
			self::field($raw, ['cargoTrackingNumber','trackingNumber','shipmentTrackingNumber','shipmentCode'], self::field($cargo, ['trackingNumber','barcode'])));
	}

	protected function questionRow(array $question, array $filter): ?array
	{
		return $this->question((string) ($question['questionId'] ?? ''), (string) ($question['question'] ?? ''),
			(string) ($question['productName'] ?? ''), (string) ($question['barcode'] ?? ''),
			self::field($question, ['sellerAnswer','answer','answerText']), (int) ($question['questionStatus'] ?? 0) > 0,
			(string) ($question['questionDate'] ?? ''), $question);
	}
}