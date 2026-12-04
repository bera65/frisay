<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

header('Content-Type: application/json; charset=utf-8');

if (!Admin::isLoggedIn()) {
	http_response_code(401);
	echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim'], JSON_UNESCAPED_UNICODE);
	exit;
}

$idProduct = (int) Tools::getValue('id_product', 0);
$platform = strtolower(trim((string) Tools::getValue('platform', 'trendyol')));
$barcode = trim((string) Tools::getValue('barcode', Tools::getValue('merchant_sku', Tools::getValue('stock_code', ''))));

if ($idProduct <= 0) {
	echo json_encode(['success' => false, 'message' => 'Ürün ID gerekli'], JSON_UNESCAPED_UNICODE);
	exit;
}

$result = Marketplace::runProductAction($platform, 'link-existing', $idProduct, [$barcode]);

echo json_encode([
	'success' => $result['ok'],
	'message' => $result['message'],
	'mapping' => $result['mapping'] ?? null,
	'platform' => $platform,
], JSON_UNESCAPED_UNICODE);
exit;
