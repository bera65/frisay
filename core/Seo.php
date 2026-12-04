<?php

class Seo
{
	public const TITLE_MIN = 30;

	public const DESC_MIN = 120;

	/** @return array<string, array{label_key: string, title_key: string, desc_key: string, robots_key: string, slug_key: string, slug: string, default_title: string, default_desc: string, default_robots: string}> */
	public static function getPageDefinitions(): array
	{
		$siteName = Settings::get('SITE_NAME') ?: 'FShop';

		return [
			'home' => [
				'label_key' => 'SEO page home',
				'title_key' => 'SEO_HOME_TITLE',
				'desc_key' => 'SEO_HOME_DESC',
				'robots_key' => 'SEO_HOME_ROBOTS',
				'slug_key' => 'SEO_HOME_SLUG',
				'slug' => '',
				'default_title' => $siteName,
				'default_desc' => $siteName,
				'default_robots' => 'index',
			],
			'contact' => [
				'label_key' => 'SEO page contact',
				'title_key' => 'SEO_CONTACT_TITLE',
				'desc_key' => 'SEO_CONTACT_DESC',
				'robots_key' => 'SEO_CONTACT_ROBOTS',
				'slug_key' => 'SEO_CONTACT_SLUG',
				'slug' => 'contact',
				'default_title' => 'İletişim',
				'default_desc' => 'Bizimle iletişime geçin',
				'default_robots' => 'index',
			],
			'search' => [
				'label_key' => 'SEO page search',
				'title_key' => 'SEO_SEARCH_TITLE',
				'desc_key' => 'SEO_SEARCH_DESC',
				'robots_key' => 'SEO_SEARCH_ROBOTS',
				'slug_key' => 'SEO_SEARCH_SLUG',
				'slug' => 'search',
				'default_title' => 'Arama',
				'default_desc' => 'Ürün ara',
				'default_robots' => 'noindex',
			],
			'special' => [
				'label_key' => 'SEO page special',
				'title_key' => 'SEO_SPECIAL_TITLE',
				'desc_key' => 'SEO_SPECIAL_DESC',
				'robots_key' => 'SEO_SPECIAL_ROBOTS',
				'slug_key' => 'SEO_SPECIAL_SLUG',
				'slug' => 'special',
				'default_title' => 'Kampanyalar',
				'default_desc' => 'İndirimli ürünler ve kampanyalar',
				'default_robots' => 'index',
			],
			'cart' => [
				'label_key' => 'SEO page cart',
				'title_key' => 'SEO_CART_TITLE',
				'desc_key' => 'SEO_CART_DESC',
				'robots_key' => 'SEO_CART_ROBOTS',
				'slug_key' => 'SEO_CART_SLUG',
				'slug' => 'cart',
				'default_title' => 'Sepetim',
				'default_desc' => 'Alışveriş sepetiniz',
				'default_robots' => 'noindex',
			],
			'login' => [
				'label_key' => 'SEO page login',
				'title_key' => 'SEO_LOGIN_TITLE',
				'desc_key' => 'SEO_LOGIN_DESC',
				'robots_key' => 'SEO_LOGIN_ROBOTS',
				'slug_key' => 'SEO_LOGIN_SLUG',
				'slug' => 'login',
				'default_title' => 'Giriş',
				'default_desc' => 'Hesabınıza giriş yapın',
				'default_robots' => 'noindex',
			],
			'register' => [
				'label_key' => 'SEO page register',
				'title_key' => 'SEO_REGISTER_TITLE',
				'desc_key' => 'SEO_REGISTER_DESC',
				'robots_key' => 'SEO_REGISTER_ROBOTS',
				'slug_key' => 'SEO_REGISTER_SLUG',
				'slug' => 'register',
				'default_title' => 'Üye ol',
				'default_desc' => 'Yeni hesap oluşturun',
				'default_robots' => 'noindex',
			],
			'forgot-password' => [
				'label_key' => 'SEO page forgot',
				'title_key' => 'SEO_FORGOT_TITLE',
				'desc_key' => 'SEO_FORGOT_DESC',
				'robots_key' => 'SEO_FORGOT_ROBOTS',
				'slug_key' => 'SEO_FORGOT_SLUG',
				'slug' => 'forgot-password',
				'default_title' => 'Şifremi unuttum',
				'default_desc' => 'Şifre sıfırlama bağlantısı alın',
				'default_robots' => 'noindex',
			],
		];
	}

