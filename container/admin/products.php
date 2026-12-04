<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	if (Tools::getValue('productStats') !== false) {
		$idProductStats = (int) Tools::getValue('productStats');
		header('Content-Type: application/json; charset=utf-8');

		if ($idProductStats <= 0) {
			http_response_code(400);
			echo json_encode(['success' => false, 'message' => 'Geçersiz ürün']);
			exit;
		}

		$statsRow = DB::execute(
			' SELECT
				COALESCE(SUM(CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN od.qty ELSE 0 END), 0) AS qty_7,
				COALESCE(SUM(CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN GREATEST(0, od.total - CASE WHEN o.subtotal > 0 THEN ((COALESCE(o.coupon_discount, 0) + COALESCE(o.promotion_discount, 0) + COALESCE(o.payment_discount, 0) + COALESCE(o.manual_discount, 0)) * od.total / o.subtotal) ELSE 0 END) ELSE 0 END), 0) AS sales_7,
				COALESCE(SUM(CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN (GREATEST(0, od.total - CASE WHEN o.subtotal > 0 THEN ((COALESCE(o.coupon_discount, 0) + COALESCE(o.promotion_discount, 0) + COALESCE(o.payment_discount, 0) + COALESCE(o.manual_discount, 0)) * od.total / o.subtotal) ELSE 0 END) - (od.qty * COALESCE(p.cost, 0))) ELSE 0 END), 0) AS profit_7,
			COUNT(DISTINCT CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN o.id_order END) AS orders_7,
			COALESCE(SUM(CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN od.qty ELSE 0 END), 0) AS qty_30,
				COALESCE(SUM(CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN GREATEST(0, od.total - CASE WHEN o.subtotal > 0 THEN ((COALESCE(o.coupon_discount, 0) + COALESCE(o.promotion_discount, 0) + COALESCE(o.payment_discount, 0) + COALESCE(o.manual_discount, 0)) * od.total / o.subtotal) ELSE 0 END) ELSE 0 END), 0) AS sales_30,
				COALESCE(SUM(CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN (GREATEST(0, od.total - CASE WHEN o.subtotal > 0 THEN ((COALESCE(o.coupon_discount, 0) + COALESCE(o.promotion_discount, 0) + COALESCE(o.payment_discount, 0) + COALESCE(o.manual_discount, 0)) * od.total / o.subtotal) ELSE 0 END) - (od.qty * COALESCE(p.cost, 0))) ELSE 0 END), 0) AS profit_30,
			COUNT(DISTINCT CASE WHEN o.date_add >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN o.id_order END) AS orders_30
			FROM order_detail od
			INNER JOIN orders o ON o.id_order = od.id_order
			LEFT JOIN products p ON p.id_product = od.id_product
			WHERE od.id_product = ? AND o.status NOT IN (?, ?, ?)',
			[$idProductStats, Order::STATUS_CANCELLED, Order::STATUS_RETURNED, Order::STATUS_RETURN_PENDING]
		);
		$row = $statsRow[0] ?? [];
		$periods = [];
		foreach ([7, 30] as $days) {
			$sales = (float) ($row['sales_' . $days] ?? 0);
			$profit = (float) ($row['profit_' . $days] ?? 0);
			$periods[(string) $days] = [
				'sales' => $sales,
				'profit' => $profit,
				'qty' => (float) ($row['qty_' . $days] ?? 0),
				'orders' => (int) ($row['orders_' . $days] ?? 0),
				'margin' => $sales > 0 ? round(($profit / $sales) * 100, 1) : 0,
				'sales_formatted' => Tools::displayPrice($sales),
				'profit_formatted' => Tools::displayPrice($profit),
			];
		}

		echo json_encode(['success' => true, 'periods' => $periods], JSON_UNESCAPED_UNICODE);
		exit;
	}

	$sonuc = '';
	$sonucType = 'success';
	if (Tools::isSubmit('deleteProduct'))
	{
		$formToken = md5(Tools::getValue('deleteProduct'));
		if (md5($adminToken) == $formToken)
		{
			$idProduct 	= (int)Tools::getValue('idProduct');
			$isHave		= DB::getRow('products', 'id_product = '.(int)$idProduct.'', 'product_name');
			if ($isHave)
			{
				$result = Product::deleteById($idProduct);
				if (!empty($result['success'])) {
					$sonuc = $isHave.' ürünü başarıyla silindi';
				} else {
					$sonuc = (string) ($result['message'] ?? 'Ürün silinemedi');
					$sonucType = 'danger';
				}
			}
		}
	}

	if (Tools::isSubmit('copyProduct'))
	{
		$formToken = md5(Tools::getValue('copyProduct'));
		if (md5($adminToken) === $formToken)
		{
			$idProduct = (int) Tools::getValue('idProduct');
			$result = Product::duplicateById($idProduct);
			$sonuc = (string) ($result['message'] ?? 'Ürün kopyalanamadı');
			$sonucType = !empty($result['success']) ? 'success' : 'danger';

			if (!empty($result['success']) && !empty($result['id'])) {
				$_SESSION['admin_flash'] = ['message' => $sonuc, 'type' => $sonucType];
				header('Location: ' . Admin::url('product') . '?id=' . (int) $result['id']);
				exit;
			}
		}
	}

	if (Tools::isSubmit('toggleProductActive'))
	{
		$formToken = md5(Tools::getValue('toggleProductActive'));
		if (md5($adminToken) === $formToken)
		{
			$idProduct = (int) Tools::getValue('idProduct');
			$result = Product::toggleActive($idProduct);
			$sonuc = (string) ($result['message'] ?? 'Durum güncellenemedi');
			$sonucType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('bulkProductAction'))
	{
		$formToken = md5(Tools::getValue('bulkProductToken'));
		if (md5($adminToken) === $formToken)
		{
			$action = trim((string) Tools::getValue('bulkProductAction'));
			$productIds = Tools::getValue('productIds');
			$ids = is_array($productIds) ? $productIds : [];

			if ($action === 'activate') {
				$result = Product::bulkSetActive($ids, 1);
			} elseif ($action === 'deactivate') {
				$result = Product::bulkSetActive($ids, 0);
			} elseif ($action === 'delete') {
				$result = Product::bulkDelete($ids);
			} else {
				$result = ['success' => false, 'message' => 'Geçersiz toplu işlem'];
			}

			$sonuc = (string) ($result['message'] ?? '');
			$sonucType = !empty($result['success']) ? 'success' : 'danger';
		}
	}


	$currentPage 	= max(1, (int) Tools::getValue('page'));
	$query 			= trim((string) Tools::getValue('q'));
	$stockCode 		= trim((string) Tools::getValue('stock_code'));
	$idCategory 	= (int) Tools::getValue('category');
	$idBrand 		= (int) Tools::getValue('brand');
	$idSupplier 	= (int) Tools::getValue('supplier');
	$activeRaw 		= Tools::getValue('active', -1);
	$activeFilter 	= ($activeRaw === '' || $activeRaw === false || $activeRaw === null)
		? -1
		: (int) $activeRaw;
	$perPage 		= 30;
	$listFilters 	= array_filter([
		'stock_code' => $stockCode !== '' ? $stockCode : null,
	], static fn($v) => $v !== null && $v !== '');

	$total = Product::countAdmin($query, $idCategory, $idBrand, $activeFilter, $idSupplier, $listFilters);
	$queryParams = array_filter([
		'q' 			=> $query,
		'stock_code' 	=> $stockCode !== '' ? $stockCode : null,
		'category' 		=> $idCategory > 0 ? $idCategory : null,
		'brand' 		=> $idBrand > 0 ? $idBrand : null,
		'supplier' 		=> $idSupplier > 0 ? $idSupplier : null,
		'active' 		=> $activeFilter >= 0 ? $activeFilter : null,
	], static fn($v) 	=> $v !== null && $v !== '');

	$sortState = Pagination::adminColumnSort(
		[
			'id' => 'p.id_product',
			'name' => 'p.product_name',
			'category' => 'c.category_name',
			'brand' => 'b.brand_name',
			'supplier' => 's.supplier_name',
			'price' => 'p.price',
			'stock' => 'p.stock',
			'status' => 'p.active',
		],
		'id',
		'desc',
		Admin::url('products'),
		$queryParams
	);

	$paginationQuery = array_merge($queryParams, [
		'sort' => $sortState['sort'],
		'dir' => $sortState['dir'],
	]);
	$pagination = Pagination::build($total, $currentPage, $perPage, Admin::url('products'), $paginationQuery);
	$products 	= Product::getAdminList(
		$query,
		$idCategory,
		$idBrand,
		$activeFilter,
		$perPage,
		$pagination['offset'],
		$idSupplier,
		$sortState['order_by'],
		$listFilters
	);

	$flash = class_exists('ExportExcelService', false) ? ExportExcelService::consumeFlash() : null;
	if ($flash && $flash['message'] !== '') {
		$sonuc = $flash['message'];
		$sonucType = $flash['type'] === 'danger' ? 'danger' : 'success';
	}

	$inventory = DB::execute('SELECT COUNT(*) AS total_products,
		COALESCE(SUM(active = 1), 0) AS active_products,
		COALESCE(SUM(active = 1 AND stock <= 5), 0) AS low_stock,
		COALESCE(SUM(GREATEST(stock, 0) * COALESCE(cost, 0)), 0) AS inventory_value
		FROM products')[0] ?? [];
	$productOverview = [
		['label' => 'Total products', 'value' => number_format((int) ($inventory['total_products'] ?? 0), 0, ',', '.'), 'icon' => 'package', 'hint' => ''],
		['label' => 'Total inventory value', 'value' => Tools::displayPrice((float) ($inventory['inventory_value'] ?? 0)), 'icon' => 'wallet', 'hint' => ''],
		['label' => 'Active products', 'value' => number_format((int) ($inventory['active_products'] ?? 0), 0, ',', '.'), 'icon' => 'circle-check', 'hint' => ''],
		['label' => 'Low stock', 'value' => number_format((int) ($inventory['low_stock'] ?? 0), 0, ',', '.'), 'icon' => 'triangle-alert', 'hint' => 'Active products with 5 units or fewer'],
	];

	$smarty->assign([
		'productOverview' => $productOverview,
		'productExcelEnabled' => Module::isEnabled('export-excel'),
		'productBulkPricingUrl' => Admin::url(Module::isEnabled('bulk-pricing') ? 'module-bulk-pricing' : 'module?name=bulk-pricing'),
		'products' 			=> $products,
		'pagination' 		=> $pagination,
		'searchQuery' 		=> $query,
		'stockCodeFilter' 	=> $stockCode,
		'categoryFilter' 	=> $idCategory,
		'brandFilter' 		=> $idBrand,
		'supplierFilter' 	=> $idSupplier,
		'activeFilter' 		=> $activeFilter,
		'categoryOptions' 	=> Category::getProductSelectOptions(),
		'brandOptions' 		=> Brand::getOptions(),
		'supplierOptions' 	=> Supplier::getOptions(),
		'sortLinks' 		=> $sortState['links'],
		'listSort' 			=> $sortState['sort'],
		'listDir' 			=> $sortState['dir'],
		'sonuc' 			=> $sonuc,
		'sonucType' 		=> $sonucType,
	]);

	AdminPage::add('products', 'Products');
