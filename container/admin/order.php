<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$idOrder = (int) Tools::getValue('id');
	$order = Order::getByIdAdmin($idOrder);
	$flash = '';
	$flashType = 'success';
	$orderEditDiff = null;

	if (!$order) {
		http_response_code(404);
		AdminPage::add('404', 'Order not found');
		return;
	}

	if (Tools::getValue('download_contract') === '1') {
		DistanceContract::download($order);
	}

	if (!empty($_SESSION['order_edit_diff']) && is_array($_SESSION['order_edit_diff'])) {
		$orderEditDiff = $_SESSION['order_edit_diff'];
		unset($_SESSION['order_edit_diff']);
	}

	if (Tools::isSubmit('updateStatus')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$statusPayload = [
				'status' => (int) Tools::getValue('status'),
			];

			if (isset($_POST['cargo_company'])) {
				$statusPayload['cargo_company'] = (string) Tools::getValue('cargo_company');
			}

			if (isset($_POST['tracking_number'])) {
				$statusPayload['tracking_number'] = (string) Tools::getValue('tracking_number');
			}

			$result = Order::updateFromApi($idOrder, $statusPayload);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if ($result['success']) {
				$order = Order::getByIdAdmin($idOrder);
			}
		}
	}

	if (Tools::isSubmit('saveOrderEdit')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$items = Tools::getValue('items');
			$result = Order::updateByAdmin($idOrder, [
				'customer_name' => (string) Tools::getValue('customer_name'),
				'customer_phone' => (string) Tools::getValue('customer_phone'),
				'customer_email' => (string) Tools::getValue('customer_email'),
				'company_name' => (string) Tools::getValue('company_name'),
				'tax_office' => (string) Tools::getValue('tax_office'),
				'tax_number' => (string) Tools::getValue('tax_number'),
				'address_city' => (string) Tools::getValue('address_city'),
				'address_district' => (string) Tools::getValue('address_district'),
				'address_text' => (string) Tools::getValue('address_text'),
				'note' => (string) Tools::getValue('note'),
				'shipping' => (string) Tools::getValue('shipping'),
				'manual_discount_type' => (string) Tools::getValue('manual_discount_type'),
				'manual_discount_value' => (string) Tools::getValue('manual_discount_value'),
				'items' => is_array($items) ? $items : [],
			]);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success'])) {
				$_SESSION['order_edit_diff'] = [
					'old_total' => (float) ($result['old_total'] ?? 0),
					'new_total' => (float) ($result['new_total'] ?? 0),
					'difference' => (float) ($result['difference'] ?? 0),
					'old_total_formatted' => Tools::displayPrice((float) ($result['old_total'] ?? 0)),
					'new_total_formatted' => Tools::displayPrice((float) ($result['new_total'] ?? 0)),
					'difference_formatted' => Tools::displayPrice(abs((float) ($result['difference'] ?? 0))),
				];
				header('Location: ' . Admin::url('order?id=' . $idOrder . '&edited=1'));
				exit;
			}
		}
	}

	if (Tools::isSubmit('saveInvoice')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$file = isset($_FILES['invoice_file']) && is_array($_FILES['invoice_file'])
				? $_FILES['invoice_file']
				: null;
			$result = Order::setInvoiceFromAdmin(
				$idOrder,
				$file,
				(string) Tools::getValue('invoice_url'),
				(string) Tools::getValue('invoice_name')
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success'])) {
				$order = Order::getByIdAdmin($idOrder);
			}
		}
	}

	if (Tools::isSubmit('deleteInvoice')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Order::clearInvoice($idOrder);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success'])) {
				$order = Order::getByIdAdmin($idOrder);
			}
		}
	}

	if (Tools::isSubmit('deleteOrder')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Order::deleteByAdmin($idOrder);

			if (!empty($result['success'])) {
				header('Location: ' . Admin::url('orders?deleted=1'));
				exit;
			}

			$flash = $result['message'];
			$flashType = 'danger';
		}
	}

	$order = Order::getByIdAdmin($idOrder) ?: $order;

	$trackingUrl = '';
	$cargoCompany = trim((string) ($order['cargo_company'] ?? ''));
	$trackingNumber = trim((string) ($order['tracking_number'] ?? ''));

	if ($trackingNumber !== '' && class_exists('Cargo')) {
		$trackingUrl = Cargo::buildTrackingUrl($trackingNumber, $cargoCompany);
	}

	$contactRedirectUrl = '';

	if (Tools::isSubmit('sendOrderCustomerNotify')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$message = trim((string) Tools::getValue('contact_message'));
			if ($message === '') {
				$message = Order::buildCustomerNotifyMessage($order, $trackingUrl);
			}

			$email = trim((string) ($order['customer_email'] ?? ''));
			if ($email === '' && (int) ($order['id_user'] ?? 0) > 0) {
				$email = (string) (DB::getValue('SELECT email FROM users WHERE id_user = ?', [(int) $order['id_user']]) ?: '');
			}

			$customer = [
				'user_full_name' => (string) ($order['customer_name'] ?? ''),
				'phone' => (string) ($order['customer_phone'] ?? ''),
				'email' => $email,
				'id_user' => (int) ($order['id_user'] ?? 0),
				'id_order' => $idOrder,
			];

			$siteName = Settings::get('SITE_NAME') ?: 'FShop';
			$subject = $siteName . ' - ' . adminT('Order details') . ' ' . (string) ($order['reference'] ?? '');

			$result = CustomerContact::send(
				$customer,
				(string) Tools::getValue('contact_channel'),
				$message,
				$subject
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success']) && ($result['mode'] ?? '') === 'redirect' && !empty($result['url'])) {
				$contactRedirectUrl = (string) $result['url'];
			}
		}
	}

	$canEditOrder = !in_array((int) $order['status'], [Order::STATUS_CANCELLED, Order::STATUS_RETURNED], true);

	$orderNotifyMessage = Order::buildCustomerNotifyMessage($order, $trackingUrl);
	$orderHasPhone = trim((string) ($order['customer_phone'] ?? '')) !== '';
	$orderEmail = trim((string) ($order['customer_email'] ?? ''));
	if ($orderEmail === '' && (int) ($order['id_user'] ?? 0) > 0) {
		$orderEmail = (string) (DB::getValue('SELECT email FROM users WHERE id_user = ?', [(int) $order['id_user']]) ?: '');
	}
	$orderHasEmail = $orderEmail !== '' && (bool) filter_var($orderEmail, FILTER_VALIDATE_EMAIL);
	if ($orderEmail !== '') {
		$order['customer_email'] = $orderEmail;
	}
	$orderCustomerId = (int) ($order['id_user'] ?? 0);
	$customerName = trim((string) ($order['customer_name'] ?? ''));
	$customerInitial = $customerName !== ''
		? mb_strtoupper(mb_substr($customerName, 0, 1, 'UTF-8'), 'UTF-8')
		: '?';
	$orderCustomer = [
		'id_user' => $orderCustomerId,
		'initial' => $customerInitial,
		'registered' => '',
		'order_count' => 0,
		'spent_formatted' => Tools::displayPrice(0),
	];

	if ($orderCustomerId > 0) {
		$account = DB::getRowSafe('users', 'id_user = ?', [$orderCustomerId]);

		if ($account && !empty($account['date_add'])) {
			$orderCustomer['registered'] = (string) $account['date_add'];
		}

		$spentRow = DB::execute(
			'SELECT COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS spent
			 FROM orders
			 WHERE id_user = ? AND status NOT IN (?, ?)',
			[$orderCustomerId, Order::STATUS_CANCELLED, Order::STATUS_RETURNED]
		);
		$orderCustomer['order_count'] = (int) ($spentRow[0]['order_count'] ?? 0);
		$orderCustomer['spent_formatted'] = Tools::displayPrice((float) ($spentRow[0]['spent'] ?? 0));
	}

	if (Tools::isSubmit('sendDistanceContract')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} elseif (!$orderHasEmail) {
			$flash = adminT('Customer email is required to send the contract.');
			$flashType = 'danger';
		} else {
			$order['customer_email'] = $orderEmail;
			$subject = (Settings::get('SITE_NAME') ?: 'FShop') . ' - ' . adminT('Distance sales contract') . ' ' . (string) ($order['reference'] ?? '');
			$sent = Mail::send($orderEmail, $subject, DistanceContract::render($order));
			$flash = $sent
				? adminT('The distance sales contract was emailed.')
				: adminT('The distance sales contract could not be emailed.');
			if (!$sent && Mail::getLastError() !== '') {
				$flash .= ' ' . Mail::getLastError();
			}
			$flashType = $sent ? 'success' : 'danger';
		}
	}

	$orderDiscountSum = (float) ($order['coupon_discount'] ?? 0)
		+ (float) ($order['promotion_discount'] ?? 0)
		+ (float) ($order['payment_discount'] ?? 0)
		+ (float) ($order['manual_discount'] ?? 0);

	$smarty->assign([
		'order' => $order,
		'flash' => $flash,
		'flashType' => $flashType,
		'orderEditDiff' => $orderEditDiff,
		'canEditOrder' => $canEditOrder,
		'statusOptions' => Order::getStatusOptions(),
		'cargoOptions' => class_exists('Cargo') ? Cargo::getList(true) : [],
		'trackingUrl' => $trackingUrl,
		'orderProductSearchUrl' => rtrim($domain, '/') . '/api/admin-order-products.php',
		'orderNotifyMessage' => $orderNotifyMessage,
		'orderHasPhone' => $orderHasPhone,
		'orderHasEmail' => $orderHasEmail,
		'orderContactEmail' => $orderEmail,
		'orderContactWapioReady' => CustomerContact::isWapioReady(),
		'orderHasAccount' => $orderCustomerId > 0,
		'orderCustomer' => $orderCustomer,
		'orderStatusClass' => Order::getStatusBadgeClass((int) $order['status']),
		'orderDiscountSum' => $orderDiscountSum,
		'orderDiscountSumFormatted' => Tools::displayPrice($orderDiscountSum),
		'distanceContractHtml' => DistanceContract::render($order),
		'distanceContractEditUrl' => DistanceContract::editUrl(),
		'contactRedirectUrl' => $contactRedirectUrl,
		'orderPaymentLog' => Order::getGatewayPaymentDetails($order),
		'adminHooks' => [
			'admin_order_detail' => Module::renderDisplayHook('admin_order_detail', [
				'id_order' => $idOrder,
				'order' => $order,
			]),
		],
	]);

	AdminPage::add('order', adminT('Order #') . $order['reference']);
