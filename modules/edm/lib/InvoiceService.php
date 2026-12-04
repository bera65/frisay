<?php

namespace Edm;

final class InvoiceService
{
	public static function environment(): string
	{
		return \Settings::get('EDM_ENVIRONMENT') === 'live' ? 'live' : 'test';
	}

	public static function find(int $orderId): ?array
	{
		$row = \DB::getRowSafe('edm_invoices', 'id_order = ? AND environment = ?', [$orderId, self::environment()]);
		return is_array($row) ? $row : null;
	}

	public static function seller(): array
	{
		$party = [];
		foreach (['tax_id', 'name', 'tax_office', 'address', 'city', 'district', 'alias'] as $key) {
			$party[$key] = (string) \Settings::get('EDM_' . strtoupper($key));
		}
		return $party;
	}

	private static function connectedClient(): Client
	{
		$user = (string) \Settings::get('EDM_USERNAME');
		$password = (string) \Settings::get('EDM_PASSWORD');
		if ($user === '' || $password === '') {
			throw new \RuntimeException('EDM kullanıcı adı ve şifresini kaydedin.');
		}
		$client = new Client(self::environment());
		$client->login($user, $password);
		return $client;
	}

	public static function test(): string
	{
		$client = self::connectedClient();
		$client->logout();
		return 'EDM bağlantısı doğrulandı.';
	}