	/** @return array<string, array{title: string, description: string}> */
	public static function getAllPageValues(): array
	{
		$values = [];

		foreach (self::getPageDefinitions() as $pageId => $def) {
			$values[$pageId] = [
				'title' => self::get($def['title_key'], $def['default_title']),
				'description' => self::get($def['desc_key'], $def['default_desc']),
			];
		}

		return $values;
	}

	public static function get(string $key, string $default = ''): string
	{
		$value = trim((string) Settings::get($key));

		return $value !== '' ? $value : $default;
	}

	public static function savePages(array $data): array
	{
		foreach (self::getPageDefinitions() as $pageId => $def) {
			$title = mb_substr(trim(strip_tags((string) ($data[$pageId . '_title'] ?? ''))), 0, 255);
			$description = mb_substr(trim(strip_tags((string) ($data[$pageId . '_description'] ?? ''))), 0, 512);

			if (!Settings::set($def['title_key'], $title)) {
				return ['success' => false, 'message' => 'SEO ayarları kaydedilemedi'];
			}

			if (!Settings::set($def['desc_key'], $description)) {
				return ['success' => false, 'message' => 'SEO ayarları kaydedilemedi'];
			}
		}

		return ['success' => true, 'message' => 'SEO ayarları kaydedildi'];
	}

	/** @return array{title: string, description: string} */
	public static function resolvePage(string $pageId, string $fallbackTitle = '', string $fallbackDesc = ''): array
	{
		$defs = self::getPageDefinitions();
		$def = $defs[$pageId] ?? null;

		if (!$def) {
			return [
				'title' => $fallbackTitle,
				'description' => $fallbackDesc,
			];
		}

		$title = self::get($def['title_key'], '');
		$description = self::get($def['desc_key'], '');

		if ($title === '') {
			$title = $fallbackTitle !== '' ? $fallbackTitle : $def['default_title'];
		}

		if ($description === '') {
			$description = $fallbackDesc !== '' ? $fallbackDesc : $def['default_desc'];
		}

		return [
			'title' => $title,
			'description' => $description,
		];
	}

	/** @return array{title: string, description: string} */
	public static function resolveEntity(string $metaTitle, string $metaDescription, string $fallbackTitle, string $fallbackDesc): array
	{
		$title = trim($metaTitle);
		$description = trim($metaDescription);

		return [
			'title' => $title !== '' ? $title : $fallbackTitle,
			'description' => $description !== '' ? $description : $fallbackDesc,
		];
	}

	/**
	 * Short brand suffix for non-home pages (browser / OG title).
	 * Empty setting falls back to SITE_NAME for backward compatibility.
	 */
	public static function getTitleSuffix(): string
	{
		$suffix = trim((string) Settings::get('SEO_TITLE_SUFFIX'));
		if ($suffix !== '') {
			return $suffix;
		}

		$siteName = trim((string) Settings::get('SITE_NAME'));

		return $siteName !== '' ? $siteName : 'FShop';
	}

	/**
	 * Full document title for &lt;title&gt; / og:title / twitter:title.
	 * Home uses the page title as-is; other pages append " | {suffix}".
	 */
	public static function formatDocumentTitle(string $pageTitle, string $pageName = ''): string
	{
		$pageTitle = trim($pageTitle);
		$siteName = trim((string) Settings::get('SITE_NAME'));
		if ($siteName === '') {
			$siteName = 'FShop';
		}
		$suffix = self::getTitleSuffix();

		if ($pageName === 'home') {
			return $pageTitle !== '' ? $pageTitle : $siteName;
		}

		if ($pageTitle === '' || strcasecmp($pageTitle, $siteName) === 0 || strcasecmp($pageTitle, $suffix) === 0) {
			return $pageTitle !== '' ? $pageTitle : $suffix;
		}

		$tail = ' | ' . $suffix;
		if (mb_substr($pageTitle, -mb_strlen($tail)) === $tail) {
			return $pageTitle;
		}

		return $pageTitle . $tail;
	}

