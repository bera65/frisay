<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

header('Content-Type: application/json; charset=utf-8');

if (!Admin::isLoggedIn()) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim'], JSON_UNESCAPED_UNICODE);
	exit;
}

$idProduct = (int) Tools::getValue('id_product');
$stockInput = Tools::getValue('stock', null);
$costInput = Tools::getValue('cost', null);
$idVariation = (int) Tools::getValue('id_variation');
$syncMarketplaces = !empty(Tools::getValue('sync_marketplaces'));

if ($idProduct <= 0) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => 'Geçersiz ürün ID'], JSON_UNESCAPED_UNICODE);
	exit;
}

if (($stockInput === null) === ($costInput === null) || ($costInput !== null && $idVariation !== 0)) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => 'Güncellenecek tek bir maliyet veya stok değeri gönderin'], JSON_UNESCAPED_UNICODE);
	exit;
}

$input = $costInput ?? $stockInput;
$input = is_string($input) || is_numeric($input) ? str_replace(',', '.', trim((string) $input)) : '';
$pattern = $costInput !== null ? '/^\d{1,13}(?:\.\d{1,2})?$/D'
	: ($idVariation > 0 ? '/^\d{1,9}(?:\.\d{1,3})?$/D' : '/^\d{1,10}(?:\.\d{1,2})?$/D');
if (!preg_match($pattern, $input)) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => 'Geçerli, sıfır veya daha büyük bir değer girin'], JSON_UNESCAPED_UNICODE);
	exit;
}

$product = Product::getByIdAdmin($idProduct);

if (!$product) {
	http_response_code(404);
	echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı'], JSON_UNESCAPED_UNICODE);
	exit;
}

if ($costInput !== null) {
	$result = Product::patchQuick($idProduct, ['cost' => $input]);
	echo json_encode([
		'success' => $result['success'],
		'message' => $result['success'] ? 'Ürün maliyeti güncellendi' : $result['message'],
		'cost' => (float) $input,
		'cost_formatted' => Tools::displayPrice((float) $input),
	], JSON_UNESCAPED_UNICODE);
	exit;
}

$stock = (float) $input;
if ($idVariation > 0) {
	$variation = ProductVariation::getById($idVariation);
	if (!$variation || (int) $variation['id_product'] !== $idProduct || (int) $variation['active'] !== 1) {
		http_response_code(404);
		echo json_encode(['success' => false, 'message' => 'Ürün varyasyonu bulunamadı'], JSON_UNESCAPED_UNICODE);
		exit;
	}
	$oldStock = (float) $variation['stock'];
	$result = ProductVariation::patchPriceStock($idVariation, ['stock' => $input]);
} else {
	if (ProductVariation::hasVariations($idProduct) || Product::isPackProduct($product)
		|| (VirtualProduct::isVirtualProduct($product) && VirtualProduct::getKind($product) === 'license')) {
		http_response_code(400);
		echo json_encode(['success' => false, 'message' => 'Bu ürünün stoğu bağlı kayıtlar üzerinden hesaplanıyor'], JSON_UNESCAPED_UNICODE);
		exit;
	}
	$oldStock = (float) $product['stock'];
	$result = Product::patchQuick($idProduct, ['stock' => $input]);
}

if (empty($result['success'])) {
	http_response_code(500);
	echo json_encode(['success' => false, 'message' => $result['message']], JSON_UNESCAPED_UNICODE);
	exit;
}

$ref = trim((string) ($product['stock_code'] ?? ''));

if ($ref === '') {
	$ref = trim((string) ($product['barcode'] ?? ''));
}

if ($ref === '') {
	$ref = (string) $idProduct;
}

if ($oldStock !== $stock) {
	MarketplaceLog::stockChange('', $ref, $oldStock, $stock, 'STOCK_UPDATE', $idProduct);
}

$mpResults = [];
$mpMessage = '';

if ($syncMarketplaces) {
	$mpResults = Marketplace::syncProductStockAcrossPlatforms($idProduct, null);
	$messages = [];
	foreach ($mpResults as $plat => $res) {
		if (!empty($res['ok'])) {
			$messages[] = ucfirst($plat) . ': Stok güncellendi';
		} else {
			$messages[] = ucfirst($plat) . ': ' . ($res['message'] ?? 'Hata');
		}
	}
	if ($messages !== []) {
		$mpMessage = ' (' . implode(', ', $messages) . ')';
	}
}

$product['stock'] = $stock;
$totalStock = Product::getStock($product);
echo json_encode([
	'success' => true,
	'message' => 'Ürün stoğu güncellendi' . $mpMessage,
	'stock' => $stock,
	'stock_formatted' => Tools::displayStock($stock),
	'total_stock_formatted' => Tools::displayStock($totalStock),
	'id_product' => $idProduct,
	'marketplace_results' => $mpResults,
], JSON_UNESCAPED_UNICODE);
