<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/ModuleBase.php';
require_once __DIR__ . '/lib/Client.php';
require_once __DIR__ . '/lib/Invoice.php';
require_once __DIR__ . '/lib/InvoiceService.php';

class EdmModule extends ModuleBase
{
	public string $name = 'edm';
	public string $title = 'EDM e-Fatura';
	public string $description = 'Siparişten EDM e-Fatura oluşturma ve durum sorgulama';
	public string $author = 'FShop';
	public array $integration = ['category' => 'accounting', 'icon' => 'file-text', 'capabilities' => ['e-Fatura', 'e-Arşiv', 'Durum sorgulama']];
	public array $displayHooks = ['admin_order_detail' => 'EDM e-Fatura'];
	public array $defaultDisplayHooks = ['admin_order_detail'];

	private const FIELDS = [
		'USERNAME' => 'EDM kullanıcı adı', 'PASSWORD' => 'EDM şifresi',
		'NAME' => 'Gönderici adı veya unvanı', 'TAX_ID' => 'Gönderici VKN/TCKN',
		'TAX_OFFICE' => 'Vergi dairesi', 'ALIAS' => 'Gönderici birim etiketi (GB)',
		'ADDRESS' => 'Fatura adresi', 'CITY' => 'İl', 'DISTRICT' => 'İlçe',
		'SERVICE_VAT' => 'Kargo ve hediye paketi KDV oranı (%)',
	];

	public function install(): bool
	{
		return $this->runSqlFile('install.sql');
	}

	public function uninstall(): bool
	{
		return true;
	}

	public function renderAdminDisplayHook(string $hook, array $context = []): ?string
	{
		$id = (int) ($context['id_order'] ?? 0);
		if ($hook !== 'admin_order_detail' || $id < 1) {
			return null;
		}
		$flash = $_SESSION['edm_invoice_flash'][$id] ?? null;
		unset($_SESSION['edm_invoice_flash'][$id]);
		$order = $context['order'] ?? [];
		$invoice = Edm\InvoiceService::find($id);
		$archiveFields = $flash['archiveFields'] ?? [];
		$archiveOpen = trim((string) ($order['tax_number'] ?? '')) === '' || $archiveFields !== [];
		if (!$invoice || $invoice['status'] === 'rejected') {
			$archiveFields += Edm\InvoiceService::archiveDefaults($order);
		}
		return $this->renderAdminTemplate('admin_order_detail', [
			'edmOrderId' => $id,
			'edmArchiveOpen' => $archiveOpen,
			'edmArchiveFields' => $archiveFields,
			'edmInvoice' => $invoice,
			'edmMode' => Edm\InvoiceService::environment(),
			'edmUrl' => Admin::url($this->getAdminSlug()),
			'edmToken' => $GLOBALS['adminToken'] ?? '',
			'edmFlash' => $flash,
		]);
	}

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		$flash = null;
		$action = $_POST['edmAction'] ?? '';
		if (in_array($action, ['save', 'test', 'send', 'status'], true)) {
			$token = $_POST['token'] ?? null;
			$id = (int) ($_POST['id_order'] ?? 0);
			$archiveFields = is_array($_POST['edm_archive'] ?? null) ? $_POST['edm_archive'] : [];
			try {
				if (!is_string($token) || empty($adminToken) || !hash_equals($adminToken, $token)) {
					throw new RuntimeException('Geçersiz istek.');
				}
				if ($action === 'save') {
					$message = $this->saveSettings();
				} elseif ($action === 'test') {
					$message = Edm\InvoiceService::test();
				} elseif ($id < 1) {
					throw new RuntimeException('Sipariş kimliği gerekli.');
				} elseif ($action === 'status') {
					$message = Edm\InvoiceService::refresh($id);
				} else {
					if (Edm\InvoiceService::environment() === 'live' && ($_POST['confirm_live'] ?? '') !== '1') {
						throw new RuntimeException('Canlı gönderimi onaylayın.');
					}
					$message = Edm\InvoiceService::send($id, $archiveFields);
				}
				$flash = ['ok' => true, 'message' => $message];
			} catch (Throwable $e) {
				$flash = ['ok' => false, 'message' => Edm\InvoiceService::error($e)];
			}
			if ($id > 0 && in_array($action, ['send', 'status'], true)) {
				if (!$flash['ok'] && $action === 'send') {
					foreach (['payment', 'payment_date', 'ship_date', 'carrier_name', 'carrier_tax_id', 'payment_provider'] as $key) {
						if (is_string($archiveFields[$key] ?? null)) {
							$flash['archiveFields'][$key] = mb_substr($archiveFields[$key], 0, 120);
						}
					}
				}
				$_SESSION['edm_invoice_flash'][$id] = $flash;
				header('Location: ' . Admin::url('order?id=' . $id), true, 303);
				exit;
			}
		}

		$fields = [];
		foreach (self::FIELDS as $key => $label) {
			$secret = $key === 'PASSWORD';
			$value = (string) Settings::get('EDM_' . $key);
			$fields[] = ['key' => $key, 'label' => $label, 'value' => $secret ? '' : $value, 'secret' => $secret, 'stored' => $secret && $value !== ''];
		}
		$smarty->assign([
			'edmFields' => $fields,
			'edmMode' => Edm\InvoiceService::environment(),
			'edmFlash' => $flash,
			'edmSoapAvailable' => class_exists(SoapClient::class) && class_exists(DOMDocument::class),
		]);
	}

	private function saveSettings(): string
	{
		$environment = $_POST['edm_environment'] ?? '';
		if (!in_array($environment, ['test', 'live'], true)) {
			throw new RuntimeException('Geçerli bir EDM ortamı seçin.');
		}
		$values = ['EDM_ENVIRONMENT' => $environment];
		foreach (self::FIELDS as $key => $label) {
			$value = $_POST[$key] ?? '';
			if (!is_string($value)) {
				throw new RuntimeException('Geçersiz alan: ' . $label);
			}
			if ($key === 'PASSWORD' && $value === '') {
				continue;
			}
			$values['EDM_' . $key] = trim($value);
		}
		foreach ($values as $key => $value) {
			if (!Settings::set($key, $value)) {
				throw new RuntimeException('EDM ayarları kaydedilemedi.');
			}
		}
		return 'EDM ayarları kaydedildi.';
	}
}