<?php

if (!defined('IN_ADMIN')) {
	exit;
}

$packages = PackageTranslation::packages();
$selected = $_GET['package'] ?? '';
$hasPackageSelection = is_string($selected) && isset($packages[$selected]);
$package = $hasPackageSelection ? $packages[$selected] : reset($packages);
$requested = $_GET['lang'] ?? '';
$locale = is_string($requested) ? strtolower(trim($requested)) : '';
$locales = array_unique(array_merge(
	array_column(Lang::getAdminList(), 'code'),
	array_column(AdminLang::getEditorLanguageList(), 'code'),
	$package ? PackageTranslation::locales($package['type'], $package['name']) : []
));
sort($locales);
$hasLocaleSelection = in_array($locale, $locales, true);
if (!$hasLocaleSelection) {
	$locale = AdminLang::current();
}

$message = '';
$saved = false;
$rows = [];
$url = Admin::url('package-translations');
if ($package) {
	$url .= '?' . http_build_query(['package' => $package['id'], 'lang' => $locale]);
	$defaults = PackageTranslation::defaults($package['type'], $package['name'], $locale);
	if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
		$token = $_POST['token'] ?? null;
		$key = $_POST['translation_key'] ?? null;
		$value = $_POST['translation_value'] ?? null;
		$saved = $hasPackageSelection && $hasLocaleSelection
			&& is_string($token) && $adminToken !== '' && hash_equals($adminToken, $token)
			&& is_string($key) && is_string($value)
			&& PackageTranslation::saveOverride($package['type'], $package['name'], $locale, $key, $value);
		$message = adminT($saved ? 'Translations saved' : 'Save failed');
	}
	foreach ($defaults as $key => $value) {
		$rows[] = [
			'key' => $key,
			'default' => $value,
			'override' => PackageTranslation::getOverride($package['type'], $package['name'], $locale, $key),
		];
	}
}

$smarty->assign([
	'packageTranslationPackages' => $packages,
	'packageTranslationSelected' => $package ? $package['id'] : '',
	'packageTranslationLocales' => $locales,
	'packageTranslationLocale' => $locale,
	'packageTranslationRows' => $rows,
	'packageTranslationUrl' => $url,
	'packageTranslationMessage' => $message,
	'packageTranslationSaved' => $saved,
]);

AdminPage::add('package-translations', 'Package translations');