	public static function saveTitleSuffix(string $suffix): bool
	{
		return Settings::set('SEO_TITLE_SUFFIX', mb_substr(trim(strip_tags($suffix)), 0, 128));
	}

	/** @return array<string, string> */
	public static function getSchemaOrgFields(): array
	{
		return [
			'SCHEMA_ORG_STREET' => trim((string) Settings::get('SCHEMA_ORG_STREET')),
			'SCHEMA_ORG_CITY' => trim((string) Settings::get('SCHEMA_ORG_CITY')),
			'SCHEMA_ORG_POSTAL' => trim((string) Settings::get('SCHEMA_ORG_POSTAL')),
			'SCHEMA_ORG_LAT' => trim((string) Settings::get('SCHEMA_ORG_LAT')),
			'SCHEMA_ORG_LNG' => trim((string) Settings::get('SCHEMA_ORG_LNG')),
			'SCHEMA_FACEBOOK_URL' => trim((string) Settings::get('SCHEMA_FACEBOOK_URL')),
			'SCHEMA_INSTAGRAM_URL' => trim((string) Settings::get('SCHEMA_INSTAGRAM_URL')),
			'SCHEMA_YOUTUBE_URL' => trim((string) Settings::get('SCHEMA_YOUTUBE_URL')),
		];
	}

	public static function saveSchemaOrg(array $data): bool
	{
		$keys = array_keys(self::getSchemaOrgFields());

		foreach ($keys as $key) {
			if (!Settings::set($key, trim((string) ($data[$key] ?? '')))) {
				return false;
			}
		}

		return true;
	}

