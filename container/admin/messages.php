<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$flashType = 'success';

	if (Tools::isSubmit('deleteConversation')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals((string) $adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Contact::deleteAdminConversation((int) Tools::getValue('id_order'), (int) Tools::getValue('id_message'));
			$flash = (string) ($result['message'] ?? '');
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	if ((int) Tools::getValue('deleted') === 1 && $flash === '') {
		$flash = adminT('Conversation deleted');
	}

	$currentPage = max(1, (int) Tools::getValue('page'));
	$status = trim((string) Tools::getValue('status'));
	$customer = trim((string) Tools::getValue('customer'));
	$order = trim((string) Tools::getValue('order'));

	if (!in_array($status, ['', 'unread', 'read', 'answered'], true)) {
		$status = '';
	}

	$filters = [
		'status' => $status,
		'customer' => $customer,
		'order' => $order,
	];
	$perPage = 30;
	$total = Contact::countAdminThreads(null, $filters);
	$query = array_filter($filters, static function ($value) {
		return $value !== '';
	});
	$pagination = Pagination::build($total, $currentPage, $perPage, Admin::url('messages'), $query);
	$threads = Contact::getAdminThreadList($perPage, $pagination['offset'], null, $filters);

	$smarty->assign([
		'threads' => $threads,
		'pagination' => $pagination,
		'messageFilters' => $filters,
		'flash' => $flash,
		'flashType' => $flashType,
	]);

	AdminPage::add('messages', 'Contact messages');
