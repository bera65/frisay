<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	if (Tools::isSubmit('logout')) {
		Admin::logout();
		header('Location: ' . Admin::url('login'));
		exit;
	}

	$flash = '';
	$flashType = 'success';

	if ((int) Tools::getValue('deleted') === 1) {
		$flash = adminT('Order deleted');
		$flashType = 'success';
	}

	if (Tools::isSubmit('deleteOrder')) {
		$postToken = (string) Tools::getValue('token');
		$deleteId = (int) Tools::getValue('id');

		if (!hash_equals((string) $adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Order::deleteByAdmin($deleteId);

			if (!empty($result['success'])) {
				header('Location: ' . Admin::url('orders?deleted=1'));
				exit;
			}

			$flash = $result['message'];
			$flashType = 'danger';
		}
	}

	$currentPage = max(1, (int) Tools::getValue('page'));
	$statuses = Order::getStatusOptions();
	$status = (int) Tools::getValue('status');
	$status = isset($statuses[$status]) ? $status : 0;
	$reportRange = trim((string) Tools::getValue('range'));
	$requestedDateFrom = trim((string) Tools::getValue('date_from'));
	$requestedDateTo = trim((string) Tools::getValue('date_to'));

	if (!in_array($reportRange, ['today', '7', '30', 'month', 'custom'], true)) {
		$reportRange = ($requestedDateFrom !== '' || $requestedDateTo !== '') ? 'custom' : '30';
	}

	$rangeStart = '';
	$rangeEnd = '';
	$rangeLabel = '';

	if ($reportRange === 'today') {
		$rangeStart = date('Y-m-d');
		$rangeEnd = $rangeStart;
		$rangeLabel = adminT('Today');
	} elseif ($reportRange === '7') {
		$rangeStart = date('Y-m-d', strtotime('-6 days'));
		$rangeEnd = date('Y-m-d');
		$rangeLabel = adminT('Last 7 days');
	} elseif ($reportRange === '30') {
		$rangeStart = date('Y-m-d', strtotime('-29 days'));
		$rangeEnd = date('Y-m-d');
		$rangeLabel = adminT('Last 30 days');
	} elseif ($reportRange === 'month') {
		$rangeStart = date('Y-m-01');
		$rangeEnd = date('Y-m-d');
		$rangeLabel = adminT('This Mounth');
	} else {
		$rangeStart = $requestedDateFrom;
		$rangeEnd = $requestedDateTo;
		$rangeLabel = adminT('Date');
	}

	$filters = Order::normalizeAdminFilters([
		'q' => Tools::getValue('q'),
		'reference' => Tools::getValue('reference'),
		'customer' => Tools::getValue('customer'),
		'date_from' => Tools::getValue('date_from'),
		'date_to' => Tools::getValue('date_to'),
		'payment_method' => Tools::getValue('payment_method'),
		'sku' => Tools::getValue('sku'),
		'product_id' => Tools::getValue('product_id'),
		'product_name' => Tools::getValue('product_name'),
		'tracking_number' => Tools::getValue('tracking_number'),
		'cargo_company' => Tools::getValue('cargo_company'),
		'channel' => Tools::getValue('channel'),
		'time_range' => Tools::getValue('time_range'),
		'id_min' => Tools::getValue('id_min'),
		'id_max' => Tools::getValue('id_max'),
		'total_min' => Tools::getValue('total_min'),
		'total_max' => Tools::getValue('total_max'),
		'sort' => Tools::getValue('sort'),
		'dir' => Tools::getValue('dir'),
	]);
	$filters['date_from'] = $rangeStart;
	$filters['date_to'] = $rangeEnd;
	$rangeDatesLabel = ($rangeStart !== '' && $rangeEnd !== '')
		? date('d.m.Y', strtotime($rangeStart)) . ' - ' . date('d.m.Y', strtotime($rangeEnd))
		: 'Tüm zamanlar';
	$perPage = (int) Tools::getValue('per_page', 50);
	if (!in_array($perPage, [25, 50, 100], true)) {
		$perPage = 50;
	}
	$filterQuery = Order::buildAdminFilterQuery($status, $filters);
	$filterQuery['range'] = $reportRange;
	if ($perPage !== 50) {
		$filterQuery['per_page'] = $perPage;
	}
	unset($filterQuery['sort'], $filterQuery['dir']);

	$sortState = Pagination::adminColumnSort(
		[
			'id' => 'id_order',
			'reference' => 'reference',
			'date' => 'date_add',
			'total' => 'total',
		],
		'date',
		'desc',
		Admin::url('orders'),
		$filterQuery,
		$filters['sort'],
		$filters['dir']
	);

	$filters['sort'] = $sortState['sort'];
	$filters['dir'] = $sortState['dir'];
	$filters['order_by'] = $sortState['order_by'] . ($sortState['sort'] === 'id' ? '' : ', id_order ' . strtoupper($sortState['dir']));
	$filterQuery = Order::buildAdminFilterQuery($status, $filters);
	$filterQuery['range'] = $reportRange;
	if ($perPage !== 50) {
		$filterQuery['per_page'] = $perPage;
	}

	$statusCounts = Order::countAdminByStatus($filters);
	$total = $status === 0 ? array_sum($statusCounts) : ($statusCounts[$status] ?? 0);
	$pagination = Pagination::build($total, $currentPage, $perPage, Admin::url('orders'), $filterQuery);
	$orders = Order::enrichAdminRows(
		Order::getAdminList($status, $perPage, $pagination['offset'], $filters['date_from'], $filters['date_to'], $filters),
		true
	);

	foreach ($orders as &$row) {
		$row['admin_total_qty'] = Tools::displayStock(array_sum(array_column($row['lines'], 'qty')));
	}
	unset($row);

	$cargoOptions = [];

	if (class_exists('Cargo', false)) {
		foreach (Cargo::getList(false) as $cargo) {
			$name = trim((string) ($cargo['name'] ?? ''));

			if ($name !== '') {
				$cargoOptions[$name] = $name;
			}
		}
	}

	$statusCounts[0] = array_sum($statusCounts);
	$statusTabs = [];
	foreach ([0 => adminT('All')] + $statuses as $id => $label) {
		$query = $filterQuery;
		$query['status'] = $id > 0 ? $id : null;
		$statusTabs[] = [
			'id' => $id,
			'label' => $label,
			'count' => $statusCounts[$id] ?? 0,
			'url' => Pagination::buildQueryUrl(Admin::url('orders'), $query),
		];
	}

	$smarty->assign([
		'orders' => $orders,
		'ordersTotal' => $total,
		'pagination' => $pagination,
		'statusFilter' => $status,
		'orderFilters' => $filters,
		'orderStatusTabs' => $statusTabs,
		'listSort' => $sortState['sort'],
		'listDir' => $sortState['dir'],
		'statusOptions' => $statuses,
		'paymentFilterOptions' => Order::getAdminPaymentFilterOptions(),
		'cargoFilterOptions' => $cargoOptions,
		'orderReportRange' => $reportRange,
		'orderReportRangeLabel' => $rangeLabel,
		'orderReportDatesLabel' => $rangeDatesLabel,
		'adminUseOrderStatus' => true,
		'orderStatusApiUrl' => Admin::url('order-status'),
		'flash' => $flash,
		'flashType' => $flashType,
	]);

	AdminPage::add('orders', 'Orders');