	public static function ensureSchema(): void
	{
		DB::execute(
			"CREATE TABLE IF NOT EXISTS `seo_redirects` (
				`id_redirect` int(11) NOT NULL AUTO_INCREMENT,
				`source_path` varchar(255) NOT NULL,
				`target_url` varchar(512) NOT NULL,
				`date_add` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				`date_upd` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (`id_redirect`),
				UNIQUE KEY `source_path` (`source_path`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
		);

		if (class_exists('Schema', false) && Schema::isSettled()) {
			return;
		}

		$column = DB::execute("SHOW COLUMNS FROM `cms_pages` LIKE 'noindex'");

		if (empty($column)) {
			DB::execute("ALTER TABLE `cms_pages` ADD COLUMN `noindex` tinyint(1) NOT NULL DEFAULT 0 AFTER `show_footer`");
		}
	}

	public static function raw(string $key): string
	{
		return trim((string) Settings::get($key));
	}

	public static function contentStatus(string $title, string $description): string
	{
		$title = trim($title);
		$description = trim($description);

		if ($title === '' || $description === '') {
			return 'empty';
		}

		if (mb_strlen($title) < self::TITLE_MIN || mb_strlen($description) < self::DESC_MIN) {
			return 'short';
		}

		return 'ok';
	}

	/** @return array<int, array<string, mixed>> */
	public static function adminPageRows(): array
	{
		$rows = [];

		foreach (self::getPageDefinitions() as $pageId => $def) {
			$title = self::raw($def['title_key']);
			$description = self::raw($def['desc_key']);
			$robots = self::raw($def['robots_key']);

			if ($robots !== 'index' && $robots !== 'noindex') {
				$robots = $def['default_robots'];
			}

			$rows[] = [
				'kind' => 'page',
				'id' => $pageId,
				'label_key' => $def['label_key'],
				'label' => '',
				'slug' => self::publicSlug($pageId),
				'path' => self::pagePath($pageId),
				'title' => $title,
				'description' => $description,
				'title_length' => mb_strlen($title),
				'description_length' => mb_strlen($description),
				'robots' => $robots,
				'status' => self::contentStatus($title, $description),
				'edit_url' => '',
			];
		}

		if (class_exists('Cms', false)) {
			Cms::ensureSchema();

			foreach (Cms::getAdminList() as $page) {
				$title = trim((string) ($page['meta_title'] ?? ''));
				$description = trim((string) ($page['meta_description'] ?? ''));
				$rows[] = [
					'kind' => 'cms',
					'id' => (int) $page['id_cms'],
					'label_key' => '',
					'label' => (string) ($page['title'] ?? $page['slug']),
					'slug' => (string) ($page['slug'] ?? ''),
					'path' => '/' . ltrim((string) ($page['slug'] ?? ''), '/'),
					'title' => $title,
					'description' => $description,
					'title_length' => mb_strlen($title),
					'description_length' => mb_strlen($description),
					'robots' => !empty($page['noindex']) ? 'noindex' : 'index',
					'status' => self::contentStatus($title, $description),
					'edit_url' => '',
				];
			}
		}

		return $rows;
	}

	public static function publicSlug(string $pageId): string
	{
		$defs = self::getPageDefinitions();

		if (!isset($defs[$pageId])) {
			return '';
		}

		if ($pageId === 'home') {
			return '';
		}

		$custom = self::raw($defs[$pageId]['slug_key']);

		return $custom !== '' ? $custom : $defs[$pageId]['slug'];
	}

	public static function pagePath(string $pageId): string
	{
		$slug = self::publicSlug($pageId);

		return $slug === '' ? '/' : '/' . $slug;
	}

	public static function pageUrl(string $pageId, ?string $lang = null): string
	{
		$path = trim(self::pagePath($pageId), '/');

		if (class_exists('Lang')) {
			return Lang::absoluteUrl($path, $lang);
		}

		global $domain;

		return rtrim((string) $domain, '/') . self::pagePath($pageId);
	}

	public static function robotsFor(string $pageName): string
	{
		if ($pageName === 'cms' && defined('CMS_SLUG')) {
			$page = Cms::getBySlug((string) CMS_SLUG);

			if ($page && !empty($page['noindex'])) {
				return 'noindex, follow';
			}
		}

		$defs = self::getPageDefinitions();

		if (!isset($defs[$pageName])) {
			return 'index, follow';
		}

		$stored = self::raw($defs[$pageName]['robots_key']);
		$robots = ($stored === 'index' || $stored === 'noindex') ? $stored : $defs[$pageName]['default_robots'];

		return $robots === 'noindex' ? 'noindex, follow' : 'index, follow';
	}

	public static function isNoindex(string $pageId): bool
	{
		return self::robotsFor($pageId) === 'noindex, follow';
	}

	public static function resolvePageContainer(string $slug): string
	{
		$slug = trim($slug);

		if ($slug === '') {
			return '';
		}

		foreach (self::getPageDefinitions() as $pageId => $def) {
			if ($pageId === 'home') {
				continue;
			}

			$public = self::publicSlug($pageId);

			if ($public !== $def['slug'] && $slug === $public) {
				return $def['slug'];
			}
		}

		return '';
	}

	public static function redirectRenamedPage(string $container): void
	{
		$defs = self::getPageDefinitions();

		if (!isset($defs[$container]) || $container === 'home') {
			return;
		}

		$public = self::publicSlug($container);

		if ($public === $defs[$container]['slug']) {
			return;
		}

		if (self::requestPath() !== '/' . $defs[$container]['slug']) {
			return;
		}

		header('Location: ' . self::pageUrl($container), true, 301);
		exit;
	}

	/** @return array{success: bool, message: string} */
	public static function savePage(string $pageId, string $slug, string $title, string $description, string $robots): array
	{
		$defs = self::getPageDefinitions();

		if (!isset($defs[$pageId])) {
			return ['success' => false, 'message' => 'Sayfa bulunamadı'];
		}

		$def = $defs[$pageId];
		$title = mb_substr(trim(strip_tags($title)), 0, 255);
		$description = mb_substr(trim(strip_tags($description)), 0, 512);
		$robots = $robots === 'noindex' ? 'noindex' : 'index';

		if ($pageId !== 'home') {
			$slug = Tools::createSlug($slug);

			if ($slug === '') {
				return ['success' => false, 'message' => 'Geçersiz slug'];
			}

			$slugError = self::validateSlug($pageId, $slug);

			if ($slugError !== '') {
				return ['success' => false, 'message' => $slugError];
			}

			$previous = self::publicSlug($pageId);

			if (!Settings::set($def['slug_key'], $slug === $def['slug'] ? '' : $slug)) {
				return ['success' => false, 'message' => 'SEO ayarları kaydedilemedi'];
			}

			if ($previous !== '' && $previous !== $slug) {
				SeoRedirect::remember('/' . $previous, self::pagePath($pageId));
			}
		}

		if (!Settings::set($def['title_key'], $title) || !Settings::set($def['desc_key'], $description) || !Settings::set($def['robots_key'], $robots)) {
			return ['success' => false, 'message' => 'SEO ayarları kaydedilemedi'];
		}

		return ['success' => true, 'message' => 'SEO ayarları kaydedildi'];
	}

	private static function validateSlug(string $pageId, string $slug): string
	{
		$reserved = [
			'admin', 'api', 'sitemap', 'robots', 'install', 'img', 'modules', 'templates',
			'cache', 'core', 'container', 'config', 'rss', 'llms', 'manifest', 'index',
		];

		if (in_array($slug, $reserved, true)) {
			return 'Bu slug kullanılamaz';
		}

		foreach (self::getPageDefinitions() as $id => $def) {
			if ($id === $pageId || $id === 'home') {
				continue;
			}

			if (self::publicSlug($id) === $slug || $def['slug'] === $slug) {
				return 'Bu slug başka bir sayfada kullanılıyor';
			}
		}

		if (class_exists('Cms', false) && Cms::exists($slug)) {
			return 'Bu slug bir içerik sayfasında kullanılıyor';
		}

		$frontFile = dirname(__DIR__) . '/container/front/' . $slug . '.php';
		$defs = self::getPageDefinitions();

		if (is_file($frontFile) && $slug !== $defs[$pageId]['slug']) {
			return 'Bu slug sistem sayfasıyla çakışıyor';
		}

		return '';
	}

	/** @return array<string, array{key: string, default: string, label_key: string, tokens: string}> */
	public static function urlPatternDefinitions(): array
	{
		return [
			'product' => [
				'key' => 'SEO_URL_PRODUCT',
				'default' => '{category}/{slug}-{id}',
				'label_key' => 'Product link structure',
				'tokens' => '{category} {slug} {id}',
			],
			'category' => [
				'key' => 'SEO_URL_CATEGORY',
				'default' => '{slug}',
				'label_key' => 'Category link structure',
				'tokens' => '{slug}',
			],
			'brand' => [
				'key' => 'SEO_URL_BRAND',
				'default' => 'marka/{slug}',
				'label_key' => 'Brand link structure',
				'tokens' => '{slug}',
			],
			'page' => [
				'key' => 'SEO_URL_PAGE',
				'default' => '{slug}',
				'label_key' => 'CMS link structure',
				'tokens' => '{slug}',
			],
		];
	}

	public static function urlPattern(string $kind): string
	{
		$defs = self::urlPatternDefinitions();

		if (!isset($defs[$kind])) {
			return '';
		}

		$stored = self::raw($defs[$kind]['key']);

		return $stored !== '' ? $stored : $defs[$kind]['default'];
	}

	/** @param array<string, string> $patterns @return array{success: bool, message: string} */
	public static function saveUrlPatterns(array $patterns): array
	{
		foreach (self::urlPatternDefinitions() as $kind => $def) {
			$pattern = trim((string) ($patterns[$kind] ?? ''), '/');

			if (!self::validUrlPattern($kind, $pattern)) {
				return ['success' => false, 'message' => 'Geçersiz link yapısı'];
			}

			if (!Settings::set($def['key'], $pattern === $def['default'] ? '' : $pattern)) {
				return ['success' => false, 'message' => 'SEO ayarları kaydedilemedi'];
			}
		}

		if (!self::syncHtaccess()) {
			return ['success' => true, 'message' => 'Link yapıları kaydedildi ancak .htaccess güncellenemedi'];
		}

		return ['success' => true, 'message' => 'Link yapıları kaydedildi'];
	}

	public static function productUrl(array $row, ?string $lang = null): string
	{
		$pattern = self::urlPattern('product');
		$path = strtr($pattern, [
			'{category}' => trim((string) ($row['category_link'] ?? ''), '/'),
			'{slug}' => trim((string) ($row['product_link'] ?? ''), '/'),
			'{id}' => (string) (int) ($row['id_product'] ?? 0),
		]);
		$path = preg_replace('#/+#', '/', trim((string) $path, '/'));

		return self::publicUrl((string) $path, $lang);
	}

	public static function categoryUrl(array $category, ?string $lang = null): string
	{
		$path = strtr(self::urlPattern('category'), [
			'{slug}' => trim((string) ($category['category_link'] ?? ''), '/'),
		]);

		return self::publicUrl(trim((string) $path, '/'), $lang);
	}

	public static function brandUrl(array $brand, ?string $lang = null): string
	{
		$path = strtr(self::urlPattern('brand'), [
			'{slug}' => trim((string) ($brand['brand_link'] ?? ''), '/'),
		]);

		return self::publicUrl(trim((string) $path, '/'), $lang);
	}

	public static function cmsUrl(string $slug, ?string $lang = null): string
	{
		$path = strtr(self::urlPattern('page'), [
			'{slug}' => trim($slug, '/'),
		]);

		return self::publicUrl(trim((string) $path, '/'), $lang);
	}

	public static function publicUrl(string $path, ?string $lang = null): string
	{
		if (class_exists('Lang')) {
			return Lang::absoluteUrl($path, $lang);
		}

		global $domain;
		$path = trim($path, '/');

		return rtrim((string) $domain, '/') . ($path === '' ? '/' : '/' . $path);
	}

	public static function redirectIfNotCanonical(string $canonicalUrl): void
	{
		if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
			return;
		}

		$canonical = self::pathFromUrl($canonicalUrl);
		$request = self::requestPath();

		if ($canonical === '' || $canonical === $request) {
			return;
		}

		$params = $_GET;
		unset($params['container'], $params['category'], $params['slug'], $params['id'], $params['link'], $params['id_product'], $params['id_category'], $params['url_lang']);
		$target = $canonicalUrl;

		if ($params !== []) {
			$target .= (strpos($target, '?') === false ? '?' : '&') . http_build_query($params);
		}

		header('Location: ' . $target, true, 301);
		exit;
	}

