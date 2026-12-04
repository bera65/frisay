<?php

class SearchEngine
{
	private const FILES_KEY = 'SEARCH_ENGINE_HTML_FILES';

	/** @return array<string, array{key: string, meta: string, label_key: string}> */
	public static function engines(): array
	{
		return [
			'google' => [
				'key' => 'SEARCH_ENGINE_GOOGLE',
				'meta' => 'google-site-verification',
				'label_key' => 'Google Search Console',
			],
			'yandex' => [
				'key' => 'SEARCH_ENGINE_YANDEX',
				'meta' => 'yandex-verification',
				'label_key' => 'Yandex Webmaster',
			],
			'bing' => [
				'key' => 'SEARCH_ENGINE_BING',
				'meta' => 'msvalidate.01',
				'label_key' => 'Bing Webmaster',
			],
			'pinterest' => [
				'key' => 'SEARCH_ENGINE_PINTEREST',
				'meta' => 'p:domain_verify',
				'label_key' => 'Pinterest',
			],
		];
	}

	public static function content(string $engine): string
	{
		$engines = self::engines();

		if (!isset($engines[$engine])) {
			return '';
		}

		return trim((string) Settings::get($engines[$engine]['key']));
	}

	public static function displayValue(string $engine): string
	{
		$content = self::content($engine);
		$engines = self::engines();

		if ($content === '' || !isset($engines[$engine])) {
			return '';
		}

		return '<meta name="' . $engines[$engine]['meta'] . '" content="' . $content . '">';
	}

	public static function otherRaw(): string
	{
		return trim((string) Settings::get('SEARCH_ENGINE_OTHER'));
	}

	/** @param array<string, string> $input @return array{success: bool, message: string} */
	public static function saveCodes(array $input): array
	{
		foreach (self::engines() as $engine => $def) {
			$parsed = self::parseEngineCode($engine, (string) ($input[$engine] ?? ''));

			if ($parsed === false) {
				return ['success' => false, 'message' => 'Search engine code invalid'];
			}

			if (!Settings::set($def['key'], $parsed)) {
				return ['success' => false, 'message' => 'Search engine codes could not be saved'];
			}
		}

		$other = self::parseOther((string) ($input['other'] ?? ''));

		if ($other === false) {
			return ['success' => false, 'message' => 'Search engine code invalid'];
		}

		if (!Settings::set('SEARCH_ENGINE_OTHER', $other)) {
			return ['success' => false, 'message' => 'Search engine codes could not be saved'];
		}

		self::clearStoreCache();

		return ['success' => true, 'message' => 'Search engine codes saved'];
	}

	public static function headHtml(): string
	{
		$lines = [];

		foreach (self::engines() as $engine => $def) {
			$content = self::content($engine);

			if ($content === '') {
				continue;
			}

			$lines[] = '<meta name="' . htmlspecialchars($def['meta'], ENT_QUOTES, 'UTF-8') . '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">';
		}

		$other = self::otherRaw();

		if ($other !== '') {
			$lines[] = $other;
		}

		return implode("\n", $lines);
	}

	/** @return array<int, array{name: string, url: string}> */
	public static function files(): array
	{
		global $domain;
		$list = [];

		foreach (self::fileNames() as $name) {
			if (!is_file(self::root() . DIRECTORY_SEPARATOR . $name)) {
				continue;
			}

			$list[] = [
				'name' => $name,
				'url' => rtrim((string) $domain, '/') . '/' . $name,
			];
		}

		return $list;
	}

	/** @param array<string, mixed> $file @return array{success: bool, message: string} */
	public static function saveFile(array $file): array
	{
		$error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

		if ($error === UPLOAD_ERR_NO_FILE) {
			return ['success' => false, 'message' => 'Search engine file missing'];
		}

		if ($error !== UPLOAD_ERR_OK) {
			return ['success' => false, 'message' => 'Search engine file invalid'];
		}

		$name = basename((string) ($file['name'] ?? ''));
		$tmp = (string) ($file['tmp_name'] ?? '');
		$size = (int) ($file['size'] ?? 0);

		if (!self::isAllowedFileName($name) || $size <= 0 || $size > 8192 || !is_uploaded_file($tmp)) {
			return ['success' => false, 'message' => 'Search engine file invalid'];
		}

		$body = (string) file_get_contents($tmp);

		if ($body === '' || preg_match('/<\?php|<\s*script\b|javascript\s*:/i', $body)) {
			return ['success' => false, 'message' => 'Search engine file invalid'];
		}

		$dest = self::root() . DIRECTORY_SEPARATOR . $name;

		if (!move_uploaded_file($tmp, $dest)) {
			return ['success' => false, 'message' => 'Search engine file invalid'];
		}

		$names = self::fileNames();

		if (!in_array($name, $names, true)) {
			$names[] = $name;
		}

		if (!Settings::set(self::FILES_KEY, implode("\n", $names))) {
			return ['success' => false, 'message' => 'Search engine file invalid'];
		}

		self::clearStoreCache();

		return ['success' => true, 'message' => 'Search engine file saved'];
	}

