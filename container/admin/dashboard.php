<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$period = Admin::normalizeDashboardPeriod((string) Tools::getValue('period', 'today'));

	if (Tools::isSubmit('saveDashPanels')) {
		$postToken = (string) Tools::getValue('token');
		$ajax = (string) Tools::getValue('ajax') === '1';
		$ok = hash_equals((string) $adminToken, $postToken);
		if ($ok) {
			$raw = (string) Tools::getValue('panels');
			$keys = array_values(array_filter(array_map('trim', explode(',', $raw)), static function ($key) {
				return $key !== '';
			}));
			Admin::saveDashboardPanelLayout($keys);
		}
		if ($ajax) {
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(['ok' => $ok]);
			exit;
		}
		$back = Admin::url('dashboard') . '?period=' . rawurlencode($period);
		header('Location: ' . $back . ($ok ? '&panels_saved=1' : '&panels_error=1'));
		exit;
	}
	$analytics = Admin::getDashboardAnalytics($period);
	$retail = Admin::getDashboardRetailBoard($period);
	$stats = Admin::getDashboardStats();
	$salesSummary = $retail['period_sales'];
	$storeOrdersUrl = Admin::url('orders') . '?' . http_build_query([
		'range' => 'custom', 'date_from' => $salesSummary['date_from'], 'date_to' => $salesSummary['date_to'],
	]);
	$marketplaceOrdersUrl = Admin::url('marketplace-orders') . '?' . http_build_query([
		'start_date' => $salesSummary['date_from'], 'end_date' => $salesSummary['date_to'],
	]);
	$stats['revenue_month_formatted'] = Tools::displayPrice($stats['revenue_month']);
	$charts = Admin::getDashboardCharts();
	$recentOrders = Order::getDashboardRecentOrders(50);
	$recentMarketplaceOrders = MarketplaceAdmin::getRecentMarketplaceOrders(20);
	$lowStockProducts = Admin::getLowStockProducts(6);

	$revenueTrend = 0.0;
	if ($stats['revenue_yesterday'] > 0) {
		$revenueTrend = round(
			(($stats['revenue_today'] - $stats['revenue_yesterday']) / $stats['revenue_yesterday']) * 100,
			1
		);
	}

	$ordersTrend = 0.0;
	if ($stats['orders_yesterday'] > 0) {
		$ordersTrend = round(
			(($stats['orders_today'] - $stats['orders_yesterday']) / $stats['orders_yesterday']) * 100,
			1
		);
	}

	$periodPills = [
		['key' => 'today', 'label' => 'Today'],
		['key' => 'week', 'label' => 'This week'],
		['key' => 'month', 'label' => 'This month'],
		['key' => '7', 'label' => 'Last 7 days'],
		['key' => '15', 'label' => 'Last 15 days'],
		['key' => '30', 'label' => 'Last 30 days'],
	];

	$hour = (int) date('G');
	if ($hour < 12) {
		$greetKey = 'Good morning';
	} elseif ($hour < 18) {
		$greetKey = 'Good afternoon';
	} else {
		$greetKey = 'Good evening';
	}

	$isTr = class_exists('AdminLang', false) && AdminLang::current() === 'tr';
	$weekdays = $isTr
		? ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi']
		: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
	$months = $isTr
		? [1 => 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara']
		: [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
	$now = time();
	$dashWhen = (int) date('j', $now) . ' ' . $months[(int) date('n', $now)] . ' ' . date('Y', $now) . ', ' . $weekdays[(int) date('w', $now)];
	$dashSiteName = trim((string) Settings::get('SITE_NAME', 'FriSay'));
	if ($dashSiteName === '') {
		$dashSiteName = 'FriSay';
	}

	$profitRate = (float) ($analytics['period_stats']['profit_rate'] ?? 0);
	$profitRateLabel = abs($profitRate - round($profitRate)) < 0.05
		? (string) (int) round($profitRate)
		: number_format($profitRate, 1, ',', '.');

	$dashboardContext = [
		'stats' => $stats,
		'analytics' => $analytics,
		'recentOrders' => $recentOrders,
		'topProducts' => $charts['top_products'],
		'chartStatus' => $charts['status'],
		'adminUser' => $adminUser,
	];

	$dashboardHooks = [
		'admin_dashboard_top',
		'admin_dashboard_kpi',
		'admin_dashboard_main_left',
		'admin_dashboard_main_right',
		'admin_dashboard_bottom',
		'admin_dashboard_widgets',
	];

	$dailySalesChart = $analytics['daily_sales_chart'] ?? [
		'labels' => [],
		'data' => [],
		'marketplace_data' => [],
		'colors' => [],
		'marketplace_color' => '#F5A623',
		'store_label' => 'Store sales',
		'marketplace_label' => 'Marketplace sales',
	];
	$dailySalesChart['store_label'] = adminT((string) ($dailySalesChart['store_label'] ?? 'Store sales'));
	$dailySalesChart['marketplace_label'] = adminT((string) ($dailySalesChart['marketplace_label'] ?? 'Marketplace sales'));

	$mpSalesChart = $analytics['mp_sales_chart'] ?? ['items' => [], 'total' => 0];

	$dashKpis = Admin::buildDashboardKpis($retail, $stats, $analytics, $profitRateLabel);
	$dashPanels = Admin::dashboardPanelLayout();
	$dashPanelPool = [];
	foreach (array_keys(Admin::dashboardPanelCatalog()) as $panelKey) {
		if (!in_array($panelKey, $dashPanels, true)) {
			$dashPanelPool[] = $panelKey;
		}
	}

	$smarty->assign([
		'dashKpis' => $dashKpis['active'],
		'dashPanels' => $dashPanels,
		'dashPanelPool' => $dashPanelPool,
		'stats' => $stats,
		'analytics' => $analytics,
		'period' => $period,
		'periodPills' => $periodPills,
		'salesSummary' => $salesSummary,
		'storeOrdersUrl' => $storeOrdersUrl,
		'marketplaceOrdersUrl' => $marketplaceOrdersUrl,
		'retail' => $retail,
		'greetKey' => $greetKey,
		'dashWhen' => $dashWhen,
		'dashClock' => date('H:i', $now),
		'dashSiteName' => $dashSiteName,
		'profitRateLabel' => $profitRateLabel,
		'chartRetail' => json_encode([
			'range7Title' => adminT('Sales of the last 7 days'),
			'range30Title' => adminT('Sales of the last 30 days'),
			'7' => $retail['series']['7'],
			'30' => $retail['series']['30'],
		], JSON_UNESCAPED_UNICODE),
		'revenueTrend' => $revenueTrend,
		'ordersTrend' => $ordersTrend,
		'chartDaily' => json_encode($charts['daily'], JSON_UNESCAPED_UNICODE),
		'chartDailySales' => json_encode($dailySalesChart, JSON_UNESCAPED_UNICODE),
		'chartMpSales' => json_encode($mpSalesChart, JSON_UNESCAPED_UNICODE),
		'topProducts' => $charts['top_products'],
		'lowStockProducts' => $lowStockProducts,
		'recentOrders' => $recentOrders,
		'recentMarketplaceOrders' => $recentMarketplaceOrders,
		'orders' => $recentOrders,
		'statusPending' => Order::STATUS_PENDING,
		'statusProcessing' => Order::STATUS_PROCESSING,
		'statusShipped' => Order::STATUS_SHIPPED,
		'adminUseCharts' => true,
		'adminUseOrderStatus' => true,
		'orderStatusApiUrl' => Admin::url('order-status'),
		'statusOptions' => Order::getStatusOptions(),
		'adminHooks' => Module::renderAdminHooks($dashboardHooks, $dashboardContext),
	]);

	AdminPage::add('dashboard', 'Dashboard');