	public static function requestPath(): string
	{
		$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
		$path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
		$base = (string) (parse_url((string) Settings::get('DOMAIN'), PHP_URL_PATH) ?: '');
		$base = rtrim($base, '/');

		if ($base !== '' && strpos($path, $base) === 0) {
			$path = substr($path, strlen($base));
		}

		$path = '/' . trim((string) $path, '/');

		return $path === '/' ? '/' : rtrim($path, '/');
	}

	public static function robotsFile(): string
	{
		return dirname(__DIR__) . '/robots.txt';
	}

	public static function robotsText(): string
	{
		$file = self::robotsFile();
		$domain = rtrim((string) Settings::get('DOMAIN'), '/');

		if (!is_file($file)) {
			return "User-agent: *\nAllow: /\n\nSitemap: " . $domain . "/sitemap.xml\n";
		}

		return self::normalizeSitemapDirective((string) file_get_contents($file), $domain);
	}

	/** @return array{success: bool, message: string} */
	public static function saveRobots(string $text): array
	{
		$text = str_replace("\0", '', $text);

		if (strlen($text) > 20000) {
			return ['success' => false, 'message' => 'robots.txt çok uzun'];
		}
		$text = self::normalizeSitemapDirective($text, rtrim((string) Settings::get('DOMAIN'), '/'));

		if (file_put_contents(self::robotsFile(), $text) === false) {
			return ['success' => false, 'message' => 'robots.txt yazılamadı'];
		}

		return ['success' => true, 'message' => 'robots.txt kaydedildi'];
	}

