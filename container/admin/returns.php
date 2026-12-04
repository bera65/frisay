<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$currentPage = max(1, (int) Tools::getValue('page'));
	$status = (int) Tools::getValue('status');
	$filters = [
		'order' => trim((string) Tools::getValue('order')),
		'customer' => trim((string) Tools::getValue('customer')),
	];
	$perPage = 30;
	$total = ReturnRequest::countAdmin($status, $filters);
	$query = [];

	if ($status > 0) {
		$query['status'] = $status;
	}

	if ($filters['order'] !== '') {
		$query['order'] = $filters['order'];
	}

	if ($filters['customer'] !== '') {
		$query['customer'] = $filters['customer'];
	}

	$pagination = Pagination::build(
		$total,
		$currentPage,
		$perPage,
		Admin::url('returns'),
		$query
	);
	$returns = ReturnRequest::getAdminList($status, $perPage, $pagination['offset'], $filters);

	$smarty->assign([
		'returns' => $returns,
		'returnsTotal' => $total,
		'pagination' => $pagination,
		'statusFilter' => $status,
		'statusOptions' => ReturnRequest::getStatusOptions(),
		'returnFilters' => $filters,
	]);

	AdminPage::add('returns', 'Returns');
