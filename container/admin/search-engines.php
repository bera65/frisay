<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$flashType = 'info';

	if (Tools::isSubmit('saveSearchEngines')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = SearchEngine::saveCodes([
				'google' => (string) Tools::getValue('code_google'),
				'yandex' => (string) Tools::getValue('code_yandex'),
				'bing' => (string) Tools::getValue('code_bing'),
				'pinterest' => (string) Tools::getValue('code_pinterest'),
				'other' => (string) Tools::getValue('code_other'),
			]);
			$flash = adminT($result['message']);
			$flashType = $result['success'] ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('uploadSearchEngineFile')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$file = isset($_FILES['verification_file']) && is_array($_FILES['verification_file'])
				? $_FILES['verification_file']
				: [];
			$result = SearchEngine::saveFile($file);
			$flash = adminT($result['message']);
			$flashType = $result['success'] ? 'success' : 'danger';
		}
	}

	if (Tools::isSubmit('deleteSearchEngineFile')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = SearchEngine::deleteFile((string) Tools::getValue('file_name'));
			$flash = adminT($result['message']);
			$flashType = $result['success'] ? 'success' : 'danger';
		}
	}

	$codes = [];

	foreach (SearchEngine::engines() as $engine => $def) {
		$codes[$engine] = SearchEngine::displayValue($engine);
	}

	$smarty->assign([
		'searchEngineCodes' => $codes,
		'searchEngineOther' => SearchEngine::otherRaw(),
		'searchEngineFiles' => SearchEngine::files(),
		'searchEngineHeadPreview' => SearchEngine::headHtml(),
		'searchEngines' => SearchEngine::engines(),
		'flash' => $flash,
		'flashType' => $flashType,
	]);

	AdminPage::add('search-engines', 'Search engines');
