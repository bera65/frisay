<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$period = Reports::normalizePeriod((string) Tools::getValue('period', 'all'));
	$report = Reports::board($period);

	$periodPills = [
		['key' => 'today', 'label' => 'Today'],
		['key' => 'week', 'label' => 'This week'],
		['key' => 'month', 'label' => 'This month'],
		['key' => 'year', 'label' => 'This year'],
		['key' => 'all', 'label' => 'All time'],
	];

	$smarty->assign([
		'report' => $report,
		'period' => $period,
		'periodPills' => $periodPills,
		'reportChart' => json_encode([
			'labels' => $report['chart']['labels'],
			'site' => $report['chart']['site'],
			'pos' => $report['chart']['pos'],
			'marketplace' => $report['chart']['marketplace'],
			'siteLabel' => adminT('Website sales'),
			'posLabel' => adminT('POS sales'),
			'mpLabel' => adminT('Marketplace sales'),
			'empty' => adminT('No sales in this period'),
		], JSON_UNESCAPED_UNICODE),
		'reportCities' => json_encode($report['cities'], JSON_UNESCAPED_UNICODE),
		'adminUseCharts' => true,
	]);

	AdminPage::add('reports', 'Reports');
