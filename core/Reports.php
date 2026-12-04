<?php

class Reports
{
	/**
	 * @return array<string, mixed>
	 */
	public static function board(string $period): array
	{
		$period = self::normalizePeriod($period);
		[$from, $to, $label] = self::bounds($period);
		$excluded = [Order::STATUS_CANCELLED, Order::STATUS_RETURNED, Order::STATUS_RETURN_PENDING];

		$storeRows = DB::execute(
			'SELECT address_city, payment_method, reference, status, total, DATE(date_add) AS day
			 FROM orders
			 WHERE date_add >= ? AND date_add < ?',
			[$from, $to]
		) ?: [];

		$siteOrders = 0;
		$siteRevenue = 0.0;
		$posOrders = 0;
		$posRevenue = 0.0;
		$cityBuckets = [];
		$unmapped = [];
		$statusBuckets = [];
		$paymentBuckets = [];
		$daily = [];

		foreach (self::statusOrder() as $status) {
			$statusBuckets[$status] = ['count' => 0, 'revenue' => 0.0];
		}

		foreach ($storeRows as $row) {
			$status = (int) ($row['status'] ?? 0);
			$total = (float) ($row['total'] ?? 0);
			$isPos = self::isPos((string) ($row['payment_method'] ?? ''), (string) ($row['reference'] ?? ''));
			$countsAsSale = !in_array($status, $excluded, true);

			if (!isset($statusBuckets[$status])) {
				$statusBuckets[$status] = ['count' => 0, 'revenue' => 0.0];
			}
			$statusBuckets[$status]['count']++;
			$statusBuckets[$status]['revenue'] += $total;

			if (!$countsAsSale) {
				continue;
			}

			if ($isPos) {
				$posOrders++;
				$posRevenue += $total;
			} else {
				$siteOrders++;
				$siteRevenue += $total;
			}

			$day = (string) ($row['day'] ?? '');
			if ($day !== '') {
				if (!isset($daily[$day])) {
					$daily[$day] = ['site' => 0.0, 'pos' => 0.0, 'mp' => 0.0];
				}
				$daily[$day][$isPos ? 'pos' : 'site'] += $total;
			}

			$pay = (string) ($row['payment_method'] ?? '');
			if (!isset($paymentBuckets[$pay])) {
				$paymentBuckets[$pay] = ['count' => 0, 'revenue' => 0.0];
			}
			$paymentBuckets[$pay]['count']++;
			$paymentBuckets[$pay]['revenue'] += $total;

			self::addCity(
				$cityBuckets,
				$unmapped,
				(string) ($row['address_city'] ?? ''),
				$total
			);
		}

		$mp = self::marketplace($from, $to, $cityBuckets, $unmapped, $daily);

		$channels = [
			self::channel('total', 'Total sales', $siteOrders + $posOrders + $mp['orders'], $siteRevenue + $posRevenue + $mp['revenue'], 'total'),
			self::channel('site', 'Website sales', $siteOrders, $siteRevenue, 'site'),
			self::channel('pos', 'POS sales', $posOrders, $posRevenue, 'pos'),
			self::channel('marketplace', 'Marketplace sales', $mp['orders'], $mp['revenue'], 'mp'),
		];

		$cities = [];
		$maxCity = 0.0;
		foreach (self::provinces() as $slug => $name) {
			$revenue = (float) ($cityBuckets[$slug]['revenue'] ?? 0);
			$count = (int) ($cityBuckets[$slug]['count'] ?? 0);
			if ($revenue > $maxCity) {
				$maxCity = $revenue;
			}
			$cities[$slug] = [
				'name' => $name,
				'revenue' => round($revenue, 2),
				'count' => $count,
				'label' => Tools::displayPrice($revenue),
			];
		}

		$ranked = [];
		foreach ($cities as $city) {
			if ($city['revenue'] <= 0) {
				continue;
			}
			$ranked[] = [
				'name' => $city['name'],
				'count' => $city['count'],
				'label' => $city['label'],
				'width' => $maxCity > 0 ? round(($city['revenue'] / $maxCity) * 100, 1) : 0,
			];
		}
		usort($ranked, static function (array $a, array $b): int {
			return $b['width'] <=> $a['width'];
		});

		$unmappedList = [];
		foreach ($unmapped as $name => $bucket) {
			if ($bucket['revenue'] <= 0) {
				continue;
			}
			$unmappedList[] = [
				'name' => $name,
				'count' => $bucket['count'],
				'label' => Tools::displayPrice($bucket['revenue']),
			];
		}

		return [
			'period' => $period,
			'period_label' => $label,
			'channels' => $channels,
			'platforms' => $mp['platforms'],
			'cities' => $cities,
			'ranked' => $ranked,
			'unmapped' => $unmappedList,
			'statuses' => self::statusBars($statusBuckets),
			'payments' => self::moneyBars($paymentBuckets, 'payment'),
			'products' => self::topProducts($from, $to, $excluded),
			'chart' => self::chart($daily),
		];
	}

