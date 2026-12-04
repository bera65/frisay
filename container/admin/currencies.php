<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$flashType = 'success';
	$action = '';
	$currencyDraft = ['code' => '', 'label' => '', 'symbol' => ''];

	if ($_SERVER['REQUEST_METHOD'] === 'POST' && Tools::isSubmit('currencyAction')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$action = trim((string) Tools::getValue('action'));

			switch ($action) {
				case 'add':
					foreach ($currencyDraft as $field => $value) {
						$currencyDraft[$field] = trim((string) Tools::getValue($field));
					}
					$result = Currency::addCurrency($currencyDraft['code'], $currencyDraft['label'], $currencyDraft['symbol']);
					break;

				case 'remove':
					$result = Currency::removeCurrency((string) Tools::getValue('code'));
					break;

				case 'active':
					$result = Currency::setShopCurrency((string) Tools::getValue('code'));
					break;

				case 'update':
					$result = Currency::updateCurrency(
						(string) Tools::getValue('code'),
						(string) Tools::getValue('label'),
						(string) Tools::getValue('symbol')
					);
					break;

				default:
					$result = ['success' => false, 'message' => adminT('Invalid action')];
					break;
			}

			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	$currencySearch = trim((string) Tools::getValue('q', ''));
	$currencyFilter = (string) Tools::getValue('scope', 'all');
	if (!in_array($currencyFilter, ['all', 'store', 'other'], true)) {
		$currencyFilter = 'all';
	}

	$shopCurrencies = array_values(array_filter(Currency::getAdminList(), static function (array $currency) use ($currencySearch, $currencyFilter): bool {
		if ($currencyFilter !== 'all' && $currency['is_active'] !== ($currencyFilter === 'store')) {
			return false;
		}
		if ($currencySearch === '') {
			return true;
		}
		$text = $currency['code'] . ' ' . $currency['label'] . ' ' . $currency['symbol'];
		return mb_stripos($text, $currencySearch, 0, 'UTF-8') !== false;
	}));

	$rates = array_diff(array_column($shopCurrencies, 'code'), ['try']) ? ExchangeRate::getRates() : [];
	foreach ($shopCurrencies as &$currency) {
		$currency['rate'] = $currency['code'] === 'try' ? 1.0 : (float) ($rates[$currency['code']] ?? 0);
	}
	unset($currency);

	$smarty->assign([
		'shopCurrencies' => $shopCurrencies,
		'currencySearch' => $currencySearch,
		'currencyFilter' => $currencyFilter,
		'currencyDraft' => $currencyDraft,
		'currencyAddOpen' => $action === 'add' && $flashType === 'danger',
		'flash' => $flash,
		'flashType' => $flashType,
	]);

	AdminPage::add('currencies', 'Currencies');
