<?php

if (!defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/Cargo.php';

Cargo::ensureSchema();

$flash = '';
$flashType = 'success';
$editId = (int) Tools::getValue('edit', 0);
$cargoSaved = false;

if (Tools::isSubmit('saveCargo')) {
	$postToken = (string) Tools::getValue('token');

	if (!hash_equals($adminToken, $postToken)) {
		$flash = adminT('Invalid request');
		$flashType = 'danger';
	} else {
		$id = (int) Tools::getValue('id_cargo', 0);
		$mins = Tools::getValue('rate_min');
		$maxs = Tools::getValue('rate_max');
		$types = Tools::getValue('rate_type');
		$minDesis = Tools::getValue('rate_min_desi');
		$maxDesis = Tools::getValue('rate_max_desi');
		$fees = Tools::getValue('rate_fee');
		$rates = [];

		if (is_array($mins)) {
			foreach ($mins as $i => $minVal) {
				$rates[] = [
					'rate_type' => is_array($types) ? ($types[$i] ?? 'amount') : 'amount',
					'min_amount' => $minVal,
					'max_amount' => is_array($maxs) ? ($maxs[$i] ?? '') : '',
					'min_desi' => is_array($minDesis) ? ($minDesis[$i] ?? '') : '',
					'max_desi' => is_array($maxDesis) ? ($maxDesis[$i] ?? '') : '',
					'fee' => is_array($fees) ? ($fees[$i] ?? '') : '',
				];
			}
		}

		$result = Cargo::save($id > 0 ? $id : null, [
			'name' => (string) Tools::getValue('name'),
			'tracking_url' => (string) Tools::getValue('tracking_url'),
			'cities' => (string) Tools::getValue('cities'),
			'active' => (bool) Tools::getValue('active'),
			'is_default' => (bool) Tools::getValue('is_default'),
			'position' => (int) Tools::getValue('position', 0),
		], $rates);

		$flash = $result['message'];
		$flashType = $result['ok'] ? 'success' : 'danger';

		if ($result['ok']) {
			$cargoSaved = true;
			$savedId = (int) ($result['id'] ?? 0);
			$uploadedLogo = $savedId > 0 && !empty($_FILES['logo']['tmp_name']);

			if ($uploadedLogo) {
				$logoResult = Cargo::uploadLogo($savedId, $_FILES['logo']);

				if (!$logoResult['ok']) {
					$flash = $result['message'] . ' — ' . $logoResult['message'];
					$flashType = 'danger';
				} else {
					$flash = $result['message'] . ' · ' . $logoResult['message'];
				}
			} elseif ((int) Tools::getValue('remove_logo') === 1 && $savedId > 0) {
				Cargo::deleteLogoFiles($savedId);
				$flash = $result['message'] . ' · ' . adminT('Logo removed');
			}

			$editId = 0;
		} else {
			$editId = $id;
		}
	}
}

if (Tools::isSubmit('deleteCargo')) {
	$postToken = (string) Tools::getValue('token');

	if (!hash_equals($adminToken, $postToken)) {
		$flash = adminT('Invalid request');
		$flashType = 'danger';
	} else {
		$result = Cargo::delete((int) Tools::getValue('id_cargo'));
		$flash = $result['message'];
		$flashType = $result['ok'] ? 'success' : 'danger';
		$editId = 0;
	}
}

if (Tools::isSubmit('toggleCargo')) {
	$postToken = (string) Tools::getValue('token');
	if (!hash_equals($adminToken, $postToken)) {
		$flash = adminT('Invalid request');
		$flashType = 'danger';
	} else {
		$idCargo = (int) Tools::getValue('id_cargo', 0);
		$active = (int) Tools::getValue('activate', 0) === 1;
		if (Cargo::setActive($idCargo, $active)) {
			$flash = $active ? adminT('Carrier activated') : adminT('Carrier deactivated');
		} else {
			$flash = adminT('Carrier could not be updated');
			$flashType = 'danger';
		}
	}
}

if (Tools::isSubmit('setDefaultCargo')) {
	$postToken = (string) Tools::getValue('token');
	if (!hash_equals($adminToken, $postToken)) {
		$flash = adminT('Invalid request');
		$flashType = 'danger';
	} elseif (Cargo::setDefaultId((int) Tools::getValue('id_cargo', 0))) {
		$flash = adminT('Default carrier updated');
	} else {
		$flash = adminT('Only active carriers can be default');
		$flashType = 'danger';
	}
}

if ($cargoSaved) {
	$editId = 0;
}

$cargoNew = !$cargoSaved && (int) Tools::getValue('new') === 1;
$editCargo = $editId > 0 ? Cargo::getById($editId) : null;
$cargoSearch = trim((string) Tools::getValue('q', ''));
$cargoStatusFilter = Tools::getIsset('active') ? (int) Tools::getValue('active') : -1;
$cargos = Cargo::getList(false);
$cargoNeedle = function_exists('mb_strtolower') ? mb_strtolower($cargoSearch, 'UTF-8') : strtolower($cargoSearch);
$cargos = array_values(array_filter($cargos, static function (array $cargo) use ($cargoNeedle, $cargoStatusFilter): bool {
	if ($cargoStatusFilter >= 0 && (int) $cargo['active'] !== $cargoStatusFilter) return false;
	if ($cargoNeedle === '') return true;
	$name = function_exists('mb_strtolower') ? mb_strtolower((string) $cargo['name'], 'UTF-8') : strtolower((string) $cargo['name']);
	return strpos($name, $cargoNeedle) !== false;
}));

$smarty->assign([
	'flash' => $flash,
	'flashType' => $flashType,
	'cargos' => $cargos,
	'cargoSearch' => $cargoSearch,
	'cargoStatusFilter' => $cargoStatusFilter,
	'editCargo' => $editCargo,
	'cargoNew' => $cargoNew,
]);

AdminPage::add('cargos', 'Shipping');
