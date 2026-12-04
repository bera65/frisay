<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$flashType = 'success';

	if (Tools::isSubmit('langAction')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$action = trim((string) Tools::getValue('action'));

			switch ($action) {
				case 'add':
					$result = Lang::addLanguage(
						(string) Tools::getValue('code'),
						(string) Tools::getValue('label')
					);
					break;

				case 'remove':
					$result = Lang::removeLanguage((string) Tools::getValue('code'));
					break;

				case 'default':
					$result = Lang::setDefaultLanguage((string) Tools::getValue('code'));
					break;

				case 'active':
					$result = Lang::setLanguageActive(
						(string) Tools::getValue('code'),
						(int) Tools::getValue('active') === 1
					);
					break;

				case 'rename':
					$result = Lang::updateLabel(
						(string) Tools::getValue('code'),
						(string) Tools::getValue('label')
					);
					break;

				case 'admin_default':
					$adminCode = strtolower(trim((string) Tools::getValue('code')));

					if (!AdminLang::isValid($adminCode)) {
						$result = ['success' => false, 'message' => adminT('Invalid admin language')];
					} else {
						Settings::set('ADMIN_DEFAULT_LANG', $adminCode);
						$result = ['success' => true, 'message' => adminT('Default admin language updated')];
					}
					break;

				default:
					$result = ['success' => false, 'message' => adminT('Invalid action')];
					break;
			}

			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	$languageSearch = trim((string) Tools::getValue('q', ''));
	$shopLanguages = Lang::getAdminList();
	if ($languageSearch !== '') {
		$shopLanguages = array_values(array_filter($shopLanguages, static function (array $language) use ($languageSearch): bool {
			$text = (string) ($language['code'] ?? '') . ' ' . (string) ($language['label'] ?? '');
			return function_exists('mb_stripos')
				? mb_stripos($text, $languageSearch, 0, 'UTF-8') !== false
				: stripos($text, $languageSearch) !== false;
		}));
	}

	$smarty->assign([
		'shopLanguages' => $shopLanguages,
		'languageSearch' => $languageSearch,
		'defaultLang' => Lang::getDefault(),
		'adminDefaultLang' => AdminLang::getDefault(),
		'adminLangOptions' => AdminLang::getAvailable(),
		'flash' => $flash,
		'flashType' => $flashType,
	]);

	AdminPage::add('languages', 'Languages');