	public static function archiveDefaults(array $order): array
	{
		$method = (string) ($order['payment_method'] ?? '');
		$payment = [
			'bank_transfer' => 'transfer',
			'kuveytturk' => 'card',
			'paytr' => 'provider',
			'iyzico' => 'provider',
		][$method] ?? '';
		$provider = $payment === 'provider' ? ['paytr' => 'PayTR', 'iyzico' => 'iyzico'][$method] : '';
		$orderDate = substr((string) ($order['date_add'] ?? ''), 0, 10);
		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $orderDate);
		$orderDate = $date && $date->format('Y-m-d') === $orderDate ? $orderDate : '';
		return [
			'payment' => $payment,
			'payment_provider' => $provider,
			'payment_date' => $orderDate,
			'ship_date' => $orderDate,
			'carrier_name' => trim((string) ($order['cargo_company'] ?? '')),
		];
	}

	public static function send(int $orderId, array $archiveFields = []): string
	{
		$lock = 'fshop-edm-' . self::environment() . '-' . $orderId;
		if ((int) \DB::getValue('SELECT GET_LOCK(?, 0)', [$lock]) !== 1) {
			throw new \RuntimeException('Bu sipariş için fatura işlemi devam ediyor.');
		}
		$client = null;
		try {
			$record = self::find($orderId);
			if ($record && $record['status'] !== 'rejected') {
				throw new \RuntimeException('Bu sipariş için EDM kaydı var. Durumu Sorgula düğmesini kullanın.');
			}
			$order = \Order::getByIdAdmin($orderId);
			if (!$order || !in_array((int) $order['status'], [\Order::STATUS_PAID, \Order::STATUS_PROCESSING, \Order::STATUS_SHIPPED, \Order::STATUS_DELIVERED], true)) {
				throw new \RuntimeException('Sipariş faturalandırmaya uygun durumda değil.');
			}
			if (strtoupper(\Currency::getShopCurrency()) !== 'TRY') {
				throw new \RuntimeException('Bu EDM modülü TRY tutarındaki siparişleri destekler.');
			}
			if (self::environment() === 'live' && !empty($order['has_invoice'])) {
				throw new \RuntimeException('Sipariş üzerinde zaten bir fatura kayıtlı.');
			}
			$seller = self::seller();
			$buyer = Invoice::buyer($order);
			Invoice::validateParty($seller, 'Gönderici');
			$anonymous = $buyer['tax_id'] === '';
			if ($anonymous && trim((string) ($order['company_name'] ?? '')) !== '') {
				throw new \RuntimeException('Şirket adına fatura için alıcı VKN bilgisi gerekli.');
			}
			if (!$anonymous && preg_match('/^([0-9])\1{9,10}$/D', $buyer['tax_id'])) {
				throw new \RuntimeException('Alıcı kimlik numarası geçersiz. Bireysel müşterinin numarası bilinmiyorsa siparişte alanı boş bırakın.');
			}
			if ($anonymous) {
				$buyer['tax_id'] = '11111111111';
			}
			Invoice::validateParty($buyer, 'Alıcı');
			if ($seller['alias'] === '') {
				throw new \RuntimeException('EDM gönderici birim etiketi gerekli.');
			}
			$lines = Invoice::lines($order, (string) \Settings::get('EDM_SERVICE_VAT'));
			$uuid = Client::uuid();
			$client = self::connectedClient();
			$buyer['alias'] = $anonymous ? null : $client->recipientAlias($buyer['tax_id']);
			$archive = $buyer['alias'] === null;
			$internetSale = $archive ? self::internetSale($archiveFields + self::archiveDefaults($order), $buyer) : [];
			$documentType = $archive ? 'e-Arşiv' : 'e-Fatura';
			$xml = Invoice::xml($uuid, (string) $order['reference'], $seller, $buyer, $lines, $archive);
			if (!\DB::execute(
				"INSERT INTO edm_invoices (id_order, environment, uuid, status, message) VALUES (?, ?, ?, 'pending', ?)
				ON DUPLICATE KEY UPDATE uuid = VALUES(uuid), status = VALUES(status), message = VALUES(message), invoice_no = ''",
				[$orderId, self::environment(), $uuid, $documentType . ' gönderimi başladı. Sonuç için durumu sorgulayın.']
			)) {
				throw new \RuntimeException('Fatura takip kaydı oluşturulamadı.');
			}

			try {
				$result = $client->sendInvoice($uuid, $seller, $buyer, $xml, $internetSale);
			} catch (\Throwable $e) {
				$message = self::error($e) . ' Yeniden göndermeden önce durumu sorgulayın.';
				self::update($orderId, $uuid, 'pending', $message);
				throw new \RuntimeException($message);
			}

			$code = $result->REQUEST_RETURN->RETURN_CODE ?? null;
			if ($code !== null && (string) $code !== '0') {
				$message = 'EDM gönderimi reddetti (kod ' . (int) $code . ').';
				self::update($orderId, $uuid, 'rejected', $message);
				throw new \RuntimeException($message);
			}
			$invoice = $result->INVOICE ?? null;
			$invoice = is_array($invoice) ? ($invoice[0] ?? null) : $invoice;
			if ((string) $code !== '0') {
				throw new \RuntimeException('Gönderim sonucu belirsiz. EDM durumunu sorgulayın.');
			}
			$message = $documentType . ': ' . (trim((string) ($invoice->HEADER->STATUS_DESCRIPTION ?? '')) ?: 'İstek EDM tarafından kabul edildi.');
			self::update($orderId, $uuid, 'submitted', $message, (string) ($invoice->ID ?? ''));
			return $message;
		} finally {
			if ($client !== null) {
				$client->logout();
			}
			\DB::getValue('SELECT RELEASE_LOCK(?)', [$lock]);
		}
	}

	private static function internetSale(array $fields, array $buyer): array
	{
		$values = [];
		foreach (['payment', 'payment_date', 'ship_date', 'carrier_name', 'carrier_tax_id', 'payment_provider'] as $key) {
			$values[$key] = is_string($fields[$key] ?? null) ? trim($fields[$key]) : '';
		}
		$website = \Currency::getSiteBaseUrl();
		if (!filter_var($website, FILTER_VALIDATE_URL) || !filter_var($buyer['email'], FILTER_VALIDATE_EMAIL)) {
			throw new \RuntimeException('e-Arşiv için mağaza internet adresi ve alıcının geçerli e-posta adresi gerekli.');
		}
		$paymentTypes = ['card' => 'KREDIKARTI/BANKAKARTI', 'transfer' => 'EFT/HAVALE', 'provider' => 'ODEMEARACISI'];
		if (!isset($paymentTypes[$values['payment']]) || ($values['payment'] === 'provider' && $values['payment_provider'] === '')) {
			throw new \RuntimeException('e-Arşiv için ödeme şeklini ve gerekiyorsa ödeme aracısını belirtin.');
		}
		foreach (['payment_date', 'ship_date'] as $key) {
			$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $values[$key]);
			if (!$date || $date->format('Y-m-d') !== $values[$key]) {
				throw new \RuntimeException('e-Arşiv için gerçek ödeme ve gönderim tarihlerini girin.');
			}
		}
		if ($values['carrier_name'] === '' || !preg_match('/^(?:[0-9]{10}|[0-9]{11})$/D', $values['carrier_tax_id'])
			|| preg_match('/^([0-9])\1+$/D', $values['carrier_tax_id'])) {
			throw new \RuntimeException('e-Arşiv için taşıyıcı adı ve VKN/TCKN gerekli.');
		}
		$carrier = strlen($values['carrier_tax_id']) === 10
			? ['tuzelKisi' => ['vkn' => $values['carrier_tax_id'], 'unvan' => $values['carrier_name']]]
			: ['gercekKisi' => ['tckn' => $values['carrier_tax_id'], 'adiSoyadi' => $values['carrier_name']]];
		$result = [
			'webAdresi' => $website,
			'odemeSekli' => $paymentTypes[$values['payment']],
			'odemeTarihi' => $values['payment_date'],
			'gonderiBilgileri' => ['gonderimTarihi' => $values['ship_date'], 'gonderiTasiyan' => $carrier],
		];
		if ($values['payment'] === 'provider') {
			$result['odemeAracisiAdi'] = $values['payment_provider'];
		}
		return $result;
	}

	public static function refresh(int $orderId): string
	{
		$record = self::find($orderId);
		if (!$record) {
			throw new \RuntimeException('Bu ortamda EDM fatura kaydı bulunamadı.');
		}
		$client = self::connectedClient();
		try {
			$result = $client->invoiceStatus($record['uuid']);
			$invoice = $result->INVOICE_STATUS ?? null;
			$invoice = is_array($invoice) ? ($invoice[0] ?? null) : $invoice;
			if (!$invoice || (string) ($invoice->UUID ?? '') !== $record['uuid']) {
				throw new \RuntimeException('EDM bu ETTN için durum dönmedi. EDM portalından kaydı kontrol edin.');
			}
			$message = trim((string) ($invoice->STATUS ?? '') . ' ' . (string) ($invoice->STATUS_DESCRIPTION ?? ''));
			self::update($orderId, $record['uuid'], 'submitted', $message ?: 'EDM kaydı bulundu.', (string) ($invoice->ID ?? ''));
			return $message ?: 'EDM kaydı bulundu.';
		} finally {
			$client->logout();
		}
	}

	private static function update(int $orderId, string $uuid, string $status, string $message, string $invoiceNo = ''): void
	{
		if (!\DB::execute(
			'UPDATE edm_invoices SET status = ?, message = ?, invoice_no = COALESCE(NULLIF(?, \'\'), invoice_no) WHERE id_order = ? AND environment = ? AND uuid = ?',
			[$status, mb_substr($message, 0, 500), mb_substr($invoiceNo, 0, 32), $orderId, self::environment(), $uuid]
		)) {
			throw new \RuntimeException('EDM yanıtı kaydedilemedi. ETTN ile durumu sorgulayın.');
		}
	}

	public static function error(\Throwable $e): string
	{
		if ($e instanceof \SoapFault) {
			$detail = $e->detail->RequestFault ?? $e->detail ?? null;
			$message = (string) ($detail->ERROR_SHORT_DES ?? $e->faultstring);
			return 'EDM SOAP hatası: ' . mb_substr(trim(strip_tags($message)), 0, 350);
		}
		return $e instanceof \RuntimeException ? $e->getMessage() : 'EDM işlemi sırasında beklenmeyen bir hata oluştu.';
	}
}