	/**
	 * @param array<string, array{revenue: float, count: int}> $cityBuckets
	 * @param array<string, array{revenue: float, count: int}> $unmapped
	 */
	private static function addCity(array &$cityBuckets, array &$unmapped, string $raw, float $amount): void
	{
		$name = trim($raw);
		if ($name === '' || $amount == 0.0) {
			return;
		}

		$slug = self::citySlug($name);
		$provinces = self::provinces();
		if (!isset($provinces[$slug])) {
			if (!isset($unmapped[$name])) {
				$unmapped[$name] = ['revenue' => 0.0, 'count' => 0];
			}
			$unmapped[$name]['revenue'] += $amount;
			$unmapped[$name]['count']++;
			return;
		}

		if (!isset($cityBuckets[$slug])) {
			$cityBuckets[$slug] = ['revenue' => 0.0, 'count' => 0];
		}
		$cityBuckets[$slug]['revenue'] += $amount;
		$cityBuckets[$slug]['count']++;
	}

	/**
	 * @param array<string, array{revenue: float, count: int}> $cityBuckets
	 * @param array<string, array{revenue: float, count: int}> $unmapped
	 * @param array<string, array{site: float, pos: float, mp: float}> $daily
	 * @return array{orders: int, revenue: float, platforms: list<array<string, mixed>>}
	 */
	private static function marketplace(string $from, string $to, array &$cityBuckets, array &$unmapped, array &$daily): array
	{
		$empty = ['orders' => 0, 'revenue' => 0.0, 'platforms' => []];
		$exists = DB::execute("SHOW TABLES LIKE 'marketplace_orders'");
		if (empty($exists)) {
			return $empty;
		}

		$rows = DB::execute(
			'SELECT platform, total_price, raw_json, DATE(COALESCE(order_date, last_sync_at)) AS day
			 FROM marketplace_orders
			 WHERE COALESCE(order_date, last_sync_at) >= ? AND COALESCE(order_date, last_sync_at) < ?',
			[$from, $to]
		) ?: [];

		$orders = 0;
		$revenue = 0.0;
		$byPlatform = [];

		foreach ($rows as $row) {
			$amount = (float) ($row['total_price'] ?? 0);
			$orders++;
			$revenue += $amount;
			$platform = strtolower(trim((string) ($row['platform'] ?? '')));
			if ($platform === '') {
				$platform = 'other';
			}
			if (!isset($byPlatform[$platform])) {
				$byPlatform[$platform] = ['orders' => 0, 'revenue' => 0.0];
			}
			$byPlatform[$platform]['orders']++;
			$byPlatform[$platform]['revenue'] += $amount;

			$day = (string) ($row['day'] ?? '');
			if ($day !== '') {
				if (!isset($daily[$day])) {
					$daily[$day] = ['site' => 0.0, 'pos' => 0.0, 'mp' => 0.0];
				}
				$daily[$day]['mp'] += $amount;
			}

			$decoded = json_decode((string) ($row['raw_json'] ?? ''), true);
			$city = self::jsonCity(is_array($decoded) ? $decoded : []);
			if ($city !== '') {
				self::addCity($cityBuckets, $unmapped, $city, $amount);
			}
		}

		$platforms = [];
		foreach ($byPlatform as $key => $bucket) {
			$platforms[] = [
				'key' => $key,
				'label' => self::platformLabel($key),
				'revenue_formatted' => Tools::displayPrice($bucket['revenue']),
				'orders_label' => self::countLabel($bucket['orders']),
				'width' => $revenue > 0 ? round(($bucket['revenue'] / $revenue) * 100, 1) : 0,
			];
		}
		usort($platforms, static function (array $a, array $b): int {
			return $b['width'] <=> $a['width'];
		});

		return [
			'orders' => $orders,
			'revenue' => $revenue,
			'platforms' => $platforms,
		];
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private static function jsonCity(array $data): string
	{
		foreach (['city', 'cityName', 'city_name', 'il'] as $key) {
			if (!empty($data[$key]) && is_string($data[$key])) {
				return trim($data[$key]);
			}
		}

		foreach (['shipmentAddress', 'shippingAddress', 'invoiceAddress', 'deliveryAddress', 'address'] as $nest) {
			if (!isset($data[$nest]) || !is_array($data[$nest])) {
				continue;
			}
			foreach (['city', 'cityName', 'city_name', 'il'] as $key) {
				if (!empty($data[$nest][$key]) && is_string($data[$nest][$key])) {
					return trim($data[$nest][$key]);
				}
			}
		}

		return '';
	}

	/**
	 * @param array<int, array{count: int, revenue: float}> $buckets
	 * @return list<array<string, mixed>>
	 */
	private static function statusBars(array $buckets): array
	{
		$max = 0;
		foreach ($buckets as $bucket) {
			if ($bucket['count'] > $max) {
				$max = $bucket['count'];
			}
		}

		$tones = [
			Order::STATUS_PENDING => 'pending',
			Order::STATUS_PAID => 'paid',
			Order::STATUS_PROCESSING => 'processing',
			Order::STATUS_SHIPPED => 'shipped',
			Order::STATUS_DELIVERED => 'delivered',
			Order::STATUS_RETURN_PENDING => 'return',
			Order::STATUS_RETURNED => 'return',
			Order::STATUS_CANCELLED => 'cancelled',
		];

		$bars = [];
		foreach (self::statusOrder() as $status) {
			$bucket = $buckets[$status] ?? ['count' => 0, 'revenue' => 0.0];
			$bars[] = [
				'label' => Order::getStatusLabel($status),
				'count' => $bucket['count'],
				'revenue_formatted' => Tools::displayPrice($bucket['revenue']),
				'width' => $max > 0 ? round(($bucket['count'] / $max) * 100, 1) : 0,
				'tone' => $tones[$status] ?? 'paid',
			];
		}

		return $bars;
	}

	/**
	 * @param array<string, array{count: int, revenue: float}> $buckets
	 * @return list<array<string, mixed>>
	 */
	private static function moneyBars(array $buckets, string $kind): array
	{
		$max = 0.0;
		foreach ($buckets as $bucket) {
			if ($bucket['revenue'] > $max) {
				$max = $bucket['revenue'];
			}
		}

		$bars = [];
		foreach ($buckets as $key => $bucket) {
			if ($bucket['revenue'] <= 0 && $bucket['count'] <= 0) {
				continue;
			}
			$label = $kind === 'payment'
				? Order::getPaymentLabel((string) $key)
				: (string) $key;
			if ($label === '') {
				$label = (string) $key;
			}
			$bars[] = [
				'label' => $label,
				'count' => $bucket['count'],
				'revenue_formatted' => Tools::displayPrice($bucket['revenue']),
				'width' => $max > 0 ? round(($bucket['revenue'] / $max) * 100, 1) : 0,
			];
		}

		usort($bars, static function (array $a, array $b): int {
			return $b['width'] <=> $a['width'];
		});

		return $bars;
	}

	/**
	 * @param list<int> $excluded
	 * @return list<array<string, mixed>>
	 */
	private static function topProducts(string $from, string $to, array $excluded): array
	{
		$rows = DB::execute(
			'SELECT od.product_name, SUM(od.qty) AS qty, SUM(od.total) AS revenue
			 FROM order_detail od
			 INNER JOIN orders o ON o.id_order = od.id_order
			 WHERE o.date_add >= ? AND o.date_add < ? AND o.status NOT IN (?, ?, ?)
			 GROUP BY od.product_name
			 ORDER BY revenue DESC
			 LIMIT 6',
			array_merge([$from, $to], $excluded)
		) ?: [];

		$max = 0.0;
		foreach ($rows as $row) {
			$revenue = (float) ($row['revenue'] ?? 0);
			if ($revenue > $max) {
				$max = $revenue;
			}
		}

		$items = [];
		foreach ($rows as $row) {
			$revenue = (float) ($row['revenue'] ?? 0);
			$qty = (float) ($row['qty'] ?? 0);
			$items[] = [
				'name' => (string) ($row['product_name'] ?? ''),
				'qty_label' => self::qtyLabel($qty),
				'revenue_formatted' => Tools::displayPrice($revenue),
				'width' => $max > 0 ? round(($revenue / $max) * 100, 1) : 0,
			];
		}

		return $items;
	}

	/**
	 * @param array<string, array{site: float, pos: float, mp: float}> $daily
	 * @return array{labels: list<string>, site: list<float>, pos: list<float>, marketplace: list<float>}
	 */
	private static function chart(array $daily): array
	{
		$empty = ['labels' => [], 'site' => [], 'pos' => [], 'marketplace' => []];
		if (!$daily) {
			return $empty;
		}

		ksort($daily);
		$keys = array_keys($daily);
		$first = strtotime($keys[0] . ' 00:00:00');
		$last = strtotime($keys[count($keys) - 1] . ' 00:00:00');
		$span = (int) round(($last - $first) / 86400);

		if ($span > 62) {
			$months = [];
			foreach ($daily as $day => $bucket) {
				$month = substr($day, 0, 7);
				if (!isset($months[$month])) {
					$months[$month] = ['site' => 0.0, 'pos' => 0.0, 'mp' => 0.0];
				}
				$months[$month]['site'] += $bucket['site'];
				$months[$month]['pos'] += $bucket['pos'];
				$months[$month]['mp'] += $bucket['mp'];
			}
			$daily = $months;
		} else {
			$filled = [];
			for ($cursor = $first; $cursor <= $last; $cursor += 86400) {
				$day = date('Y-m-d', $cursor);
				$filled[$day] = $daily[$day] ?? ['site' => 0.0, 'pos' => 0.0, 'mp' => 0.0];
			}
			$daily = $filled;
		}

		$labels = [];
		$site = [];
		$pos = [];
		$mp = [];
		$monthly = $span > 62;
		foreach ($daily as $key => $bucket) {
			$labels[] = $monthly ? self::monthLabel($key) : date('d.m', strtotime($key));
			$site[] = round($bucket['site'], 2);
			$pos[] = round($bucket['pos'], 2);
			$mp[] = round($bucket['mp'], 2);
		}

		return [
			'labels' => $labels,
			'site' => $site,
			'pos' => $pos,
			'marketplace' => $mp,
		];
	}

	private static function channel(string $key, string $labelKey, int $orders, float $revenue, string $tone): array
	{
		$aov = $orders > 0 ? $revenue / $orders : 0.0;

		return [
			'key' => $key,
			'label' => adminT($labelKey),
			'tone' => $tone,
			'revenue_formatted' => Tools::displayPrice($revenue),
			'orders_label' => self::countLabel($orders),
			'aov_formatted' => Tools::displayPrice($aov),
		];
	}

	private static function countLabel(int $count): string
	{
		return number_format($count, 0, ',', '.') . ' ' . adminT('orders unit');
	}

	private static function qtyLabel(float $qty): string
	{
		$rounded = abs($qty - round($qty)) < 0.001 ? (string) (int) round($qty) : number_format($qty, 1, ',', '.');

		return $rounded . ' ' . adminT('units');
	}

	private static function isPos(string $method, string $reference): bool
	{
		return strpos($method, 'pos_') === 0 || strpos($reference, 'POS-') === 0;
	}

	private static function citySlug(string $name): string
	{
		$name = trim($name);
		$name = str_replace(['İ', 'I'], ['i', 'ı'], $name);
		$name = mb_strtolower($name, 'UTF-8');
		$name = strtr($name, [
			'ı' => 'i',
			'ğ' => 'g',
			'ü' => 'u',
			'ş' => 's',
			'ö' => 'o',
			'ç' => 'c',
			'â' => 'a',
			'î' => 'i',
			'û' => 'u',
		]);
		$name = preg_replace('/[^a-z0-9]+/', '', $name) ?: '';
		$aliases = [
			'afyon' => 'afyonkarahisar',
			'urfa' => 'sanliurfa',
			'antep' => 'gaziantep',
			'icel' => 'mersin',
			'maras' => 'kahramanmaras',
		];

		return $aliases[$name] ?? $name;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private static function platformLabel(string $key): string
	{
		$map = [
			'trendyol' => 'Trendyol',
			'hepsiburada' => 'Hepsiburada',
			'n11' => 'N11',
			'amazon' => 'Amazon',
			'ciceksepeti' => 'Çiçeksepeti',
			'pazarama' => 'Pazarama',
			'farmazon' => 'Farmazon',
			'other' => adminT('Other'),
		];

		return $map[$key] ?? ucfirst($key);
	}

	private static function monthLabel(string $yearMonth): string
	{
		$stamp = strtotime($yearMonth . '-01');
		$months = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
		if (class_exists('AdminLang', false) && AdminLang::current() !== 'tr') {
			$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
		}

		return $months[(int) date('n', $stamp) - 1] . ' ' . date('Y', $stamp);
	}

	public static function normalizePeriod(string $period): string
	{
		$period = strtolower(trim($period));
		if (!in_array($period, ['today', 'week', 'month', 'year', 'all'], true)) {
			return 'all';
		}

		return $period;
	}

	/**
	 * @return array{0: string, 1: string, 2: string}
	 */
	private static function bounds(string $period): array
	{
		$to = date('Y-m-d', strtotime('+1 day')) . ' 00:00:00';

		if ($period === 'today') {
			return [date('Y-m-d') . ' 00:00:00', $to, adminT('Today')];
		}
		if ($period === 'week') {
			$from = date('Y-m-d', strtotime('monday this week'));

			return [$from . ' 00:00:00', $to, adminT('This week')];
		}
		if ($period === 'month') {
			return [date('Y-m-01') . ' 00:00:00', $to, adminT('This month')];
		}
		if ($period === 'year') {
			return [date('Y-01-01') . ' 00:00:00', $to, adminT('This year')];
		}

		return ['2000-01-01 00:00:00', $to, adminT('All time')];
	}

	/** @return list<int> */
	private static function statusOrder(): array
	{
		return [
			Order::STATUS_PENDING,
			Order::STATUS_PAID,
			Order::STATUS_PROCESSING,
			Order::STATUS_SHIPPED,
			Order::STATUS_DELIVERED,
			Order::STATUS_RETURN_PENDING,
			Order::STATUS_RETURNED,
			Order::STATUS_CANCELLED,
		];
	}

	/** @return array<string, string> */
	private static function provinces(): array
	{
		return [
			'adana' => 'Adana',
			'adiyaman' => 'Adıyaman',
			'afyonkarahisar' => 'Afyonkarahisar',
			'agri' => 'Ağrı',
			'aksaray' => 'Aksaray',
			'amasya' => 'Amasya',
			'ankara' => 'Ankara',
			'antalya' => 'Antalya',
			'ardahan' => 'Ardahan',
			'artvin' => 'Artvin',
			'aydin' => 'Aydın',
			'balikesir' => 'Balıkesir',
			'bartin' => 'Bartın',
			'batman' => 'Batman',
			'bayburt' => 'Bayburt',
			'bilecik' => 'Bilecik',
			'bingol' => 'Bingöl',
			'bitlis' => 'Bitlis',
			'bolu' => 'Bolu',
			'burdur' => 'Burdur',
			'bursa' => 'Bursa',
			'canakkale' => 'Çanakkale',
			'cankiri' => 'Çankırı',
			'corum' => 'Çorum',
			'denizli' => 'Denizli',
			'diyarbakir' => 'Diyarbakır',
			'duzce' => 'Düzce',
			'edirne' => 'Edirne',
			'elazig' => 'Elazığ',
			'erzincan' => 'Erzincan',
			'erzurum' => 'Erzurum',
			'eskisehir' => 'Eskişehir',
			'gaziantep' => 'Gaziantep',
			'giresun' => 'Giresun',
			'gumushane' => 'Gümüşhane',
			'hakkari' => 'Hakkari',
			'hatay' => 'Hatay',
			'mersin' => 'Mersin',
			'igdir' => 'Iğdır',
			'isparta' => 'Isparta',
			'istanbul' => 'İstanbul',
			'izmir' => 'İzmir',
			'kahramanmaras' => 'Kahramanmaraş',
			'karabuk' => 'Karabük',
			'karaman' => 'Karaman',
			'kars' => 'Kars',
			'kastamonu' => 'Kastamonu',
			'kayseri' => 'Kayseri',
			'kilis' => 'Kilis',
			'kirikkale' => 'Kırıkkale',
			'kirklareli' => 'Kırklareli',
			'kirsehir' => 'Kırşehir',
			'kocaeli' => 'Kocaeli',
			'konya' => 'Konya',
			'kutahya' => 'Kütahya',
			'malatya' => 'Malatya',
			'manisa' => 'Manisa',
			'mardin' => 'Mardin',
			'mugla' => 'Muğla',
			'mus' => 'Muş',
			'nevsehir' => 'Nevşehir',
			'nigde' => 'Niğde',
			'ordu' => 'Ordu',
			'osmaniye' => 'Osmaniye',
			'rize' => 'Rize',
			'sakarya' => 'Sakarya',
			'samsun' => 'Samsun',
			'sanliurfa' => 'Şanlıurfa',
			'siirt' => 'Siirt',
			'sinop' => 'Sinop',
			'sirnak' => 'Şırnak',
			'sivas' => 'Sivas',
			'tekirdag' => 'Tekirdağ',
			'tokat' => 'Tokat',
			'trabzon' => 'Trabzon',
			'tunceli' => 'Tunceli',
			'usak' => 'Uşak',
			'van' => 'Van',
			'yalova' => 'Yalova',
			'yozgat' => 'Yozgat',
			'zonguldak' => 'Zonguldak',
		];
	}
}
