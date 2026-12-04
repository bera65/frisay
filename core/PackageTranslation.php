<?php

final class PackageTranslation
{
	private static array $dictionaries = [];

	public static function module(string $package, string $key, ?string $locale = null): string
	{
		return self::translate('module', $package, $key, $locale ?? self::currentLocale());
	}

	public static function theme(string $key, ?string $package = null, ?string $locale = null): string
	{
		return self::translate('theme', $package ?? Theme::currentName(), $key, $locale ?? self::currentLocale());
	}

	private static function currentLocale(): string
	{
		return defined('IN_ADMIN') && IN_ADMIN ? AdminLang::current() : Lang::current();
	}

	private static function translate(string $type, string $package, string $key, string $locale): string
	{
		if (!self::validPackage($package)) {
			return $key;
		}
		foreach (self::fallbackLocales($locale) as $language) {
			$override = self::getOverride($type, $package, $language, $key);
			if ($override !== '') {
				return $override;
			}
			$dictionary = self::dictionary($type, $package, $language);
			if (isset($dictionary[$key])) {
				return $dictionary[$key];
			}
		}
		return $key;
	}

	private static function fallbackLocales(string $locale): array
	{
		$locale = strtolower(trim($locale));
		if (!self::validLocale($locale)) {
			return ['en'];
		}
		return array_values(array_unique([$locale, substr($locale, 0, 2), 'en']));
	}

	private static function validLocale(string $locale): bool
	{
		return preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/D', $locale) === 1;
	}

	private static function validPackage(string $package): bool
	{
		return preg_match('/^[a-z0-9][a-z0-9_-]*$/D', $package) === 1 && $package !== 'admin';
	}

	private static function root(string $type): ?string
	{
		$folder = ['module' => 'modules', 'theme' => 'templates'][$type] ?? '';
		return $folder !== '' ? (realpath(dirname(__DIR__) . '/' . $folder) ?: null) : null;
	}

	private static function directory(string $type, string $package): ?string
	{
		$root = self::root($type);
		if ($root === null || !self::validPackage($package)) {
			return null;
		}
		$directory = $root . DIRECTORY_SEPARATOR . $package . DIRECTORY_SEPARATOR . 'translations';
		return realpath($directory) === $directory && is_dir($directory) ? $directory : null;
	}

	private static function dictionary(string $type, string $package, string $locale): array
	{
		$cacheKey = $type . ':' . $package . ':' . $locale;
		if (!isset(self::$dictionaries[$cacheKey])) {
			self::$dictionaries[$cacheKey] = [];
			$directory = self::directory($type, $package);
			if ($directory !== null && self::validLocale($locale)) {
				$file = $directory . DIRECTORY_SEPARATOR . $locale . '.json';
				if (realpath($file) === $file && is_file($file) && is_readable($file)) {
					$content = @file_get_contents($file, false, null, 0, 1048577);
					$data = $content !== false && strlen($content) <= 1048576
						? json_decode(ltrim($content, "\xef\xbb\xbf"), true)
						: null;
					if (is_array($data)) {
						foreach ($data as $key => $value) {
							if (is_string($key) && $key !== '' && is_string($value) && $value !== '') {
								self::$dictionaries[$cacheKey][$key] = $value;
							}
						}
					}
				}
			}
		}
		return self::$dictionaries[$cacheKey];
	}

	public static function packages(): array
	{
		$packages = [];
		foreach (['module', 'theme'] as $type) {
			$root = self::root($type);
			if ($root === null) {
				continue;
			}
			foreach (glob($root . '/*/translations', GLOB_ONLYDIR) ?: [] as $path) {
				$name = basename(dirname($path));
				if (self::locales($type, $name) !== []) {
					$id = $type . ':' . $name;
					$packages[$id] = ['id' => $id, 'type' => $type, 'name' => $name];
				}
			}
		}
		return $packages;
	}

	public static function locales(string $type, string $package): array
	{
		$directory = self::directory($type, $package);
		$locales = [];
		if ($directory !== null) {
			foreach (glob($directory . '/*.json') ?: [] as $path) {
				$locale = basename($path, '.json');
				if (self::validLocale($locale) && self::dictionary($type, $package, $locale) !== []) {
					$locales[] = $locale;
				}
			}
		}
		return $locales;
	}

	public static function defaults(string $type, string $package, string $locale): array
	{
		$entries = [];
		foreach (array_reverse(self::fallbackLocales($locale)) as $language) {
			$entries = array_replace($entries, self::dictionary($type, $package, $language));
		}
		ksort($entries, SORT_NATURAL);
		return $entries;
	}

	public static function getOverride(string $type, string $package, string $locale, string $key): string
	{
		return class_exists('Settings', false) ? (string) Settings::get(self::settingKey($type, $package, $locale, $key)) : '';
	}

	public static function saveOverride(string $type, string $package, string $locale, string $key, string $value): bool
	{
		if (!self::validLocale($locale) || !isset(self::defaults($type, $package, $locale)[$key])) {
			return false;
		}
		$value = trim($value);
		if (strlen($value) > 8192) {
			return false;
		}
		$setting = self::settingKey($type, $package, $locale, $key);
		return (string) Settings::get($setting) === $value || Settings::set($setting, $value);
	}

	private static function settingKey(string $type, string $package, string $locale, string $key): string
	{
		return 'PKG_TR_' . substr(hash('sha256', implode("\0", [$type, $package, $locale, $key])), 0, 56);
	}
}
