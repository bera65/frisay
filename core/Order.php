<?php

class Order
{
	const STATUS_PENDING = 1;
	const STATUS_PROCESSING = 2;
	const STATUS_SHIPPED = 3;
	const STATUS_DELIVERED = 4;
	const STATUS_CANCELLED = 5;
	const STATUS_RETURNED = 6;
	const STATUS_RETURN_PENDING = 7;
	const STATUS_PAID = 8;

	private static bool $schemaReady = false;

	public static function ensureSchema(): void
	{
		if (self::$schemaReady) {
			return;
		}

		self::$schemaReady = true;

		$columns = [
			'customer_email' => "varchar(128) NOT NULL DEFAULT '' AFTER `customer_phone`",
			'company_name' => "varchar(128) NOT NULL DEFAULT '' AFTER `customer_email`",
			'tax_office' => "varchar(64) NOT NULL DEFAULT '' AFTER `company_name`",
			'tax_number' => "varchar(20) NOT NULL DEFAULT '' AFTER `tax_office`",
			'cargo_company' => "varchar(64) NOT NULL DEFAULT '' AFTER `status`",
			'tracking_number' => "varchar(64) NOT NULL DEFAULT '' AFTER `cargo_company`",
			'package' => "tinyint(1) NOT NULL DEFAULT 0",
			'packed_at' => "datetime DEFAULT NULL",
			'payment_discount' => "decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `promotion_discount`",
			'payment_discount_label' => "varchar(128) NOT NULL DEFAULT '' AFTER `payment_discount`",
			'invoice_type' => "varchar(8) NOT NULL DEFAULT '' AFTER `date_delivered`",
			'invoice_file' => "varchar(255) NOT NULL DEFAULT '' AFTER `invoice_type`",
			'invoice_url' => "varchar(512) NOT NULL DEFAULT '' AFTER `invoice_file`",
			'invoice_name' => "varchar(128) NOT NULL DEFAULT '' AFTER `invoice_url`",
			'manual_discount' => "decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `payment_discount_label`",
			'manual_discount_type' => "varchar(16) NOT NULL DEFAULT '' AFTER `manual_discount`",
			'manual_discount_value' => "decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `manual_discount_type`",
			'gift_wrap' => "tinyint(1) NOT NULL DEFAULT 0 AFTER `shipping`",
			'gift_wrap_fee' => "decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `gift_wrap`",
			'stock_restored' => "tinyint(1) NOT NULL DEFAULT 0 AFTER `gift_wrap_fee`",
		];

		foreach ($columns as $name => $definition) {
			$exists = DB::execute("SHOW COLUMNS FROM `orders` LIKE '{$name}'");

			if (empty($exists)) {
				DB::execute("ALTER TABLE `orders` ADD COLUMN `{$name}` {$definition}");

				if ($name === 'stock_restored') {
					DB::execute(
						'UPDATE orders SET stock_restored = 1 WHERE status = ?',
						[self::STATUS_CANCELLED]
					);
				}
			}
		}

		self::ensureInvoiceDir();

		$dateDelivered = DB::execute("SHOW COLUMNS FROM `orders` LIKE 'date_delivered'");

		if (empty($dateDelivered)) {
			DB::execute(
				"ALTER TABLE `orders` ADD COLUMN `date_delivered` datetime DEFAULT NULL AFTER `date_add`"
			);
			DB::execute(
				'UPDATE orders SET date_delivered = date_add WHERE status = ? AND date_delivered IS NULL',
				[self::STATUS_DELIVERED]
			);
		}

		$qtyCol = DB::execute("SHOW COLUMNS FROM `order_detail` LIKE 'qty'");
		$qtyType = strtolower((string) ($qtyCol[0]['Type'] ?? ''));
		if ($qtyType !== '' && strpos($qtyType, 'decimal') === false) {
			DB::execute(
				'ALTER TABLE `order_detail` MODIFY COLUMN `qty` decimal(12,3) NOT NULL'
			);
		}

		$lineMeta = DB::execute("SHOW COLUMNS FROM `order_detail` LIKE 'line_meta'");
		if (empty($lineMeta)) {
			DB::execute(
				"ALTER TABLE `order_detail` ADD COLUMN `line_meta` text DEFAULT NULL AFTER `total`"
			);
		}
	}

	public const PAYMENT_SESSION_KEY = 'checkout_payment_method';
	public const GIFT_WRAP_SESSION_KEY = 'checkout_gift_wrap';

	public static function isGiftWrapEnabled(): bool
	{
		return (string) Settings::get('GIFT_WRAP_ENABLED') === '1';
	}

	public static function getGiftWrapFeeSetting(): float
	{
		return max(0.0, round((float) Settings::get('GIFT_WRAP_FEE'), 2));
	}

	public static function isGiftWrapSelected(): bool
	{
		return !empty($_SESSION[self::GIFT_WRAP_SESSION_KEY]);
	}

	public static function setGiftWrapSelected(bool $selected): void
	{
		if ($selected && self::isGiftWrapEnabled()) {
			$_SESSION[self::GIFT_WRAP_SESSION_KEY] = 1;
		} else {
			unset($_SESSION[self::GIFT_WRAP_SESSION_KEY]);
		}
	}

	public static function resolveGiftWrap(?bool $requested = null): array
	{
		$want = $requested !== null ? $requested : self::isGiftWrapSelected();

		if (!self::isGiftWrapEnabled() || !$want) {
			return [
				'gift_wrap' => 0,
				'gift_wrap_fee' => 0.0,
				'gift_wrap_fee_formatted' => Tools::displayPrice(0),
				'gift_wrap_enabled' => self::isGiftWrapEnabled(),
			];
		}

		$fee = self::getGiftWrapFeeSetting();

		return [
			'gift_wrap' => 1,
			'gift_wrap_fee' => $fee,
			'gift_wrap_fee_formatted' => $fee > 0 ? Tools::displayPrice($fee) : translate('Free'),
			'gift_wrap_enabled' => true,
		];
	}

	private static function enrichGiftWrapFields(array $order): array
	{
		$order['gift_wrap'] = (int) ($order['gift_wrap'] ?? 0);
		$order['gift_wrap_fee'] = (float) ($order['gift_wrap_fee'] ?? 0);
		$order['has_gift_wrap'] = $order['gift_wrap'] === 1;
		$order['gift_wrap_fee_formatted'] = Tools::displayPrice($order['gift_wrap_fee']);

		return $order;
	}

	public static function getSelectedPaymentMethod(): string
	{
		return trim((string) ($_SESSION[self::PAYMENT_SESSION_KEY] ?? ''));
	}

	public static function resolveDefaultPaymentMethod(?array $methods = null): string
	{
		if (!is_array($methods) || $methods === []) {
			$methods = Module::getPaymentMethods();
		}

		$configured = trim((string) Settings::get('DEFAULT_PAYMENT_METHOD'));

		if ($configured !== '' && isset($methods[$configured])) {
			return $configured;
		}

		if (isset($methods['bank_transfer'])) {
			return 'bank_transfer';
		}

		$key = array_key_first($methods);

		return $key ? (string) $key : '';
	}

	public static function setSelectedPaymentMethod(string $method): bool
	{
		$method = trim($method);

		if ($method === '') {
			unset($_SESSION[self::PAYMENT_SESSION_KEY]);

			return true;
		}

		$methods = Module::getPaymentMethods();

		if ($methods !== []) {
			if (!isset($methods[$method])) {
				return false;
			}
		} else {
			return false;
		}

		$_SESSION[self::PAYMENT_SESSION_KEY] = $method;

		return true;
	}

	public static function getStatusLabel(int $status): string
	{
		$labels = [
			self::STATUS_PENDING => translate('Order status pending'),
			self::STATUS_PAID => translate('Order status paid'),
			self::STATUS_PROCESSING => translate('Order status processing'),
			self::STATUS_SHIPPED => translate('Order status shipped'),
			self::STATUS_DELIVERED => translate('Order status delivered'),
			self::STATUS_CANCELLED => translate('Order status cancelled'),
			self::STATUS_RETURNED => translate('Order status returned'),
			self::STATUS_RETURN_PENDING => translate('Order status return pending'),
		];

		return $labels[$status] ?? translate('Order status unknown');
	}

	public static function getPaymentLabel(string $method): string
	{
		$methods = Module::getPaymentMethods();

		if (isset($methods[$method])) {
			return $methods[$method]['label'];
		}

		$labels = [
			'bank_transfer' => translate('Bank Transfer'),
			'cash_on_delivery' => translate('Cash on Delivery'),
			'pos_cash' => 'POS — Nakit',
			'pos_card' => 'POS — Kart',
			'pos_transfer' => 'POS — Havale',
		];

		return isset($labels[$method]) ? $labels[$method] : $method;
	}

	/**
	 * Kart / sanal POS ödemesinin banka yanıtı ve referans no.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function getGatewayPaymentDetails(array $order): ?array
	{
		$idOrder = (int) ($order['id_order'] ?? 0);
		$reference = (string) ($order['reference'] ?? '');
		$method = (string) ($order['payment_method'] ?? '');

		$empty = [
			'provider' => self::getPaymentLabel($method),
			'payment_method' => $method,
			'reference' => $reference,
			'message' => '',
			'code' => '',
			'status' => '',
			'raw' => '',
			'fields' => [],
			'logs' => [],
			'card_number' => '',
			'provision_number' => '',
			'rrn' => '',
			'stan' => '',
			'bank_order_id' => '',
		];

		$helperFile = dirname(__DIR__) . '/modules/kuveytturk/lib/KuveytTurkHelper.php';

		if (self::paymentTableExists('kuveytturk_log') && is_file($helperFile)) {
			require_once $helperFile;

			if (class_exists('KuveytTurkHelper')) {
				$helper = new KuveytTurkHelper();
				$logs = $helper->getLogsForOrder($idOrder, $reference, 20);
				$best = self::pickGatewayLogRow($logs);

				if ($best) {
					$fields = is_array($best['bank_fields'] ?? null) ? $best['bank_fields'] : [];

					return [
						'provider' => 'KuveytTürk Sanal POS',
						'payment_method' => $method !== '' ? $method : 'kuveytturk',
						'reference' => (string) ($best['merchant_order_id'] ?: $reference),
						'message' => (string) ($best['response_message'] ?? ''),
						'code' => (string) ($best['response_code'] ?? ''),
						'status' => (string) ($best['status'] ?? ''),
						'raw' => (string) ($best['response_data'] ?? ''),
						'fields' => $fields,
						'logs' => $logs,
						'card_number' => (string) ($best['card_number'] ?? ''),
						'provision_number' => (string) ($best['provision_number'] ?? ''),
						'rrn' => (string) ($best['rrn'] ?? ''),
						'stan' => (string) ($best['stan'] ?? ''),
						'bank_order_id' => (string) ($best['bank_order_id'] ?? ''),
					];
				}
			}
		}

		if ($idOrder <= 0 || !self::isOnlineCardPayment($method)) {
			return null;
		}

		if (self::paymentTableExists('iyzico_orders')) {
			$row = DB::getRowSafe('iyzico_orders', 'id_order = ?', [$idOrder]);

			if (!$row && $reference !== '') {
				$row = DB::getRowSafe('iyzico_orders', 'reference = ?', [$reference]);
			}

			if ($row) {
				$empty['provider'] = 'iyzico';
				$empty['reference'] = (string) ($row['payment_id'] ?: $reference);
				$empty['message'] = (string) ($row['status'] ?? 'SUCCESS');
				$empty['status'] = (string) ($row['status'] ?? '');

				return $empty;
			}
		}

		if ($empty['reference'] === '') {
			return null;
		}

		$empty['message'] = translate('Payment approved');

		return $empty;
	}

	/**
	 * @param array<int, array<string, mixed>> $logs
	 * @return array<string, mixed>|null
	 */
	private static function pickGatewayLogRow(array $logs): ?array
	{
		if ($logs === []) {
			return null;
		}

		foreach ($logs as $row) {
			if (($row['status'] ?? '') === 'completed' && trim((string) ($row['response_data'] ?? '')) !== '') {
				return $row;
			}
		}

		foreach ($logs as $row) {
			if (trim((string) ($row['response_data'] ?? '')) !== '') {
				return $row;
			}
		}

		return $logs[0];
	}

	private static function paymentTableExists(string $table): bool
	{
		static $cache = [];
		$table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);

		if ($table === '') {
			return false;
		}

		if (!isset($cache[$table])) {
			$cache[$table] = !empty(DB::execute("SHOW TABLES LIKE '" . $table . "'"));
		}

