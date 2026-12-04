<?php
	if (!defined('IN_ADMIN') || !Admin::isLoggedIn()) {
		exit;
	}

	$packageUrl = Admin::url('package');
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		header('Content-Type: application/json; charset=utf-8');
		$idOrder = filter_input(INPUT_POST, 'id_order', FILTER_VALIDATE_INT) ?: 0;
		$action = $_POST['action'] ?? '';
		$result = ['success' => false, 'message' => 'Geçersiz paketleme isteği.'];

		if ($action === 'find') {
			$code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
			if ($idOrder > 0 || ($code !== '' && strlen($code) <= 128)) {
				$result = OrderPacking::find($code, $idOrder);
			}
		} elseif ($action === 'complete' && $idOrder > 0 && is_string($_POST['quantities'] ?? null)) {
			$quantities = json_decode($_POST['quantities'], true);
			if (is_array($quantities)) {
				$result = OrderPacking::complete($idOrder, $quantities);
			}
		}

		echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
		exit;
	}

	$total = OrderPacking::countWaiting();
	$page = (int) Tools::getValue('page');
	$pagination = Pagination::build($total, $page, 30, $packageUrl);
	$smarty->assign([
		'packageUrl' => $packageUrl,
		'packageOrders' => OrderPacking::getWaiting(30, $pagination['offset']),
		'pagination' => $pagination,
	]);
	AdminPage::add('package', 'Paketleme');
