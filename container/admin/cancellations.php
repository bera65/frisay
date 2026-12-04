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
	$total = CancelRequest::countAdmin($status, $filters);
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
		Admin::url('cancellations'),
		$query
	);
	$cancellations = CancelRequest::getAdminList($status, $perPage, $pagination['offset'], $filters);

	$smarty->assign([
		'cancellations' => $cancellations,
		'cancellationsTotal' => $total,
		'pagination' => $pagination,
		'statusFilter' => $status,
		'statusOptions' => CancelRequest::getStatusOptions(),
		'cancelFilters' => $filters,
	]);

	AdminPage::add('cancellations', 'Cancellations');
