<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$idUser = (int) Tools::getValue('id');
	$customer = Customer::getByIdAdmin($idUser);
	$flash = '';
	$flashType = 'info';

	if (!$customer) {
		http_response_code(404);
		AdminPage::add('404', 'Customer not found');
		return;
	}

	if (Tools::isSubmit('impersonateCustomer')) {
		$postToken = (string) Tools::getValue('token');
		if (!hash_equals((string) $adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} elseif (!(int) ($customer['active'] ?? 0)) {
			$flash = adminT('Cannot sign in as an inactive customer.');
			$flashType = 'danger';
		} elseif (Customer::startAdminImpersonation($idUser)) {
			header('Location: ' . rtrim((string) $domain, '/') . '/');
			exit;
		} else {
			$flash = adminT('Customer sign-in could not be started.');
			$flashType = 'danger';
		}
	}

	if (Tools::isSubmit('toggleActive')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Customer::setActive($idUser, !(int) $customer['active']);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success'])) {
				$customer = Customer::getByIdAdmin($idUser);
			}
		}
	}

	if (Tools::isSubmit('saveCustomer')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Customer::updateByAdmin(
				$idUser,
				(string) Tools::getValue('user_full_name'),
				(string) Tools::getValue('phone'),
				(string) Tools::getValue('email'),
				(int) Tools::getValue('id_group')
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
			$customer = Customer::getByIdAdmin($idUser) ?: $customer;

			if (empty($result['success'])) {
				$customer['user_full_name'] = (string) Tools::getValue('user_full_name');
				$customer['phone'] = (string) Tools::getValue('phone');
				$customer['email'] = (string) Tools::getValue('email');
			}
		}
	}

	if (Tools::isSubmit('deleteCustomerAccount')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals((string) $adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Customer::deleteAccount($idUser);

			if (!empty($result['success'])) {
				header('Location: ' . Admin::url('customers') . '?deleted=1');
				exit;
			}

			$flash = (string) ($result['message'] ?? '');
			$flashType = 'danger';
		}
	}

	if (Tools::isSubmit('saveCustomerPassword')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Customer::setPasswordByAdmin(
				$idUser,
				(string) Tools::getValue('password'),
				(string) Tools::getValue('password2')
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	Address::ensureSchema();

	if (Tools::isSubmit('saveCustomerAddress') || Tools::isSubmit('deleteCustomerAddress') || Tools::isSubmit('setDefaultCustomerAddress')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals((string) $adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} elseif (Tools::isSubmit('deleteCustomerAddress')) {
			$result = Address::delete((int) Tools::getValue('id_address'), $idUser);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		} elseif (Tools::isSubmit('setDefaultCustomerAddress')) {
			$result = Address::setDefault((int) Tools::getValue('id_address'), $idUser);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		} else {
			$result = Address::save($idUser, [
				'label' => (string) Tools::getValue('label'),
				'full_name' => (string) Tools::getValue('full_name'),
				'phone' => (string) Tools::getValue('phone'),
				'city' => (string) Tools::getValue('city'),
				'district' => (string) Tools::getValue('district'),
				'address_text' => (string) Tools::getValue('address_text'),
				'company_name' => (string) Tools::getValue('company_name'),
				'tax_office' => (string) Tools::getValue('tax_office'),
				'tax_number' => (string) Tools::getValue('tax_number'),
				'is_default' => Tools::getValue('is_default') ? 1 : 0,
			], (int) Tools::getValue('id_address'));
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	$contactRedirectUrl = '';

	if (Tools::isSubmit('sendCustomerContact')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = CustomerContact::send(
				$customer,
				(string) Tools::getValue('contact_channel'),
				(string) Tools::getValue('contact_message')
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success']) && !empty($result['mode']) && $result['mode'] === 'redirect' && !empty($result['url'])) {
				$contactRedirectUrl = (string) $result['url'];
			}
		}
	}

	$customerOrders = is_array($customer['orders'] ?? null) ? $customer['orders'] : [];
	$ordersTotal = 0.0;
	foreach ($customerOrders as $customerOrder) {
		if (!in_array((int) ($customerOrder['status'] ?? -1), [Order::STATUS_CANCELLED, Order::STATUS_RETURNED], true)) {
			$ordersTotal += (float) ($customerOrder['total'] ?? 0);
		}
	}
	$nameParts = preg_split('/\s+/u', trim((string) ($customer['user_full_name'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
	$customerInitials = '';
	foreach (array_slice($nameParts, 0, 2) as $part) {
		$customerInitials .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($part, 0, 1));
	}
	$smarty->assign([
		'customer' => $customer,
		'customerInitials' => $customerInitials !== '' ? $customerInitials : 'M',
		'customerOrderCount' => count($customerOrders),
		'customerOrdersTotalFormatted' => Tools::displayPrice($ordersTotal),
		'customerLastOrderDate' => (string) ($customerOrders[0]['date_formatted'] ?? ''),
		'flash' => $flash,
		'flashType' => $flashType,
		'customerGroups' => class_exists('CustomerGroup', false) ? CustomerGroup::getActiveOptions() : [],
		'customerContactWapioReady' => CustomerContact::isWapioReady(),
		'customerHasPhone' => trim((string) ($customer['phone'] ?? '')) !== '',
		'customerHasEmail' => trim((string) ($customer['email'] ?? '')) !== '' && filter_var((string) $customer['email'], FILTER_VALIDATE_EMAIL),
		'contactRedirectUrl' => $contactRedirectUrl,
		'customerAddresses' => Address::getListForUser($idUser),
	]);

	AdminPage::add('customer', $customer['user_full_name']);
