<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

final class ThemeEditFiles
{
	public static function previous(string $theme, string $current): ?string
	{
		$directory = self::revisionDirectory($theme);
		$files = glob($directory . '/revision-*.tpl') ?: [];
		rsort($files, SORT_STRING);
		foreach ($files as $file) {
			$source = @file_get_contents($file);
			if ($source !== false && $source !== $current) {
				return $source;
			}
		}
		return null;
	}

	private static function revisionDirectory(string $theme): string
	{
		return dirname(__DIR__, 3) . '/storage/theme-edit/' . $theme;
	}

	public static function stage(string $target, string $source): string
	{
		$file = dirname($target) . DIRECTORY_SEPARATOR . '.theme-edit-' . bin2hex(random_bytes(12)) . '.tpl';
		$handle = @fopen($file, 'xb');
		if ($handle === false) {
			throw new RuntimeException('Şablon dizinine yazılamadı.');
		}
		$written = fwrite($handle, $source);
		fclose($handle);
		if ($written !== strlen($source)) {
			@unlink($file);
			throw new RuntimeException('Geçici şablonun tamamı yazılamadı.');
		}
		return $file;
	}

	public static function removeStage($smarty, string $file): void
	{
		if (is_file($file)) {
			try {
				$smarty->clearCompiledTemplate('file:' . $file);
			} finally {
				@unlink($file);
			}
		}
	}

	public static function publish($smarty, string $theme, string $path, string $version, callable $build): bool
	{
		$directory = self::revisionDirectory($theme);
		if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
			throw new RuntimeException('Geri alma için sürüm dizini oluşturulamadı.');
		}
		$lock = @fopen($directory . '/publish.lock', 'c');
		if ($lock === false) {
			throw new RuntimeException('Yayımlama kilidi açılamadı.');
		}
		$staged = null;
		$backupStage = null;
		try {
			if (!flock($lock, LOCK_EX)) {
				throw new RuntimeException('Şablon kaydı için kilit alınamadı.');
			}
			$current = ThemeEditSource::read($path);
			if (!hash_equals(hash('sha256', $current), $version)) {
				throw new RuntimeException('Şablon başka bir işlemde değişti. Düzenleyiciyi yenileyin.');
			}
			$next = $build($current);
			if ($next === $current) {
				return false;
			}
			$staged = self::stage($path, $next);
			try {
				$smarty->createTemplate('file:' . $staged)->compileTemplateSource();
			} catch (Throwable $error) {
				error_log('Theme Edit compile: ' . $error->getMessage());
				throw new RuntimeException('Smarty şablonu derlenemedi. Mağazadaki dosya değiştirilmedi.');
			}
			if (ThemeEditSource::read($path) !== $current) {
				throw new RuntimeException('Şablon doğrulama sırasında değişti. Düzenleyiciyi yenileyin.');
			}

			$revision = $directory . '/revision-' . sprintf('%020.0F', microtime(true) * 1000000) . '-' . substr($version, 0, 12) . '.tpl';
			$backupStage = self::stage($revision, $current);
			if (!@rename($backupStage, $revision)) {
				throw new RuntimeException('Önceki sürüm saklanamadı.');
			}
			$backupStage = null;

			$smarty->clearCompiledTemplate('file:' . $staged);
			if (!@rename($staged, $path)) {
				throw new RuntimeException('Ana sayfa şablonu değiştirilemedi.');
			}
			clearstatcache(true, $path);
			$smarty->clearCompiledTemplate('file:' . $path);
			$smarty->clearCompiledTemplate('templates/' . $theme . '/home.tpl');
			$files = glob($directory . '/revision-*.tpl') ?: [];
			rsort($files, SORT_STRING);
			foreach (array_slice($files, 10) as $file) {
				@unlink($file);
			}
			return true;
		} finally {
			if ($staged !== null) {
				self::removeStage($smarty, $staged);
			}
			if ($backupStage !== null) {
				@unlink($backupStage);
			}
			fclose($lock);
		}
	}
}
