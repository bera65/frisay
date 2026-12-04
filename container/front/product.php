<?php
	if (!defined('IN_SCRIPT')) {
		header("HTTP/1.0 404 Not Found");
		header('Location: ../404');
		exit;
	}

	$js = 'product.js';
	$css = 'product.css';
	$idProduct = (int) Tools::getValue('id');
	if ($idProduct <= 0) {
		$idProduct = (int) Tools::getValue('id_product');
	}
	$product = Product::getById($idProduct);

	if (!$product) {
		http_response_code(404);
		$skipPageRender = true;
		$page->add('404', translate('Page Not Found'));
		return;
	}

	Seo::redirectIfNotCanonical(Product::getLink($product));

	$images = Product::getImages($idProduct);

	if (!$images) {
		$images = [[
			'id_image' => 0,
			'url' => $product['image_url'],
			'cover' => 1,
		]];
	}

	$pageTitle = trim((string) ($product['meta_title'] ?? ''));
	if ($pageTitle === '') {
		$pageTitle = $product['product_name'];
	}

	$pageDesc = trim((string) ($product['meta_description'] ?? ''));
	if ($pageDesc === '') {
		$metaSource = trim((string) ($product['short_description'] ?? ''));
		if ($metaSource === '') {
			$metaSource = strip_tags((string) $product['description']);
		}
		$pageDesc = Tools::strlen($metaSource) > 160
			? mb_substr($metaSource, 0, 157, 'UTF-8') . '...'
			: $metaSource;
	}

	$globalCargoDay = max(0, (int) Settings::get('CARGO_DAY'));
	$productCargoDay = max(0, (int) ($product['cargo_day'] ?? 0));
	$havalePercent = Module::getPaymentModule('bank_transfer')
		? (float) Module::getPaymentDiscount('bank_transfer', 100)['percent']
		: (float) (Settings::get('BANKWIRE_DISCOUNT_PERCENT') ?: Settings::get('HAVALE') ?: 0);

	$referenceOldPrice = (float) ($product['old_price'] ?? 0);
	$variationData = ProductVariation::getForStorefront(
		$idProduct,
		(float) $product['price'],
		$referenceOldPrice,
		$havalePercent,
		(float) $product['price_before_group_discount'],
		(string) ($product['variation_discount_mode'] ?? 'amount')
	);
	$optionData = ProductOption::getForStorefront($idProduct);
	$personalizationFields = ProductPersonalization::getForStorefront($idProduct);

	$relatedData = Product::getRelatedForProduct($product, 12);

	$brandProducts = [];
	$idBrand = (int) ($product['id_brand'] ?? 0);

	if ($idBrand > 0) {
		$brandRows = Product::getActiveList(null, 24, 0, 'newest', $idBrand);

		foreach ($brandRows as $brandRow) {
			if ((int) ($brandRow['id_product'] ?? 0) === $idProduct) {
				continue;
			}

			if (empty($brandRow['in_stock'])) {
				continue;
			}

			$brandProducts[] = $brandRow;

			if (count($brandProducts) >= 12) {
				break;
			}
		}
	}

	$pagePrice = (float) $product['price'];
	$pageOldPrice = 0.0;
	$showPageOldPrice = $referenceOldPrice > $pagePrice && $referenceOldPrice > 0;

	if (!empty($variationData['has_variations'])) {
		$defaultVariation = ProductVariation::pickDefaultStorefrontItem($variationData['items']);

		if ($defaultVariation) {
			$pagePrice = (float) ($defaultVariation['price'] ?? 0);
			$showPageOldPrice = !empty($defaultVariation['has_discount']);
			$pageOldPrice = $showPageOldPrice ? (float) ($defaultVariation['old_price'] ?? 0) : 0.0;
		}
	} else {
		$pageOldPrice = $showPageOldPrice ? $referenceOldPrice : 0.0;
	}

	if (!empty(DB::execute("SHOW TABLES LIKE 'product_reviews'"))) {
		$reviewStat = DB::execute(
			'SELECT AVG(rating) AS avg_rating, COUNT(*) AS review_count
			 FROM product_reviews WHERE active = 1 AND id_product = ?',
			[$idProduct]
		);
		if (!empty($reviewStat[0]['review_count'])) {
			$product['rating'] = round((float) $reviewStat[0]['avg_rating'], 1);
			$product['rating_label'] = number_format($product['rating'], 1, ',', '');
			$product['review_count'] = (int) $reviewStat[0]['review_count'];
		}
	}

	$schemaProduct = $product;
	$schemaProduct['price'] = $pagePrice;

	$smarty->assign([
		'product' 			=> $product,
		'productUrl'		=> Product::getLink($product),
		'productName' 		=> $product['product_name'],
		'brandName' 		=> $product['brand_name'],
		'brandUrl' 			=> Brand::getUrl(['brand_link' => $product['brand_link']]),
		'price' 			=> $pagePrice,
		'oldPrice' 			=> $pageOldPrice,
		'showPageOldPrice'	=> $showPageOldPrice,
		'shortDescription' 	=> trim((string) ($product['short_description'] ?? '')),
		'description' 		=> $product['description'],
		'imageUrl' 			=> $images[0]['url'],
		'images' 			=> $images,
		'inStock' 			=> $product['in_stock'],
		'stock' 			=> (float) $product['stock'],
		'stockCode' 		=> $product['stock_code'],
		'saleUnit' 			=> (string) ($product['sale_unit'] ?? 'piece'),
		'saleQtyMin' 		=> (float) ($product['sale_qty_min'] ?? 1),
		'saleQtyStep' 		=> (float) ($product['sale_qty_step'] ?? 1),
		'productVideoEmbed' => Product::getYoutubeEmbedUrl((string) ($product['product_video'] ?? '')),
		'productLabel' 		=> trim((string) ($product['label'] ?? '')),
		'cargoDay'			=> $productCargoDay > 0 ? $productCargoDay : $globalCargoDay,
		'freeCargo' 		=> ($cargoHints = Cargo::getDisplayHints())['free_shipping_min'],
		'cargoPrice' 		=> $cargoHints['shipping_fee'],
		'havale'			=> $havalePercent,
		'isFavorite' 		=> Favorite::isFavorite($idProduct),
		'relatedProducts'	=> $relatedData['products'],
		'relatedProductsTitle' => $relatedData['title'],
		'brandProducts'		=> $brandProducts,
		'cartPromoOffers' => CartPromotion::getProductPageOffers($pagePrice),
		'hasVariations'     => !empty($variationData['has_variations']),
		'variationGroups'   => $variationData['groups'],
		'variationItemsJson' => Security::jsonForHtmlScript($variationData['items']),
		'hasOptions'        => !empty($optionData['has_options']),
		'optionGroups'      => $optionData['groups'],
		'requiredOptionGroups' => count(array_filter($optionData['groups'], static function (array $group): bool {
			return !empty($group['required']);
		})),
		'personalizationFields' => $personalizationFields,
		'breadcrumb' => [
			['name' => translate('Home Page'), 'url' => $domain],
			['name' => $product['category_name'], 'url' => $domain . $product['category_link']],
			['name' => $product['product_name'], 'url' => ''],
		],
		'schemaJsonLd' => SchemaOrg::getProductScripts(
			$schemaProduct,
			$images,
			[
				['name' => translate('Home Page'), 'url' => rtrim($domain, '/') . '/'],
				['name' => $product['category_name'], 'url' => $domain . $product['category_link']],
				['name' => $product['product_name'], 'url' => Product::getLink($product)],
			],
			$pageTitle,
			$pageDesc,
			(float) $cargoHints['free_shipping_min'],
			(float) $cargoHints['shipping_fee']
		),
	]);

	Module::refreshHook($smarty, 'product', ['id_product' => $idProduct]);
	Module::refreshHook($smarty, 'product_tab', ['id_product' => $idProduct]);
	Module::refreshHook($smarty, 'product_tab_content', ['id_product' => $idProduct]);
	Module::refreshHook($smarty, 'product_inf', ['id_product' => $idProduct]);
	Module::refreshHook($smarty, 'product_detail', ['id_product' => $idProduct]);
