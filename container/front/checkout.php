<?php
	if (!defined('IN_SCRIPT')) {
		exit;
	}

	$css = 'pages.css';
	$js = 'account.js';

	if ($cart['empty']) {
		header('Location: ' . $domain . 'cart');
		exit;
	}

	Order::ensureSchema();
	Customer::ensureSchema();

	if (!Customer::isLoggedIn()) {
		$_SESSION['auth_redirect'] = $domain . 'checkout';
	}

	$cartRequiresShipping = Cart::requiresShipping($cart);

	$paymentMethods = Module::getPaymentMethods();
	$defaultPayment = Order::resolveDefaultPaymentMethod($paymentMethods);

	if (!Tools::isSubmit('placeOrder')) {
		if ($defaultPayment !== '') {
			Order::setSelectedPaymentMethod($defaultPayment);
		}
	} elseif (Order::getSelectedPaymentMethod() === '') {
		Order::setSelectedPaymentMethod($defaultPayment);
	} elseif (!isset($paymentMethods[Order::getSelectedPaymentMethod()]) && $paymentMethods !== []) {
		Order::setSelectedPaymentMethod($defaultPayment);
	}

	$checkoutTotals = Coupon::getCheckoutSummary((float) $cart['total']);
	$afterDiscount = max(0.0, (float) $cart['total'] - (float) ($checkoutTotals['discount'] ?? 0));
	$cargoOptions = [];

	$orderError = '';
	$idUser = Customer::getId();
	$addresses = Address::getListForUser($idUser);
	$defaultAddress = Address::getDefault($idUser);
	$selectedAddressId = $defaultAddress ? (int) $defaultAddress['id_address'] : 0;

	$formData = [
		'customer_name' => $customer['user_full_name'] ?? '',
		'customer_phone' => $customer['phone'] ?? '',
		'customer_email' => $customer['email'] ?? '',
		'company_name' => '',
		'tax_office' => '',
		'tax_number' => '',
		'address_city' => '',
		'address_district' => '',
		'address_text' => '',
		'note' => '',
		'address_label' => '',
		'payment_method' => Order::getSelectedPaymentMethod() ?: $defaultPayment,
		'id_cargo' => class_exists('Cargo') ? Cargo::getSelectedId() : 0,
		'gift_wrap' => Order::isGiftWrapSelected() ? '1' : '',
	];

	if ($defaultAddress && $selectedAddressId > 0) {
		$formData['customer_name'] = $defaultAddress['full_name'];
		$formData['customer_phone'] = $defaultAddress['phone'];
		$formData['address_city'] = $defaultAddress['city'];
		$formData['address_district'] = $defaultAddress['district'];
		$formData['address_text'] = $defaultAddress['address_text'];
	}

	if ($cartRequiresShipping && class_exists('Cargo')) {
		Cargo::setDestinationCity((string) $formData['address_city']);
		$cargoOptions = Cargo::getCheckoutOptions($afterDiscount, $cart, (string) $formData['address_city']);
		$checkoutTotals = Coupon::getCheckoutSummary((float) $cart['total'], $cart);
	}

	if (Tools::isSubmit('placeOrder')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($token, $postToken)) {
			$orderError = translate('Invalid request, please refresh and try again');
		} else {
			$selectedAddressId = (int) Tools::getValue('id_address');

			$formData = [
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
				'address_label' => (string) Tools::getValue('address_label'),
				'payment_method' => (string) Tools::getValue('payment_method'),
				'id_cargo' => (int) Tools::getValue('id_cargo'),
				'gift_wrap' => Tools::getValue('gift_wrap') ? '1' : '',
			];

			$result = Order::place([
				'id_address' => $selectedAddressId,
				'customer_name' => $formData['customer_name'],
				'customer_phone' => $formData['customer_phone'],
				'customer_email' => $formData['customer_email'],
				'company_name' => $formData['company_name'],
				'tax_office' => $formData['tax_office'],
				'tax_number' => $formData['tax_number'],
				'address_city' => $formData['address_city'],
				'address_district' => $formData['address_district'],
				'address_text' => $formData['address_text'],
				'note' => $formData['note'],
				'payment_method' => $formData['payment_method'],
				'id_cargo' => $formData['id_cargo'],
				'gift_wrap' => $formData['gift_wrap'],
				'save_address' => Tools::getValue('save_address'),
				'address_label' => $formData['address_label'],
				'set_default_address' => Tools::getValue('set_default_address'),
				'accept_terms' => Tools::getValue('accept_terms'),
			]);

			if ($result['success']) {
				// Ödeme modülü yönlendirme istediyse oraya (ör. PayTR), yoksa onay sayfasına.
				// Misafir siparişte my-account korumalı olduğu için girişe düşmesin.
				$target = !empty($result['redirect'])
					? $result['redirect']
					: $domain . 'checkout-success?id=' . (int) $result['id_order'];

				header('Location: ' . $target);
				exit;
			}

			$orderError = $result['message'];
		}
	}

	if (Order::isGiftWrapEnabled()) {
		Order::setGiftWrapSelected(!empty($formData['gift_wrap']));
		$checkoutTotals = Coupon::getCheckoutSummary((float) $cart['total']);
	}

	$pageTitle = translate('Checkout page title');
	$pageDesc = translate('Checkout page description');

	$giftWrapEnabled = Order::isGiftWrapEnabled();
	$giftWrapFee = Order::getGiftWrapFeeSetting();
	$billingOpen = trim((string) ($formData['company_name'] ?? '')) !== ''
		|| trim((string) ($formData['tax_office'] ?? '')) !== ''
		|| trim((string) ($formData['tax_number'] ?? '')) !== '';

	$legalDistance = Cms::getBySlug('mesafeli-satis');
	$legalPrivacy = Cms::getBySlug('gizlilik');

	if (is_array($legalDistance)) {
		$legalDistance['content'] = DistanceContract::render(null);
	}

	if (is_array($legalPrivacy) && strpos((string) ($legalPrivacy['content'] ?? ''), '{$') !== false) {
		$legalPrivacy['content'] = '';
	}

	$smarty->assign([
		'checkoutGuest' => Tools::getValue('guest') === '1' || Tools::isSubmit('placeOrder'),
		'billingOpen' => $billingOpen,
		'legalDistance' => $legalDistance,
		'legalPrivacy' => $legalPrivacy,
		'checkoutTotals' => $checkoutTotals,
		'orderError' => $orderError,
		'addresses' => $addresses,
		'selectedAddressId' => $selectedAddressId,
		'formData' => $formData,
		'selectedPaymentMethod' => (string) ($formData['payment_method'] ?? $defaultPayment),
		'paymentMethods' => $paymentMethods,
		'cartHasVirtual' => Cart::hasVirtualProducts($cart),
		'cartRequiresShipping' => $cartRequiresShipping,
		'cargoOptions' => $cargoOptions,
		'giftWrapEnabled' => $giftWrapEnabled,
		'giftWrapFee' => $giftWrapFee,
		'giftWrapFeeFormatted' => $giftWrapFee > 0 ? Tools::displayPrice($giftWrapFee) : translate('Free'),
		'breadcrumb' => [
			['name' => translate('Home Page'), 'url' => $domain],
			['name' => translate('My Cart'), 'url' => $domain . 'cart'],
			['name' => translate('Checkout'), 'url' => ''],
		],
	]);

	if (class_exists('Module', false)) {
		Module::refreshHook($smarty, 'order_payment', [
			'formData' => $formData,
			'selectedPaymentMethod' => (string) ($formData['payment_method'] ?? $defaultPayment),
			'paymentMethods' => $paymentMethods,
			'cart' => $cart,
		]);
	}
