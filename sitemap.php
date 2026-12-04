<?php
/** Sitemap index and paginated public URL sitemaps. */
define('IN_SCRIPT', true);
require_once __DIR__ . '/config/settings.php';

header_remove('Content-Security-Policy');
header('Content-Type: application/xml; charset=utf-8');

$baseUrl = rtrim((string) Settings::get('DOMAIN'), '/');
$type = strtolower(trim((string) ($_GET['type'] ?? '')));
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = 10000;
$xmlEscape = static function (string $value): string {
	return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};
$formatLastmod = static function ($value): string {
	$value = trim((string) $value);
	$timestamp = $value !== '' ? strtotime($value) : false;
	return $timestamp === false ? '' : date(DATE_W3C, $timestamp);
};
$languageEntries = static function (callable $urlForLang): array {
	$langs = class_exists('Lang') ? Lang::getAvailable() : [];
	if ($langs === []) {
		$langs = ['tr'];
	}
	$default = class_exists('Lang') ? Lang::getDefault() : $langs[0];
	$locs = [];
	foreach ($langs as $lang) {
		$locs[$lang] = (string) $urlForLang($lang);
	}
	$alternates = count($locs) > 1 ? $locs : [];
	if ($alternates !== []) {
		$alternates['x-default'] = $locs[$default];
	}
	$entries = [];
	foreach ($locs as $loc) {
		$entries[] = [
			'loc' => $loc,
			'alternates' => $alternates,
		];
	}
	return $entries;
};
$pageEntries = static function () use ($formatLastmod, $languageEntries): array {
	$entries = [];
	foreach ([
		'home' => ['weekly', '1.0'],
		'special' => ['daily', '0.8'],
		'contact' => ['monthly', '0.6'],
	] as $pageId => $meta) {
		if (!Seo::isNoindex($pageId)) {
			foreach ($languageEntries(static function (string $lang) use ($pageId): string {
				return Seo::pageUrl($pageId, $lang);
			}) as $entry) {
				$entry['changefreq'] = $meta[0];
				$entry['priority'] = $meta[1];
				$entries[] = $entry;
			}
		}
	}

	$cmsPages = Cms::getPages();
	$cmsDates = [];
	foreach (DB::execute('SELECT id_cms, date_upd FROM cms_pages WHERE active = 1') ?: [] as $row) {
		$cmsDates[(int) $row['id_cms']] = $row['date_upd'] ?? null;
	}
	foreach ($cmsPages as $slug => $cmsPage) {
		if (!empty($cmsPage['noindex'])) {
			continue;
		}
		$lastmod = $formatLastmod($cmsDates[(int) ($cmsPage['id_cms'] ?? 0)] ?? null);
		foreach ($languageEntries(static function (string $lang) use ($slug): string {
			return Seo::cmsUrl((string) $slug, $lang);
		}) as $entry) {
			$entry['changefreq'] = 'monthly';
			$entry['priority'] = '0.5';
			if ($lastmod !== '') {
				$entry['lastmod'] = $lastmod;
			}
			$entries[] = $entry;
		}
	}

	$unique = [];
	foreach ($entries as $entry) {
		$unique[$entry['loc']] = $entry;
	}
	return array_values($unique);
};

Category::ensureSchema();
Brand::ensureSchema();
Product::ensureSchema();

$counts = [
	'pages' => count($pageEntries()),
	'categories' => (int) DB::getValue('SELECT COUNT(*) FROM categories WHERE active = 1 AND id_parent <> 0'),
	'brands' => (int) DB::getValue('SELECT COUNT(*) FROM brands WHERE active = 1'),
	'products' => (int) DB::getValue('SELECT COUNT(DISTINCT p.id_product) FROM products p INNER JOIN brands b ON p.id_brand = b.id_brand AND b.active = 1 INNER JOIN categories c ON p.id_category = c.id_category AND c.active = 1 WHERE p.active = 1'),
];

$sitemapPath = static function (string $sitemapType, int $sitemapPage): string {
	return '/sitemap-' . $sitemapType . ($sitemapPage > 1 ? '-' . $sitemapPage : '') . '.xml';
};
$sitemapLastmod = static function (string $sitemapType, int $sitemapPage) use ($pageSize, $formatLastmod): string {
	$offset = ($sitemapPage - 1) * $pageSize;
	if ($sitemapType === 'pages') {
		$sql = 'SELECT MAX(date_upd) FROM cms_pages WHERE active = 1 AND noindex = 0';
	} elseif ($sitemapType === 'categories') {
		$sql = 'SELECT MAX(page_rows.date_upd) FROM (SELECT date_upd FROM categories WHERE active = 1 AND id_parent <> 0 ORDER BY id_category ASC LIMIT ' . $pageSize . ' OFFSET ' . $offset . ') AS page_rows';
	} elseif ($sitemapType === 'brands') {
		$sql = 'SELECT MAX(page_rows.date_upd) FROM (SELECT date_upd FROM brands WHERE active = 1 ORDER BY id_brand ASC LIMIT ' . $pageSize . ' OFFSET ' . $offset . ') AS page_rows';
	} else {
		$sql = 'SELECT MAX(page_rows.date_upd) FROM (SELECT p.date_upd FROM products p INNER JOIN brands b ON p.id_brand = b.id_brand AND b.active = 1 INNER JOIN categories c ON p.id_category = c.id_category AND c.active = 1 WHERE p.active = 1 ORDER BY p.id_product ASC LIMIT ' . $pageSize . ' OFFSET ' . $offset . ') AS page_rows';
	}
	return $formatLastmod(DB::getValue($sql));
};