	private static function normalizeSitemapDirective(string $text, string $domain): string
	{
		$hasDirective = false;
		$text = preg_replace_callback('/^(\s*Sitemap:\s*)(\S+)(\s*)$/mi', static function (array $match) use ($domain, &$hasDirective): string {
			$hasDirective = true;
			$value = $match[2];

			if (strpos($value, '/') === 0) {
				$value = $domain . $value;
			}

			return $match[1] . $value . $match[3];
		}, $text) ?? $text;

		if (!$hasDirective && $domain !== '') {
			$text = rtrim($text) . "\n\nSitemap: " . $domain . "/sitemap.xml\n";
		}

		return $text;
	}

	public static function sitemapUrl(): string
	{
		global $domain;

		return rtrim((string) $domain, '/') . '/sitemap.xml';
	}

	private static function validUrlPattern(string $kind, string $pattern): bool
	{
		if ($pattern === '' || strpos($pattern, '..') !== false || !preg_match('/^[a-z0-9{}\/-]+$/', $pattern)) {
			return false;
		}

		$required = [
			'product' => ['{slug}', '{id}'],
			'category' => ['{slug}'],
			'brand' => ['{slug}'],
			'page' => ['{slug}'],
		];

		foreach ($required[$kind] ?? [] as $token) {
			if (strpos($pattern, $token) === false) {
				return false;
			}
		}

		return true;
	}

