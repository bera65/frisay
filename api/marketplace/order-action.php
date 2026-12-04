<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

header('Content-Type: application/json; charset=utf-8');

if (!Admin::isLoggedIn()) {
	echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim'], JSON_UNESCAPED_UNICODE);
	exit;
}

$op = strtolower(trim((string) Tools::getValue('op', '')));
$platform = strtolower(trim((string) Tools::getValue('platform', '')));
$orderNumber = trim((string) Tools::getValue('order_number', ''));
$packageId = trim((string) Tools::getValue('package_id', ''));
$stockMode = strtolower(trim((string) Tools::getValue('stock_mode', 'restore')));

if ($op === 'profit') {
	header('Cache-Control: no-store');
	echo json_encode(MarketplaceAdmin::calculateOrderProfit($platform, $orderNumber, $packageId), JSON_UNESCAPED_UNICODE);
	exit;
} elseif ($op === 'preview' || $op === 'stored-preview') {
	header('Cache-Control: no-store');
	if ($op === 'stored-preview') {
		$order = MarketplaceTables::findOrder($platform, $orderNumber, $packageId, true);
		if ($order === null) {
			$result = ['ok' => false, 'message' => 'Sipariş paketi bulunamadı.'];
		} else {
			$payload = json_decode((string) ($order['raw_json'] ?? ''), false, 512, JSON_BIGINT_AS_STRING);
			$result = is_array($payload) || is_object($payload)
				? ['ok' => true, 'payload' => $payload]
				: ['ok' => false, 'message' => 'Bu siparişin kayıtlı API yanıtı bulunamadı.'];
		}
	} else {
		$result = MarketplaceOrderOps::preview($platform, $orderNumber);
	}
	echo json_encode([
		'success' => !empty($result['ok']),
		'message' => (string) ($result['message'] ?? ''),
		'payload' => !empty($result['ok'])
			? json_encode($result['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)
			: null,
	], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
} elseif ($op === 'import') {
	$result = MarketplaceOrderOps::import($platform, $orderNumber);
} elseif ($op === 'refresh') {
	$result = MarketplaceOrderOps::refresh($platform, $orderNumber, $packageId);
} elseif ($op === 'delete') {
	$result = MarketplaceOrderOps::delete($platform, $orderNumber, $packageId);
} elseif ($op === 'cancel') {
	$result = MarketplaceOrderOps::cancel($platform, $orderNumber, $packageId, $stockMode);
} else {
	$result = ['ok' => false, 'message' => 'Geçersiz işlem'];
}

echo json_encode([
	'success' => !empty($result['ok']),
	'message' => (string) ($result['message'] ?? ''),
	'count' => $result['count'] ?? null,
], JSON_UNESCAPED_UNICODE);
exit;