		return $cache[$table];
	}

	public static function getShippingFee(float $subtotal, ?int $idCargo = null, ?array $cart = null, string $city = ''): float
	{
		if (!class_exists('Cargo') && is_file(dirname(__DIR__) . '/core/Cargo.php')) {
			require_once dirname(__DIR__) . '/core/Cargo.php';
		}

		if (!class_exists('Cargo')) {
			return 0.0;
		}

		$fee = Cargo::getFeeForAmount($subtotal, $idCargo, Cargo::getCartDesi($cart), $city);

		return $fee !== null ? $fee : 0.0;
	}

	public static function isPaymentAccepted(int $status): bool
	{
		return in_array($status, [
			self::STATUS_PAID,
			self::STATUS_PROCESSING,
			self::STATUS_SHIPPED,
			self::STATUS_DELIVERED,
		], true);
	}

	/** Online kart / sanal POS ödemesi alındıktan sonra sipariş bu duruma geçer. */
	public static function markPaidByGateway(int $idOrder): array
	{
		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return self::fail('Sipariş bulunamadı');
		}

		$status = (int) ($order['status'] ?? 0);

		if (self::isPaymentAccepted($status)) {
			return self::ok('Sipariş durumu zaten güncel');
		}

		if ($status !== self::STATUS_PENDING) {
			return self::fail('Sipariş durumu ödeme için uygun değil');
		}

		return self::updateStatus($idOrder, self::STATUS_PAID);
	}

	public static function isOnlineCardPayment(string $method): bool
	{
		$method = strtolower(trim($method));

		if ($method === '') {
			return false;
		}

		$offline = [
			'bank_transfer',
			'cash_on_delivery',
			'pos_cash',
			'pos_card',
			'pos_transfer',
		];

		return !in_array($method, $offline, true);
	}

	public static function getCheckoutTotals(float $subtotal, float $discount = 0.0, ?array $cart = null, ?int $idCargo = null, ?string $paymentMethod = null, ?bool $giftWrap = null, string $city = ''): array
	{
		$discount = max(0.0, min($subtotal, $discount));
		$afterDiscount = $subtotal - $discount;
		$requiresShipping = Cart::requiresShipping($cart);
		$shipping = $requiresShipping ? self::getShippingFee($afterDiscount, $idCargo, $cart, $city) : 0.0;
		$paymentMethod = $paymentMethod !== null ? trim($paymentMethod) : self::getSelectedPaymentMethod();
		$paymentInfo = Module::getPaymentDiscount($paymentMethod, $afterDiscount);
		$paymentDiscount = min($afterDiscount, (float) ($paymentInfo['amount'] ?? 0));
		$gift = self::resolveGiftWrap($giftWrap);
		$total = max(0.0, $afterDiscount - $paymentDiscount) + $shipping + (float) $gift['gift_wrap_fee'];
		$hints = class_exists('Cargo') ? Cargo::getDisplayHints() : ['free_shipping_min' => 0.0];

		return [
			'subtotal' => $subtotal,
			'subtotal_formatted' => Tools::displayPrice($subtotal),
			'discount' => $discount,
			'discount_formatted' => Tools::displayPrice($discount),
			'payment_discount' => $paymentDiscount,
			'payment_discount_formatted' => Tools::displayPrice($paymentDiscount),
			'payment_discount_label' => (string) ($paymentInfo['label'] ?? ''),
			'has_payment_discount' => $paymentDiscount > 0,
			'shipping' => $shipping,
			'shipping_formatted' => $requiresShipping && $shipping > 0
				? Tools::displayPrice($shipping)
				: ($requiresShipping ? translate('Free') : '—'),
			'gift_wrap' => (int) $gift['gift_wrap'],
			'gift_wrap_fee' => (float) $gift['gift_wrap_fee'],
			'gift_wrap_fee_formatted' => (string) $gift['gift_wrap_fee_formatted'],
			'gift_wrap_enabled' => !empty($gift['gift_wrap_enabled']),
			'has_gift_wrap' => (int) $gift['gift_wrap'] === 1,
			'total' => $total,
			'total_formatted' => Tools::displayPrice($total),
			'free_shipping_min' => (float) ($hints['free_shipping_min'] ?? 0),
			'requires_shipping' => $requiresShipping,
			'shipping_from_cargo' => class_exists('Cargo') && Cargo::getFeeForAmount($afterDiscount, $idCargo, Cargo::getCartDesi($cart), $city) !== null,
			'id_cargo' => $idCargo !== null && $idCargo > 0
				? $idCargo
				: (class_exists('Cargo') ? Cargo::getSelectedId() : 0),
			'payment_method' => $paymentMethod,
		];
	}

	public static function place(array $data): array
	{
		self::ensureSchema();

		$usingCartSnapshot = !empty($data['_payment_done'])
			&& !empty($data['_cart_snapshot'])
			&& is_array($data['_cart_snapshot']);

		if ($usingCartSnapshot) {
			$cart = $data['_cart_snapshot'];
		} else {
			$cart = Cart::getSummary();
		}

		if (!empty($cart['empty'])) {
			return self::fail(translate('Cart is empty order'));
		}

		if (!empty($data['_stored_coupon_code'])) {
			$_SESSION[Coupon::SESSION_KEY] = (string) $data['_stored_coupon_code'];
		}

		$name = trim((string) ($data['customer_name'] ?? ''));
		$phone = Customer::normalizePhone((string) ($data['customer_phone'] ?? ''));
		$customerEmail = strtolower(trim((string) ($data['customer_email'] ?? '')));
		$city = trim((string) ($data['address_city'] ?? ''));
		$district = trim((string) ($data['address_district'] ?? ''));
		$address = trim((string) ($data['address_text'] ?? ''));
		$note = trim((string) ($data['note'] ?? ''));
		$companyName = mb_substr(trim(strip_tags((string) ($data['company_name'] ?? ''))), 0, 128);
		$taxOffice = mb_substr(trim(strip_tags((string) ($data['tax_office'] ?? ''))), 0, 64);
		$taxNumber = preg_replace('/\D+/', '', (string) ($data['tax_number'] ?? ''));
		$taxNumber = mb_substr($taxNumber, 0, 20);
		$payment = (string) ($data['payment_method'] ?? '');
		$idUser = isset($data['_stored_id_user']) ? (int) $data['_stored_id_user'] : Customer::getId();
		$idAddress = (int) ($data['id_address'] ?? 0);

		if ($idAddress > 0) {
			if ($idUser <= 0) {
				return self::fail(translate('Address not found'));
			}

			$savedAddress = Address::getForUser($idAddress, $idUser);

			if (!$savedAddress) {
				return self::fail(translate('Address not found'));
			}

			$name = $savedAddress['full_name'];
			$phone = $savedAddress['phone'];
			$city = $savedAddress['city'];
			$district = $savedAddress['district'];
			$address = $savedAddress['address_text'];

			if ($companyName === '' && trim((string) ($savedAddress['company_name'] ?? '')) !== '') {
				$companyName = mb_substr(trim((string) $savedAddress['company_name']), 0, 128);
			}
			if ($taxOffice === '' && trim((string) ($savedAddress['tax_office'] ?? '')) !== '') {
				$taxOffice = mb_substr(trim((string) $savedAddress['tax_office']), 0, 64);
			}
			if ($taxNumber === '' && trim((string) ($savedAddress['tax_number'] ?? '')) !== '') {
				$taxNumber = mb_substr(preg_replace('/\D+/', '', (string) $savedAddress['tax_number']), 0, 20);
			}
		}

		if (array_key_exists('recipient_name', $data)) {
			$name = trim((string) $data['recipient_name']);
		}
		if (array_key_exists('recipient_phone', $data)) {
			$phone = Customer::normalizePhone((string) $data['recipient_phone']);
		}

		if ($name === '') {
			return self::fail(translate('Please enter a valid full name'));
		}

		if ($idUser > 0 && $customerEmail === '') {
			$current = Customer::getCurrent();
			$customerEmail = strtolower(trim((string) ($current['email'] ?? '')));
		}

		if ($idUser <= 0) {
			if ($customerEmail === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
				return self::fail(translate('Please enter a valid email'));
			}
		} elseif ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
			return self::fail(translate('Please enter a valid email'));
		}

		if ($idUser <= 0 && Customer::emailIsRegistered($customerEmail)) {
			return self::fail(translate('This email is already registered'));
		}

		if (!Customer::isValidPhone($phone)) {
			return self::fail(translate('Please enter a valid phone number'));
		}

		if ($idUser <= 0 && Customer::phoneIsRegistered($phone)) {
			return self::fail(translate('This phone is already registered'));
		}

		if ($city === '' || $district === '' || $address === '') {
			return self::fail(translate('Complete delivery address'));
		}

		$paymentMethods = Module::getPaymentMethods();

		if ($paymentMethods !== []) {
			if (!isset($paymentMethods[$payment])) {
				return self::fail(translate('Invalid payment method'));
			}
		} else {
			return self::fail(translate('No payment methods available'));
		}

		if (empty($data['accept_terms'])) {
			return self::fail(translate('Must accept terms'));
		}

		if ($payment === 'cash_on_delivery' && Cart::hasVirtualProducts($cart)) {
			return self::fail(translate('COD not for virtual'));
		}

		$requiresShipping = Cart::requiresShipping($cart);
		$idCargo = (int) ($data['id_cargo'] ?? 0);
		$cargoCompanyName = '';

		if (!class_exists('Cargo') && is_file(dirname(__DIR__) . '/core/Cargo.php')) {
			require_once dirname(__DIR__) . '/core/Cargo.php';
		}

		if (class_exists('Cargo') && $requiresShipping) {
			$activeCargos = Cargo::getList(true);

			if ($activeCargos !== []) {
				if ($idCargo <= 0) {
					$idCargo = Cargo::getSelectedId();
				}

				$cargoRow = Cargo::getById($idCargo);

				if (!$cargoRow || empty($cargoRow['active'])) {
					return self::fail(translate('Please select a carrier'));
				}

				if (!Cargo::isAvailableForCity($cargoRow, $city)) {
					return self::fail(translate('Selected carrier does not serve the delivery city'));
				}

				Cargo::setSelectedId($idCargo);
				$cargoCompanyName = (string) ($cargoRow['name'] ?? '');
				$data['id_cargo'] = $idCargo;
			}
		}

		self::setSelectedPaymentMethod($payment);

		$giftRequested = !empty($data['gift_wrap']);
		self::setGiftWrapSelected($giftRequested);

		// "Önce ödeme" isteyen modül (sanal POS gibi): sipariş henüz OLUŞTURULMAZ.
		// Form verisi session'da bekletilir, müşteri kart sayfasına yönlendirilir.
		// Banka onayından sonra modül Order::placePending() ile siparişi oluşturur.
		if (empty($data['_payment_done'])) {
			$prePayModule = Module::getPaymentModule($payment);

			if ($prePayModule && $prePayModule->paysBeforeOrder) {
				$paymentPage = $prePayModule->getPaymentPageUrl();

				if ($paymentPage === '') {
					return self::fail('Ödeme sayfası yapılandırılmamış');
				}

				$_SESSION['pending_order_data'] = $data;

				return [
					'success' => true,
					'message' => 'Ödeme sayfasına yönlendiriliyorsunuz',
					'id_order' => 0,
					'reference' => '',
					'redirect' => $paymentPage,
				];
			}
		}

		$subtotal = (float) $cart['total'];
		$checkoutSummary = Coupon::getCheckoutSummary($subtotal, $cart);
		$couponDiscount = (float) ($checkoutSummary['coupon_discount'] ?? 0);
		$promotionDiscount = (float) ($checkoutSummary['promotion_discount'] ?? 0);
		$promotionName = (string) ($checkoutSummary['promotion_name'] ?? '');
		$paymentDiscount = (float) ($checkoutSummary['payment_discount'] ?? 0);
		$paymentDiscountLabel = (string) ($checkoutSummary['payment_discount_label'] ?? '');
		$appliedCoupon = Coupon::getApplied();
		$couponCode = $appliedCoupon ? (string) $appliedCoupon['code'] : '';
		$totals = self::getCheckoutTotals(
			$subtotal,
			(float) $checkoutSummary['discount'],
			$cart,
			null,
			$payment,
			$giftRequested,
			$city
		);
		$manualDiscountType = strtolower(trim((string) ($data['manual_discount_type'] ?? 'fixed')));
		$manualDiscountValue = max(0.0, (float) ($data['manual_discount'] ?? 0));
		if ($manualDiscountType === 'percent') {
			$manualDiscountValue = min(100.0, $manualDiscountValue);
			$manualDiscount = min((float) ($totals['total'] ?? 0), round((float) ($totals['subtotal'] ?? $subtotal) * $manualDiscountValue / 100, 2));
		} else {
			$manualDiscountType = 'fixed';
			$manualDiscount = min((float) ($totals['total'] ?? 0), $manualDiscountValue);
		}
		$totals['total'] = max(0.0, (float) $totals['total'] - $manualDiscount);

		if (!empty($data['_reference'])) {
			$reference = (string) $data['_reference'];
			$existingId = (int) DB::getValue('SELECT id_order FROM orders WHERE reference = ? LIMIT 1', [$reference]);

			if ($existingId > 0) {
				return [
					'success' => true,
					'message' => translate('Order placed'),
					'id_order' => $existingId,
					'reference' => $reference,
					'redirect' => '',
				];
			}
		} else {
			$reference = self::generateReference();
		}

		global $db;

		try {
			$db->beginTransaction();

			foreach ($cart['items'] as $item) {
				$idVariation = (int) ($item['id_variation'] ?? 0);
				$product = Product::getById((int) $item['id_product']);
				$lineQty = (float) ($item['qty'] ?? 0);

				if (!$product || !Product::isInStock($product, $lineQty, $idVariation)) {
					throw new RuntimeException('Sepette stokta olmayan ürün var: ' . ($item['product_name'] ?? ''));
				}

				if (Product::isPackProduct($product)) {
					throw new RuntimeException('Set ürünü sepete doğrudan eklenemez: ' . ($item['product_name'] ?? ''));
				}

				if (!Product::decreaseStock((int) $item['id_product'], $lineQty, $idVariation)) {
					throw new RuntimeException('Stok yetersiz: ' . ($item['product_name'] ?? ''));
				}
			}

			if ($couponCode !== '' && !Coupon::reserveUse($couponCode)) {
				throw new RuntimeException('Bu kupon kullanım limitine ulaştı');
			}

			$idOrder = DB::insert('orders', [
				'id_user' => $idUser,
				'reference' => $reference,
				'status' => self::STATUS_PENDING,
				'payment_method' => $payment,
				'customer_name' => $name,
				'customer_phone' => $phone,
				'customer_email' => $customerEmail,
				'company_name' => $companyName,
				'tax_office' => $taxOffice,
				'tax_number' => $taxNumber,
				'address_city' => $city,
				'address_district' => $district,
				'address_text' => $address,
				'note' => $note,
				'coupon_code' => $couponCode,
				'coupon_discount' => $couponDiscount,
				'promotion_name' => $promotionName,
				'promotion_discount' => $promotionDiscount,
				'payment_discount' => $paymentDiscount,
				'payment_discount_label' => mb_substr($paymentDiscountLabel, 0, 128),
				'manual_discount' => $manualDiscount,
				'manual_discount_type' => $manualDiscount > 0 ? $manualDiscountType : '',
				'manual_discount_value' => $manualDiscount > 0 ? $manualDiscountValue : 0,
				'cargo_company' => $cargoCompanyName,
				'subtotal' => $totals['subtotal'],
				'shipping' => $totals['shipping'],
				'gift_wrap' => (int) ($totals['gift_wrap'] ?? 0),
				'gift_wrap_fee' => (float) ($totals['gift_wrap_fee'] ?? 0),
				'stock_restored' => 0,
				'total' => $totals['total'],
			]);

			if (!$idOrder) {
				throw new RuntimeException('Sipariş kaydedilemedi');
			}

			if (empty($data['_reference'])) {
				$reference = self::finalizeOrderIdReference((int) $idOrder, $reference);
			}

			foreach ($cart['items'] as $item) {
				$lineQty = round((float) ($item['qty'] ?? 0), 3);
				$measure = is_array($item['measure'] ?? null) ? $item['measure'] : [];
				$lineMeta = SaleUnit::lineMetaForOrder($measure, $lineQty);
				$lineMeta['personalizations'] = is_array($item['personalizations'] ?? null) ? $item['personalizations'] : [];

				$ok = DB::insert('order_detail', [
					'id_order' => (int) $idOrder,
					'id_product' => (int) $item['id_product'],
					'id_variation' => (int) ($item['id_variation'] ?? 0),
					'product_name' => $item['product_name'],
					'variation_label' => (string) ($item['variation_label'] ?? ''),
					'price' => (float) $item['price'],
					'qty' => $lineQty,
					'total' => (float) $item['line_total'],
					'line_meta' => json_encode($lineMeta, JSON_UNESCAPED_UNICODE),
				]);

				if (!$ok) {
					throw new RuntimeException('Sipariş satırı kaydedilemedi');
				}
			}

			$db->commit();
			Cart::clear();
			self::setGiftWrapSelected(false);

			if (class_exists('ProductLog', false)) {
				foreach ($cart['items'] as $item) {
					ProductLog::logSold(
						(int) ($item['id_product'] ?? 0),
						(float) ($item['qty'] ?? 0),
						(int) $idOrder,
						(string) $reference
					);
				}
			}

			if (class_exists('Marketplace', false)) {
				foreach ($cart['items'] as $item) {
					$idProd = (int) ($item['id_product'] ?? 0);
					if ($idProd > 0) {
						Marketplace::syncProductStockAcrossPlatforms($idProd, null);
					}
				}
			}

			if ($couponCode !== '') {
				Coupon::remove();
			}

			Notification::orderPlaced($idUser, $reference, (float) $totals['total'], (int) $idOrder);

			if ($idUser <= 0) {
				self::grantGuestOrderAccess((int) $idOrder);
			}

			$placedOrder = self::getByIdAdmin((int) $idOrder);

			if ($placedOrder) {
				AdminNotification::notifyNewOrder($placedOrder);
				Mail::sendOrderConfirmation($placedOrder);

				if (class_exists('Module', false)) {
					Module::runHook('order.placed', [$placedOrder]);
				}
			}

			if ($idAddress === 0 && $idUser > 0 && !empty($data['save_address'])) {
				Address::save($idUser, [
					'label' => isset($data['address_label']) ? $data['address_label'] : '',
					'full_name' => $name,
					'phone' => $phone,
					'company_name' => $companyName,
					'tax_office' => $taxOffice,
					'tax_number' => $taxNumber,
					'city' => $city,
					'district' => $district,
					'address_text' => $address,
					'is_default' => isset($data['set_default_address']) ? $data['set_default_address'] : 0,
				]);
			}

			// Ödeme modülünü devreye al: PayTR gibi modüller redirect dönebilir.
			// Sipariş bu noktada kaydedildi; modül hatası siparişi iptal etmemeli.
			// Ödeme zaten alındıysa (_payment_done) processPayment atlanır.
			$redirect = '';
			$paymentModule = empty($data['_payment_done']) ? Module::getPaymentModule($payment) : null;

			if ($paymentModule) {
				try {
					$orderRow = self::getByIdAdmin((int) $idOrder);
					$process = $paymentModule->processPayment($orderRow ? $orderRow : []);

					if (!empty($process['redirect'])) {
						$redirect = (string) $process['redirect'];
					}
				} catch (Exception $e) {
					// Modül hatasında standart onay sayfasına devam edilir
				}
			}

			return [
				'success' => true,
				'message' => translate('Order placed'),
				'id_order' => (int) $idOrder,
				'reference' => $reference,
				'redirect' => $redirect,
			];
		} catch (Exception $e) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}

			return self::fail(translate('Order create failed'));
		}
	}

	/** Kart sayfası bekleyen bir checkout var mı? */
	public static function hasPendingPayment(): bool
	{
		return !empty($_SESSION['pending_order_data']);
	}

	/**
	 * Banka onayı alındıktan sonra ödeme modülü tarafından çağrılır:
	 * session'da bekletilen checkout verisiyle siparişi gerçekten oluşturur.
	 * Stok ve adres tekrar doğrulanır (kart sayfasında beklerken değişmiş olabilir).
	 */
	public static function placePending(): array
	{
		$data = isset($_SESSION['pending_order_data']) ? $_SESSION['pending_order_data'] : null;

		if (!is_array($data)) {
			return self::fail('Bekleyen sipariş bulunamadı, lütfen tekrar deneyin');
		}

		$data['_payment_done'] = 1;
		$result = self::place($data);

		if ($result['success']) {
			unset($_SESSION['pending_order_data']);
		}

		return $result;
	}

	/** Müşteri ödemeden vazgeçtiyse bekleyen checkout verisini temizler */
	public static function clearPendingPayment(): void
	{
		unset($_SESSION['pending_order_data']);
	}

	public static function grantGuestOrderAccess(int $idOrder): void
	{
		if ($idOrder <= 0 || session_status() !== PHP_SESSION_ACTIVE) {
			return;
		}

		if (!isset($_SESSION['guest_order_ids']) || !is_array($_SESSION['guest_order_ids'])) {
			$_SESSION['guest_order_ids'] = [];
		}

		$_SESSION['guest_order_ids'][$idOrder] = time();

		if (count($_SESSION['guest_order_ids']) > 5) {
			asort($_SESSION['guest_order_ids']);
			$_SESSION['guest_order_ids'] = array_slice($_SESSION['guest_order_ids'], -5, null, true);
		}
	}

	/** Misafir siparişindeki iletişim/adres alanlarını üyelik formundan günceller */
	public static function updateGuestContact(int $idOrder, array $data): bool
	{
		if ($idOrder <= 0) {
			return false;
		}

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order || (int) ($order['id_user'] ?? 0) > 0) {
			return false;
		}

		$name = mb_substr(trim(strip_tags((string) ($data['customer_name'] ?? ''))), 0, 128);
		$phone = Customer::normalizePhone((string) ($data['customer_phone'] ?? ''));
		$email = strtolower(trim((string) ($data['customer_email'] ?? '')));
		$city = mb_substr(trim(strip_tags((string) ($data['address_city'] ?? ''))), 0, 64);
		$district = mb_substr(trim(strip_tags((string) ($data['address_district'] ?? ''))), 0, 64);
		$address = mb_substr(trim(strip_tags((string) ($data['address_text'] ?? ''))), 0, 500);

		return DB::update('orders', [
			'customer_name' => $name,
			'customer_phone' => $phone,
			'customer_email' => $email,
			'address_city' => $city,
			'address_district' => $district,
			'address_text' => $address,
		], 'id_order = :id_order', ['id_order' => $idOrder]) !== false;
	}

	/** Misafir siparişi, aynı e-posta veya telefonla üye olunca / girişte hesaba bağlar */
	public static function attachGuestOrdersToUser(int $idUser): void
	{
		if ($idUser <= 0) {
			return;
		}

		$user = DB::getRowSafe('users', 'id_user = ?', [$idUser]);

		if (!$user) {
			return;
		}

		$userEmail = strtolower(trim((string) ($user['email'] ?? '')));
		$userPhone = Customer::normalizePhone((string) ($user['phone'] ?? ''));
		$ids = [];
		$sessionIds = [];

		if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['guest_order_ids']) && is_array($_SESSION['guest_order_ids'])) {
			foreach (array_keys($_SESSION['guest_order_ids']) as $sessionOrderId) {
				$sessionIds[] = (int) $sessionOrderId;
				$ids[] = (int) $sessionOrderId;
			}
		}

		if ($userEmail !== '') {
			$emailRows = DB::execute(
				'SELECT id_order FROM orders WHERE id_user = 0 AND customer_email = ? ORDER BY id_order DESC LIMIT 20',
				[$userEmail]
			) ?: [];

			foreach ($emailRows as $row) {
				$ids[] = (int) ($row['id_order'] ?? 0);
			}
		}

		if ($userPhone !== '') {
			$phoneRows = DB::execute(
				'SELECT id_order FROM orders WHERE id_user = 0 AND customer_phone = ? ORDER BY id_order DESC LIMIT 20',
				[$userPhone]
			) ?: [];

			foreach ($phoneRows as $row) {
				$ids[] = (int) ($row['id_order'] ?? 0);
			}
		}

		$ids = array_values(array_unique(array_filter($ids)));

		foreach ($ids as $idOrder) {
			if ($idOrder <= 0) {
				continue;
			}

			$order = DB::getRowSafe('orders', 'id_order = ? AND id_user = 0', [$idOrder]);

			if (!$order) {
				continue;
			}

			$orderEmail = strtolower(trim((string) ($order['customer_email'] ?? '')));
			$orderPhone = Customer::normalizePhone((string) ($order['customer_phone'] ?? ''));
			$emailMatch = $userEmail !== '' && $orderEmail !== '' && hash_equals($userEmail, $orderEmail);
			$phoneMatch = $userPhone !== '' && $orderPhone !== '' && hash_equals($userPhone, $orderPhone);
			$fromSession = in_array($idOrder, $sessionIds, true);

			if (!$fromSession && !$emailMatch && !$phoneMatch) {
				continue;
			}

			DB::update(
				'orders',
				['id_user' => $idUser],
				'id_order = :attach_id_order AND id_user = 0',
				['attach_id_order' => $idOrder]
			);
		}
	}

	public static function guestCanViewOrder(int $idOrder): bool
	{
		return $idOrder > 0
			&& session_status() === PHP_SESSION_ACTIVE
			&& !empty($_SESSION['guest_order_ids'][$idOrder]);
	}

	public static function getByIdForViewer(int $idOrder): ?array
	{
		$idUser = Customer::getId();

		if ($idUser > 0) {
			$order = self::getByIdForUser($idOrder, $idUser);

			if ($order) {
				return $order;
			}

			// Logged-in users must not inherit another customer's order via guest_order_ids.
			if (!self::guestCanViewOrder($idOrder)) {
				return null;
			}

			$guestOrder = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

			if (!$guestOrder || (int) ($guestOrder['id_user'] ?? 0) !== 0) {
				return null;
			}

			return self::hydrateCustomerOrder($guestOrder, 0);
		}

		if (!self::guestCanViewOrder($idOrder)) {
			return null;
		}

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return null;
		}

		return self::hydrateCustomerOrder($order, (int) ($order['id_user'] ?? 0));
	}

	public static function getByIdForUser(int $idOrder, int $idUser): ?array
	{
		$order = DB::getRowSafe('orders', 'id_order = ? AND id_user = ?', [$idOrder, $idUser]);

		if (!$order) {
			return null;
		}

		return self::hydrateCustomerOrder($order, $idUser);
	}

	private static function hydrateCustomerOrder(array $order, int $idUser): array
	{
		self::ensureSchema();
		$idOrder = (int) $order['id_order'];

		if (self::isPaymentAccepted((int) $order['status']) && class_exists('VirtualProduct', false)) {
			VirtualProduct::fulfillOrder($idOrder);
		}

		$order['status_label'] = self::getStatusLabel((int) $order['status']);
		$order['payment_label'] = self::getPaymentLabel($order['payment_method']);
		$order['subtotal'] = (float) ($order['subtotal'] ?? 0);
		$order['shipping'] = (float) ($order['shipping'] ?? 0);
		$order['total'] = (float) ($order['total'] ?? 0);
		$order['subtotal_formatted'] = Tools::displayPrice($order['subtotal']);
		$order['shipping_formatted'] = $order['shipping'] > 0
			? Tools::displayPrice($order['shipping'])
			: translate('Free');
		$order['total_formatted'] = Tools::displayPrice($order['total']);
		$order = self::enrichGiftWrapFields($order);
		$order['coupon_code'] = (string) ($order['coupon_code'] ?? '');
		$order['coupon_discount'] = (float) ($order['coupon_discount'] ?? 0);
		$order['coupon_discount_formatted'] = Tools::displayPrice($order['coupon_discount']);
		$order['promotion_name'] = (string) ($order['promotion_name'] ?? '');
		$order['promotion_discount'] = (float) ($order['promotion_discount'] ?? 0);
		$order['promotion_discount_formatted'] = Tools::displayPrice($order['promotion_discount']);
		$order['payment_discount'] = (float) ($order['payment_discount'] ?? 0);
		$order['payment_discount_formatted'] = Tools::displayPrice($order['payment_discount']);
		$order['payment_discount_label'] = (string) ($order['payment_discount_label'] ?? '');
		$order['manual_discount'] = (float) ($order['manual_discount'] ?? 0);
		$order['manual_discount_formatted'] = Tools::displayPrice($order['manual_discount']);
		$order['manual_discount_type'] = (string) ($order['manual_discount_type'] ?? '');
		$order['manual_discount_value'] = (float) ($order['manual_discount_value'] ?? 0);
		$order['date_formatted'] = Tools::formatDate3($order['date_add']);
		$order = self::enrichInvoiceFields($order);
		$order = self::enrichCargoFields($order);
		$order['items'] = DB::execute(
			'SELECT od.*, p.barcode, p.stock_code, p.vat, p.product_type, p.virtual_kind
			FROM order_detail od
			LEFT JOIN products p ON p.id_product = od.id_product
			WHERE od.id_order = ?
			ORDER BY od.id_order_detail ASC',
			[$idOrder]
		) ?: [];

		foreach ($order['items'] as &$item) {
			$lineMetaData = json_decode((string) ($item['line_meta'] ?? ''), true);
			$item['personalizations'] = is_array($lineMetaData['personalizations'] ?? null) ? $lineMetaData['personalizations'] : [];
			$item['price_formatted'] = Tools::displayPrice($item['price']);
			$item['total_formatted'] = Tools::displayPrice($item['total']);
			SaleUnit::enrichOrderItem($item);
			VirtualProduct::enrichOrderItem($item, $idUser, (int) $order['status']);
		}
		unset($item);

		return $order;
	}

	/**
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	private static function enrichCargoFields(array $row): array
	{
		$cargoName = trim((string) ($row['cargo_company'] ?? ''));
		$cargo = class_exists('Cargo') && $cargoName !== '' ? Cargo::getByName($cargoName) : null;
		$row['cargo_name'] = $cargoName;
		$row['cargo_logo_url'] = class_exists('Cargo')
			? (Cargo::resolveLogoUrl($cargoName, $cargo ? (int) $cargo['id_cargo'] : null) ?? '')
			: '';
		$row['tracking_number'] = trim((string) ($row['tracking_number'] ?? ''));
		$row['tracking_url'] = '';

		if ($row['tracking_number'] !== '' && class_exists('Cargo')) {
			$row['tracking_url'] = Cargo::buildTrackingUrl($row['tracking_number'], $cargo ?: $cargoName);
		}

		return $row;
	}

	public static function getUserOrders(int $idUser): array
	{
		$rows = DB::execute(
			'SELECT * FROM orders WHERE id_user = ? ORDER BY id_order DESC',
			[$idUser]
		);

		if (!$rows) {
			return [];
		}

		foreach ($rows as &$row) {
			$row['status_label'] = self::getStatusLabel((int) $row['status']);
			$row['payment_label'] = self::getPaymentLabel($row['payment_method']);
			$row['total_formatted'] = Tools::displayPrice($row['total']);
			$row['date_formatted'] = Tools::formatDate3($row['date_add']);
		}
		unset($row);

		return $rows;
	}

	public static function enrichUserOrderRows(array $rows): array
	{
		foreach ($rows as &$row) {
			$idOrder = (int) $row['id_order'];
			$status = (int) $row['status'];

			$row['status_label'] = self::getStatusLabel($status);
			$row['status_class'] = self::getStatusBadgeClass($status);
			$row['payment_label'] = self::getPaymentLabel($row['payment_method']);
			$row['total_formatted'] = Tools::displayPrice($row['total']);
			$row['date_formatted'] = Tools::formatDate3($row['date_add']);
			$row['is_ongoing'] = in_array($status, [self::STATUS_PENDING, self::STATUS_PAID, self::STATUS_PROCESSING, self::STATUS_SHIPPED], true);
			$row['is_cancelled'] = $status === self::STATUS_CANCELLED;
			$row['is_returned'] = in_array($status, [self::STATUS_RETURNED, self::STATUS_RETURN_PENDING], true);
			$row['is_return_pending'] = $status === self::STATUS_RETURN_PENDING;
			$row['is_return_completed'] = $status === self::STATUS_RETURNED;
			$row['is_delivered'] = $status === self::STATUS_DELIVERED;

			$items = DB::execute(
				'SELECT od.*, i.id_image
				FROM order_detail od
				LEFT JOIN images i ON i.id_product = od.id_product AND i.cover = 1
				WHERE od.id_order = ?
				ORDER BY od.id_order_detail ASC',
				[$idOrder]
			) ?: [];

			$row['item_count'] = count($items);
			$qtySum = 0.0;
			foreach ($items as $item) {
				$qtySum += (float) ($item['qty'] ?? 0);
			}
			$row['qty_total'] = $qtySum;
			$row['qty_label'] = abs($qtySum - round($qtySum)) < 0.001
				? (string) (int) round($qtySum)
				: rtrim(rtrim(number_format($qtySum, 3, ',', ''), '0'), ',');
			$group = 'other';
			$step = 1;
			if ($status === self::STATUS_PROCESSING) {
				$step = 2;
			} elseif ($status === self::STATUS_SHIPPED) {
				$step = 3;
				$group = 'shipped';
			} elseif ($status === self::STATUS_DELIVERED) {
				$step = 4;
				$group = 'delivered';
			} elseif (in_array($status, [self::STATUS_CANCELLED, self::STATUS_RETURNED, self::STATUS_RETURN_PENDING], true)) {
				$step = 0;
				$group = 'cancelled';
			}
			$row['board_step'] = $step;
			$row['board_group'] = $group;
			$row['board_ts'] = (int) strtotime((string) $row['date_add']);
			$first = $items[0] ?? null;
			$row['thumb_product'] = (string) ($first['product_name'] ?? '');
			$row['first_product_id'] = (int) ($first['id_product'] ?? 0);
			$row['can_review'] = $status === self::STATUS_DELIVERED && $row['first_product_id'] > 0;
			$row['location'] = trim(($row['address_city'] ?? '') . '/' . ($row['address_district'] ?? ''), '/');
			$row['date_full'] = date('d.m.Y H:i', strtotime((string) $row['date_add']));

			$shipping = (float) ($row['shipping'] ?? 0);
			$row['shipping_formatted'] = $shipping > 0
				? Tools::displayPrice($shipping)
				: translate('Free');

			$row = self::enrichCargoFields($row);

			$thumbs = [];

			foreach ($items as $item) {
				if (empty($item['id_image'])) {
					continue;
				}

				$url = Product::getImageUrl((int) $item['id_image']);

				if ($url !== '' && !in_array($url, $thumbs, true)) {
					$thumbs[] = $url;
				}

				if (count($thumbs) >= 3) {
					break;
				}
			}

			$row['thumb_url'] = $thumbs[0] ?? Product::getImageUrl(!empty($first['id_image']) ? (int) $first['id_image'] : null);
			$row['thumb_urls'] = $thumbs !== [] ? $thumbs : [$row['thumb_url']];
			$row = self::enrichInvoiceFields($row);
		}
		unset($row);

		return $rows;
	}

	public static function canCustomerCancel(int $status): bool
	{
		return in_array($status, [self::STATUS_PENDING, self::STATUS_PAID, self::STATUS_PROCESSING], true);
	}

	/** Ana sayfa: teslim edilmemiş son siparişler (en fazla 3). */
	public static function getActiveOrdersForViewer(int $limit = 3): array
	{
		$limit = max(1, min(3, $limit));
		$exclude = [self::STATUS_DELIVERED, self::STATUS_CANCELLED, self::STATUS_RETURNED, self::STATUS_RETURN_PENDING];
		$idUser = Customer::getId();
		$rows = [];

		if ($idUser > 0) {
			$rows = DB::execute(
				'SELECT * FROM orders
				 WHERE id_user = ? AND status NOT IN (?, ?, ?, ?)
				 ORDER BY id_order DESC
				 LIMIT ' . $limit,
				[$idUser, self::STATUS_DELIVERED, self::STATUS_CANCELLED, self::STATUS_RETURNED, self::STATUS_RETURN_PENDING]
			) ?: [];
		} elseif (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['guest_order_ids']) && is_array($_SESSION['guest_order_ids'])) {
			$ids = array_values(array_filter(array_map('intval', array_keys($_SESSION['guest_order_ids']))));

			if ($ids !== []) {
				$placeholders = implode(',', array_fill(0, count($ids), '?'));
				$params = array_merge($ids, $exclude);
				$rows = DB::execute(
					'SELECT * FROM orders
					 WHERE id_order IN (' . $placeholders . ')
					   AND id_user = 0
					   AND status NOT IN (?, ?, ?, ?)
					 ORDER BY id_order DESC
					 LIMIT ' . $limit,
					$params
				) ?: [];
			}
		}

		return array_map([self::class, 'enrichActiveOrderCard'], $rows);
	}

	public static function getStatusProgress(int $status): int
	{
		switch ((int) $status) {
			case self::STATUS_PENDING:
				return 10;
			case self::STATUS_PAID:
				return 20;
			case self::STATUS_PROCESSING:
				return 25;
			case self::STATUS_SHIPPED:
				return 70;
			case self::STATUS_DELIVERED:
				return 100;
			case self::STATUS_RETURNED:
			case self::STATUS_RETURN_PENDING:
				return 100;
			default:
				return 5;
		}
	}

	public static function getStatusStepLabel(int $status): string
	{
		switch ((int) $status) {
			case self::STATUS_PENDING:
				return 'Sipariş alındı';
			case self::STATUS_PAID:
				return translate('Order status paid');
			case self::STATUS_PROCESSING:
				return 'Hazırlanıyor';
			case self::STATUS_SHIPPED:
				return 'Kuryeye verildi';
			case self::STATUS_DELIVERED:
				return translate('Order status delivered');
			case self::STATUS_RETURNED:
				return translate('Order status returned');
			case self::STATUS_RETURN_PENDING:
				return translate('Order status return pending');
			default:
				return self::getStatusLabel((int) $status);
		}
	}

	private static function enrichActiveOrderCard(array $order): array
	{
		$status = (int) ($order['status'] ?? 0);

		$order['status_label'] = self::getStatusLabel($status);
		$order['status_step_label'] = self::getStatusStepLabel($status);
		$order['status_progress'] = self::getStatusProgress($status);
		$order['time_ago'] = Tools::timeAgo((string) ($order['date_add'] ?? ''));
		$order['total_formatted'] = Tools::displayPrice((float) ($order['total'] ?? 0));

		return $order;
	}

	public static function trackByReference(string $reference, ?int $idUser = null): ?array
	{
		$reference = strtoupper(trim($reference));

		if ($reference === '' || !self::isValidPublicReference($reference)) {
			return null;
		}

		if ($idUser) {
			return self::getByReferenceForUser($reference, $idUser);
		}

		$order = DB::getRowSafe('orders', 'reference = ?', [$reference]);

		if (!$order) {
			return null;
		}

		return [
			'id_order' => (int) $order['id_order'],
			'reference' => $order['reference'],
			'status' => (int) $order['status'],
			'status_label' => self::getStatusLabel((int) $order['status']),
			'date_formatted' => Tools::formatDate3($order['date_add']),
			'public' => true,
		];
	}

	public static function getByReferenceForUser(string $reference, int $idUser): ?array
	{
		$reference = strtoupper(trim($reference));
		$order = DB::getRowSafe('orders', 'reference = ? AND id_user = ?', [$reference, $idUser]);

		if (!$order) {
			return null;
		}

		return self::getByIdForUser((int) $order['id_order'], $idUser);
	}

	public static function getStatusOptions(): array
	{
		return [
			self::STATUS_PENDING => self::getStatusLabel(self::STATUS_PENDING),
			self::STATUS_PAID => self::getStatusLabel(self::STATUS_PAID),
			self::STATUS_PROCESSING => self::getStatusLabel(self::STATUS_PROCESSING),
			self::STATUS_SHIPPED => self::getStatusLabel(self::STATUS_SHIPPED),
			self::STATUS_DELIVERED => self::getStatusLabel(self::STATUS_DELIVERED),
			self::STATUS_CANCELLED => self::getStatusLabel(self::STATUS_CANCELLED),
			self::STATUS_RETURN_PENDING => self::getStatusLabel(self::STATUS_RETURN_PENDING),
			self::STATUS_RETURNED => self::getStatusLabel(self::STATUS_RETURNED),
		];
	}

	public static function getStatusBadgeClass(int $status): string
	{
		$map = [
			self::STATUS_PENDING => 'pending',
			self::STATUS_PAID => 'paid',
			self::STATUS_PROCESSING => 'processing',
			self::STATUS_SHIPPED => 'shipped',
			self::STATUS_DELIVERED => 'delivered',
			self::STATUS_CANCELLED => 'cancelled',
			self::STATUS_RETURN_PENDING => 'return-pending',
			self::STATUS_RETURNED => 'returned',
		];

		return $map[$status] ?? 'default';
	}

	public static function enrichAdminRows(array $rows, bool $withLines = false): array
	{
		$orderIds = [];

		foreach ($rows as $row) {
			$id = (int) ($row['id_order'] ?? 0);

			if ($id > 0) {
				$orderIds[] = $id;
			}
		}

		$costMap = self::getAdminCostMap($orderIds);
		$linesMap = $withLines ? self::getAdminLinesMap($orderIds) : [];
		$siteName = trim((string) Settings::get('SITE_NAME'));

		if ($siteName === '') {
			$siteName = 'Store';
		}

		foreach ($rows as &$row) {
			$idOrder = (int) ($row['id_order'] ?? 0);
			$row['location'] = trim(($row['address_city'] ?? '') . '/' . ($row['address_district'] ?? ''), '/');
			$row['status_class'] = self::getStatusBadgeClass((int) $row['status']);
			$row['date_full'] = date('Y-m-d H:i:s', strtotime((string) $row['date_add']));
			$row['date_list'] = date('d.m.Y H:i', strtotime((string) $row['date_add']));

			$row = self::enrichCargoFields($row);

			$row['gift_wrap'] = (int) ($row['gift_wrap'] ?? 0);
			$row['has_gift_wrap'] = $row['gift_wrap'] === 1;

			$channel = self::resolveAdminChannel($row);
			$row['channel'] = $channel;
			$row['channel_label'] = $channel === 'pos' ? 'POS' : $siteName;

			$total = (float) ($row['total'] ?? 0);
			$shipping = (float) ($row['shipping'] ?? 0);
			$cost = (float) ($costMap[$idOrder] ?? 0);
			$profit = round($total - $cost - $shipping, 2);
			$profitRate = $total > 0 ? round(($profit / $total) * 100, 2) : 0.0;

			$row['cost'] = $cost;
			$row['cost_formatted'] = Tools::displayPrice($cost);
			$row['shipping_amount'] = $shipping;
			$row['profit'] = $profit;
			$row['profit_formatted'] = Tools::displayPrice($profit);
			$row['profit_rate'] = $profitRate;
			$row['profit_rate_formatted'] = number_format($profitRate, 2, ',', '.') . '%';
			$row['is_profit'] = $profit >= 0;

			$row = self::enrichInvoiceFields($row);
			$status = (int) ($row['status'] ?? 0);
			$row['is_packed'] = in_array($status, [self::STATUS_PROCESSING, self::STATUS_SHIPPED, self::STATUS_DELIVERED], true);
			$row['ship_tone'] = 'none';
			if ($status === self::STATUS_SHIPPED || $status === self::STATUS_DELIVERED) {
				$row['ship_tone'] = 'shipped';
			} elseif ($status === self::STATUS_PROCESSING || $status === self::STATUS_PAID) {
				$row['ship_tone'] = 'today';
			} elseif ($status === self::STATUS_PENDING) {
				$row['ship_tone'] = 'later';
			} elseif ($status === self::STATUS_CANCELLED || $status === self::STATUS_RETURNED) {
				$row['ship_tone'] = 'overdue';
			}

			$lines = $linesMap[$idOrder] ?? [];
			$row['lines'] = $lines;
			$row['lines_count'] = count($lines);

			$first = $lines[0] ?? null;

			if ($first === null) {
				$firstItem = DB::execute(
					'SELECT od.product_name, od.id_product, i.id_image
					 FROM order_detail od
					 LEFT JOIN products p ON p.id_product = od.id_product
					 LEFT JOIN images i ON p.id_product = i.id_product AND i.cover = 1
					 WHERE od.id_order = ?
					 ORDER BY od.id_order_detail ASC
					 LIMIT 1',
					[$idOrder]
				);
				$first = $firstItem[0] ?? null;
			}

			$row['thumb_product'] = (string) ($first['product_name'] ?? '');

			$thumbs = [];
			foreach ($lines as $line) {
				if (empty($line['id_image'])) {
					continue;
				}
				$url = Product::getImageUrl((int) $line['id_image']);
				if ($url !== '' && !in_array($url, $thumbs, true)) {
					$thumbs[] = $url;
				}
				if (count($thumbs) >= 3) {
					break;
				}
			}

			if (!empty($first['id_image'])) {
				$row['thumb_url'] = Product::getImageUrl((int) $first['id_image']);
			} elseif ($thumbs !== []) {
				$row['thumb_url'] = $thumbs[0];
			} else {
				$row['thumb_url'] = Product::getImageUrl(null);
			}

			if ($thumbs === [] && $row['thumb_url'] !== '') {
				$thumbs[] = $row['thumb_url'];
			}

			$row['thumb_urls'] = $thumbs;
		}
		unset($row);

		return $rows;
	}

	/** @param int[] $orderIds @return array<int, float> */
	private static function getAdminCostMap(array $orderIds): array
	{
		$orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));

		if ($orderIds === []) {
			return [];
		}

		$placeholders = implode(',', array_fill(0, count($orderIds), '?'));
		$rows = DB::execute(
			"SELECT od.id_order, COALESCE(SUM(od.qty * COALESCE(p.cost, 0)), 0) AS cost_total
			 FROM order_detail od
			 LEFT JOIN products p ON p.id_product = od.id_product
			 WHERE od.id_order IN ($placeholders)
			 GROUP BY od.id_order",
			$orderIds
		) ?: [];

		$map = [];

		foreach ($rows as $row) {
			$map[(int) $row['id_order']] = (float) $row['cost_total'];
		}

		return $map;
	}

	/**
	 * @param int[] $orderIds
	 * @return array<int, list<array<string, mixed>>>
	 */
	private static function getAdminLinesMap(array $orderIds): array
	{
		$orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));

		if ($orderIds === []) {
			return [];
		}

		$placeholders = implode(',', array_fill(0, count($orderIds), '?'));
		$rows = DB::execute(
			"SELECT od.id_order, od.id_order_detail, od.id_product, od.product_name, od.qty, od.price, od.total,
				p.stock_code, p.barcode, p.vat, p.cost, i.id_image
			 FROM order_detail od
			 LEFT JOIN products p ON p.id_product = od.id_product
			 LEFT JOIN images i ON p.id_product = i.id_product AND i.cover = 1
			 WHERE od.id_order IN ($placeholders)
			 ORDER BY od.id_order ASC, od.id_order_detail ASC",
			$orderIds
		) ?: [];

		$map = [];

		foreach ($rows as $row) {
			$idOrder = (int) $row['id_order'];
			$qty = (float) $row['qty'];
			$lineTotal = (float) $row['total'];
			$unitCost = (float) ($row['cost'] ?? 0);
			$lineCost = round($qty * $unitCost, 2);
			$vatPct = (float) ($row['vat'] ?? 20);
			if ($vatPct <= 0) {
				$vatPct = 20.0;
			}
			$vatTotal = round($lineTotal * ($vatPct / (100 + $vatPct)), 2);
			$lineProfit = round($lineTotal - $lineCost, 2);
			$lineProfitPct = $lineTotal > 0 ? abs(round(($lineProfit / $lineTotal) * 100, 2)) : 0.0;

			$row['qty_formatted'] = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
			$row['price_formatted'] = Tools::displayPrice((float) $row['price']);
			$row['total_formatted'] = Tools::displayPrice($lineTotal);
			$row['vat_pct'] = $vatPct;
			$row['vat_total'] = $vatTotal;
			$row['vat_total_formatted'] = Tools::displayPrice($vatTotal);
			$row['line_cost'] = $lineCost;
			$row['line_cost_formatted'] = Tools::displayPrice($lineCost);
			$row['line_profit'] = $lineProfit;
			$row['line_profit_pct'] = $lineProfitPct;
			$row['is_line_profit'] = $lineProfit >= 0;
			$row['image_url'] = !empty($row['id_image'])
				? Product::getImageUrl((int) $row['id_image'])
				: '../img/default.jpg';
			$map[$idOrder][] = $row;
		}

		return $map;
	}

	/** @param array<string, mixed> $row */
	public static function resolveAdminChannel(array $row): string
	{
		$method = strtolower(trim((string) ($row['payment_method'] ?? '')));
		$reference = strtoupper(trim((string) ($row['reference'] ?? '')));

		if (strpos($method, 'pos_') === 0 || strpos($reference, 'POS-') === 0) {
			return 'pos';
		}

		return 'store';
	}

	/** @return array{used: int, quota: int, pct: float} */
	/**
	 * Summary tiles for the orders list: today, preparing, wire pending, shipped.
	 *
	 * @return array<string, array{count: int, count_label: string, revenue_formatted: string}>
	 */
	public static function getOrdersBoardStats(): array
	{
		$today = date('Y-m-d');
		$wire = "status = ? AND (payment_method LIKE '%transfer%' OR payment_method LIKE '%havale%' OR payment_method LIKE '%wire%' OR payment_method = 'bankwire')";

		return [
			'today' => self::orderStatRow('DATE(date_add) = ?', [$today]),
			'preparing' => self::orderStatRow('status = ?', [self::STATUS_PROCESSING]),
			'wire' => self::orderStatRow($wire, [self::STATUS_PENDING]),
			'shipped' => self::orderStatRow('status = ?', [self::STATUS_SHIPPED]),
			'delivered' => self::orderStatRow('status = ?', [self::STATUS_DELIVERED]),
		];
	}

	/**
	 * @param list<int|string> $params
	 * @return array{count: int, count_label: string, revenue_formatted: string}
	 */
	private static function orderStatRow(string $where, array $params): array
	{
		$rows = DB::execute(
			'SELECT COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS revenue FROM orders WHERE ' . $where,
			$params
		) ?: [];
		$row = $rows[0] ?? [];
		$count = (int) ($row['cnt'] ?? 0);

		return [
			'count' => $count,
			'count_label' => number_format($count, 0, ',', '.'),
			'revenue_formatted' => Tools::displayPrice($row['revenue'] ?? 0),
		];
	}

	public static function getOrderGoalStats(): array
	{
		$used = self::countAdmin(0);
		$quota = (int) Settings::get('ORDER_GOAL_TARGET');

		if ($quota < 1) {
			$quota = 500;
		}

		$pct = round(($used / $quota) * 100, 2);

		if ($pct > 100) {
			$pct = 100.0;
		}

		return [
			'used' => $used,
			'quota' => $quota,
			'pct' => $pct,
		];
	}

	public static function saveOrderGoalTarget(int $quota): bool
	{
		$quota = max(1, min(1000000, $quota));

		return Settings::set('ORDER_GOAL_TARGET', (string) $quota);
	}

	public static function getDashboardRecentOrders(int $limit = 15): array
	{
		return self::enrichAdminRows(self::getAdminList(0, $limit, 0), true);
	}

	public static function getAdminList(int $status = 0, int $limit = 30, int $offset = 0, string $dateFrom = '', string $dateTo = '', array $filters = []): array
	{
		$sql = 'SELECT * FROM orders WHERE 1=1';
		$params = [];

		self::applyAdminFilters($sql, $params, $status, $dateFrom, $dateTo, $filters);

		$sort = (string) ($filters['sort'] ?? 'date');
		$dir = strtolower((string) ($filters['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
		$orderBy = trim((string) ($filters['order_by'] ?? ''));

		if ($orderBy === '') {
			$columns = [
				'date' => 'date_add',
				'total' => 'total',
				'id' => 'id_order',
				'reference' => 'reference',
			];

			if (isset($columns[$sort])) {
				$tie = $sort === 'id' ? '' : ', id_order ' . $dir;
				$orderBy = $columns[$sort] . ' ' . $dir . $tie;
			} else {
				$orderBy = 'date_add DESC, id_order DESC';
			}
		}

		$sql .= ' ORDER BY ' . $orderBy . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;

		$rows = DB::execute($sql, $params) ?: [];

		foreach ($rows as &$row) {
			$row['status_label'] = self::getStatusLabel((int) $row['status']);
			$row['payment_label'] = self::getPaymentLabel((string) $row['payment_method']);
			$row['total_formatted'] = Tools::displayPrice($row['total']);
			$row['date_formatted'] = Tools::formatDate3($row['date_add']);
		}
		unset($row);

		return $rows;
	}

	public static function countAdminByStatus(array $filters): array
	{
		$sql = 'SELECT status, COUNT(*) AS total FROM orders WHERE 1=1';
		$params = [];
		self::applyAdminFilters($sql, $params, 0, $filters['date_from'], $filters['date_to'], $filters);

		return array_map('intval', array_column(DB::execute($sql . ' GROUP BY status', $params) ?: [], 'total', 'status'));
	}

	public static function countAdmin(int $status = 0, string $dateFrom = '', string $dateTo = '', array $filters = []): int
	{
		$sql = 'SELECT COUNT(*) FROM orders WHERE 1=1';
		$params = [];

		self::applyAdminFilters($sql, $params, $status, $dateFrom, $dateTo, $filters);

		return (int) DB::getValue($sql, $params);
	}

	/**
	 * Filter-aware sales summary for the admin orders report.
	 *
	 * @return array<string, int|float|string>
	 */
	public static function getAdminReportStats(int $status = 0, array $filters = []): array
	{
		$cancelled = self::STATUS_CANCELLED;
		$returned = self::STATUS_RETURNED;
		$returnPending = self::STATUS_RETURN_PENDING;
		$processing = self::STATUS_PROCESSING;
		$pending = self::STATUS_PENDING;
		$shipped = self::STATUS_SHIPPED;

		$sql = 'SELECT
			COUNT(*) AS order_count,
			COALESCE(SUM(CASE WHEN status NOT IN (?, ?, ?) THEN total ELSE 0 END), 0) AS sales_total,
			COALESCE(SUM(CASE WHEN status NOT IN (?, ?, ?) THEN 1 ELSE 0 END), 0) AS completed_count,
			COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS cargo_waiting,
			COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS payment_waiting,
			COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS shipped_count,
			COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END), 0) AS cancelled_or_returned
			FROM orders WHERE 1=1';
		$params = [
			$cancelled, $returned, $returnPending,
			$cancelled, $returned, $returnPending,
			$processing,
			$pending,
			$shipped,
			$cancelled, $returned, $returnPending,
		];

		self::applyAdminFilters(
			$sql,
			$params,
			$status,
			(string) ($filters['date_from'] ?? ''),
			(string) ($filters['date_to'] ?? ''),
			$filters
		);

		$row = (DB::execute($sql, $params) ?: [[]])[0] ?? [];
		$orderCount = (int) ($row['order_count'] ?? 0);
		$completedCount = (int) ($row['completed_count'] ?? 0);
		$salesTotal = (float) ($row['sales_total'] ?? 0);

		$previousFilters = $filters;
		$previousFilters['date_from'] = '';
		$previousFilters['date_to'] = '';
		$previousSales = self::getAdminReportPreviousSales($status, $previousFilters, $filters);

		return [
			'order_count' => $orderCount,
			'sales_total' => $salesTotal,
			'sales_total_formatted' => Tools::displayPrice($salesTotal),
			'average_basket' => $completedCount > 0 ? $salesTotal / $completedCount : 0.0,
			'average_basket_formatted' => Tools::displayPrice($completedCount > 0 ? $salesTotal / $completedCount : 0),
			'cargo_waiting' => (int) ($row['cargo_waiting'] ?? 0),
			'payment_waiting' => (int) ($row['payment_waiting'] ?? 0),
			'shipped_count' => (int) ($row['shipped_count'] ?? 0),
			'cancelled_or_returned' => (int) ($row['cancelled_or_returned'] ?? 0),
			'previous_sales' => $previousSales,
			'previous_sales_formatted' => Tools::displayPrice($previousSales),
		];
	}

	private static function getAdminReportPreviousSales(int $status, array $filters, array $periodFilters): float
	{
		$from = trim((string) ($periodFilters['date_from'] ?? ''));
		$to = trim((string) ($periodFilters['date_to'] ?? ''));

		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
			return 0.0;
		}

		$fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
		$toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $to);

		if (!$fromDate || !$toDate || $toDate < $fromDate) {
			return 0.0;
		}

		$days = $fromDate->diff($toDate)->days + 1;
		$previousTo = $fromDate->modify('-1 day');
		$previousFrom = $previousTo->modify('-' . ($days - 1) . ' days');
		$sql = 'SELECT COALESCE(SUM(CASE WHEN status NOT IN (?, ?, ?) THEN total ELSE 0 END), 0) FROM orders WHERE 1=1';
		$params = [self::STATUS_CANCELLED, self::STATUS_RETURNED, self::STATUS_RETURN_PENDING];

		self::applyAdminFilters(
			$sql,
			$params,
			$status,
			$previousFrom->format('Y-m-d'),
			$previousTo->format('Y-m-d'),
			$filters
		);

		return (float) DB::getValue($sql, $params);
	}

	/**
	 * @param array<string, mixed> $input
	 * @return array{
	 *   reference: string, customer: string, date_from: string, date_to: string,
	 *   payment_method: string, sku: string, product_id: int, product_name: string, tracking_number: string,
	 *   cargo_company: string, channel: string, sort: string
	 * }
	 */
	public static function normalizeAdminFilters(array $input): array
	{
		$sort = trim((string) ($input['sort'] ?? 'date'));
		$dir = strtolower(trim((string) ($input['dir'] ?? '')));

		$legacyMap = [
			'date_desc' => ['date', 'desc'],
			'date_asc' => ['date', 'asc'],
			'total_desc' => ['total', 'desc'],
			'total_asc' => ['total', 'asc'],
			'id_desc' => ['id', 'desc'],
			'id_asc' => ['id', 'asc'],
		];

		if (isset($legacyMap[$sort])) {
			[$sort, $dir] = $legacyMap[$sort];
		}

		$allowedSort = ['date', 'total', 'id', 'reference'];

		if (!in_array($sort, $allowedSort, true)) {
			$sort = 'date';
		}

		if ($dir !== 'asc' && $dir !== 'desc') {
			$dir = 'desc';
		}

		$channel = trim((string) ($input['channel'] ?? 'all'));
		$timeRange = trim((string) ($input['time_range'] ?? 'all'));

		if (!in_array($channel, ['all', 'store', 'pos'], true)) {
			$channel = 'all';
		}

		if (!in_array($timeRange, ['all', 'morning', 'afternoon', 'evening'], true)) {
			$timeRange = 'all';
		}

		return [
			'q' => mb_substr(trim((string) ($input['q'] ?? '')), 0, 128),
			'reference' => mb_substr(trim((string) ($input['reference'] ?? '')), 0, 32),
			'customer' => mb_substr(trim((string) ($input['customer'] ?? '')), 0, 128),
			'date_from' => trim((string) ($input['date_from'] ?? '')),
			'date_to' => trim((string) ($input['date_to'] ?? '')),
			'payment_method' => mb_substr(trim((string) ($input['payment_method'] ?? '')), 0, 64),
			'sku' => mb_substr(trim((string) ($input['sku'] ?? '')), 0, 64),
			'product_id' => max(0, (int) ($input['product_id'] ?? 0)),
			'product_name' => mb_substr(trim((string) ($input['product_name'] ?? '')), 0, 128),
			'tracking_number' => mb_substr(trim((string) ($input['tracking_number'] ?? '')), 0, 64),
			'cargo_company' => mb_substr(trim((string) ($input['cargo_company'] ?? '')), 0, 128),
			'channel' => $channel,
			'time_range' => $timeRange,
			'id_min' => trim((string) ($input['id_min'] ?? '')),
			'id_max' => trim((string) ($input['id_max'] ?? '')),
			'total_min' => trim((string) ($input['total_min'] ?? '')),
			'total_max' => trim((string) ($input['total_max'] ?? '')),
			'sort' => $sort,
			'dir' => $dir,
		];
	}

	/** @return array<string, int|string> */
	public static function buildAdminFilterQuery(int $status, array $filters): array
	{
		$query = [];

		foreach ([
			'q', 'reference', 'customer', 'date_from', 'date_to',
			'payment_method', 'sku', 'product_id', 'product_name', 'tracking_number',
			'cargo_company', 'channel', 'time_range', 'id_min', 'id_max', 'total_min', 'total_max',
			'sort', 'dir',
		] as $key) {
			$value = trim((string) ($filters[$key] ?? ''));

			if ($value === '' || ($key === 'channel' && $value === 'all') || ($key === 'product_id' && (int) $value <= 0)) {
				continue;
			}

			if ($key === 'sort' && $value === 'date' && strtolower((string) ($filters['dir'] ?? 'desc')) === 'desc') {
				continue;
			}

			if ($key === 'dir' && (string) ($filters['sort'] ?? 'date') === 'date' && $value === 'desc') {
				continue;
			}

			$query[$key] = $value;
		}

		if ($status > 0) {
			$query['status'] = $status;
		}

		return $query;
	}

	/** @return array<string, string> */
	public static function getAdminPaymentFilterOptions(): array
	{
		$options = [];
		$methods = Module::getPaymentMethods();

		foreach ($methods as $key => $meta) {
			$options[(string) $key] = (string) ($meta['label'] ?? $key);
		}

		$defaults = [
			'bank_transfer' => translate('Bank Transfer'),
			'cash_on_delivery' => translate('Cash on Delivery'),
			'pos_cash' => 'POS — Nakit',
			'pos_card' => 'POS — Kart',
			'pos_transfer' => 'POS — Havale',
		];

		foreach ($defaults as $key => $label) {
			if (!isset($options[$key])) {
				$options[$key] = $label;
			}
		}

		asort($options, SORT_NATURAL | SORT_FLAG_CASE);

		return $options;
	}

	private static function applyAdminFilters(string &$sql, array &$params, int $status, string $dateFrom, string $dateTo, array $filters = []): void
	{
		if ($status > 0) {
			$sql .= ' AND status = ?';
			$params[] = $status;
		}

		self::applyDateFilters($sql, $params, $dateFrom, $dateTo);

		$search = trim((string) ($filters['q'] ?? ''));
		if ($search !== '') {
			$sql .= ' AND (reference LIKE ? OR customer_name LIKE ? OR EXISTS (
				SELECT 1 FROM order_detail od
				LEFT JOIN products p ON p.id_product = od.id_product
				WHERE od.id_order = orders.id_order
				  AND (od.product_name LIKE ? OR p.stock_code LIKE ? OR p.barcode LIKE ?)
			))';
			$params = array_merge($params, array_fill(0, 5, '%' . $search . '%'));
		}

		$reference = trim((string) ($filters['reference'] ?? ''));

		if ($reference !== '') {
			$sql .= ' AND reference LIKE ?';
			$params[] = '%' . $reference . '%';
		}

		$customer = trim((string) ($filters['customer'] ?? ''));

		if ($customer !== '') {
			$sql .= ' AND customer_name LIKE ?';
			$params[] = '%' . $customer . '%';
		}

		$idMin = $filters['id_min'] ?? '';
		if ($idMin !== '' && $idMin !== null && is_numeric($idMin)) {
			$sql .= ' AND id_order >= ?';
			$params[] = (int) $idMin;
		}

		$idMax = $filters['id_max'] ?? '';
		if ($idMax !== '' && $idMax !== null && is_numeric($idMax)) {
			$sql .= ' AND id_order <= ?';
			$params[] = (int) $idMax;
		}

		$totalMin = str_replace(',', '.', trim((string) ($filters['total_min'] ?? '')));
		if ($totalMin !== '' && is_numeric($totalMin)) {
			$sql .= ' AND total >= ?';
			$params[] = (float) $totalMin;
		}

		$totalMax = str_replace(',', '.', trim((string) ($filters['total_max'] ?? '')));
		if ($totalMax !== '' && is_numeric($totalMax)) {
			$sql .= ' AND total <= ?';
			$params[] = (float) $totalMax;
		}

		$paymentMethod = trim((string) ($filters['payment_method'] ?? ''));

		if ($paymentMethod === 'wire') {
			$sql .= " AND (payment_method LIKE '%transfer%' OR payment_method LIKE '%havale%' OR payment_method LIKE '%wire%' OR payment_method = 'bankwire')";
		} elseif ($paymentMethod !== '' && $paymentMethod !== 'all') {
			$sql .= ' AND payment_method = ?';
			$params[] = $paymentMethod;
		}

		$tracking = trim((string) ($filters['tracking_number'] ?? ''));

		if ($tracking !== '') {
			$sql .= ' AND tracking_number LIKE ?';
			$params[] = '%' . $tracking . '%';
		}

		$cargoCompany = trim((string) ($filters['cargo_company'] ?? ''));

		if ($cargoCompany !== '' && $cargoCompany !== 'all') {
			$sql .= ' AND cargo_company = ?';
			$params[] = $cargoCompany;
		}

		$channel = trim((string) ($filters['channel'] ?? 'all'));

		if ($channel === 'pos' || $channel === 'store') {
			$posCondition = "(LEFT(LOWER(TRIM(COALESCE(payment_method, ''))), 4) = 'pos_'
				OR LEFT(UPPER(TRIM(COALESCE(reference, ''))), 4) = 'POS-')";
			$sql .= $channel === 'pos' ? ' AND ' . $posCondition : ' AND NOT ' . $posCondition;
		}

		$timeRange = trim((string) ($filters['time_range'] ?? 'all'));

		if ($timeRange === 'morning') {
			$sql .= " AND TIME(date_add) >= '00:00:00' AND TIME(date_add) < '12:00:00'";
		} elseif ($timeRange === 'afternoon') {
			$sql .= " AND TIME(date_add) >= '12:00:00' AND TIME(date_add) < '18:00:00'";
		} elseif ($timeRange === 'evening') {
			$sql .= " AND TIME(date_add) >= '18:00:00' AND TIME(date_add) <= '23:59:59'";
		}

		$sku = trim((string) ($filters['sku'] ?? ''));

		if ($sku !== '') {
			$sql .= ' AND EXISTS (
				SELECT 1 FROM order_detail od
				LEFT JOIN products p ON p.id_product = od.id_product
				WHERE od.id_order = orders.id_order
				  AND (p.stock_code LIKE ? OR p.barcode LIKE ?)
			)';
			$like = '%' . $sku . '%';
			$params[] = $like;
			$params[] = $like;
		}

		$productId = (int) ($filters['product_id'] ?? 0);

		if ($productId > 0) {
			$sql .= ' AND EXISTS (
				SELECT 1 FROM order_detail od
				WHERE od.id_order = orders.id_order AND od.id_product = ?
			)';
			$params[] = $productId;
		}

		$productName = trim((string) ($filters['product_name'] ?? ''));

		if ($productName !== '') {
			$sql .= ' AND EXISTS (
				SELECT 1 FROM order_detail od
				WHERE od.id_order = orders.id_order AND od.product_name LIKE ?
			)';
			$params[] = '%' . $productName . '%';
		}
	}

	private static function applyDateFilters(string &$sql, array &$params, string $dateFrom, string $dateTo): void
	{
		$dateFrom = trim($dateFrom);
		$dateTo = trim($dateTo);

		if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
			$dateFrom .= ' 00:00:00';
		}

		if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
			$dateTo .= ' 23:59:59';
		}

		if ($dateFrom !== '') {
			$sql .= ' AND date_add >= ?';
			$params[] = $dateFrom;
		}

		if ($dateTo !== '') {
			$sql .= ' AND date_add <= ?';
			$params[] = $dateTo;
		}
	}

	public static function getByIdAdmin(int $idOrder): ?array
	{
		self::ensureSchema();

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return null;
		}

		$order['status_label'] = self::getStatusLabel((int) $order['status']);
		$order['payment_label'] = self::getPaymentLabel($order['payment_method']);
		$order['subtotal_formatted'] = Tools::displayPrice($order['subtotal']);
		$order['shipping_formatted'] = Tools::displayPrice($order['shipping']);
		$order['total_formatted'] = Tools::displayPrice($order['total']);
		$order = self::enrichGiftWrapFields($order);
		$order['coupon_discount'] = (float) ($order['coupon_discount'] ?? 0);
		$order['coupon_discount_formatted'] = Tools::displayPrice($order['coupon_discount']);
		$order['coupon_code'] = (string) ($order['coupon_code'] ?? '');
		$order['promotion_name'] = (string) ($order['promotion_name'] ?? '');
		$order['promotion_discount'] = (float) ($order['promotion_discount'] ?? 0);
		$order['promotion_discount_formatted'] = Tools::displayPrice($order['promotion_discount']);
		$order['payment_discount'] = (float) ($order['payment_discount'] ?? 0);
		$order['payment_discount_formatted'] = Tools::displayPrice($order['payment_discount']);
		$order['payment_discount_label'] = (string) ($order['payment_discount_label'] ?? '');
		$order['manual_discount'] = (float) ($order['manual_discount'] ?? 0);
		$order['manual_discount_formatted'] = Tools::displayPrice($order['manual_discount']);
		$order['manual_discount_type'] = (string) ($order['manual_discount_type'] ?? '');
		$order['manual_discount_value'] = (float) ($order['manual_discount_value'] ?? 0);
		$order['date_formatted'] = Tools::formatDate3($order['date_add']);
		$order = self::enrichInvoiceFields($order);
		$order['items'] = DB::execute(
			'SELECT od.*, p.barcode, p.stock_code, p.vat, p.stock AS product_stock, p.product_type, p.virtual_kind, p.virtual_file_name,
				(SELECT i.id_image FROM images i WHERE i.id_product = od.id_product ORDER BY i.cover DESC, i.id_image ASC LIMIT 1) AS id_image
			FROM order_detail od
			LEFT JOIN products p ON p.id_product = od.id_product
			WHERE od.id_order = ?
			ORDER BY od.id_order_detail ASC',
			[$idOrder]
		) ?: [];

		foreach ($order['items'] as &$item) {
			$lineMetaData = json_decode((string) ($item['line_meta'] ?? ''), true);
			$item['personalizations'] = is_array($lineMetaData['personalizations'] ?? null) ? $lineMetaData['personalizations'] : [];
			$item['price_formatted'] = Tools::displayPrice($item['price']);
			$item['total_formatted'] = Tools::displayPrice($item['total']);
			$item['image_url'] = !empty($item['id_image'])
				? Product::getImageUrl((int) $item['id_image'])
				: '';
			$item['stock_label'] = $item['product_stock'] === null
				? ''
				: rtrim(rtrim(number_format((float) $item['product_stock'], 3, '.', ''), '0'), '.');
			SaleUnit::enrichOrderItem($item);
			VirtualProduct::enrichAdminOrderItem($item);
		}
		unset($item);

		return $order;
	}

	/**
	 * Plain-text order summary for WhatsApp (wa.me / Wapio) or email to the customer.
	 *
	 * @param array<string, mixed> $order Admin order row from getByIdAdmin()
	 */
	public static function buildCustomerNotifyMessage(array $order, string $trackingUrl = ''): string
	{
		global $domain;

		$lines = [];
		$status = (int) ($order['status'] ?? 0);
		$title = $status === self::STATUS_CANCELLED
			? 'SİPARİŞ İPTAL EDİLDİ'
			: 'SİPARİŞ BİLGİLERİNİZ';

		$lines[] = '*' . $title . '*';
		$lines[] = '';
		$lines[] = 'ADRES BİLGİLERİNİZ';
		$lines[] = trim((string) ($order['customer_name'] ?? ''));
		$city = trim((string) ($order['address_city'] ?? ''));
		$district = trim((string) ($order['address_district'] ?? ''));
		$location = trim($city . ($city !== '' && $district !== '' ? ' / ' : '') . $district);
		if ($location !== '') {
			$lines[] = $location;
		}
		$address = trim((string) ($order['address_text'] ?? ''));
		if ($address !== '') {
			$lines[] = $address;
		}
		$phone = trim((string) ($order['customer_phone'] ?? ''));
		if ($phone !== '') {
			$lines[] = 'Tel: ' . $phone;
		}

		$lines[] = '';
		$lines[] = 'SİPARİŞ DETAYI';
		$lines[] = 'Sipariş Numarası: ' . trim((string) ($order['reference'] ?? ''));
		$lines[] = 'Durum: ' . (string) ($order['status_label'] ?? self::getStatusLabel($status));
		$lines[] = 'Ödeme: ' . (string) ($order['payment_label'] ?? self::getPaymentLabel((string) ($order['payment_method'] ?? '')));

		$items = is_array($order['items'] ?? null) ? $order['items'] : [];
		foreach ($items as $item) {
			$qty = isset($item['qty_label']) && (string) $item['qty_label'] !== ''
				? (string) $item['qty_label']
				: ((string) (int) ($item['qty'] ?? 0) . 'x');
			$name = trim((string) ($item['product_name'] ?? ''));
			$variation = trim((string) ($item['variation_label'] ?? ''));
			if ($variation !== '') {
				$name .= ' (' . $variation . ')';
			}
			$lineTotal = (string) ($item['total_formatted'] ?? Tools::displayPrice((float) ($item['total'] ?? 0)));
			$lines[] = '*' . $qty . '* ' . $name . ' — ' . $lineTotal;
		}

		$lines[] = '';
		$lines[] = 'Ara toplam: ' . (string) ($order['subtotal_formatted'] ?? Tools::displayPrice((float) ($order['subtotal'] ?? 0)));

		if ((float) ($order['coupon_discount'] ?? 0) > 0) {
			$couponLabel = 'Kupon';
			$code = trim((string) ($order['coupon_code'] ?? ''));
			if ($code !== '') {
				$couponLabel .= ' (' . $code . ')';
			}
			$lines[] = $couponLabel . ': -' . (string) ($order['coupon_discount_formatted'] ?? Tools::displayPrice((float) $order['coupon_discount']));
		}
		if ((float) ($order['promotion_discount'] ?? 0) > 0) {
			$promoLabel = trim((string) ($order['promotion_name'] ?? ''));
			if ($promoLabel === '') {
				$promoLabel = 'Kampanya';
			}
			$lines[] = $promoLabel . ': -' . (string) ($order['promotion_discount_formatted'] ?? Tools::displayPrice((float) $order['promotion_discount']));
		}
		if ((float) ($order['payment_discount'] ?? 0) > 0) {
			$payLabel = trim((string) ($order['payment_discount_label'] ?? ''));
			if ($payLabel === '') {
				$payLabel = 'Ödeme indirimi';
			}
			$lines[] = $payLabel . ': -' . (string) ($order['payment_discount_formatted'] ?? Tools::displayPrice((float) $order['payment_discount']));
		}
		if ((float) ($order['manual_discount'] ?? 0) > 0) {
			$manualLabel = 'Sipariş indirimi';
			if (($order['manual_discount_type'] ?? '') === 'percent') {
				$manualLabel .= ' (%' . rtrim(rtrim(number_format((float) ($order['manual_discount_value'] ?? 0), 2, '.', ''), '0'), '.') . ')';
			}
			$lines[] = $manualLabel . ': -' . (string) ($order['manual_discount_formatted'] ?? Tools::displayPrice((float) $order['manual_discount']));
		}

		$lines[] = 'Kargo: ' . (string) ($order['shipping_formatted'] ?? Tools::displayPrice((float) ($order['shipping'] ?? 0)));
		if (!empty($order['has_gift_wrap'])) {
			$gift = (float) ($order['gift_wrap_fee'] ?? 0) > 0
				? (string) ($order['gift_wrap_fee_formatted'] ?? Tools::displayPrice((float) $order['gift_wrap_fee']))
				: 'Ücretsiz';
			$lines[] = 'Hediye paketi: ' . $gift;
		}
		$lines[] = '*Toplam: ' . (string) ($order['total_formatted'] ?? Tools::displayPrice((float) ($order['total'] ?? 0))) . '*';

		$paymentMethod = (string) ($order['payment_method'] ?? '');
		if ($paymentMethod === 'bank_transfer') {
			$holder = trim((string) Settings::get('BANKWIRE_HOLDER'));
			$bank = trim((string) Settings::get('BANKWIRE_BANK'));
			$iban = trim((string) Settings::get('BANKWIRE_IBAN'));
			if ($holder !== '' || $bank !== '' || $iban !== '') {
				$lines[] = '';
				$lines[] = 'BANKA BİLGİLERİ';
				if ($holder !== '') {
					$lines[] = 'İsim: ' . $holder;
				}
				if ($iban !== '') {
					$ibanDigits = strtoupper(preg_replace('/\s+/', '', $iban) ?: $iban);
					$ibanDisplay = preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]+$/', $ibanDigits)
						? trim(chunk_split($ibanDigits, 4, ' '))
						: $iban;
					$lines[] = 'IBAN: ' . $ibanDisplay;
				}
				if ($bank !== '') {
					$lines[] = 'Banka: ' . $bank;
				}
				$lines[] = 'Açıklama: ' . trim((string) ($order['reference'] ?? ''));
			}
		}

		$cargo = trim((string) ($order['cargo_company'] ?? ''));
		$trackNo = trim((string) ($order['tracking_number'] ?? ''));
		if ($cargo !== '' || $trackNo !== '') {
			$lines[] = '';
			if ($cargo !== '') {
				$lines[] = 'Kargo firması: ' . $cargo;
			}
			if ($trackNo !== '') {
				$lines[] = 'Takip no: ' . $trackNo;
			}
		}

		$base = rtrim((string) $domain, '/') . '/';
		$trackPage = $base . 'truck?reference=' . rawurlencode((string) ($order['reference'] ?? ''));
		$nameQ = trim((string) ($order['customer_name'] ?? ''));
		if ($nameQ !== '') {
			$trackPage .= '&name=' . rawurlencode($nameQ);
		}
		$lines[] = '';
		$lines[] = 'Sipariş detayı: ' . $trackPage;
		if ($trackingUrl !== '') {
			$lines[] = 'Kargo takip: ' . $trackingUrl;
		}

		return implode("\n", $lines);
	}

	public static function invoiceDir(): string
	{
		return dirname(__DIR__) . '/img/invoices';
	}

	public static function ensureInvoiceDir(): void
	{
		$dir = self::invoiceDir();

		if (!is_dir($dir)) {
			@mkdir($dir, 0755, true);
		}

		$index = $dir . '/index.php';

		if (!is_file($index)) {
			@file_put_contents($index, "<?php\nhttp_response_code(403);\n");
		}
	}

	public static function isAllowedInvoiceFilename(string $filename): bool
	{
		return (bool) preg_match('/^invoice-[a-f0-9]+\.(jpg|jpeg|png|webp|pdf)$/i', $filename);
	}

	public static function getInvoiceServeUrl(int $idOrder): string
	{
		global $domain;

		if ($idOrder <= 0) {
			return '';
		}

		return rtrim((string) $domain, '/') . '/api/invoice.php?id_order=' . $idOrder;
	}

	/**
	 * @param array<string, mixed> $order
	 * @return array<string, mixed>
	 */
	public static function enrichInvoiceFields(array $order): array
	{
		$type = trim((string) ($order['invoice_type'] ?? ''));
		$file = trim((string) ($order['invoice_file'] ?? ''));
		$url = trim((string) ($order['invoice_url'] ?? ''));
		$name = trim((string) ($order['invoice_name'] ?? ''));
		$idOrder = (int) ($order['id_order'] ?? 0);

		$order['invoice_type'] = $type;
		$order['invoice_file'] = $file;
		$order['invoice_url'] = $url;
		$order['invoice_name'] = $name;
		$order['has_invoice'] = ($type === 'file' && $file !== '') || ($type === 'url' && $url !== '');
		$order['invoice_label'] = $name !== '' ? $name : translate('Invoice');
		$order['invoice_view_url'] = '';

		if ($type === 'url' && $url !== '') {
			$order['invoice_view_url'] = $url;
		} elseif ($type === 'file' && $file !== '' && $idOrder > 0) {
			$order['invoice_view_url'] = self::getInvoiceServeUrl($idOrder);
		}

		return $order;
	}

	/**
	 * @param array<string, mixed> $order
	 * @return array{type:string,url:string,name:string}|null
	 */
	public static function formatInvoiceForApi(array $order): ?array
	{
		$order = self::enrichInvoiceFields($order);

		if (empty($order['has_invoice'])) {
			return null;
		}

		return [
			'type' => (string) $order['invoice_type'],
			'url' => (string) $order['invoice_view_url'],
			'name' => (string) $order['invoice_label'],
		];
	}

	/**
	 * @param array<string, mixed>|null $file
	 */
	public static function setInvoiceFromAdmin(int $idOrder, ?array $file, string $url, string $name = ''): array
	{
		self::ensureSchema();

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return self::fail(adminT('Order not found'));
		}

		$name = mb_substr(trim(strip_tags($name)), 0, 128);
		$url = trim($url);
		$hasUpload = is_array($file)
			&& (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

		if ($hasUpload) {
			$stored = self::storeInvoiceFile($file);

			if (empty($stored['success'])) {
				return self::fail((string) ($stored['message'] ?? adminT('Could not upload attachment')));
			}

			self::deleteInvoiceFile((string) ($order['invoice_file'] ?? ''));

			$updated = DB::update(
				'orders',
				[
					'invoice_type' => 'file',
					'invoice_file' => (string) $stored['filename'],
					'invoice_url' => '',
					'invoice_name' => $name,
				],
				'id_order = :id_order',
				['id_order' => $idOrder]
			);

			if ($updated === false) {
				return self::fail(adminT('Could not save invoice'));
			}

			return self::ok(adminT('Invoice saved'));
		}

		if ($url !== '') {
			if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
				return self::fail(adminT('Please enter a valid invoice URL'));
			}

			self::deleteInvoiceFile((string) ($order['invoice_file'] ?? ''));

			$updated = DB::update(
				'orders',
				[
					'invoice_type' => 'url',
					'invoice_file' => '',
					'invoice_url' => mb_substr($url, 0, 512),
					'invoice_name' => $name,
				],
				'id_order = :id_order',
				['id_order' => $idOrder]
			);

			if ($updated === false) {
				return self::fail(adminT('Could not save invoice'));
			}

			return self::ok(adminT('Invoice saved'));
		}

		return self::fail(adminT('Upload a file or enter an invoice URL'));
	}

	public static function setInvoiceUrl(int $idOrder, string $url, string $name = ''): array
	{
		self::ensureSchema();

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return self::fail('Sipariş bulunamadı');
		}

		$url = trim($url);
		$name = mb_substr(trim(strip_tags($name)), 0, 128);

		if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
			return self::fail('Geçerli bir fatura URL girin');
		}

		self::deleteInvoiceFile((string) ($order['invoice_file'] ?? ''));

		$updated = DB::update(
			'orders',
			[
				'invoice_type' => 'url',
				'invoice_file' => '',
				'invoice_url' => mb_substr($url, 0, 512),
				'invoice_name' => $name,
			],
			'id_order = :id_order',
			['id_order' => $idOrder]
		);

		if ($updated === false) {
			return self::fail('Fatura kaydedilemedi');
		}

		return self::ok('Fatura kaydedildi');
	}

	public static function clearInvoice(int $idOrder): array
	{
		self::ensureSchema();

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return self::fail('Sipariş bulunamadı');
		}

		self::deleteInvoiceFile((string) ($order['invoice_file'] ?? ''));

		$updated = DB::update(
			'orders',
			[
				'invoice_type' => '',
				'invoice_file' => '',
				'invoice_url' => '',
				'invoice_name' => '',
			],
			'id_order = :id_order',
			['id_order' => $idOrder]
		);

		if ($updated === false) {
			return self::fail('Fatura silinemedi');
		}

		return self::ok('Fatura silindi');
	}

	public static function canAccessInvoice(int $idOrder, int $idUser, bool $isAdmin): bool
	{
		self::ensureSchema();

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return false;
		}

		$order = self::enrichInvoiceFields($order);

		if (empty($order['has_invoice']) || (string) $order['invoice_type'] !== 'file') {
			return false;
		}

		if ($isAdmin) {
			return true;
		}

		return $idUser > 0 && (int) ($order['id_user'] ?? 0) === $idUser;
	}

	public static function serveInvoiceFile(int $idOrder): void
	{
		self::ensureSchema();

		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			http_response_code(404);
			exit;
		}

		$filename = trim((string) ($order['invoice_file'] ?? ''));

		if (!self::isAllowedInvoiceFilename($filename)) {
			http_response_code(404);
			exit;
		}

		$path = self::invoiceDir() . '/' . $filename;

		if (!is_file($path)) {
			http_response_code(404);
			exit;
		}

		$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		$types = [
			'jpg' => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png' => 'image/png',
			'webp' => 'image/webp',
			'pdf' => 'application/pdf',
		];
		$downloadName = trim((string) ($order['invoice_name'] ?? ''));

		if ($downloadName === '') {
			$downloadName = 'invoice-' . (string) ($order['reference'] ?? $idOrder);
		}

		$safeName = preg_replace('/[^\w.\-]+/u', '-', $downloadName) ?: 'invoice';
		$safeName .= '.' . $ext;

		header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
		header('Content-Length: ' . (string) filesize($path));
		header('Content-Disposition: inline; filename="' . $safeName . '"');
		header('X-Content-Type-Options: nosniff');
		readfile($path);
		exit;
	}

	/**
	 * @param array<string, mixed> $file
	 * @return array{success:bool,message?:string,filename?:string}
	 */
	private static function storeInvoiceFile(array $file): array
	{
		self::ensureInvoiceDir();

		if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
			return self::fail(adminT('Could not upload attachment'));
		}

		if ((int) ($file['size'] ?? 0) > 10485760) {
			return self::fail(adminT('Attachment too large'));
		}

		$tmp = (string) ($file['tmp_name'] ?? '');

		if ($tmp === '' || !is_uploaded_file($tmp)) {
			return self::fail(adminT('Could not upload attachment'));
		}

		$binary = file_get_contents($tmp);

		if (!is_string($binary) || $binary === '') {
			return self::fail(adminT('Could not upload attachment'));
		}

		$ext = '';
		$info = @getimagesizefromstring($binary);

		if ($info && in_array((int) $info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
			$map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
			$ext = $map[(int) $info[2]] ?? '';
		} elseif (strncmp($binary, '%PDF', 4) === 0) {
			$ext = 'pdf';
		}

		if ($ext === '') {
			return self::fail(adminT('Invalid attachment type'));
		}

		$filename = 'invoice-' . bin2hex(random_bytes(12)) . '.' . $ext;
		$path = self::invoiceDir() . '/' . $filename;

		if (@file_put_contents($path, $binary) === false) {
			return self::fail(adminT('Could not upload attachment'));
		}

		return ['success' => true, 'filename' => $filename];
	}

	private static function deleteInvoiceFile(string $filename): void
	{
		$filename = basename(trim($filename));

		if (!self::isAllowedInvoiceFilename($filename)) {
			return;
		}

		$path = self::invoiceDir() . '/' . $filename;

		if (is_file($path)) {
			@unlink($path);
		}
	}

	/**
	 * Admin: ürün satırları, adres, kargo ücreti ve manuel iskonto güncelle.
	 *
	 * @param array<string, mixed> $data
	 * @return array{success:bool,message:string,old_total?:float,new_total?:float,difference?:float}
	 */
	public static function updateByAdmin(int $idOrder, array $data): array
	{
		self::ensureSchema();

		$order = self::getByIdAdmin($idOrder);

		if (!$order) {
			return self::fail('Sipariş bulunamadı');
		}

		$status = (int) ($order['status'] ?? 0);

		if (in_array($status, [self::STATUS_CANCELLED, self::STATUS_RETURNED], true)) {
			return self::fail('İptal veya iade edilmiş sipariş düzenlenemez');
		}

		$oldTotal = round((float) ($order['total'] ?? 0), 2);
		$rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
		$lines = [];

		foreach ($rawItems as $raw) {
			if (!is_array($raw)) {
				continue;
			}

			if (!empty($raw['remove'])) {
				continue;
			}

			$idProduct = (int) ($raw['id_product'] ?? 0);
			$idVariation = (int) ($raw['id_variation'] ?? 0);
			$qty = round((float) str_replace(',', '.', (string) ($raw['qty'] ?? 0)), 3);

			if ($idProduct <= 0 || $qty <= 0) {
				continue;
			}

			$product = Product::getByIdAdmin($idProduct);

			if (!$product) {
				return self::fail('Ürün bulunamadı: #' . $idProduct);
			}

			$hasPriceOverride = array_key_exists('price', $raw) && trim((string) $raw['price']) !== '';
			$unitPrice = $hasPriceOverride
				? (float) str_replace(',', '.', (string) $raw['price'])
				: (float) ($product['price'] ?? 0);

			$unitPrice = max(0, round($unitPrice, 2));
			$name = trim((string) ($raw['product_name'] ?? ''));

			if ($name === '') {
				$name = (string) ($product['product_name'] ?? ('Ürün #' . $idProduct));
			}

			$variationLabel = trim((string) ($raw['variation_label'] ?? ''));

			if ($idVariation > 0 && class_exists('ProductVariation', false)) {
				$variation = ProductVariation::getById($idVariation);

				if ($variation) {
					if ($variationLabel === '') {
						$variationLabel = ProductVariation::formatLabel($variation);
					}

					if (!$hasPriceOverride) {
						$unitPrice = ProductVariation::getEffectivePrice($variation, (float) ($product['price'] ?? 0));
						$unitPrice = max(0, round($unitPrice, 2));
					}
				}
			}

			$lines[] = [
				'id_product' => $idProduct,
				'id_variation' => $idVariation,
				'product_name' => mb_substr($name, 0, 128),
				'variation_label' => mb_substr($variationLabel, 0, 255),
				'price' => $unitPrice,
				'qty' => $qty,
				'total' => round($unitPrice * $qty, 2),
				'line_meta' => null,
			];
		}

		if ($lines === []) {
			return self::fail('Siparişte en az bir ürün olmalıdır');
		}

		$oldQtyMap = [];

		foreach ($order['items'] as $item) {
			$key = (int) $item['id_product'] . ':' . (int) ($item['id_variation'] ?? 0);
			$oldQtyMap[$key] = ($oldQtyMap[$key] ?? 0) + (float) ($item['qty'] ?? 0);
		}

		$newQtyMap = [];

		foreach ($lines as $line) {
			$key = $line['id_product'] . ':' . $line['id_variation'];
			$newQtyMap[$key] = ($newQtyMap[$key] ?? 0) + (float) $line['qty'];
		}

		$allKeys = array_unique(array_merge(array_keys($oldQtyMap), array_keys($newQtyMap)));
		$stockMoves = [];

		foreach ($allKeys as $key) {
			$oldQty = round((float) ($oldQtyMap[$key] ?? 0), 3);
			$newQty = round((float) ($newQtyMap[$key] ?? 0), 3);
			$delta = round($newQty - $oldQty, 3);

			if ($delta == 0.0) {
				continue;
			}

			[$idProduct, $idVariation] = array_map('intval', explode(':', $key, 2));

			if ($delta > 0) {
				if (!Product::decreaseStock($idProduct, $delta, $idVariation)) {
					foreach (array_reverse($stockMoves) as $move) {
						if ($move['delta'] > 0) {
							Product::increaseStock($move['id_product'], $move['delta'], $move['id_variation']);
						} else {
							Product::decreaseStock($move['id_product'], abs($move['delta']), $move['id_variation']);
						}
					}

					return self::fail('Stok yetersiz: ürün #' . $idProduct);
				}
			} else {
				Product::increaseStock($idProduct, abs($delta), $idVariation);
			}

			$stockMoves[] = [
				'id_product' => $idProduct,
				'id_variation' => $idVariation,
				'delta' => $delta,
			];
		}

		$subtotal = 0.0;

		foreach ($lines as $line) {
			$subtotal += (float) $line['total'];
		}

		$subtotal = round($subtotal, 2);
		$couponDiscount = max(0, round((float) ($order['coupon_discount'] ?? 0), 2));
		$promotionDiscount = max(0, round((float) ($order['promotion_discount'] ?? 0), 2));
		$paymentDiscount = max(0, round((float) ($order['payment_discount'] ?? 0), 2));
		$shipping = max(0, round((float) str_replace(',', '.', (string) ($data['shipping'] ?? $order['shipping'] ?? 0)), 2));

		$discountType = strtolower(trim((string) ($data['manual_discount_type'] ?? '')));
		$discountValue = max(0, round((float) str_replace(',', '.', (string) ($data['manual_discount_value'] ?? 0)), 2));

		if (!in_array($discountType, ['fixed', 'percent'], true) || $discountValue <= 0) {
			$discountType = '';
			$discountValue = 0.0;
			$manualDiscount = 0.0;
		} elseif ($discountType === 'percent') {
			$discountValue = min(100, $discountValue);
			$manualDiscount = round($subtotal * ($discountValue / 100), 2);
		} else {
			$manualDiscount = min($subtotal, $discountValue);
		}

		$discounted = max(
			0,
			round($subtotal - $couponDiscount - $promotionDiscount - $paymentDiscount - $manualDiscount, 2)
		);
		$giftFee = !empty($order['gift_wrap']) ? round((float) ($order['gift_wrap_fee'] ?? 0), 2) : 0.0;
		$newTotal = round($discounted + $shipping + $giftFee, 2);

		$row = [
			'customer_name' => mb_substr(trim(strip_tags((string) ($data['customer_name'] ?? $order['customer_name']))), 0, 128),
			'customer_phone' => mb_substr(trim(strip_tags((string) ($data['customer_phone'] ?? $order['customer_phone']))), 0, 20),
			'customer_email' => mb_substr(trim(strip_tags((string) ($data['customer_email'] ?? $order['customer_email'] ?? ''))), 0, 128),
			'company_name' => mb_substr(trim(strip_tags((string) ($data['company_name'] ?? $order['company_name'] ?? ''))), 0, 128),
			'tax_office' => mb_substr(trim(strip_tags((string) ($data['tax_office'] ?? $order['tax_office'] ?? ''))), 0, 64),
			'tax_number' => mb_substr(trim(strip_tags((string) ($data['tax_number'] ?? $order['tax_number'] ?? ''))), 0, 20),
			'address_city' => mb_substr(trim(strip_tags((string) ($data['address_city'] ?? $order['address_city']))), 0, 64),
			'address_district' => mb_substr(trim(strip_tags((string) ($data['address_district'] ?? $order['address_district']))), 0, 64),
			'address_text' => trim(strip_tags((string) ($data['address_text'] ?? $order['address_text']))),
			'note' => trim(strip_tags((string) ($data['note'] ?? $order['note'] ?? ''))),
			'shipping' => $shipping,
			'subtotal' => $subtotal,
			'manual_discount' => $manualDiscount,
			'manual_discount_type' => $discountType,
			'manual_discount_value' => $discountValue,
			'total' => $newTotal,
		];

		if ($row['customer_name'] === '' || $row['address_city'] === '' || $row['address_text'] === '') {
			return self::fail('Müşteri adı ve adres zorunludur');
		}

		global $db;

		try {
			$db->beginTransaction();

			$ok = DB::update('orders', $row, 'id_order = :id_order', ['id_order' => $idOrder]);

			if ($ok === false) {
				throw new RuntimeException('Sipariş güncellenemedi');
			}

			DB::execute('DELETE FROM order_detail WHERE id_order = ?', [$idOrder]);

			foreach ($lines as $line) {
				$inserted = DB::insert('order_detail', [
					'id_order' => $idOrder,
					'id_product' => $line['id_product'],
					'id_variation' => $line['id_variation'],
					'product_name' => $line['product_name'],
					'variation_label' => $line['variation_label'],
					'price' => $line['price'],
					'qty' => $line['qty'],
					'total' => $line['total'],
					'line_meta' => $line['line_meta'],
				]);

				if (!$inserted) {
					throw new RuntimeException('Sipariş satırı kaydedilemedi');
				}
			}

			$db->commit();
		} catch (Throwable $e) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}

			foreach (array_reverse($stockMoves) as $move) {
				if ($move['delta'] > 0) {
					Product::increaseStock($move['id_product'], $move['delta'], $move['id_variation']);
				} else {
					Product::decreaseStock($move['id_product'], abs($move['delta']), $move['id_variation']);
				}
			}

			return self::fail($e->getMessage());
		}

		if (class_exists('ProductLog', false)) {
			foreach ($stockMoves as $move) {
				if ($move['delta'] > 0) {
					ProductLog::logSold(
						$move['id_product'],
						$move['delta'],
						$idOrder,
						(string) ($order['reference'] ?? '')
					);
				} else {
					ProductLog::logStockRestored($move['id_product'], abs($move['delta']), $idOrder);
				}
			}
		}

		$difference = round($newTotal - $oldTotal, 2);
		$updated = self::getByIdAdmin($idOrder);

		if ($updated && class_exists('Module', false)) {
			Module::runHook('order.updated', [$updated, $status, ['content_edit' => true]]);
		}

		$msg = 'Sipariş güncellendi';

		if ($difference > 0) {
			$msg .= ' — ek fark: ' . Tools::displayPrice($difference);
		} elseif ($difference < 0) {
			$msg .= ' — iade / düşüş: ' . Tools::displayPrice(abs($difference));
		}

		return [
			'success' => true,
			'message' => $msg,
			'old_total' => $oldTotal,
			'new_total' => $newTotal,
			'difference' => $difference,
		];
	}

	public static function setStatusQuiet(int $idOrder, int $status): bool
	{
		self::ensureSchema();

		if (!isset(self::getStatusOptions()[$status])) {
			return false;
		}

		$updated = DB::update(
			'orders',
			['status' => $status],
			'id_order = :id_order',
			['id_order' => $idOrder]
		);

		if ($updated !== false && in_array($status, [self::STATUS_CANCELLED, self::STATUS_RETURNED], true)) {
			self::restoreStock($idOrder);
		}

		return $updated !== false;
	}

	public static function updateStatus(int $idOrder, int $status): array
	{
		return self::updateFromApi($idOrder, ['status' => $status]);
	}

	public static function updateFromApi(int $idOrder, array $data): array
	{
		self::ensureSchema();

		$order = self::getByIdAdmin($idOrder);

		if (!$order) {
			return self::fail('Sipariş bulunamadı');
		}

		$row = [];
		$oldStatus = (int) $order['status'];

		if (array_key_exists('status', $data)) {
			$status = (int) $data['status'];

			if (!isset(self::getStatusOptions()[$status])) {
				return self::fail('Geçersiz sipariş durumu');
			}

			$row['status'] = $status;
		}

		if (array_key_exists('cargo_company', $data)) {
			$row['cargo_company'] = mb_substr(trim(strip_tags((string) $data['cargo_company'])), 0, 64);
		}

		if (array_key_exists('tracking_number', $data)) {
			$row['tracking_number'] = mb_substr(trim(strip_tags((string) $data['tracking_number'])), 0, 64);
		}

		$newStatus = (int) ($row['status'] ?? $oldStatus);

		if (isset($row['status']) && $newStatus === self::STATUS_DELIVERED && $oldStatus !== self::STATUS_DELIVERED) {
			$row['date_delivered'] = date('Y-m-d H:i:s');
		}

		if ($row === []) {
			return self::fail('Güncellenecek alan yok');
		}

		$newStatus = (int) ($row['status'] ?? $oldStatus);

		if (
			isset($row['status'])
			&& $newStatus === $oldStatus
			&& !array_key_exists('cargo_company', $row)
			&& !array_key_exists('tracking_number', $row)
		) {
			return self::ok('Sipariş durumu zaten güncel');
		}

		if (
			!isset($row['status'])
			&& array_key_exists('cargo_company', $row)
			&& $row['cargo_company'] === (string) ($order['cargo_company'] ?? '')
			&& array_key_exists('tracking_number', $row)
			&& $row['tracking_number'] === (string) ($order['tracking_number'] ?? '')
		) {
			return self::ok('Sipariş bilgileri zaten güncel');
		}

		DB::update(
			'orders',
			$row,
			'id_order = :id_order',
			['id_order' => $idOrder]
		);

		if (in_array($newStatus, [self::STATUS_CANCELLED, self::STATUS_RETURNED], true)
			&& !in_array($oldStatus, [self::STATUS_CANCELLED, self::STATUS_RETURNED], true)
		) {
			self::restoreStock($idOrder);
		}

		self::dispatchAdminUpdate($idOrder, $order, $oldStatus, $row);

		return self::ok('Sipariş güncellendi');
	}

	public static function dispatchAdminUpdate(int $idOrder, array $order, int $oldStatus, array $row): void
	{
		$newStatus = (int) ($row['status'] ?? $oldStatus);
		if ($newStatus !== $oldStatus) {
			$order['status'] = $newStatus;
			Notification::orderStatusChanged($order, $oldStatus, $newStatus);

			if (self::isPaymentAccepted($newStatus) && !self::isPaymentAccepted($oldStatus)) {
				VirtualProduct::fulfillOrder($idOrder);
			}
		}

		if (class_exists('Module', false)) {
			$updatedOrder = self::getByIdAdmin($idOrder) ?: array_replace($order, $row);
			Module::runHook('order.updated', [$updatedOrder, $oldStatus, $row]);
		}
	}

	/**
	 * Admin: siparişi ve ilişkili kayıtları kalıcı siler.
	 * İptal/iade dışındaki siparişlerde stok iade edilir.
	 *
	 * @return array{success:bool,message:string}
	 */
	public static function deleteByAdmin(int $idOrder): array
	{
		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order) {
			return self::fail(adminT('Order not found'));
		}

		if ((int) ($order['stock_restored'] ?? 0) !== 1) {
			self::restoreStock($idOrder);
		}

		$couponCode = trim((string) ($order['coupon_code'] ?? ''));

		if ($couponCode !== '' && class_exists('Coupon', false)) {
			Coupon::releaseUsed($couponCode);
		}

		self::deleteInvoiceFile((string) ($order['invoice_file'] ?? ''));
		self::releaseVirtualLicenses($idOrder);
		self::deleteRelatedOrderRows($idOrder);

		DB::execute('DELETE FROM order_detail WHERE id_order = ?', [$idOrder]);
		$deleted = DB::execute('DELETE FROM orders WHERE id_order = ?', [$idOrder]);

		if ($deleted === false) {
			return self::fail(adminT('Order could not be deleted'));
		}

		return self::ok(adminT('Order deleted'));
	}

	private static function releaseVirtualLicenses(int $idOrder): void
	{
		if (!class_exists('VirtualProduct', false)) {
			return;
		}

		if (empty(DB::execute("SHOW TABLES LIKE 'product_license_keys'"))) {
			return;
		}

		$details = DB::execute(
			'SELECT id_order_detail FROM order_detail WHERE id_order = ?',
			[$idOrder]
		) ?: [];

		$ids = [];

		foreach ($details as $row) {
			$id = (int) ($row['id_order_detail'] ?? 0);

			if ($id > 0) {
				$ids[] = $id;
			}
		}

		if ($ids === []) {
			return;
		}

		$placeholders = implode(',', array_fill(0, count($ids), '?'));
		DB::execute(
			"UPDATE product_license_keys
			 SET status = 'available', id_order_detail = 0, date_used = NULL
			 WHERE id_order_detail IN ($placeholders)",
			$ids
		);
	}

	private static function deleteRelatedOrderRows(int $idOrder): void
	{
		if (!empty(DB::execute("SHOW TABLES LIKE 'contact_replies'"))
			&& !empty(DB::execute("SHOW TABLES LIKE 'contact_messages'"))
		) {
			DB::execute(
				'DELETE cr FROM contact_replies cr
				 INNER JOIN contact_messages cm ON cm.id_message = cr.id_message
				 WHERE cm.id_order = ?',
				[$idOrder]
			);
		}

		if (!empty(DB::execute("SHOW TABLES LIKE 'return_request_images'"))
			&& !empty(DB::execute("SHOW TABLES LIKE 'return_requests'"))
		) {
			DB::execute(
				'DELETE ri FROM return_request_images ri
				 INNER JOIN return_requests rr ON rr.id_return = ri.id_return
				 WHERE rr.id_order = ?',
				[$idOrder]
			);
		}

		if (!empty(DB::execute("SHOW TABLES LIKE 'smart_campaign_clicks'"))
			&& !empty(DB::execute("SHOW TABLES LIKE 'smart_campaign_queue'"))
		) {
			DB::execute(
				'DELETE sc FROM smart_campaign_clicks sc
				 INNER JOIN smart_campaign_queue sq ON sq.id_queue = sc.id_queue
				 WHERE sq.id_order = ?',
				[$idOrder]
			);
		}

		$tables = [
			'contact_messages',
			'cancel_requests',
			'return_requests',
			'review_invite_queue',
			'smart_campaign_queue',
			'shipink',
			'basitkargo',
			'bifatura_invoices',
			'bizimhesap_invoices',
			'wapio_log',
			'iyzico_orders',
		];

		foreach ($tables as $table) {
			if (empty(DB::execute("SHOW TABLES LIKE '" . str_replace("'", "''", $table) . "'"))) {
				continue;
			}

			DB::execute('DELETE FROM `' . $table . '` WHERE id_order = ?', [$idOrder]);
		}

		if (!empty(DB::execute("SHOW TABLES LIKE 'abandoned_carts'"))) {
			DB::execute(
				'UPDATE abandoned_carts SET id_order = 0 WHERE id_order = ?',
				[$idOrder]
			);
		}
	}

	public static function restoreStock(int $idOrder): void
	{
		$order = DB::getRowSafe('orders', 'id_order = ?', [$idOrder]);

		if (!$order || (int) ($order['stock_restored'] ?? 0) === 1) {
			return;
		}

		$items = DB::execute(
			'SELECT id_product, id_variation, qty FROM order_detail WHERE id_order = ?',
			[$idOrder]
		) ?: [];

		foreach ($items as $item) {
			Product::increaseStock(
				(int) $item['id_product'],
				(float) $item['qty'],
				(int) ($item['id_variation'] ?? 0)
			);

			if (class_exists('ProductLog', false)) {
				ProductLog::logStockRestored(
					(int) $item['id_product'],
					(float) $item['qty'],
					$idOrder
				);
			}
		}

		DB::update('orders', ['stock_restored' => 1], 'id_order = :id_order', ['id_order' => $idOrder]);
	}

	/** Web API: siparişlere satır ve müşteri e-postası ekler */
	public static function attachApiDetails(array $orders): array
	{
		if ($orders === []) {
			return [];
		}

		$orderIds = array_map(static fn(array $row): int => (int) $row['id_order'], $orders);
		$userIds = array_values(array_unique(array_filter(array_map(
			static fn(array $row): int => (int) ($row['id_user'] ?? 0),
			$orders
		))));

		$linesByOrder = self::getLinesGroupedByOrderIds($orderIds);
		$emailsByUser = self::getEmailsByUserIds($userIds);
		$prepared = [];

		foreach ($orders as $order) {
			$idOrder = (int) $order['id_order'];
			$idUser = (int) ($order['id_user'] ?? 0);
			$order['items'] = $linesByOrder[$idOrder] ?? [];
			$order['customer_email'] = $emailsByUser[$idUser] ?? '';
			$prepared[] = $order;
		}

		return $prepared;
	}

	private static function getLinesGroupedByOrderIds(array $orderIds): array
	{
		$orderIds = array_values(array_filter(array_map('intval', $orderIds)));

		if ($orderIds === []) {
			return [];
		}

		$placeholders = implode(',', array_fill(0, count($orderIds), '?'));
		$rows = DB::execute(
			'SELECT od.*, p.barcode, p.stock_code, p.vat
			FROM order_detail od
			LEFT JOIN products p ON p.id_product = od.id_product
			WHERE od.id_order IN (' . $placeholders . ')
			ORDER BY od.id_order ASC, od.id_order_detail ASC',
			$orderIds
		) ?: [];

		$grouped = [];

		foreach ($rows as $row) {
			$grouped[(int) $row['id_order']][] = $row;
		}

		return $grouped;
	}

	private static function getEmailsByUserIds(array $userIds): array
	{
		$userIds = array_values(array_filter(array_map('intval', $userIds)));

		if ($userIds === []) {
			return [];
		}

		$placeholders = implode(',', array_fill(0, count($userIds), '?'));
		$rows = DB::execute(
			'SELECT id_user, email FROM users WHERE id_user IN (' . $placeholders . ')',
			$userIds
		) ?: [];

		$map = [];

		foreach ($rows as $row) {
			$map[(int) $row['id_user']] = (string) ($row['email'] ?? '');
		}

		return $map;
	}

	private static function ok(string $message): array
	{
		return [
			'success' => true,
			'message' => $message,
		];
	}

	public static function reserveReference(): string
	{
		return self::generateReference();
	}

	/** @return array<string, string> */
	public static function getReferenceSuffixModes(): array
	{
		return [
			'sequential' => 'Sequential number (00123)',
			'order_id' => 'Order ID number (ECZ0001)',
			'timestamp' => 'Unix timestamp (time)',
			'datetime' => 'Date and time (YmdHis)',
			'random' => 'Random code',
			'date_random' => 'Date + random (ymd + code)',
		];
	}

	/** @return array{prefix: string, suffix_mode: string, pad: int} */
	public static function getReferenceSettings(): array
	{
		$configured = trim((string) Settings::get('ORDER_REF_SUFFIX_MODE')) !== ''
			|| trim((string) Settings::get('ORDER_REF_PREFIX')) !== '';

		$prefix = self::sanitizeReferencePrefix((string) Settings::get('ORDER_REF_PREFIX'));
		$mode = strtolower(trim((string) Settings::get('ORDER_REF_SUFFIX_MODE')));
		$modes = array_keys(self::getReferenceSuffixModes());

		if (!in_array($mode, $modes, true)) {
			$mode = $configured ? 'sequential' : 'date_random';
		}

		if (!$configured && $prefix === '') {
			$prefix = 'FS';
		}

		$pad = (int) Settings::get('ORDER_REF_PAD');

		if ($pad < 3 || $pad > 10) {
			$pad = 5;
		}

		return [
			'prefix' => $prefix,
			'suffix_mode' => $mode,
			'pad' => $pad,
		];
	}

	public static function previewReference(?array $override = null): string
	{
		$settings = $override ?? self::getReferenceSettings();

		return self::composeReference($settings, true);
	}

	public static function peekNextOrderId(): int
	{
		return max(1, (int) DB::getValue('SELECT COALESCE(MAX(id_order), 0) FROM orders') + 1);
	}

	public static function finalizeOrderIdReference(int $idOrder, string $currentReference): string
	{
		$settings = self::getReferenceSettings();

		if ((string) ($settings['suffix_mode'] ?? '') !== 'order_id' || $idOrder <= 0) {
			return $currentReference;
		}

		$reference = self::composeOrderIdReference($idOrder, $settings);

		if ($reference === '' || strtoupper($reference) === strtoupper($currentReference)) {
			return $currentReference !== '' ? $currentReference : $reference;
		}

		$exists = (int) DB::getValue(
			'SELECT id_order FROM orders WHERE reference = ? AND id_order <> ? LIMIT 1',
			[$reference, $idOrder]
		);

		if ($exists > 0) {
			$reference = mb_substr($reference . strtoupper(bin2hex(random_bytes(2))), 0, 32);
		}

		DB::update(
			'orders',
			['reference' => $reference],
			'id_order = :id_order',
			['id_order' => $idOrder]
		);

		return $reference;
	}

	/** @param array{prefix?:string,pad?:int} $settings */
	private static function composeOrderIdReference(int $idOrder, array $settings): string
	{
		$prefix = self::sanitizeReferencePrefix((string) ($settings['prefix'] ?? ''));
		$pad = (int) ($settings['pad'] ?? 5);

		if ($pad < 3 || $pad > 10) {
			$pad = 5;
		}

		$suffix = str_pad((string) max(1, $idOrder), $pad, '0', STR_PAD_LEFT);

		return mb_substr(strtoupper($prefix . $suffix), 0, 32);
	}

	public static function sanitizeReferencePrefix(string $prefix): string
	{
		$prefix = strtoupper(trim($prefix));
		$prefix = preg_replace('/[^A-Z0-9]/', '', $prefix) ?: '';

		return mb_substr($prefix, 0, 12);
	}

	public static function isValidPublicReference(string $reference): bool
	{
		$reference = strtoupper(trim($reference));

		return $reference !== '' && (bool) preg_match('/^[A-Z0-9]{4,32}$/', $reference);
	}

	private static function generateReference(): string
	{
		$settings = self::getReferenceSettings();

		do {
			$reference = self::composeReference($settings, false);
			$exists = DB::getValue('SELECT id_order FROM orders WHERE reference = ? LIMIT 1', [$reference]);
		} while ($exists);

		return $reference;
	}

	/** @param array{prefix: string, suffix_mode: string, pad: int} $settings */
	private static function composeReference(array $settings, bool $preview): string
	{
		$prefix = self::sanitizeReferencePrefix((string) ($settings['prefix'] ?? ''));
		$suffix = self::buildReferenceSuffix(
			(string) ($settings['suffix_mode'] ?? 'sequential'),
			(int) ($settings['pad'] ?? 5),
			$preview
		);
		$reference = strtoupper($prefix . $suffix);
		$reference = preg_replace('/[^A-Z0-9]/', '', $reference) ?: strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

		return mb_substr($reference, 0, 32);
	}

	private static function buildReferenceSuffix(string $mode, int $pad, bool $preview): string
	{
		switch ($mode) {
			case 'timestamp':
				return $preview ? (string) time() : (string) time();

			case 'datetime':
				return date('YmdHis');

			case 'random':
				return strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

			case 'date_random':
				return date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

			case 'order_id':
				if ($preview) {
					$next = (int) DB::getValue('SELECT COALESCE(MAX(id_order), 0) FROM orders') + 1;

					return str_pad((string) max(1, $next), max(3, min(10, $pad)), '0', STR_PAD_LEFT);
				}

				return 'T' . strtoupper(bin2hex(random_bytes(4)));

			case 'sequential':
			default:
				$next = $preview ? self::peekReferenceCounter() : self::nextReferenceCounter();

				return str_pad((string) max(1, $next), max(3, min(10, $pad)), '0', STR_PAD_LEFT);
		}
	}

	private static function peekReferenceCounter(): int
	{
		self::ensureReferenceCounter();

		return max(1, (int) DB::getValue('SELECT value FROM settings WHERE title = ? LIMIT 1', ['ORDER_REF_COUNTER']) + 1);
	}

	private static function nextReferenceCounter(): int
	{
		self::ensureReferenceCounter();

		DB::execute(
			'UPDATE settings SET value = CAST(COALESCE(NULLIF(value, ""), "0") AS UNSIGNED) + 1 WHERE title = ?',
			['ORDER_REF_COUNTER']
		);

		return max(1, (int) DB::getValue('SELECT value FROM settings WHERE title = ? LIMIT 1', ['ORDER_REF_COUNTER']));
	}

	private static function ensureReferenceCounter(): void
	{
		$val = DB::getValue('SELECT value FROM settings WHERE title = ? LIMIT 1', ['ORDER_REF_COUNTER']);

		if ($val !== false && $val !== '') {
			return;
		}

		$start = (int) DB::getValue('SELECT COALESCE(MAX(id_order), 0) FROM orders');
		Settings::set('ORDER_REF_COUNTER', (string) $start);
	}

	private static function fail(string $message): array
	{
		return [
			'success' => false,
			'message' => $message,
		];
	}
}