$xmlHead = static function (): void {
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<?xml-stylesheet type="text/xsl" href="sitemap.xsl"?>' . "\n";
};

if ($type === '') {
	$xmlHead();
	echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ($counts as $sitemapType => $count) {
		$pages = (int) ceil($count / $pageSize);
		for ($sitemapPage = 1; $sitemapPage <= $pages; $sitemapPage++) {
			$loc = $baseUrl . $sitemapPath($sitemapType, $sitemapPage);
			$lastmod = $sitemapLastmod($sitemapType, $sitemapPage);
			echo "  <sitemap>\n    <loc>" . $xmlEscape($loc) . "</loc>\n";
			if ($lastmod !== '') {
				echo '    <lastmod>' . $xmlEscape($lastmod) . "</lastmod>\n";
			}
			echo "  </sitemap>\n";
		}
	}
	echo "</sitemapindex>\n";
	exit;
}

if (!array_key_exists($type, $counts) || $page > max(1, (int) ceil($counts[$type] / $pageSize))) {
	http_response_code(404);
	exit;
}

$offset = ($page - 1) * $pageSize;
$entries = [];
if ($type === 'pages') {
	$entries = array_slice($pageEntries(), $offset, $pageSize);
} elseif ($type === 'categories') {
	$rows = DB::execute(
		'SELECT * FROM categories WHERE active = 1 AND id_parent <> 0 ORDER BY id_category ASC LIMIT ' . $pageSize . ' OFFSET ' . $offset
	) ?: [];
	foreach ($rows as $row) {
		foreach ($languageEntries(static function (string $lang) use ($row): string {
			return Seo::categoryUrl(Lang::applyCategory($row, $lang), $lang);
		}) as $entry) {
			$entry['lastmod'] = $formatLastmod($row['date_upd'] ?? null);
			$entry['changefreq'] = 'weekly';
			$entry['priority'] = '0.7';
			$entries[] = $entry;
		}
	}
} elseif ($type === 'brands') {
	$rows = DB::execute(
		'SELECT * FROM brands WHERE active = 1 ORDER BY id_brand ASC LIMIT ' . $pageSize . ' OFFSET ' . $offset
	) ?: [];
	foreach ($rows as $row) {
		foreach ($languageEntries(static function (string $lang) use ($row): string {
			return Seo::brandUrl(Lang::applyBrand($row, $lang), $lang);
		}) as $entry) {
			$entry['lastmod'] = $formatLastmod($row['date_upd'] ?? null);
			$entry['changefreq'] = 'weekly';
			$entry['priority'] = '0.6';
			$entries[] = $entry;
		}
	}
} elseif ($type === 'products') {
	$rows = DB::execute(
		'SELECT p.*, b.brand_name, b.brand_link, c.category_name, c.category_link, i.id_image
		 FROM products p
		 INNER JOIN brands b ON p.id_brand = b.id_brand AND b.active = 1
		 INNER JOIN categories c ON p.id_category = c.id_category AND c.active = 1
		 LEFT JOIN (SELECT id_product, MAX(id_image) AS id_image FROM images WHERE cover = 1 GROUP BY id_product) i ON p.id_product = i.id_product
		 WHERE p.active = 1
		 ORDER BY p.id_product ASC
		 LIMIT ' . $pageSize . ' OFFSET ' . $offset
	) ?: [];
	foreach ($rows as $row) {
		foreach ($languageEntries(static function (string $lang) use ($row): string {
			return Seo::productUrl(Lang::applyProduct($row, $lang), $lang);
		}) as $entry) {
			$entry['lastmod'] = $formatLastmod($row['date_upd'] ?? null);
			$entry['changefreq'] = 'daily';
			$entry['priority'] = '0.8';
			$entries[] = $entry;
		}
	}
}

$xmlHead();
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
$uniqueEntries = [];
foreach ($entries as $entry) {
	$uniqueEntries[$entry['loc']] = $entry;
}
foreach ($uniqueEntries as $entry) {
	echo "  <url>\n    <loc>" . $xmlEscape((string) $entry['loc']) . "</loc>\n";
	foreach (($entry['alternates'] ?? []) as $hreflang => $href) {
		echo '    <xhtml:link rel="alternate" hreflang="' . $xmlEscape((string) $hreflang) . '" href="' . $xmlEscape((string) $href) . "\"/>\n";
	}
	foreach (['lastmod', 'changefreq', 'priority'] as $tag) {
		if (isset($entry[$tag]) && $entry[$tag] !== '') {
			echo '    <' . $tag . '>' . $xmlEscape((string) $entry[$tag]) . '</' . $tag . ">\n";
		}
	}
	echo "  </url>\n";
}
echo "</urlset>\n";
