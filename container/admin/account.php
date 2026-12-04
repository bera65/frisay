<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$flashType = 'info';
	$current = Admin::getCurrent();

	if (!$current) {
		header('Location: ' . Admin::url('login'));
		exit;
	}

	if (Tools::isSubmit('saveProfile')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Admin::updateProfile(
				(int) $current['id_admin'],
				(string) Tools::getValue('full_name'),
				(string) Tools::getValue('email')
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success'])) {
				$current = Admin::getCurrent() ?: $current;
				$smarty->assign([
					'adminUser' => $current,
					'adminInitial' => mb_strtoupper(mb_substr($current['full_name'], 0, 1, 'UTF-8')),
				]);
			}
		}
	}

	if (Tools::isSubmit('savePassword')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Admin::changePassword(
				(int) $current['id_admin'],
				(string) Tools::getValue('current_password'),
				(string) Tools::getValue('new_password'),
				(string) Tools::getValue('confirm_password')
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('createAdmin')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Admin::createAdmin(
				(string) Tools::getValue('new_full_name'),
				(string) Tools::getValue('new_email'),
				(string) Tools::getValue('new_password'),
				(string) Tools::getValue('new_confirm_password')
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('updateAdmin')) {
		$postToken = (string) Tools::getValue('token');
		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Admin::updateAdmin((int) Tools::getValue('id_admin'), (string) Tools::getValue('full_name'), (string) Tools::getValue('email'));
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('resetAdminPassword')) {
		$postToken = (string) Tools::getValue('token');
		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Admin::resetAdminPassword((int) Tools::getValue('id_admin'), (string) Tools::getValue('new_password'), (string) Tools::getValue('confirm_password'));
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('toggleAdmin')) {
		$postToken = (string) Tools::getValue('token');
		$idToggle = (int) Tools::getValue('id_admin');
		$activate = (int) Tools::getValue('activate') === 1;

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Admin::setActive($idToggle, $activate);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('deleteAdmin')) {
		$postToken = (string) Tools::getValue('token');
		$idDelete = (int) Tools::getValue('id_admin');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Admin::deleteAdmin($idDelete);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	$editId = (int) Tools::getValue('id');
	$accountNew = (int) Tools::getValue('new') === 1;
	$accountSaved = false;

	if (Tools::isSubmit('saveAccount')) {
		$postToken = (string) Tools::getValue('token');
		$idAdmin = (int) Tools::getValue('id_admin');
		$fullName = (string) Tools::getValue('full_name');
		$email = (string) Tools::getValue('email');
		$newPassword = (string) Tools::getValue('new_password');
		$confirmPassword = (string) Tools::getValue('confirm_password');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} elseif ($idAdmin <= 0) {
			$result = Admin::createAdmin($fullName, $email, $newPassword, $confirmPassword);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
			$accountSaved = !empty($result['success']);
			$accountNew = !$accountSaved;
		} else {
			$result = $idAdmin === (int) $current['id_admin']
				? Admin::updateProfile($idAdmin, $fullName, $email)
				: Admin::updateAdmin($idAdmin, $fullName, $email);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success']) && $idAdmin === (int) $current['id_admin']) {
				$current = Admin::getCurrent() ?: $current;
				$smarty->assign([
					'adminUser' => $current,
					'adminInitial' => mb_strtoupper(mb_substr($current['full_name'], 0, 1, 'UTF-8')),
				]);
			}

			if (!empty($result['success']) && $newPassword !== '') {
				$result = $idAdmin === (int) $current['id_admin']
					? Admin::changePassword($idAdmin, (string) Tools::getValue('current_password'), $newPassword, $confirmPassword)
					: Admin::resetAdminPassword($idAdmin, $newPassword, $confirmPassword);
				$flash = $result['message'];
				$flashType = !empty($result['success']) ? 'success' : 'danger';
			}

			$accountSaved = $flashType === 'success';
			$editId = $accountSaved ? 0 : $idAdmin;
		}
	}

	if ($accountSaved) {
		$editId = 0;
		$accountNew = false;
	}

	$adminSearch = trim((string) Tools::getValue('q', ''));
	$adminStatusFilter = Tools::getIsset('active') ? (int) Tools::getValue('active') : -1;
	$adminList = Admin::getList();
	$adminNeedle = function_exists('mb_strtolower') ? mb_strtolower($adminSearch, 'UTF-8') : strtolower($adminSearch);
	$adminList = array_values(array_filter($adminList, static function (array $row) use ($adminNeedle, $adminStatusFilter): bool {
		if ($adminStatusFilter >= 0 && (int) $row['active'] !== $adminStatusFilter) return false;
		if ($adminNeedle === '') return true;
		$text = (string) $row['full_name'] . ' ' . (string) $row['email'];
		$text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
		return strpos($text, $adminNeedle) !== false;
	}));

	$editAdmin = null;

	foreach (Admin::getList() as $adminRow) {
		if ((int) $adminRow['id_admin'] === $editId) {
			$editAdmin = $adminRow;
			break;
		}
	}

	if ($editId > 0 && !$editAdmin) {
		$editId = 0;
	}

	$smarty->assign([
		'flash' => $flash,
		'flashType' => $flashType,
		'account' => $current,
		'adminList' => $adminList,
		'adminSearch' => $adminSearch,
		'adminStatusFilter' => $adminStatusFilter,
		'demoMode' => Admin::isDemoMode(),
		'accountNew' => $accountNew,
		'editAdmin' => $editAdmin,
	]);

	AdminPage::add('account', adminT('My Account'));
