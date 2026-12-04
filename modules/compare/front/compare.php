<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

$skipPageRender = true;
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');

$rawIds = $_GET['ids'] ?? '';
$ids = [];
if (is_string($rawIds) && preg_match('/^[1-9][0-9]{0,9}(?:,[1-9][0-9]{0,9}){1,3}$/D', $rawIds)) {
	$ids = array_unique(array_map('intval', explode(',', $rawIds)));
} elseif ($rawIds !== '') {
	http_response_code(400);
}

$module = Module::getInstance('compare');
$featureModule = Module::isEnabled('product-features') ? Module::getInstance('product-features') : null;
$products = [];
$featureRows = [];
foreach ($ids as $id) {
	$product = Product::getById($id);
	if (!$product) {
		continue;
	}

	$product['compare_description'] = trim(strip_tags((string) ($product['short_description'] ?? '')));
	$products[] = $product;

	if ($featureModule instanceof ProductFeaturesModule) {
		foreach ($featureModule::itemsForStorefront($id) as $item) {
			$key = mb_strtolower($item['name'], 'UTF-8');
			$featureRows[$key]['name'] = $featureRows[$key]['name'] ?? $item['name'];
			$featureRows[$key]['values'][$id][$item['value']] = $item['value'];
		}
	}
}

$pageTitle = 'Ürün Karşılaştırma';
$smarty->assign([
	'pageName' => 'compare-products',
	'pageTitle' => $pageTitle,
	'documentTitle' => Seo::formatDocumentTitle($pageTitle, 'compare-products'),
	'pageDesc' => '',
	'robotsMeta' => 'noindex, follow',
	'breadcrumb' => [
		['name' => translate('Home Page'), 'url' => $domain],
		['name' => $pageTitle, 'url' => ''],
	],
]);

$smarty->display(_THEME_BASE_DIR_ . 'header.tpl');
echo $module->renderFrontTemplate('comparison', [
	'compareProducts' => $products,
	'compareFeatureRows' => $featureRows,
	'compareHidePrices' => PriceVisibility::shouldHide(),
]);
$smarty->display(_THEME_BASE_DIR_ . 'footer.tpl');
