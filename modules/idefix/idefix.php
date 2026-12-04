<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceLinkedModule.php';

class IdefixModule extends MarketplaceLinkedModule
{
	public string $name = 'idefix';
	public string $title = 'İdefix Entegrasyonu';
	public string $description = 'İdefix sipariş, ilan, stok ve soru entegrasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace', 'icon' => 'store',
		'capabilities' => ['Sipariş', 'İlan eşleme', 'Fiyat ve stok', 'Soru-cevap'],
	];

	protected string $marketplaceLabel = 'İdefix';
	protected string $adapterClass = Idefix\Adapter::class;
	protected string $mappingTable = 'idefix_products';
	protected array $credentialKeys = ['api_key' => 'IDEFIX_API_KEY', 'api_secret' => 'IDEFIX_API_SECRET', 'vendor_id' => 'IDEFIX_VENDOR_ID'];
	protected array $settingsFields = [
		'IDEFIX_API_KEY' => ['API anahtarı', 'password', true],
		'IDEFIX_API_SECRET' => ['API gizli anahtarı', 'password', true],
		'IDEFIX_VENDOR_ID' => ['Satıcı kimliği', 'password', true],
	];

	protected function normalizeOrder(array $raw): array
	{
		$statuses = ['shipment_ready'=>'Created','created'=>'Created','shipment_picking'=>'Picking',
			'shipment_invoiced'=>'Invoiced','shipment_in_cargo'=>'Shipped','shipment_delivered'=>'Delivered',
			'shipment_undeliver'=>'UnDelivered','shipment_cancelled'=>'Cancelled','shipment_unsupplied'=>'UnSupplied',
			'shipment_split'=>'Split','shipment_approved'=>'Delivered'];
		$lines = [];
		foreach ($raw['items'] ?? [] as $item) {
			$lines[] = $this->line(self::field($item, ['merchantSku','erpId','barcode']), self::field($item, ['barcode']),
				self::field($item, ['productName']), (int) self::field($item, ['quantity','qty','count']),
				(float) self::field($item, ['discountedTotalPrice','price','vendorAmount']));
		}
		$address = $raw['shippingAddress'] ?? [];
		$customer = self::field($raw, ['customerContactName'], self::field($address, ['fullName'],
			trim(self::field($address, ['firstName']) . ' ' . self::field($address, ['lastName']))));
		$cargo = is_array($raw['cargoCompany'] ?? null) ? $raw['cargoCompany'] : [];
		return $this->orderRow(self::field($raw, ['orderNumber']), self::field($raw, ['id']),
			$statuses[strtolower((string) ($raw['status'] ?? ''))] ?? '', $customer,
			(float) self::field($raw, ['discountedTotalPrice','totalPrice'], (string) array_sum(array_column($lines, 'totalPrice'))),
			self::field($raw, ['orderDate','createdAt']), $lines,
			self::field($raw, ['cargoCompanyName','cargoProfileName','cargoCompany'], self::field($cargo, ['title','name'])),
			self::field($raw, ['cargoTrackingNumber','cargoKey','cargoBarcode','trackingNumber']));
	}

	protected function questionRow(array $question, array $filter): ?array
	{
		$id = (string) ($question['id'] ?? '');
		if ($id === '') {
			return null;
		}
		if ($filter['kind'] === 'order') {
			$answered = $filter['status'] === 'answered';
			$reason = (string) ($question['reason'] ?? 'Sipariş sorusu');
			$message = (string) ($question['lastMessage'] ?? '');
			return $this->question('o' . $id, $answered ? $reason : ($message ?: $reason),
				'Sipariş ' . ($question['orderNumber'] ?? ''), '', $answered ? $message : '', $answered,
				(string) ($question['createdAt'] ?? $question['lastMessageDate'] ?? ''), $question);
		}
		$answer = '';
		foreach ($question['productQuestionAnswer'] ?? [] as $item) {
			$answer = self::field($item, ['answerBody']);
			if ($answer !== '') {
				break;
			}
		}
		return $this->question('p' . $id, (string) ($question['question'] ?? ''), self::field($question, ['product']),
			(string) ($question['barcode'] ?? ''), $answer, !empty($question['isArchived']),
			(string) ($question['createdAt'] ?? ''), $question);
	}
}