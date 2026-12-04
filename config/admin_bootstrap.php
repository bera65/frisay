<?php
	ob_start();

	define('IN_ADMIN', true);
	require_once dirname(__FILE__) . '/function.php';
	require_once dirname(__FILE__) . '/connection.php';
	require_once dirname(__FILE__) . '/database.php';
	require_once dirname(__FILE__) . '/config.php';
	require_once dirname(__FILE__) . '/../core/autoload.php';

	App::configureSession();

	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}

	AdminLang::handleSwitchRequest();
	$adminLang = AdminLang::current();

	if (!function_exists('adminT')) {
		function adminT($text)
		{
			return AdminLang::translate((string) $text);
		}
	}

	if (!function_exists('translate')) {
		function translate($text)
		{
			return AdminLang::translate((string) $text);
		}
	}

	Performance::ensureDefaults();
	SecuritySettings::ensureDefaults();
	App::configureErrors();

	App::sendSecurityHeaders();
	App::sendNoStoreHeaders();

	date_default_timezone_set('Europe/Istanbul');

	$domain = rtrim((string) Settings::get('DOMAIN'), '/') . '/';
	CanonicalHost::redirectIfNeeded();
	$adminUrl = rtrim($domain, '/') . '/' . Admin::uri() . '/';
	Admin::syncHtaccessRewrite();
	$siteName = Settings::get('SITE_NAME');

	define('_ADMIN_THEME_DIR_', dirname(__FILE__) . '/../templates/admin/');
	define('_ADMIN_CSS_DIR_', $domain . 'templates/admin/css/');
	define('_ADMIN_JS_DIR_', $domain . 'templates/admin/js/');

	require_once dirname(__FILE__) . '/../libs/Smarty.class.php';
	require_once dirname(__FILE__) . '/smarty_setup.php';
	$smarty = new Smarty\Smarty;
	$smarty->setTemplateDir(dirname(__FILE__) . '/../templates/');
	fshop_configure_smarty($smarty);

	require_once dirname(__FILE__) . '/admin_page.php';

	if (empty($_SESSION['admin_csrf_token'])) {
		$_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
	}

	$adminToken = $_SESSION['admin_csrf_token'];
	Security::enforcePostCsrf('admin');

	SecuritySettings::enforceAdminIdleTimeout();

	$adminUser = Admin::getCurrent();

	Module::bootstrap('admin');
	Schema::ensure();
	Marketplace::ensureSchema();

	$adminMarketplaceQuestions = 0;
	if ($adminUser) {
		$questionPlatforms = [];
		foreach (Marketplace::providers() as $platform => $provider) {
			if ($provider->supportsMarketplaceQuestions()) {
				$questionPlatforms[] = $platform;
			}
		}
		if ($questionPlatforms !== []) {
			$placeholders = implode(', ', array_fill(0, count($questionPlatforms), '?'));
			$adminMarketplaceQuestions = (int) DB::getValue(
				"SELECT COUNT(*) FROM marketplace_questions WHERE answered = 0 AND platform IN ($placeholders)",
				$questionPlatforms
			);
		}
	}

	$adminNavBadges = [
		'orders' => Order::countAdmin(Order::STATUS_PENDING) + Order::countAdmin(Order::STATUS_PAID) + Order::countAdmin(Order::STATUS_PROCESSING),
		'returns' => ReturnRequest::countPending(),
		'cancellations' => CancelRequest::countPending(),
		'notifications' => AdminNotification::countUnread(),
		'messages' => Contact::countUnread(),
		'upgrade' => 0,
	];

	if ($adminUser) {
		$updateStatus = UpdateChecker::maybeRefresh();

		if (!empty($updateStatus['update_available'])) {
			$adminNavBadges['upgrade'] = 1;
		}
	}

	$adminMenuItems = Module::getAdminMenuItems();
	$adminPageName = Security::sanitizeContainerSlug((string) Tools::getValue('container'));

	if ($adminPageName === '') {
		$adminPageName = 'dashboard';
	}

	$adminFavoriteCatalog = AdminMenuFavorites::catalog(
		$adminUrl,
		$adminNavBadges,
		$adminMenuItems,
		Module::isEnabled('pos')
			? rtrim((string) $adminUrl, '/') . '/pos'
			: rtrim((string) $domain, '/') . '/pos',
		Module::isInstalled('pos')
	);
	$adminFavoriteKeys = AdminMenuFavorites::getKeys();
	$adminFavoriteItems = AdminMenuFavorites::resolveItems($adminFavoriteCatalog, $adminFavoriteKeys, $adminPageName);

	$smarty->assign([
		'domain' => $domain,
		'adminUrl' => $adminUrl,
		'adminCssDir' => _ADMIN_CSS_DIR_,
		'adminJsDir' => _ADMIN_JS_DIR_,
		'siteName' => $siteName,
		'adminToken' => $adminToken,
		'adminUser' => $adminUser,
		'adminInitial' => $adminUser
			? Admin::initialsFromName((string) ($adminUser['full_name'] ?? 'Admin'))
			: 'A',
		'adminNavBadges' => $adminNavBadges,
		'adminUpdateVersion' => $updateStatus['version'] ?? null,
		'adminMarketplaceQuestions' => $adminMarketplaceQuestions,
		'adminHeaderNotifications' => $adminUser ? [
			AdminNotification::getList(5, true),
			AdminNotification::getList(5, false, '', true),
		] : [],
		'adminHeaderMessages' => $adminUser ? [
			Contact::getAdminList(5, 0, 0),
			Contact::getAdminList(5, 0, 1),
		] : [],
		'adminPosUrl' => Module::isEnabled('pos')
			? rtrim((string) $adminUrl, '/') . '/pos'
			: rtrim((string) $domain, '/') . '/pos',
		'adminPosAvailable' => Module::isInstalled('pos'),
		'adminMenuItems' => $adminMenuItems,
		'adminFavoriteItems' => $adminFavoriteItems,
		'adminFavoriteCatalog' => array_values($adminFavoriteCatalog),
		'adminFavoriteKeys' => $adminFavoriteKeys,
		'adminFavoritesApiUrl' => rtrim($domain, '/') . '/api/admin-favorites.php',
		'marketplaceAdminAssets' => ['css' => [], 'js' => []],
		'year' => date('Y'),
		'moduleAdminAssets' => ['css' => [], 'js' => []],
		'adminUseCharts' => false,
		'adminUseOrderStatus' => false,
		'adminUseEditor' => false,
		'adminLogoUrl' => SiteAssets::resolveLogoUrl('admin'),
		'adminLang' => $adminLang,
		'adminLangSwitcher' => AdminLang::getSwitcherList(),
		'adminUriIsDefault' => Admin::uri() === 'admin',
		'fshopVersion' => FShop::version(),
		'fshopName' => FShop::NAME,
		'adminHooks' => [],
		'adminI18n' => [
			'confirmTitle' => adminT('Confirm action'),
			'confirmMessage' => adminT('Are you sure you want to perform this action?'),
			'confirmYes' => adminT('Yes, confirm'),
			'confirmCancel' => adminT('Cancel'),
			'favoritesAdd' => adminT('Added to favorites'),
			'favoritesRemove' => adminT('Removed from favorites'),
			'favoritesUnstar' => adminT('Remove from favorites'),
			'favoritesAddBtn' => adminT('Add menu'),
			'favoritesStar' => adminT('Add to favorites'),
			'favoritesSearch' => adminT('Search menu'),
			'justNow' => adminT('just now'),
			'newOrderTitle' => adminT('New order'),
			'newMessageTitle' => adminT('New message'),
			'newNotificationTitle' => adminT('New notification'),
		],
	]);
	$smarty->registerPlugin('modifier', 'adminT', 'adminT');
