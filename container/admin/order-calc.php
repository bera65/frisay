<?php

if (!defined('IN_ADMIN')) {
	exit;
}

$platforms = [];
foreach (Marketplace::providers() as $key => $provider) {
	$platforms[$key] = MarketplaceAdmin::getProfitRates($key) + ['label' => $provider->getMarketplaceLabel()];
}

$submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$platform = $_POST['platform'] ?? '';
$rates = is_string($platform) ? ($platforms[$platform] ?? null) : null;
$fields = [
	'sale' => ['label' => 'Satış fiyatı', 'unit' => 'TL', 'default' => '', 'max' => 999999999],
	'cost' => ['label' => 'Alış fiyatı', 'unit' => 'TL', 'default' => '', 'max' => 999999999],
	'shipping' => ['label' => 'Kargo maliyeti', 'unit' => 'TL', 'default' => $rates['shipping'] ?? '', 'max' => 999999999],
	'commission' => ['label' => 'Komisyon oranı', 'unit' => '%', 'default' => $rates['commission'] ?? '', 'max' => 100],
	'vat' => ['label' => 'KDV oranı', 'unit' => '%', 'default' => Tax::getDefaultRate(), 'max' => 100],
];
$values = [];

foreach ($fields as $key => &$field) {
	$input = $submitted ? ($_POST[$key] ?? '') : (string) $field['default'];
	$field['value'] = is_string($input) ? trim($input) : '';
	$normalized = str_replace(',', '.', $field['value']);
	$precision = $field['unit'] === '%' ? 4 : 2;
	if (preg_match('/^\d+(?:\.\d{1,' . $precision . '})?$/D', $normalized)
		&& (float) $normalized <= $field['max']
		&& ($key !== 'sale' || (float) $normalized > 0)) {
		$values[$key] = (float) $normalized;
	}
}
unset($field);

$result = null;
$distribution = [];
$segments = [];
$charts = [];
$error = '';
if ($submitted) {
	if ($rates === null) {
		$error = 'Hesaplama için bir pazaryeri seçin.';
	} elseif (count($values) !== count($fields)) {
		$error = 'Satış fiyatı sıfırdan büyük olmalıdır. Diğer tutarları sıfır veya üzeri, oranları %0 ile %100 arasında girin.';
	} else {
		$result = MarketplaceAdmin::calculateManualProfit(
			$rates, $values['sale'], $values['cost'], $values['shipping'], $values['commission'], $values['vat']
		);
		$categories = [
			'cost' => ['Alış', '#168575'], 'net' => ['Net kâr', '#245ba8'],
			'shipping' => ['Kargo', '#d96128'], 'fee' => ['İşlem ücreti', '#bd272b'],
			'commission' => ['Komisyon', '#6141b4'], 'withholding' => ['Stopaj', '#a76808'],
			'payableVat' => ['Ödenecek KDV', '#64748b'],
		];
		$total = $result['sale'] + max(0.0, -$result['net']);
		$angle = 0.0;
		foreach ($categories as $key => [$label, $color]) {
			$value = $result[$key];
			$distribution[] = [
				'label' => $label,
				'color' => $color,
				'value' => $value,
				'share' => $value / $result['sale'] * 100,
			];
			if ($value > 0) {
				$end = min(180.0, $angle + $value / $total * 180);
				$gap = min(1.0, ($end - $angle) / 4);
				$segments[] = sprintf('%s %.6Fdeg %.6Fdeg', $color, $angle, $end - $gap);
				$segments[] = sprintf('transparent %.6Fdeg %.6Fdeg', $end - $gap, $end);
				$angle = $end;
			}
		}
		$segments[] = sprintf('transparent %.6Fdeg 360deg', $angle);

		$groups = [
			'KDV hesabı' => [
				'grossVat' => 'Kâr üzerinden hesaplanan KDV', 'commissionVat' => 'İndirilen komisyon KDV’si',
				'shippingVat' => 'İndirilen kargo KDV’si', 'payableVat' => 'Ödenecek KDV', 'vatCredit' => 'Kalan KDV farkı',
			],
		];
		foreach ($groups as $title => $labels) {
			$peak = max(0.01, max(array_map('abs', array_intersect_key($result, $labels))));
			foreach ($labels as $key => $label) {
				$value = $result[$key];
				$charts[$title][] = [
					'label' => $label,
					'value' => $value,
					'width' => round(abs($value) / $peak * 100, 2),
					'tone' => $value < 0 ? 'danger' : ($key === 'net' ? 'success' : 'primary'),
				];
			}
		}
	}
}

$smarty->assign([
	'calcUrl' => Admin::url('order-calc'),
	'calcToken' => $adminToken,
	'ordersUrl' => Admin::url('marketplace-orders'),
	'calcPlatforms' => $platforms,
	'calcPlatform' => $rates === null ? '' : $platform,
	'calcFields' => $fields,
	'calcError' => $error,
	'calcResult' => $result,
	'calcDistribution' => $distribution,
	'calcSegments' => implode(', ', $segments),
	'calcCharts' => $charts,
]);

AdminPage::add('order-calc', 'Pazaryeri kârlılık hesaplayıcısı');
