<?php

if (!defined('IN_SCRIPT') || !isset($module) || !($module instanceof PttKargoModule)) {
	exit;
}

$token = $_SESSION['admin_csrf_token'] ?? '';
$posted = $_POST['token'] ?? null;
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !Admin::isLoggedIn()
	|| $token === '' || !is_string($posted) || !hash_equals($token, $posted)) {
	http_response_code(403);
	exit('Geçersiz istek.');
}

$idOrder = (int) ($_POST['id_order'] ?? 0);
$operation = $_POST['operation'] ?? '';
if ($idOrder <= 0 || !in_array($operation, ['create', 'refresh'], true)) {
	http_response_code(400);
	exit('Geçersiz sipariş işlemi.');
}

$_SESSION['pttkargo_flash'][$idOrder] = $operation === 'create'
	? $module->createShipment($idOrder)
	: $module->refreshShipment($idOrder);
header('Location: ' . Admin::url('order?id=' . $idOrder), true, 303);