	/** @return array{success: bool, message: string} */
	public static function deleteFile(string $name): array
	{
		$name = basename($name);

		if (!self::isAllowedFileName($name) || !in_array($name, self::fileNames(), true)) {
			return ['success' => false, 'message' => 'Search engine file invalid'];
		}

		$path = self::root() . DIRECTORY_SEPARATOR . $name;

		if (is_file($path) && !unlink($path)) {
			return ['success' => false, 'message' => 'Search engine file invalid'];
		}

		$names = array_values(array_filter(self::fileNames(), static function (string $item) use ($name): bool {
			return $item !== $name;
		}));
		Settings::set(self::FILES_KEY, implode("\n", $names));
		self::clearStoreCache();

		return ['success' => true, 'message' => 'Search engine file removed'];
	}

	/** @return string|false */
	private static function parseEngineCode(string $engine, string $raw)
	{
		$raw = trim($raw);
		$engines = self::engines();

		if ($raw === '' || !isset($engines[$engine])) {
			return '';
		}

		if (strlen($raw) > 1000 || preg_match('/<\s*script\b|javascript\s*:/i', $raw)) {
			return false;
		}

		$content = $raw;

		if (strpos($raw, '<') !== false) {
			if (!preg_match('/<meta\b[^>]*\bname\s*=\s*["\']([^"\']+)["\'][^>]*>/i', $raw, $nameMatch)) {
				return false;
			}

			if (strcasecmp($nameMatch[1], $engines[$engine]['meta']) !== 0) {
				return false;
			}

			if (!preg_match('/\bcontent\s*=\s*["\']([^"\']+)["\']/i', $raw, $contentMatch)) {
				return false;
			}

			$content = $contentMatch[1];
		}

		$content = trim(html_entity_decode($content, ENT_QUOTES, 'UTF-8'));

		if (!preg_match('/^[A-Za-z0-9_\-\.=+\/]{4,255}$/', $content)) {
			return false;
		}

		return $content;
	}

	/** @return string|false */
	private static function parseOther(string $raw)
	{
		$raw = trim($raw);

		if ($raw === '') {
			return '';
		}

		if (strlen($raw) > 4000 || preg_match('/<\s*script\b|javascript\s*:|\bon[a-z]+\s*=/i', $raw)) {
			return false;
		}

		if (!preg_match_all('/<meta\b[^>]*>/i', $raw, $tags) || $tags[0] === []) {
			return false;
		}

		$lines = [];

		foreach ($tags[0] as $tag) {
			if (!preg_match('/\bname\s*=\s*["\']([a-z0-9:._-]{3,80})["\']/i', $tag, $nameMatch)) {
				continue;
			}

			if (!preg_match('/\bcontent\s*=\s*["\']([^"\']{4,255})["\']/i', $tag, $contentMatch)) {
				continue;
			}

			$metaName = strtolower($nameMatch[1]);

			if (!preg_match('/verification|validate|domain_verify|site-verify/', $metaName)) {
				continue;
			}

			$content = trim(html_entity_decode($contentMatch[1], ENT_QUOTES, 'UTF-8'));

			if (!preg_match('/^[A-Za-z0-9_\-\.=+\/]{4,255}$/', $content)) {
				continue;
			}

			$lines[] = '<meta name="' . htmlspecialchars($metaName, ENT_QUOTES, 'UTF-8') . '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">';
		}

		if ($lines === []) {
			return false;
		}

		return implode("\n", $lines);
	}

	/** @return array<int, string> */
	private static function fileNames(): array
	{
		$raw = trim((string) Settings::get(self::FILES_KEY));

		if ($raw === '') {
			return [];
		}

		$names = preg_split('/\s+/', $raw) ?: [];

		return array_values(array_filter($names, [self::class, 'isAllowedFileName']));
	}

	private static function isAllowedFileName(string $name): bool
	{
		return (bool) preg_match('/^(?:google[a-z0-9]{8,64}\.html|yandex_[a-z0-9]{6,64}\.html|pinterest-[a-z0-9]{6,64}\.html|BingSiteAuth\.xml)$/', $name);
	}

	private static function root(): string
	{
		return dirname(__DIR__);
	}

	private static function clearStoreCache(): void
	{
		if (class_exists('Performance', false)) {
			Performance::clearPageCache();
		}
	}
}
