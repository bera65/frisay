<?php

	if (!defined('IN_ADMIN')) {

		exit;

	}

	if (Tools::getValue('ajax') === 'product-search') {

		header('Content-Type: application/json; charset=utf-8');

		$token = (string) Tools::getValue('token');

		if (!hash_equals((string) $adminToken, $token)) {

			echo json_encode(['success' => false, 'message' => adminT('Invalid request')]);

			exit;

		}

		$q = trim((string) Tools::getValue('q', ''));

		$sql = 'SELECT id_product, product_name, price FROM products WHERE active = 1';

		$params = [];

		if ($q !== '') {

			$sql .= ' AND (product_name LIKE ? OR stock_code LIKE ? OR CAST(id_product AS CHAR) = ?)';

			$like = '%' . $q . '%';

			$params = [$like, $like, $q];

		}

		$sql .= ' ORDER BY product_name ASC LIMIT 40';

		$rows = DB::execute($sql, $params) ?: [];

		$items = [];

		foreach ($rows as $row) {

			$product = Product::getById((int) $row['id_product']);

			if (!$product || empty($product['in_stock'])) {

				continue;

			}

			$items[] = [

				'id_product' => (int) $product['id_product'],

				'product_name' => (string) $product['product_name'],

				'price_formatted' => (string) ($product['price_formatted'] ?? Tools::displayPrice((float) $row['price'])),

			];

			if (count($items) >= 20) {

				break;

			}

		}

		echo json_encode(['success' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);

		exit;

	}



	$flash = '';

	$flashType = 'info';

	$editableKeys = Settings::getEditableKeys();

	$settingsTab = (string) Tools::getValue('tab', 'overview');

	$allowedTabs = ['overview', 'general', 'contact', 'email', 'orders', 'returns', 'payment', 'debug'];



	if (!in_array($settingsTab, $allowedTabs, true)) {

		$settingsTab = 'general';

	}



	$values = Settings::getAllForAdmin();

	$mailHeaderStored = trim((string) ($values['MAIL_HEADER'] ?? ''));

	$mailFooterStored = trim((string) ($values['MAIL_FOOTER'] ?? ''));

	$values['MAIL_HEADER'] = $mailHeaderStored !== '' ? $values['MAIL_HEADER'] : Mail::getDefaultEmailHeader();

	$values['MAIL_FOOTER'] = $mailFooterStored !== '' ? $values['MAIL_FOOTER'] : Mail::getDefaultEmailFooter();

	$maintenanceStored = trim((string) ($values['SHOP_MAINTENANCE_MESSAGE'] ?? ''));

	$values['SHOP_MAINTENANCE_MESSAGE'] = $maintenanceStored !== ''

		? $values['SHOP_MAINTENANCE_MESSAGE']

		: StoreStatus::getDefaultMaintenanceMessage();

	$mailConfigured = Mail::isConfigured();

	$usesSmtp = Mail::usesSmtp();



	if (Tools::isSubmit('saveSettings')) {

		$postToken = (string) Tools::getValue('token');

		$settingsTab = (string) Tools::getValue('settings_tab', $settingsTab);



		if (!in_array($settingsTab, $allowedTabs, true)) {

			$settingsTab = 'general';

		}



		if (!hash_equals($adminToken, $postToken)) {

			$flash = adminT('Invalid request');

			$flashType = 'danger';

		} else {

			$ok = true;



			$tabGroups = [

				'general' => ['general'],

				'contact' => ['contact'],

				'email' => ['mail', 'smtp', 'mail_template'],

				'orders' => ['orders'],

				'returns' => ['returns'],

				'payment' => ['payment'],
				'debug' => [],

			];

			$activeGroups = $tabGroups[$settingsTab] ?? [];



			if ($settingsTab === 'debug') {
				$result = Performance::saveDebugMode((string) Tools::getValue('perf_debug_mode', 'env'));
				$ok = !empty($result['success']);
			}

			foreach ($editableKeys as $key => $keyMeta) {

				$keyGroup = (string) ($keyMeta['group'] ?? '');

				if ($settingsTab === 'debug' || ($activeGroups !== [] && !in_array($keyGroup, $activeGroups, true))) {

					continue;

				}

				if ($key === 'SMTP_PASS' && trim((string) Tools::getValue('SMTP_PASS')) === '') {

					continue;

				}



				$fieldType = (string) ($editableKeys[$key]['type'] ?? 'text');



				if ($fieldType === 'html') {

					$value = (string) Tools::getValue($key);

				} elseif ($fieldType === 'checkbox') {

					$value = Tools::getValue($key) ? '1' : '0';

				} else {

					$value = trim((string) Tools::getValue($key));

				}



				if ($key === 'ORDER_REF_PREFIX') {

					$value = Order::sanitizeReferencePrefix($value);

				} elseif ($key === 'ORDER_REF_SUFFIX_MODE') {

					$modes = array_keys(Order::getReferenceSuffixModes());

					if (!in_array(strtolower($value), $modes, true)) {

						$value = 'sequential';

					}

				} elseif ($key === 'ORDER_REF_PAD') {

					$value = (string) max(3, min(10, (int) $value ?: 5));

				} elseif ($key === 'GIFT_WRAP_FEE') {

					$value = (string) max(0, round((float) str_replace(',', '.', $value), 2));

				} elseif ($key === 'SHOP_CURRENCY') {

					if (!in_array(strtolower($value), Currency::getAvailable(), true)) {

						$value = Currency::getShopCurrency();

					}

				} elseif ($key === 'DEFAULT_LANG') {

					if (!in_array(strtolower($value), Lang::getAvailable(), true)) {

						$value = Lang::getDefault();

					}

				} elseif ($key === 'PRICE_AUDIENCE') {

					$value = $value === 'members' ? 'members' : 'all';

				} elseif ($key === 'CONTACT_MAP_EMBED') {

					$value = Contact::sanitizeMapUrl($value);

				} elseif ($key === 'ORDER_SUCCESS_NOTE') {

					$value = trim(strip_tags($value));

					if (function_exists('mb_substr')) {

						$value = mb_substr($value, 0, 500);

					} else {

						$value = substr($value, 0, 500);

					}

				} elseif ($key === 'MAIL_HEADER' && $value === Mail::getDefaultEmailHeader()) {

					$value = '';

				} elseif ($key === 'MAIL_FOOTER' && $value === Mail::getDefaultEmailFooter()) {

					$value = '';

				} elseif ($key === 'SHOP_MAINTENANCE_MESSAGE' && $value === StoreStatus::getDefaultMaintenanceMessage()) {

					$value = '';

				} elseif ($key === 'DEFAULT_PAYMENT_METHOD') {

					$paymentMethods = Module::getPaymentMethods();

					$validIds = [];

					foreach ($paymentMethods as $methodRow) {

						$id = (string) ($methodRow['id'] ?? '');

						if ($id !== '') {

							$validIds[$id] = true;

						}

					}

					if ($value !== '' && $validIds !== [] && empty($validIds[$value])) {

						$value = '';

					}

				} elseif ($key === 'DEFAULT_CARGO_ID' || $key === 'CARGO_DAY') {

					if ($key === 'CARGO_DAY' && !isset($_POST['CARGO_DAY'])) {
						continue;
					}

					$value = (string) max(0, (int) $value);

				} elseif ($key === 'SANA_OZEL_PRODUCT_IDS') {

					$ids = [];

					foreach (preg_split('/[,\s]+/', $value) ?: [] as $id) {

						$id = (int) $id;

						if ($id > 0) {

							$ids[$id] = $id;

						}

					}

					$value = implode(',', array_slice(array_values($ids), 0, 12));

				}



				if (!Settings::set($key, $value)) {

					$ok = false;

				} elseif ($key === 'CARGO_DAY' && $value !== (string) $values['CARGO_DAY']) {
					Performance::clearPageCache();
				}

			}



			if ($ok) {

				if (class_exists('Cargo')) {

					$cargoId = (int) Settings::get('DEFAULT_CARGO_ID');

					if ($cargoId > 0) {

						Cargo::setDefaultId($cargoId);

					}

				}

				header('Location: ' . Admin::url('settings') . '?tab=' . rawurlencode($settingsTab) . '&saved=1');

				exit;

			}



			$flash = adminT('Some settings could not be saved');

			$flashType = 'danger';

			$values = Settings::getAllForAdmin();

			$mailHeaderStored = trim((string) ($values['MAIL_HEADER'] ?? ''));

			$mailFooterStored = trim((string) ($values['MAIL_FOOTER'] ?? ''));

			$values['MAIL_HEADER'] = $mailHeaderStored !== '' ? $values['MAIL_HEADER'] : Mail::getDefaultEmailHeader();

			$values['MAIL_FOOTER'] = $mailFooterStored !== '' ? $values['MAIL_FOOTER'] : Mail::getDefaultEmailFooter();

			$maintenanceStored = trim((string) ($values['SHOP_MAINTENANCE_MESSAGE'] ?? ''));

			$values['SHOP_MAINTENANCE_MESSAGE'] = $maintenanceStored !== ''

				? $values['SHOP_MAINTENANCE_MESSAGE']

				: StoreStatus::getDefaultMaintenanceMessage();

			$mailConfigured = Mail::isConfigured();

			$usesSmtp = Mail::usesSmtp();

		}

	}



	if (Tools::getValue('saved') === '1' && $flash === '') {

		$flash = adminT('Settings saved');

		$flashType = 'success';

	}



	if (Tools::isSubmit('testMail')) {

		$postToken = (string) Tools::getValue('token');



		if (!hash_equals($adminToken, $postToken)) {

			$flash = adminT('Invalid request');

			$flashType = 'danger';

		} elseif (!$mailConfigured) {

			$flash = $usesSmtp

				? adminT('Complete SMTP settings. Enter server, user and password.')

				: adminT('Enter contact or sender email for PHP mail().');

			$flashType = 'danger';

		} else {

			$testTo = trim((string) Tools::getValue('test_email'));

			if ($testTo === '') {

				$testTo = Settings::get('SMTP_FROM_EMAIL') ?: Settings::get('SMTP_USER') ?: Settings::get('CONTACT_EMAIL');

			}



			$driverLabel = $usesSmtp ? 'SMTP' : 'PHP mail()';



			if ($testTo === '' || !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {

				$flash = adminT('Enter a valid email address for the test');

				$flashType = 'danger';

			} elseif (Mail::sendSample($testTo, (string) Tools::getValue('test_mail_type', 'layout'))) {

				$flash = adminT('Test email sent') . ' (' . $driverLabel . '): ' . $testTo;

				$flashType = 'success';

			} else {

				$error = Mail::getLastError();

				$flash = adminT('Test email could not be sent') . ' (' . $driverLabel . ')' . ($error !== '' ? ': ' . $error : '');

				$flashType = 'danger';

			}

		}

	}



	if (Tools::isSubmit('saveWebApi') || Tools::isSubmit('regenWebApiKey')) {

		$flash = adminT('Web API management moved: Admin → API menu');

		$flashType = 'info';

	}



	if ((int) ($values['DEFAULT_CARGO_ID'] ?? 0) <= 0 && class_exists('Cargo')) {

		$defaultCargo = Cargo::getDefault();

		if ($defaultCargo) {

			$values['DEFAULT_CARGO_ID'] = (string) (int) $defaultCargo['id_cargo'];

		}

	}

	if (trim((string) ($values['DEFAULT_PAYMENT_METHOD'] ?? '')) === '') {

		$values['DEFAULT_PAYMENT_METHOD'] = Order::resolveDefaultPaymentMethod();

	}

	$values['SHOP_CURRENCY'] = Currency::getShopCurrency();
	$values['DEFAULT_LANG'] = Lang::getDefault();
	$currencyOptions = [];
	foreach (Currency::getAvailable() as $currencyCode) {
		$currencyOptions[] = [
			'code' => $currencyCode,
			'label' => Currency::label($currencyCode),
			'symbol' => Currency::symbol($currencyCode),
		];
	}
	$languageOptions = [];
	foreach (Lang::getAvailable() as $languageCode) {
		$languageOptions[] = [
			'code' => $languageCode,
			'label' => Lang::label($languageCode),
		];
	}

	$settingsCatalog = [
		['title' => adminT('Store & appearance'), 'description' => adminT('Store identity, visibility, prices and gift wrap.'), 'icon' => 'store', 'url' => Admin::url('settings?tab=general'), 'tone' => 'blue'],
		['title' => adminT('Contact'), 'description' => adminT('Contact details, address and social links.'), 'icon' => 'contact', 'url' => Admin::url('settings?tab=contact'), 'tone' => 'teal'],
		['title' => adminT('Email'), 'description' => adminT('Email delivery, sender details and template layout.'), 'icon' => 'mail', 'url' => Admin::url('settings?tab=email'), 'tone' => 'cyan'],
		['title' => adminT('Orders'), 'description' => adminT('Order number rules and checkout success note.'), 'icon' => 'receipt-text', 'url' => Admin::url('settings?tab=orders'), 'tone' => 'orange'],
		['title' => adminT('Returns'), 'description' => adminT('Set the period in which customers can request returns.'), 'icon' => 'undo-2', 'url' => Admin::url('settings?tab=returns'), 'tone' => 'pink'],
		['title' => adminT('Payment'), 'description' => adminT('Default payment method, carrier and cart recommendations.'), 'icon' => 'credit-card', 'url' => Admin::url('settings?tab=payment'), 'tone' => 'violet'],
		['title' => adminT('Shipping'), 'description' => adminT('Manage shipping companies, fees and delivery rules.'), 'icon' => 'truck', 'url' => Admin::url('cargos'), 'tone' => 'cyan'],
		['title' => adminT('Languages'), 'description' => adminT('Manage storefront languages and translations.'), 'icon' => 'languages', 'url' => Admin::url('languages'), 'tone' => 'green'],
		['title' => adminT('Exchange rates and currencies'), 'description' => adminT('View exchange rates and manage store currencies.'), 'icon' => 'coins', 'url' => Admin::url('currencies'), 'tone' => 'amber'],
		['title' => adminT('Taxes'), 'description' => adminT('Configure VAT rates used across your product catalog.'), 'icon' => 'percent', 'url' => Admin::url('taxes'), 'tone' => 'pink'],
		['title' => adminT('Performance'), 'description' => adminT('Cache, compression and frontend acceleration controls.'), 'icon' => 'zap', 'url' => Admin::url('performance'), 'tone' => 'amber'],
		['title' => adminT('Updates'), 'section' => adminT('System'), 'description' => adminT('Check the installed version and manage system updates.'), 'icon' => 'arrow-up-circle', 'url' => Admin::url('upgrade'), 'tone' => 'blue'],
		['title' => adminT('Security'), 'description' => adminT('Review store security, access and protection settings.'), 'icon' => 'shield-check', 'url' => Admin::url('security'), 'tone' => 'slate'],
		['title' => adminT('API'), 'description' => adminT('Manage integration keys and API access permissions.'), 'icon' => 'link-2', 'url' => Admin::url('api'), 'tone' => 'indigo'],
		['title' => adminT('Debug'), 'description' => adminT('Control error display and review PHP error logs.'), 'icon' => 'bug', 'url' => Admin::url('settings?tab=debug'), 'tone' => 'red'],
		['title' => adminT('My Account'), 'description' => adminT('Update your administrator profile and sign-in preferences.'), 'icon' => 'user-cog', 'url' => Admin::url('account'), 'tone' => 'purple'],
		['title' => adminT('Support'), 'description' => adminT('Support for issues you encounter.'), 'icon' => 'life-buoy', 'url' => Admin::url('support'), 'tone' => 'slate'],
	];

	$phpErrorLogPath = dirname(__DIR__, 2) . '/logs/php-error.log';
	$phpErrorLog = [
		'exists' => is_file($phpErrorLogPath),
		'size' => 0,
		'modified' => '',
		'content' => '',
		'truncated' => false,
	];

	if ($phpErrorLog['exists']) {
		$phpErrorLog['size'] = max(0, (int) @filesize($phpErrorLogPath));
		$modifiedAt = @filemtime($phpErrorLogPath);
		$phpErrorLog['modified'] = $modifiedAt ? date('d.m.Y H:i', $modifiedAt) : '';
		$readBytes = min(131072, $phpErrorLog['size']);
		$handle = @fopen($phpErrorLogPath, 'rb');

		if ($handle !== false) {
			if ($phpErrorLog['size'] > $readBytes) {
				@fseek($handle, -$readBytes, SEEK_END);
				@fgets($handle); // Skip a potentially incomplete first line.
				$phpErrorLog['truncated'] = true;
			}

			$tail = (string) stream_get_contents($handle);
			@fclose($handle);
			$lines = preg_split('/\r\n|\r|\n/', str_replace("\0", '', $tail)) ?: [];

			if (count($lines) > 300) {
				$lines = array_slice($lines, -300);
				$phpErrorLog['truncated'] = true;
			}

			$phpErrorLog['content'] = trim(implode("\n", $lines));
		}
	}

	$sanaOzelProducts = [];

	$sanaOzelIds = preg_split('/[,\s]+/', (string) ($values['SANA_OZEL_PRODUCT_IDS'] ?? '')) ?: [];

	foreach ($sanaOzelIds as $sanaId) {

		$sanaId = (int) $sanaId;

		if ($sanaId <= 0) {

			continue;

		}

		$product = Product::getById($sanaId);

		if ($product) {

			$sanaOzelProducts[] = [

				'id_product' => (int) $product['id_product'],

				'product_name' => (string) $product['product_name'],

				'price_formatted' => (string) ($product['price_formatted'] ?? ''),

			];

		}

	}

	$smarty->assign([

		'settingsTab' => $settingsTab,

		'settingsValues' => $values,

		'settingsKeys' => $editableKeys,

		'shopCurrencyCode' => Currency::getShopCurrency(),

		'shopCurrencyLabel' => Currency::label(),

		'orderRefPreview' => Order::previewReference(),

		'orderRefNextId' => Order::peekNextOrderId(),

		'orderRefModes' => Order::getReferenceSuffixModes(),

		'orderRefActiveMode' => Order::getReferenceSettings()['suffix_mode'],

		'flash' => $flash,

		'flashType' => $flashType,

		'mailConfigured' => $mailConfigured,

		'usesSmtp' => $usesSmtp,

		'mailLayoutPlaceholders' => Mail::getLayoutPlaceholders(),

		'mailSampleTypes' => Mail::getSampleTypes(),

		'mailTemplatePreview' => Mail::previewTemplate(

			'<h2 style="margin:0 0 12px;font-size:18px;">Örnek e-posta</h2>'
			. '<p style="margin:0 0 12px;">Merhaba <strong>Ali Yılmaz</strong>,</p>'
			. Mail::infoBox('<p style="margin:0;">Bu alan her e-postada değişen içeriktir. Sipariş bildirimleri, kampanyalar ve diğer tüm mailler buraya yerleştirilir.</p>')
			. Mail::ctaButton('#', 'Örnek buton')

		),

		'shopIsActive' => StoreStatus::isActive(),

		'currentClientIp' => StoreStatus::getClientIp(),

		'adminUseEditor' => in_array($settingsTab, ['general', 'email'], true),

		'readOnlySettings' => [

			'DOMAIN' => Settings::get('DOMAIN'),

			'FOLDER' => Settings::get('FOLDER'),

		],

		'paymentMethods' => Module::getPaymentMethods(),

		'currencyOptions' => $currencyOptions,

		'languageOptions' => $languageOptions,

		'settingsCatalog' => $settingsCatalog,

		'perfDebugMode' => Performance::getDebugMode(),

		'perfDebugActive' => App::isDebug(),

		'perfEnvDebug' => App::isDebugFromEnv(),

		'phpErrorLog' => $phpErrorLog,

		'cargoCompanies' => class_exists('Cargo') ? Cargo::getList(true) : [],

		'sanaOzelProducts' => $sanaOzelProducts,

		'productSearchUrl' => Admin::url('settings') . '?tab=payment&ajax=product-search',

	]);



	AdminPage::add('settings', 'Site settings');

