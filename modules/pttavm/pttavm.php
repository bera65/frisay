<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/MarketplaceLinkedModule.php';

class PttavmModule extends MarketplaceLinkedModule
{
	public string $name = 'pttavm';
	public string $title = 'PttAVM Entegrasyonu';
	public string $description = 'PttAVM sipariş, ilan, stok ve soru entegrasyonu';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'marketplace', 'icon' => 'store',
		'capabilities' => ['Sipariş', 'İlan eşleme', 'Fiyat ve stok', 'Soru-cevap'],
	];

	protected string $marketplaceLabel = 'PttAVM';
	protected string $adapterClass = Pttavm\Adapter::class;
	protected string $mappingTable = 'pttavm_products';
	protected array $credentialKeys = ['api_key' => 'PTTAVM_API_KEY', 'access_token' => 'PTTAVM_ACCESS_TOKEN'];
	protected array $settingsFields = [
		'PTTAVM_API_KEY' => ['API anahtarı', 'password', true],
		'PTTAVM_ACCESS_TOKEN' => ['Erişim tokenı', 'password', true],
	];

	protected function normalizeOrder(array $raw): array
	{
		$lines = [];
		$statuses = [];
		$map = ['kargo_yapilmasi_bekleniyor' => 'Picking', 'havale_onayi_bekleniyor' => 'WaitingPayment',
			'iptal' => 'Cancelled', 'gondericisine_teslim_edildi' => 'UnDelivered', 'iade' => 'Returned',
			'gonderilmis' => 'Shipped', 'odeme_gecersiz' => 'Cancelled', 'onay_surecinde' => 'Created', 'tamamlandi' => 'Delivered'];
		foreach ($raw['siparisUrunler'] ?? $raw['SiparisUrunler'] ?? [] as $item) {
			$qty = (int) self::field($item, ['toplamIslemAdedi', 'ToplamIslemAdedi']);
			$barcode = self::field($item, ['urunBarkod', 'UrunBarkod']);
			$code = self::field($item, ['variantBarkod', 'VariantBarkod'], $barcode);
			$total = (float) self::field($item, ['kdvDahilToplamTutar', 'KdvDahilToplamTutar']);
			$status = strtr(mb_strtolower(self::field($item, ['siparisDurumu', 'SiparisDurumu']), 'UTF-8'), ['ı'=>'i','ş'=>'s','ğ'=>'g','ü'=>'u','ö'=>'o','ç'=>'c']);
			$statuses[] = $map[$status] ?? '';
			if (!in_array($map[$status] ?? '', ['Cancelled', 'Returned'], true)) {
				$lines[] = $this->line($code, $barcode, self::field($item, ['urun', 'Urun']), $qty, $total);
			}
		}
		$status = '';
		foreach (['Created','Picking','WaitingPayment','Shipped','Delivered','UnDelivered','Returned','Cancelled'] as $candidate) {
			if (in_array($candidate, $statuses, true)) {
				$status = $candidate;
				break;
			}
		}
		$number = self::field($raw, ['siparisNo','SiparisNo','orderId','orderNumber']);
		return $this->orderRow($number, $number, $status,
			trim(self::field($raw, ['musteriAdi','MusteriAdi']) . ' ' . self::field($raw, ['musteriSoyadi','MusteriSoyadi'])),
			array_sum(array_column($lines, 'totalPrice')) + (float) self::field($raw, ['kargoTutari','KargoTutari']),
			self::field($raw, ['islemTarihi','IslemTarihi']), $lines,
			self::field($raw, ['kargoFirma','KargoFirma','kargoFirmasi']), self::field($raw, ['kargoBarkod','KargoBarkod']));
	}

	protected function questionRow(array $question, array $filter): ?array
	{
		$product = $question['product'] ?? [];
		$message = $question['lastMessage'] ?? [];
		return $this->question((string) ($question['questionId'] ?? ''), (string) ($question['questionText'] ?? ''),
			(string) ($product['name'] ?? ''), (string) ($product['sku'] ?? ''),
			strcasecmp((string) ($message['senderType'] ?? ''), 'Seller') === 0 ? (string) ($message['text'] ?? '') : '',
			!empty($question['isAnswered']), (string) ($question['createdAt'] ?? ''), $question);
	}
}