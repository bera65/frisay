<?php
	if (!defined('IN_SCRIPT')) {
		header('HTTP/1.0 404 Not Found');
		header('Location: ../404');
		exit;
	}

	$homeSeo = Seo::resolvePage('home');
	$pageTitle = $homeSeo['title'];
	$pageDesc = $homeSeo['description'];

	$isAtlas = Theme::currentName() === 'atlas';
	if ($isAtlas) {
		$showcases = [
			'bestsellers' => ['Best Sellers', [Product::class, 'getBestSellingList']],
			'new' => ['New Products', static function (int $limit, int $offset): array {
				return Product::getActiveList(null, $limit, $offset, 'newest');
			}],
			'featured' => ['Featured Products', [Product::class, 'getTopRatedList']],
		];
		$showcase = Tools::getValue('showcase');
		$showcaseUrl = $domain . '?';
		if (Tools::getValue('theme_preview') === 'atlas') {
			$showcaseUrl .= 'theme_preview=atlas&';
		}
		$smarty->assign('atlasShowcaseUrl', $showcaseUrl . 'showcase=');

		if (is_string($showcase) && isset($showcases[$showcase])) {
			[$heading, $loadProducts] = $showcases[$showcase];
			$pageTitle = translate($heading);
			$perPage = 24;
			$showcasePage = max(1, min(intdiv(PHP_INT_MAX, $perPage), (int) Tools::getValue('page')));
			$items = $loadProducts($perPage + 1, ($showcasePage - 1) * $perPage);
			$smarty->assign([
				'atlasShowcaseHeading' => $heading,
				'atlasShowcaseProducts' => array_slice($items, 0, $perPage),
				'atlasShowcasePage' => $showcasePage,
				'atlasShowcaseHasNext' => count($items) > $perPage,
				'atlasShowcasePageUrl' => $showcaseUrl . 'showcase=' . $showcase . '&page=',
			]);
			return;
		}

		$smarty->assign('atlasBestSellers', Product::getBestSellingList());
	}

	$featuredProducts = Product::getActiveList(null, 12);
	$topRatedProducts = Product::getTopRatedList(8);
	$categoryBlocks = [];
	$homeCategories = [];
	$homeCategoryRows = Category::getHomeList();

	foreach ($homeCategoryRows as $cat) {
		$homeCategories[] = [
			'category' => $cat,
			'url' => Category::getUrl($cat),
			'initial' => mb_strtoupper(mb_substr((string) $cat['category_name'], 0, 1)),
		];
	}

	foreach ($homeCategoryRows as $cat) {
		$products = Product::getActiveList((int) $cat['id_category'], 10);

		if (!$products) {
			continue;
		}

		$categoryBlocks[] = [
			'category' => $cat,
			'products' => $products,
			'url' => Category::getUrl($cat),
		];
	}

	$dealProducts = Product::getDiscountedList(12);
	$newProducts = Product::getActiveList(null, 8, 0, 'newest');
	$homeBrands = Brand::getPublicList(12);
	$cmsBlogLinks = array_slice(Cms::getFooterLinks(), 0, 3);
	$homeBlogPosts = [];
	if (Module::isEnabled('blog')) {
		require_once dirname(__DIR__, 2) . '/modules/blog/lib/BlogService.php';
		if (class_exists('BlogService', false)) {
			BlogService::ensureSchema();
			$homeBlogPosts = BlogService::getList(true, 3);
		}
	}

	$smarty->assign([
		'featuredProducts' => $featuredProducts,
		'topRatedProducts' => $topRatedProducts,
		'dealProducts' => $dealProducts,
		'newProducts' => $newProducts,
		'homeBrands' => $homeBrands,
		'cmsBlogLinks' => $cmsBlogLinks,
		'homeBlogPosts' => $homeBlogPosts,
		'homeCategories' => $homeCategories,
		'categoryBlocks' => $categoryBlocks,
		'activeOrders' => Order::getActiveOrdersForViewer(3),
	]);
