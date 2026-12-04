<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/ModuleBase.php';
require_once __DIR__ . '/lib/PttSoapClient.php';

class PttKargoModule extends ModuleBase
{
	public string $name = 'pttkargo';
	public string $title = 'PTT Kargo';
	public string $version = '2.0.0';
	public string $description = 'PTT gönderisi oluşturur, barkod yazdırır ve gönderi hareketlerini sorgular.';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'cargo',
		'icon' => 'package-check',
		'capabilities' => ['Gönderi oluşturma', 'Kargo etiketi', 'Gönderi takibi'],
	];
	public array $displayHooks = ['admin_order_detail' => 'PTT Kargo gönderi işlemleri'];
	public array $defaultDisplayHooks = ['admin_order_detail'];
	public array $apiActions = ['order' => 'api/order.php', 'cron' => 'api/cron.php'];

	private bool $schemaReady = false;
	private ?\FShopPtt\PttSoapClient $client = null;

	public function install(): bool
	{
		return $this->runSqlFile('install.sql');
	}

	public function uninstall(): bool
	{
		return true;
	}

	public function boot(): void
	{
		Module::registerHook('order.placed', function ($order): void {
			if (is_array($order)) {
				$this->submitAutomatically($order);
			}
		});
		Module::registerHook('order.updated', function ($order, $oldStatus): void {
			if (is_array($order) && !Order::isPaymentAccepted((int) $oldStatus)) {
				$this->submitAutomatically($order);
			}
		});
	}

	private function submitAutomatically(array $order): void
	{
		if (Settings::get('PTTKARGO_AUTO') !== '1'
			|| !in_array((int) ($order['status'] ?? 0), [Order::STATUS_PAID, Order::STATUS_PROCESSING], true)) {
			return;
		}

		$carrier = $this->configuredCarrier();
		if ($carrier && strcasecmp(trim((string) ($order['cargo_company'] ?? '')), (string) $carrier['name']) === 0) {
			$this->createShipment((int) ($order['id_order'] ?? 0));
		}
	}

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		$flash = null;
		if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['savePttSettings'])) {
			$token = $_POST['token'] ?? null;
			$flash = is_string($token) && !empty($adminToken) && hash_equals($adminToken, $token)
				? $this->saveSettings()
				: $this->result(false, 'Geçersiz istek.');
		}

		$cronToken = (string) Settings::get('PTTKARGO_CRON_TOKEN');
		$smarty->assign([
			'pttFlash' => $flash,
			'pttAccount' => Settings::get('PTTKARGO_ACCOUNT'),
			'pttHasPassword' => Settings::get('PTTKARGO_PASSWORD') !== '',
			'pttStart' => Settings::get('PTTKARGO_BARCODE_START'),
			'pttEnd' => Settings::get('PTTKARGO_BARCODE_END'),
			'pttCarrier' => (int) Settings::get('PTTKARGO_CARRIER'),
			'pttCarriers' => Cargo::getList(true),
			'pttAuto' => Settings::get('PTTKARGO_AUTO') === '1',
			'pttWeight' => $this->defaultWeight(),
			'pttDesi' => $this->defaultDesi(),
			'pttSoapAvailable' => class_exists(SoapClient::class),
			'pttCronUrl' => $cronToken === '' ? '' : $this->apiUrl('cron') . '&token=' . rawurlencode($cronToken),
		]);
	}

	private function saveSettings(): array
	{
		$account = trim((string) Tools::getValue('account', ''));
		$password = (string) Tools::getValue('password', '');
		$password = $password !== '' ? $password : (string) Settings::get('PTTKARGO_PASSWORD');
		$start = trim((string) Tools::getValue('barcode_start', ''));
		$end = trim((string) Tools::getValue('barcode_end', ''));
		$carrier = (int) Tools::getValue('carrier', 0);
		$weight = filter_var(Tools::getValue('weight'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$desi = filter_var(Tools::getValue('desi'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$auto = Tools::getValue('automatic') === '1';
		if (!preg_match('/^[0-9]{1,15}$/D', $account) || (int) $account <= 0 || $password === ''
			|| !$this->validBarcodeRange($start, $end) || $weight === false || $desi === false) {
			return $this->result(false, 'Müşteri numarası, parola, barkod aralığı, gram ve desi değerlerini kontrol edin.');
		}
		if ($auto && ($carrier <= 0 || !Cargo::getById($carrier))) {
			return $this->result(false, 'Otomatik gönderi için FShop kargo firmasını seçin.');
		}
		if (!$this->ensureSchema()) {
			return $this->result(false, 'PTT gönderi tablosu hazırlanamadı.');
		}

		$values = [
			'PTTKARGO_ACCOUNT' => $account, 'PTTKARGO_PASSWORD' => $password,
			'PTTKARGO_BARCODE_START' => $start, 'PTTKARGO_BARCODE_END' => $end,
			'PTTKARGO_CARRIER' => (string) $carrier, 'PTTKARGO_WEIGHT' => (string) $weight,
			'PTTKARGO_DESI' => (string) $desi, 'PTTKARGO_AUTO' => $auto ? '1' : '0',
		];
		if (Settings::get('PTTKARGO_CRON_TOKEN') === '') {
			$values['PTTKARGO_CRON_TOKEN'] = bin2hex(random_bytes(32));
		}
		foreach ($values as $key => $value) {
			if (!Settings::set($key, $value)) {
				return $this->result(false, 'PTT ayarları kaydedilemedi.');
			}
		}

		return $this->result(true, 'PTT Kargo ayarları kaydedildi.');
	}

	public function renderAdminDisplayHook(string $hook, array $context = []): ?string
	{
		$idOrder = (int) ($context['id_order'] ?? 0);
		if ($hook !== 'admin_order_detail' || $idOrder <= 0) {
			return null;
		}

		$row = $this->ensureSchema() ? $this->getShipment($idOrder) : null;
		$flash = $_SESSION['pttkargo_flash'][$idOrder] ?? null;
		unset($_SESSION['pttkargo_flash'][$idOrder]);

		return $this->renderAdminTemplate('admin_order_detail', [
			'pttOrderId' => $idOrder,
			'pttOrderAction' => $this->apiUrl('order'),
			'pttOrderFlash' => $flash,
			'pttReady' => $this->isConfigured() && class_exists(SoapClient::class),
			'pttShipment' => $row,
			'pttConfigUrl' => Admin::url($this->getAdminSlug()),
			'pttPrintUrl' => Admin::url('order-print?id=' . $idOrder . '&auto=1'),
			'pttTrackingSaved' => $row !== null && (string) ($context['order']['tracking_number'] ?? '') === $row['barcode'],
		]) ?: null;
	}

	public function createShipment(int $idOrder): array
	{
		if ($idOrder <= 0 || !$this->isConfigured() || !class_exists(SoapClient::class) || !$this->ensureSchema()) {
			return $this->result(false, 'PTT ayarlarını, PHP SOAP eklentisini ve sipariş numarasını kontrol edin.');
		}

		return $this->withLock('order_' . $idOrder, function () use ($idOrder): array {
			$order = Order::getByIdAdmin($idOrder);
			if (!$order || in_array((int) $order['status'], [Order::STATUS_CANCELLED, Order::STATUS_RETURNED, Order::STATUS_RETURN_PENDING], true)) {
				return $this->result(false, 'Bu sipariş gönderime uygun değil.');
			}

			$shipment = $this->getShipment($idOrder);
			$existingTracking = trim((string) ($order['tracking_number'] ?? ''));
			if ($existingTracking !== '' && $existingTracking !== ($shipment['barcode'] ?? null)) {
				return $this->result(false, 'Siparişte farklı bir kargo takip numarası var.');
			}
			if (!empty($shipment['accepted'])) {
				return $this->saveOrderTracking($idOrder, $shipment['barcode']);
			}

			$recipient = [
				'aliciAdi' => trim((string) ($order['customer_name'] ?? '')),
				'aliciTel' => preg_replace('/[^0-9]/', '', (string) ($order['customer_phone'] ?? '')),
				'aliciEmail' => trim((string) ($order['customer_email'] ?? '')),
				'aliciIlAdi' => trim((string) ($order['address_city'] ?? '')),
				'aliciIlceAdi' => trim((string) ($order['address_district'] ?? '')),
				'aAdres' => trim((string) ($order['address_text'] ?? '')),
			];
			foreach (['aliciAdi', 'aliciTel', 'aliciIlAdi', 'aliciIlceAdi', 'aAdres'] as $key) {
				if ($recipient[$key] === '') {
					return $this->result(false, 'Gönderim için alıcı adı, telefon, il, ilçe ve adres gerekli.');
				}
			}
			if ($shipment === null) {
				$reservation = $this->reserveBarcode($idOrder);
				if (!$reservation['success']) {
					return $reservation;
				}
				$shipment = ['barcode' => $reservation['barcode']];
			}
			$barcode = $shipment['barcode'];
			try {
				$this->soap()->create($recipient, $barcode, $this->defaultWeight(), $this->defaultDesi());
			} catch (RuntimeException $failure) {
				$this->updateShipment($idOrder, ['last_error' => $failure->getMessage()]);
				return $this->result(false, $failure->getMessage());
			}

			if (!$this->updateShipment($idOrder, ['accepted' => 1, 'last_error' => '', 'status_text' => 'PTT’ye iletildi'])) {
				return $this->result(false, 'PTT gönderiyi kabul etti ancak yerel kayıt güncellenemedi. Barkod: ' . $barcode);
			}
			return $this->saveOrderTracking($idOrder, $barcode);
		});
	}

	public function refreshShipment(int $idOrder): array
	{
		if ($idOrder <= 0 || !$this->isConfigured() || !$this->ensureSchema()) {
			return $this->result(false, 'PTT ayarları veya sipariş numarası geçersiz.');
		}
		return $this->withLock('order_' . $idOrder, function () use ($idOrder): array {
			$shipment = $this->getShipment($idOrder);
			if (empty($shipment['accepted'])) {
				return $this->result(false, 'PTT’ye iletilmiş gönderi bulunamadı.');
			}
			$update = ['checked_at' => date('Y-m-d H:i:s')];
			try {
				$status = $this->soap()->status($shipment['barcode']);
			} catch (RuntimeException $failure) {
				$this->updateShipment($idOrder, $update + ['last_error' => $failure->getMessage()]);
				return $this->result(false, $failure->getMessage());
			}

			$status = mb_substr($status, 0, 255);
			$delivered = $status === 'Teslim Edildi';
			$shipped = in_array($status, ['Kabul Edildi', 'Torbaya Eklendi', 'Gönderinin Geliş Kaydı Yapıldı'], true);
			$order = Order::getByIdAdmin($idOrder);
			$current = (int) ($order['status'] ?? 0);
			if ($order && ($order['tracking_number'] ?? '') === $shipment['barcode']
				&& in_array($current, [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_SHIPPED], true)) {
				$newStatus = $delivered ? Order::STATUS_DELIVERED : ($shipped ? Order::STATUS_SHIPPED : $current);
				if ($newStatus !== $current && empty(Order::updateStatus($idOrder, $newStatus)['success'])) {
					$error = 'PTT durumu alındı ancak sipariş durumu kaydedilemedi.';
					$this->updateShipment($idOrder, $update + ['status_text' => $status, 'last_error' => $error]);
					return $this->result(false, $error);
				}
			}

			if (!$this->updateShipment($idOrder, $update + [
				'status_text' => $status,
				'delivered' => $delivered || !empty($shipment['delivered']) ? 1 : 0,
				'last_error' => '',
			])) {
				return $this->result(false, 'PTT gönderi durumu kaydedilemedi.');
			}
			return $this->result(true, $status);
		});
	}

	public function refreshPendingShipments(): array
	{
		if (!$this->isConfigured() || !class_exists(SoapClient::class) || !$this->ensureSchema()) {
			return $this->result(false, 'PTT Kargo sorgulama ayarları eksik.');
		}
		return $this->withLock('cron', function (): array {
			$rows = DB::execute(
				'SELECT s.id_order FROM pttkargo_shipments s INNER JOIN orders o ON o.id_order = s.id_order
				 WHERE s.accepted = 1 AND s.delivered = 0 ORDER BY s.checked_at, s.id_order LIMIT 5'
			);
			if (!is_array($rows)) {
				return $this->result(false, 'PTT gönderileri okunamadı.');
			}
			$updated = 0;
			foreach ($rows as $row) {
				if ($this->refreshShipment((int) $row['id_order'])['success']) {
					$updated++;
				}
			}
			return ['success' => $updated === count($rows), 'checked' => count($rows), 'updated' => $updated];
		});
	}

	private function reserveBarcode(int $idOrder): array
	{
		return $this->withLock('barcode', function () use ($idOrder): array {
			$start = (string) Settings::get('PTTKARGO_BARCODE_START');
			$end = (string) Settings::get('PTTKARGO_BARCODE_END');
			$rows = DB::execute(
				'SELECT MAX(CAST(barcode AS DECIMAL(65,0))) + 1 AS next_barcode FROM pttkargo_shipments
				 WHERE CAST(barcode AS DECIMAL(65,0)) BETWEEN CAST(? AS DECIMAL(65,0)) AND CAST(? AS DECIMAL(65,0))',
				[$start, $end]
			);
			if (!is_array($rows)) {
				return $this->result(false, 'PTT barkod sırası okunamadı.');
			}
			$next = $rows[0]['next_barcode'] ?? $start;
			$barcode = str_pad((string) $next, strlen($start), '0', STR_PAD_LEFT);
			if ($this->compareBarcodes($barcode, $end) > 0) {
				return $this->result(false, 'PTT barkod aralığı tükendi.');
			}
			if (DB::execute('INSERT INTO pttkargo_shipments (id_order, barcode) VALUES (?, ?)', [$idOrder, $barcode]) === false) {
				return $this->result(false, 'PTT barkodu ayrılıp kaydedilemedi.');
			}
			return ['success' => true, 'barcode' => $barcode];
		});
	}

	private function withLock(string $key, callable $action): array
	{
		$lock = 'fshop_ptt_' . substr(hash('sha256', _DB_NAME_ . ':' . $key), 0, 48);
		if ((int) DB::getValue('SELECT GET_LOCK(?, 1)', [$lock]) !== 1) {
			return $this->result(false, 'Başka bir PTT işlemi devam ediyor. Tekrar deneyin.');
		}
		try {
			return $action();
		} finally {
			DB::getValue('SELECT RELEASE_LOCK(?)', [$lock]);
		}
	}

	private function saveOrderTracking(int $idOrder, string $barcode): array
	{
		$carrier = $this->configuredCarrier();
		$name = (string) ($carrier['name'] ?? 'PTT Kargo');
		$saved = DB::execute(
			"UPDATE orders SET tracking_number = ?, cargo_company = ? WHERE id_order = ? AND (tracking_number = '' OR tracking_number = ?)",
			[$barcode, mb_substr($name, 0, 64), $idOrder, $barcode]
		);
		if ($saved === false || (string) DB::getValue('SELECT tracking_number FROM orders WHERE id_order = ?', [$idOrder]) !== $barcode) {
			return $this->result(false, 'PTT gönderisi var ancak barkod siparişe yazılamadı.');
		}
		return $this->result(true, 'PTT gönderisi hazır. Barkod: ' . $barcode);
	}

	private function getShipment(int $idOrder): ?array
	{
		return DB::getRowSafe('pttkargo_shipments', 'id_order = ?', [$idOrder]) ?: null;
	}

	private function updateShipment(int $idOrder, array $data): bool
	{
		return DB::update('pttkargo_shipments', $data, 'id_order = :id', ['id' => $idOrder]) !== false;
	}

	private function ensureSchema(): bool
	{
		if (!$this->schemaReady) {
			$width = (int) DB::getValue(
				'SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
				 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
				['pttkargo_shipments', 'barcode']
			);
			if ($width === 0) {
				$this->schemaReady = $this->install();
			} else {
				$this->schemaReady = $width >= 64
					|| DB::execute('ALTER TABLE pttkargo_shipments MODIFY COLUMN barcode VARCHAR(64) NOT NULL') !== false;
			}
		}
		return $this->schemaReady;
	}

	private function validBarcodeRange(string $start, string $end): bool
	{
		return preg_match('/^[0-9]{1,64}$/D', $start) && preg_match('/^[0-9]{1,64}$/D', $end)
			&& ltrim($start, '0') !== '' && $this->compareBarcodes($start, $end) <= 0;
	}

	private function compareBarcodes(string $left, string $right): int
	{
		$left = ltrim($left, '0');
		$right = ltrim($right, '0');

		return (strlen($left) <=> strlen($right)) ?: strcmp($left, $right);
	}

	private function isConfigured(): bool
	{
		return Settings::get('PTTKARGO_ACCOUNT') !== '' && Settings::get('PTTKARGO_PASSWORD') !== ''
			&& $this->validBarcodeRange((string) Settings::get('PTTKARGO_BARCODE_START'), (string) Settings::get('PTTKARGO_BARCODE_END'));
	}

	private function configuredCarrier(): ?array
	{
		$id = (int) Settings::get('PTTKARGO_CARRIER');
		return $id > 0 ? Cargo::getById($id) : null;
	}

	private function defaultWeight(): int
	{
		return max(1, (int) (Settings::get('PTTKARGO_WEIGHT') ?: 100));
	}

	private function defaultDesi(): int
	{
		return max(1, (int) (Settings::get('PTTKARGO_DESI') ?: 1));
	}

	private function soap(): \FShopPtt\PttSoapClient
	{
		if ($this->client === null) {
			$this->client = new \FShopPtt\PttSoapClient((string) Settings::get('PTTKARGO_ACCOUNT'), (string) Settings::get('PTTKARGO_PASSWORD'));
		}
		return $this->client;
	}

	private function apiUrl(string $action): string
	{
		return rtrim((string) $GLOBALS['domain'], '/') . '/api/module.php?m=pttkargo&action=' . $action;
	}

	private function result(bool $success, string $message): array
	{
		return ['success' => $success, 'message' => $message];
	}
}
