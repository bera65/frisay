<?php

class SeoRedirect
{
	/** @return array<int, array<string, mixed>> */
	public static function all(): array
	{
		Seo::ensureSchema();

		return DB::execute(
			'SELECT * FROM seo_redirects ORDER BY id_redirect DESC'
		) ?: [];
	}

	public static function find(int $id): ?array
	{
		Seo::ensureSchema();

		if ($id <= 0) {
			return null;
		}

		$row = DB::getRowSafe('seo_redirects', 'id_redirect = ?', [$id]);

		return $row ?: null;
	}

	/** @return array{success: bool, message: string} */
	public static function save(int $id, string $source, string $target): array
	{
		Seo::ensureSchema();
		$sourcePath = self::normalizePath($source);
		$targetUrl = self::normalizeTarget($target);

		if ($sourcePath === '' || $sourcePath === '/') {
			return ['success' => false, 'message' => 'Kaynak adres geçersiz'];
		}

		if ($targetUrl === '') {
			return ['success' => false, 'message' => 'Hedef adres geçersiz'];
		}

		if ($sourcePath === self::pathOnly($targetUrl)) {
			return ['success' => false, 'message' => 'Kaynak ve hedef aynı olamaz'];
		}

		$duplicate = DB::getValue(
			'SELECT id_redirect FROM seo_redirects WHERE source_path = ? AND id_redirect != ? LIMIT 1',
			[$sourcePath, $id]
		);

		if ($duplicate !== false) {
			return ['success' => false, 'message' => 'Bu kaynak adres zaten yönlendiriliyor'];
		}

		$data = [
			'source_path' => $sourcePath,
			'target_url' => $targetUrl,
		];

		if ($id > 0) {
			$ok = DB::update('seo_redirects', $data, 'id_redirect = :where_id', ['where_id' => $id]);

			return $ok === false
				? ['success' => false, 'message' => 'Yönlendirme kaydedilemedi']
				: ['success' => true, 'message' => 'Yönlendirme güncellendi'];
		}

		$ok = DB::insert('seo_redirects', $data);

		return $ok
			? ['success' => true, 'message' => 'Yönlendirme eklendi']
			: ['success' => false, 'message' => 'Yönlendirme kaydedilemedi'];
	}

	public static function delete(int $id): array
	{
		Seo::ensureSchema();

		if ($id <= 0) {
			return ['success' => false, 'message' => 'Yönlendirme bulunamadı'];
		}

		DB::execute('DELETE FROM seo_redirects WHERE id_redirect = ? LIMIT 1', [$id]);

		return ['success' => true, 'message' => 'Yönlendirme silindi'];
	}

	public static function remember(string $source, string $target): void
	{
		$sourcePath = self::normalizePath($source);
		$targetUrl = self::normalizeTarget($target);

		if ($sourcePath === '' || $sourcePath === '/' || $targetUrl === '' || $sourcePath === self::pathOnly($targetUrl)) {
			return;
		}

		$existing = DB::getValue(
			'SELECT id_redirect FROM seo_redirects WHERE source_path = ? LIMIT 1',
			[$sourcePath]
		);

		if ($existing !== false) {
			DB::update('seo_redirects', ['target_url' => $targetUrl], 'id_redirect = :where_id', ['where_id' => (int) $existing]);

			return;
		}

		DB::insert('seo_redirects', [
			'source_path' => $sourcePath,
			'target_url' => $targetUrl,
		]);
	}

	public static function applyRequest(): void
	{
		if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
			return;
		}

		Seo::ensureSchema();
		$path = Seo::requestPath();

		if ($path === '/') {
			return;
		}

		$row = DB::getRowSafe('seo_redirects', 'source_path = ?', [$path]);

		if (!$row) {
			return;
		}

		$target = (string) ($row['target_url'] ?? '');

		if ($target === '' || self::pathOnly($target) === $path) {
			return;
		}

		if (strpos($target, 'http://') !== 0 && strpos($target, 'https://') !== 0) {
			global $domain;
			$target = rtrim((string) $domain, '/') . '/' . ltrim($target, '/');
		}

		header('Location: ' . $target, true, 301);
		exit;
	}

	public static function normalizePath(string $value): string
	{
		$value = trim($value);

		if ($value === '') {
			return '';
		}

		if (preg_match('#^https?://#i', $value)) {
			$host = (string) (parse_url($value, PHP_URL_HOST) ?: '');
			$siteHost = (string) (parse_url((string) Settings::get('DOMAIN'), PHP_URL_HOST) ?: '');

			if ($host === '' || strcasecmp($host, $siteHost) !== 0) {
				return '';
			}

			$value = (string) (parse_url($value, PHP_URL_PATH) ?: '/');
		}

		$value = '/' . trim(str_replace('\\', '/', $value), '/');

		if (strpos($value, '..') !== false || strpos($value, ' ') !== false) {
			return '';
		}

		$base = rtrim((string) (parse_url((string) Settings::get('DOMAIN'), PHP_URL_PATH) ?: ''), '/');

		if ($base !== '' && strpos($value, $base . '/') === 0) {
			$value = substr($value, strlen($base));
		} elseif ($base !== '' && $value === $base) {
			$value = '/';
		}

		return $value === '/' ? '/' : rtrim($value, '/');
	}

	public static function normalizeTarget(string $value): string
	{
		$value = trim($value);

		if ($value === '' || preg_match('/[\s<>]/', $value)) {
			return '';
		}

		if (preg_match('#^https?://#i', $value)) {
			$host = (string) (parse_url($value, PHP_URL_HOST) ?: '');
			$siteHost = (string) (parse_url((string) Settings::get('DOMAIN'), PHP_URL_HOST) ?: '');

			if ($host !== '' && strcasecmp($host, $siteHost) === 0) {
				return self::normalizePath($value);
			}

			return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
		}

		return self::normalizePath($value);
	}

	private static function pathOnly(string $target): string
	{
		return self::normalizePath($target);
	}
}
