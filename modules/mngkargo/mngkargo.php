<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/ModuleBase.php';
require_once __DIR__ . '/lib/MngSoapClient.php';

class MngKargoModule extends ModuleBase
{
	public string $name = 'mngkargo';
	public string $title = 'MNG Kargo · DHL eCommerce';
	public string $version = '1.0.0';
	public string $description = 'MNG SOAP ile gönderi oluşturur, barkod yazdırır ve takip bilgilerini günceller.';
	public string $author = 'FShop';
	public array $integration = [
		'category' => 'cargo',
		'icon' => 'truck',
		'capabilities' => ['Gönderi oluşturma', 'Kapıda ödeme', 'Kargo etiketi', 'Gönderi takibi'],
	];
	public array $displayHooks = ['admin_order_detail' => 'MNG Kargo gönderi işlemleri'];
	public array $defaultDisplayHooks = ['admin_order_detail'];
	public array $apiActions = ['order' => 'api/order.php', 'label' => 'api/label.php', 'cron' => 'api/cron.php'];

	public function install(): bool
	{
		return $this->runSqlFile('install.sql');
	}

	public function uninstall(): bool
	{
		return true;
	}

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		$flash = null;
		if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['saveMngSettings'])) {
			$token = $_POST['token'] ?? null;
			$flash = is_string($token) && !empty($adminToken) && hash_equals($adminToken, $token)
				? $this->saveSettings()
				: $this->result(false, 'Geçersiz istek.');
		}
		$cronToken = (string) Settings::get('MNGKARGO_CRON_TOKEN');
		$smarty->assign([
			'mngFlash' => $flash,
			'mngUsername' => Settings::get('MNGKARGO_USERNAME'),
			'mngHasPassword' => Settings::get('MNGKARGO_PASSWORD') !== '',
			'mngCarrier' => (int) Settings::get('MNGKARGO_CARRIER'),
			'mngCarriers' => Cargo::getList(true),
			'mngCodFee' => (string) (Settings::get('MNGKARGO_COD_FEE') ?: '0'),
			'mngAvailable' => $this->isTransportAvailable(),
			'mngCronUrl' => $cronToken !== '' ? $this->apiUrl('cron') . '&token=' . rawurlencode($cronToken) : '',
		]);
	}

	private function saveSettings(): array
	{
		$username = $_POST['username'] ?? '';
		$password = $_POST['password'] ?? '';
		$fee = $this->decimal($_POST['cod_fee'] ?? null, 999999.99);
		$carrierId = (int) ($_POST['carrier'] ?? 0);
		if (!is_string($username) || !is_string($password) || trim($username) === '' || $fee === null
			|| ($carrierId !== 0 && !Cargo::getById($carrierId))) {
			return $this->result(false, 'SOAP kullanıcı adını, kargo firmasını ve kapıda ödeme ek ücretini kontrol edin.');
		}
		$password = $password !== '' ? $password : (string) Settings::get('MNGKARGO_PASSWORD');
		if ($password === '') {
			return $this->result(false, 'SOAP parolasını girin.');
		}

		$values = [
			'MNGKARGO_USERNAME' => trim($username), 'MNGKARGO_PASSWORD' => $password,
			'MNGKARGO_CARRIER' => (string) $carrierId, 'MNGKARGO_COD_FEE' => (string) $fee,
		];
		if (Settings::get('MNGKARGO_CRON_TOKEN') === '') {
			$values['MNGKARGO_CRON_TOKEN'] = bin2hex(random_bytes(32));
		}
		foreach ($values as $key => $value) {
			if (!Settings::set($key, $value)) {
				return $this->result(false, 'MNG ayarları kaydedilemedi.');
			}
		}
		return $this->result(true, 'MNG ayarları kaydedildi.');
	}

	public function renderAdminDisplayHook(string $hook, array $context = []): ?string
	{
		$idOrder = (int) ($context['id_order'] ?? 0);
		if ($hook !== 'admin_order_detail' || $idOrder <= 0) {
			return null;
		}

		$order = $context['order'] ?? [];
		$flash = $_SESSION['mngkargo_flash'][$idOrder] ?? null;
		unset($_SESSION['mngkargo_flash'][$idOrder]);

		return $this->renderAdminTemplate('admin_order_detail', [
			'mngOrderId' => $idOrder,
			'mngOrderUrl' => $this->apiUrl('order'),
			'mngOrderFlash' => $flash,
			'mngConfigUrl' => Admin::url($this->getAdminSlug()),
			'mngLabelUrl' => $this->apiUrl('label') . '&id_order=' . $idOrder,
			'mngReady' => $this->configured(),
			'mngShipment' => $this->getShipment($idOrder),
			'mngCodDefault' => number_format((float) ($order['total'] ?? 0) + (float) Settings::get('MNGKARGO_COD_FEE'), 2, '.', ''),
		]) ?: null;
	}

	public function createShipment(int $idOrder, array $input): array
	{
		if ($idOrder <= 0 || !$this->configured()) {
			return $this->result(false, 'MNG SOAP ayarlarını kontrol edin.');
		}
		return $this->withLock('order_' . $idOrder, function () use ($idOrder, $input): array {
			$order = Order::getByIdAdmin($idOrder);
			if (!$order || in_array((int) $order['status'], [Order::STATUS_CANCELLED, Order::STATUS_RETURNED, Order::STATUS_RETURN_PENDING], true)) {
				return $this->result(false, 'Bu sipariş gönderime uygun değil.');
			}
			$shipment = $this->getShipment($idOrder);
			$existingTracking = trim((string) ($order['tracking_number'] ?? ''));
			if ($existingTracking !== '' && $existingTracking !== ($shipment['tracking_number'] ?? null)) {
				return $this->result(false, 'Siparişte farklı bir kargo takip numarası var.');
			}
			if (!empty($shipment['confirmed'])) {
				return $this->result(true, 'MNG gönderisi zaten kayıtlı.');
			}
			foreach (['customer_name', 'customer_phone', 'address_city', 'address_district', 'address_text'] as $key) {
				if (trim((string) ($order[$key] ?? '')) === '') {
					return $this->result(false, 'Gönderim için alıcı adı, telefon, il, ilçe ve adres gerekli.');
				}
			}

			$client = $this->client();
			try {
				if ($shipment === null) {
					$shipment = $this->reserveShipment($idOrder, $input);
					if ($shipment === null) {
						return $this->result(false, 'Paket ölçülerini, ağırlığı ve kapıda ödeme tutarını kontrol edin. Gönderi kaydı oluşturulamadı.');
					}
				} else {
					$found = $client->find($shipment['reference']);
					if ($found !== null) {
						return $this->applyTracking($idOrder, $shipment, $found);
					}
				}

				$content = (string) DB::getValue('SELECT product_name FROM order_detail WHERE id_order = ? ORDER BY id_order_detail LIMIT 1', [$idOrder]);
				$client->create($order, $shipment, $content !== '' ? $content : 'Mağaza siparişi');
				return $this->queryTracking($idOrder, $shipment, $client);
			} catch (RuntimeException $failure) {
				return $this->result(false, $failure->getMessage());
			}
		});
	}

	private function reserveShipment(int $idOrder, array $input): ?array
	{
		$data = [];
		foreach (['width', 'height', 'depth', 'weight'] as $field) {
			$value = $this->decimal($input[$field] ?? null, 999999.99);
			if ($value === null || $value <= 0) {
				return null;
			}
			$data[$field] = $value;
		}
		$cod = ($input['cod'] ?? null) === '1' ? $this->decimal($input['cod_amount'] ?? null, 9999999999.99) : 0.0;
		if ($cod === null || (($input['cod'] ?? null) === '1' && $cod <= 0)) {
			return null;
		}

		$reference = (string) $idOrder . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
		$saved = DB::execute(
			'INSERT INTO mngkargo_shipments (id_order, reference, width, height, depth, weight, cod_amount) VALUES (?, ?, ?, ?, ?, ?, ?)',
			[$idOrder, $reference, $data['width'], $data['height'], $data['depth'], $data['weight'], $cod]
		);
		return $saved !== false ? $data + ['reference' => $reference, 'cod_amount' => $cod] : null;
	}

	public function refreshShipment(int $idOrder): array
	{
		if ($idOrder <= 0 || !$this->configured()) {
			return $this->result(false, 'MNG SOAP ayarlarını kontrol edin.');
		}
		return $this->withLock('order_' . $idOrder, function () use ($idOrder): array {
			$shipment = $this->getShipment($idOrder);
			if (!$shipment) {
				return $this->result(false, 'MNG gönderi kaydı bulunamadı.');
			}
			return $this->queryTracking($idOrder, $shipment, $this->client());
		});
	}

	private function queryTracking(int $idOrder, array $shipment, \FShopMng\MngSoapClient $client): array
	{
		$this->updateShipment($idOrder, ['checked_at' => date('Y-m-d H:i:s')]);
		try {
			$found = $client->find($shipment['reference']);
		} catch (RuntimeException $failure) {
			return $this->result(false, $failure->getMessage());
		}
		return $found === null
			? $this->result(false, 'MNG bu referans için henüz gönderi döndürmedi. Durumu tekrar sorgulayın.')
			: $this->applyTracking($idOrder, $shipment, $found);
	}

	private function applyTracking(int $idOrder, array $shipment, array $found): array
	{
		$tracking = mb_substr($found['tracking'], 0, 64);
		$delivered = $found['code'] === 3 || $found['status'] === 'Gönderi Teslim Edildi';
		$shipped = $found['code'] === 2 || $found['status'] === 'Gönderi Yolda';
		$status = mb_substr($found['status'] ?: 'MNG gönderisi doğrulandı', 0, 255);
		if ($tracking !== '') {
			$order = Order::getByIdAdmin($idOrder);
			$currentTracking = trim((string) ($order['tracking_number'] ?? ''));
			if ($order && ($currentTracking === '' || $currentTracking === $tracking || $currentTracking === ($shipment['tracking_number'] ?? null))) {
				$data = [];
				if ($currentTracking !== $tracking) {
					$carrier = Cargo::getById((int) Settings::get('MNGKARGO_CARRIER'));
					$data = ['tracking_number' => $tracking, 'cargo_company' => $carrier['name'] ?? 'MNG Kargo'];
				}
				$current = (int) $order['status'];
				if (in_array($current, [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_SHIPPED], true)) {
					$next = $delivered ? Order::STATUS_DELIVERED : ($shipped ? Order::STATUS_SHIPPED : $current);
					if ($next !== $current) {
						$data['status'] = $next;
					}
				}
				if ($data !== [] && empty(Order::updateFromApi($idOrder, $data)['success'])) {
					return $this->result(false, 'MNG durumu alındı ancak sipariş güncellenemedi.');
				}
			}
		}

		if (!$this->updateShipment($idOrder, [
			'confirmed' => 1, 'delivered' => $delivered || !empty($shipment['delivered']) ? 1 : 0,
			'tracking_number' => $tracking !== '' ? $tracking : ($shipment['tracking_number'] ?? ''),
			'status_text' => $status, 'checked_at' => date('Y-m-d H:i:s'),
		])) {
			return $this->result(false, 'MNG gönderi bilgileri yerel kayda yazılamadı.');
		}
		return $this->result(true, $status);
	}

	public function refreshPendingShipments(): array
	{
		if (!$this->configured()) {
			return $this->result(false, 'MNG SOAP ayarlarını kontrol edin.');
		}
		return $this->withLock('cron', function (): array {
			$rows = DB::execute(
				'SELECT s.id_order FROM mngkargo_shipments s INNER JOIN orders o ON o.id_order = s.id_order
				 WHERE s.delivered = 0 ORDER BY s.checked_at, s.id_order LIMIT 5'
			);
			if (!is_array($rows)) {
				return $this->result(false, 'MNG gönderileri okunamadı.');
			}
			$updated = 0;
			foreach ($rows as $row) {
				$updated += $this->refreshShipment((int) $row['id_order'])['success'] ? 1 : 0;
			}
			return ['success' => $updated === count($rows), 'checked' => count($rows), 'updated' => $updated];
		});
	}

	public function renderLabel(int $idOrder): ?string
	{
		$shipment = $this->getShipment($idOrder);
		$order = $idOrder > 0 ? Order::getByIdAdmin($idOrder) : null;
		if (empty($shipment['confirmed']) || !$order) {
			return null;
		}
		require_once dirname(__DIR__, 2) . '/core/marketplace/Code128Barcode.php';

		return $this->renderAdminTemplate('label', [
			'mngLabelOrder' => $order,
			'mngLabelReference' => $shipment['reference'],
			'mngLabelBarcode' => \Marketplace\Code128Barcode::toSvg($shipment['reference']),
		]);
	}

	private function getShipment(int $idOrder): ?array
	{
		return DB::getRowSafe('mngkargo_shipments', 'id_order = ?', [$idOrder]) ?: null;
	}

	private function updateShipment(int $idOrder, array $changes): bool
	{
		return DB::update('mngkargo_shipments', $changes, 'id_order = :id', ['id' => $idOrder]) !== false;
	}

	private function withLock(string $key, callable $action): array
	{
		$lock = 'fshop_mng_' . substr(hash('sha256', _DB_NAME_ . ':' . $key), 0, 48);
		if ((int) DB::getValue('SELECT GET_LOCK(?, 1)', [$lock]) !== 1) {
			return $this->result(false, 'Başka bir MNG işlemi devam ediyor. Tekrar deneyin.');
		}
		try {
			return $action();
		} finally {
			DB::getValue('SELECT RELEASE_LOCK(?)', [$lock]);
		}
	}

	private function isTransportAvailable(): bool
	{
		return function_exists('curl_init') && function_exists('simplexml_load_string');
	}

	private function configured(): bool
	{
		return $this->isTransportAvailable() && Settings::get('MNGKARGO_USERNAME') !== '' && Settings::get('MNGKARGO_PASSWORD') !== '';
	}

	private function client(): \FShopMng\MngSoapClient
	{
		return new \FShopMng\MngSoapClient((string) Settings::get('MNGKARGO_USERNAME'), (string) Settings::get('MNGKARGO_PASSWORD'));
	}

	private function decimal($value, float $max): ?float
	{
		$value = is_string($value) ? str_replace(',', '.', trim($value)) : '';
		if (!preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/D', $value) || (float) $value > $max) {
			return null;
		}
		return (float) $value;
	}

	private function apiUrl(string $action): string
	{
		return rtrim((string) $GLOBALS['domain'], '/') . '/api/module.php?m=mngkargo&action=' . $action;
	}

	private function result(bool $success, string $message): array
	{
		return ['success' => $success, 'message' => $message];
	}
}
