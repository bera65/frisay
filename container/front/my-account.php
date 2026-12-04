<?php
	if (!defined('IN_SCRIPT')) {
		header('HTTP/1.0 404 Not Found');
		header('Location: ../404');
		exit;
	}

	$pageTitle = translate('My Account');
	$pageDesc = translate('Manage your account');
	$css = 'pages.css';
	$js = 'account.js';

	$customer = Customer::getCurrent();
	$idUser = (int) $customer['id_user'];
	Order::attachGuestOrdersToUser($idUser);
	$addresses = Address::getListForUser($idUser);
	$notifications = Notification::getListForUser($idUser);
	$allOrders = Order::enrichUserOrderRows(Order::getUserOrders($idUser));

	$orderFilter = (string) Tools::getValue('filter');
	if ($orderFilter === '') {
		$orderFilter = 'all';
	}

	$selectedOrderId = (int) Tools::getValue('order');
	$activeTab = (string) Tools::getValue('tab');
	$accountDeleteError = '';

	if (Tools::isSubmit('deleteMyAccount')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals((string) $token, $postToken)) {
			$accountDeleteError = translate('Invalid request, please refresh and try again');
			$activeTab = 'delete';
		} elseif (Tools::getValue('confirm_delete') !== '1') {
			$accountDeleteError = translate('Delete account confirm');
			$activeTab = 'delete';
		} else {
			$result = Customer::deleteAccount($idUser, (string) Tools::getValue('current_password'));

			if (!empty($result['success'])) {
				header('Location: ' . rtrim((string) $domain, '/') . '/');
				exit;
			}

			$accountDeleteError = (string) ($result['message'] ?? '');
			$activeTab = 'delete';
		}
	}

	$orderContactSuccess = Tools::getValue('contact_sent') === '1'
		? translate('Your message has been received. We will get back to you soon.')
		: '';
	$orderContactError = '';

	if (Tools::isSubmit('sendOrderContact')) {
		$postOrderId = (int) Tools::getValue('id_order');
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($token, $postToken)) {
			$orderContactError = translate('Invalid request, please refresh and try again');
			$selectedOrderId = $postOrderId;
		} else {
			$result = Contact::submitOrder($postOrderId, $idUser, (string) Tools::getValue('message'), [
				'fshop_hp' => (string) Tools::getValue('fshop_hp'),
				'attachment' => $_FILES['attachment'] ?? [],
			]);

			if ($result['success']) {
				header('Location: ' . $domain . 'my-account?order=' . $postOrderId . '&contact_sent=1#order-contact');
				exit;
			}

			$orderContactError = $result['message'];
			$selectedOrderId = $postOrderId;
		}
	}

	$allowedTabs = ['profile', 'orders', 'notifications', 'addresses', 'password', 'delete'];
	if ($activeTab !== '' && !in_array($activeTab, $allowedTabs, true)) {
		$activeTab = '';
	}
	if ($selectedOrderId > 0 || Tools::getIsset('filter')) {
		$activeTab = 'orders';
	}

	$orders = [];
	foreach ($allOrders as $orderRow) {
		if ($orderFilter === 'ongoing' && empty($orderRow['is_ongoing'])) {
			continue;
		}
		if ($orderFilter === 'cancelled' && empty($orderRow['is_cancelled'])) {
			continue;
		}
		if ($orderFilter === 'returns' && empty($orderRow['is_returned'])) {
			continue;
		}
		$orders[] = $orderRow;
	}

	$selectedOrder = null;
	$orderContactThread = [];
	if ($selectedOrderId > 0) {
		$selectedOrder = Order::getByIdForUser($selectedOrderId, $idUser);
		if ($selectedOrder) {
			$selectedOrder['can_return'] = ReturnRequest::isOrderEligible($selectedOrderId, $idUser);
			$selectedOrder['can_cancel'] = CancelRequest::isOrderEligible($selectedOrderId, $idUser);
			$selectedOrder['return_request'] = ReturnRequest::getForOrder($selectedOrderId, $idUser);
			$selectedOrder['cancel_request'] = CancelRequest::getForOrder($selectedOrderId, $idUser);
			$selectedOrder['is_delivered'] = (int) $selectedOrder['status'] === Order::STATUS_DELIVERED;
			$orderContactThread = Contact::getOrderThread($selectedOrderId, $idUser);
			Module::refreshHook($smarty, 'order_confirmation', ['order' => $selectedOrder]);
			Module::refreshHook($smarty, 'order_detail', ['id_order' => $selectedOrderId, 'order' => $selectedOrder]);
			if (Tools::getValue('download_contract') === '1') {
				DistanceContract::download($selectedOrder);
			}
		}
	}

	Module::refreshHook($smarty, 'account', ['id_user' => $idUser]);

	$fullName = trim((string) ($customer['user_full_name'] ?? ''));
	$nameParts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
	$accountInitial = '?';
	if ($nameParts !== []) {
		$accountInitial = mb_strtoupper(mb_substr((string) $nameParts[0], 0, 1, 'UTF-8'));
		if (isset($nameParts[1])) {
			$accountInitial .= mb_strtoupper(mb_substr((string) $nameParts[1], 0, 1, 'UTF-8'));
		}
	}

	$orderBoard = [
		'all' => count($allOrders),
		'shipped' => 0,
		'delivered' => 0,
		'cancelled' => 0,
	];
	$orderCargo = [];
	foreach ($allOrders as $orderRow) {
		$group = (string) ($orderRow['board_group'] ?? '');
		if (isset($orderBoard[$group])) {
			$orderBoard[$group]++;
		}
		$cargoName = trim((string) ($orderRow['cargo_name'] ?? ''));
		if ($cargoName === '') {
			continue;
		}
		if (!isset($orderCargo[$cargoName])) {
			$orderCargo[$cargoName] = 0;
		}
		$orderCargo[$cargoName]++;
	}
	arsort($orderCargo);

	$smarty->assign([
		'customer' => $customer,
		'addresses' => $addresses,
		'notifications' => $notifications,
		'unreadNotificationCount' => Notification::getUnreadCount($idUser),
		'accountInitial' => $accountInitial,
		'orders' => $orders,
		'allOrdersCount' => count($allOrders),
		'allAccountOrders' => $allOrders,
		'orderBoard' => $orderBoard,
		'orderCargo' => $orderCargo,
		'orderFilter' => $orderFilter,
		'selectedOrder' => $selectedOrder,
		'selectedOrderId' => $selectedOrderId,
		'orderContactThread' => $orderContactThread,
		'orderContactSuccess' => $orderContactSuccess,
		'orderContactError' => $orderContactError,
		'activeTab' => $activeTab,
		'accountDeleteError' => $accountDeleteError,
		'accountStats' => [
			'orders' => count($allOrders),
			'support' => Notification::getUnreadCount($idUser),
			'addresses' => count($addresses),
			'coupons' => 0,
		],
		'breadcrumb' => [
			['name' => translate('Home Page'), 'url' => $domain],
			['name' => translate('My Account'), 'url' => ''],
		],
	]);