	private static function syncHtaccess(): bool
	{
		$file = dirname(__DIR__) . '/.htaccess';

		if (!is_file($file) || !is_writable($file)) {
			return false;
		}

		$content = (string) file_get_contents($file);
		$rules = array_filter([
			self::rewriteRule('product', self::urlPattern('product')),
			self::rewriteRule('category', self::urlPattern('category')),
			self::rewriteRule('brand', self::urlPattern('brand')),
			self::rewriteRule('page', self::urlPattern('page')),
		]);
		$block = "# BEGIN FSHOP_SEO\n" . implode("\n", $rules) . ($rules !== [] ? "\n" : '') . '# END FSHOP_SEO';
		$pattern = '/# BEGIN FSHOP_SEO.*?# END FSHOP_SEO\n?/s';

		if (preg_match($pattern, $content)) {
			$next = (string) preg_replace($pattern, $block . "\n", $content, 1);
		} else {
			$anchor = '# 5. Ürün linki';
			$next = strpos($content, $anchor) !== false
				? str_replace($anchor, $block . "\n\n" . $anchor, $content)
				: $content . "\n" . $block . "\n";
		}

		if ($next === $content) {
			return true;
		}

		return file_put_contents($file, $next) !== false;
	}

	private static function rewriteRule(string $kind, string $pattern): string
	{
		$defs = self::urlPatternDefinitions();

		if (($defs[$kind]['default'] ?? '') === $pattern) {
			return '';
		}

		$regex = '';
		$offset = 0;
		$index = 1;
		$query = [];

		while (preg_match('/\{(category|slug|id)\}/', $pattern, $match, PREG_OFFSET_CAPTURE, $offset)) {
			$regex .= preg_quote(substr($pattern, $offset, $match[0][1] - $offset), '/');
			$regex .= $match[1][0] === 'id' ? '([0-9]+)' : '([a-zA-Z0-9-]+)';
			$token = $match[1][0];

			if ($kind === 'page' && $token === 'slug') {
				$query[] = 'container=$' . $index;
			} elseif ($kind === 'category' && $token === 'slug') {
				$query[] = 'link=$' . $index;
			} elseif ($kind === 'brand' && $token === 'slug') {
				$query[] = 'link=$' . $index;
			} elseif ($token === 'category') {
				$query[] = 'category=$' . $index;
			} elseif ($token === 'slug') {
				$query[] = 'slug=$' . $index;
			} elseif ($token === 'id') {
				$query[] = 'id=$' . $index;
			}

			$index++;
			$offset = $match[0][1] + strlen($match[0][0]);
		}

		$regex .= preg_quote(substr($pattern, $offset), '/');
		$container = $kind === 'page' ? '' : ($kind === 'product' ? 'product' : $kind);
		$target = 'index.php?' . ($container !== '' ? 'container=' . $container . '&' : '') . implode('&', $query);

		return 'RewriteRule ^' . $regex . '/?$ ' . $target . ' [L,QSA,NC]';
	}

	private static function pathFromUrl(string $url): string
	{
		$path = (string) (parse_url($url, PHP_URL_PATH) ?: '');
		$base = (string) (parse_url((string) Settings::get('DOMAIN'), PHP_URL_PATH) ?: '');
		$base = rtrim($base, '/');

		if ($base !== '' && strpos($path, $base) === 0) {
			$path = substr($path, strlen($base));
		}

		$path = '/' . trim($path, '/');

		return $path === '/' ? '/' : rtrim($path, '/');
	}
}
