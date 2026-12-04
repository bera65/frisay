<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$flashType = 'info';
	$type = trim((string) Tools::getValue('type'));
	$lang = strtolower(trim((string) Tools::getValue('lang')));

	if (!AutoSeo::isType($type)) {
		$type = '';
	}

	if (!AutoSeo::isLang($lang)) {
		$lang = Lang::getDefault();
	}

	if (Tools::isSubmit('applyAutoSeo') && $type !== '') {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = AutoSeo::apply(
				$type,
				(string) Tools::getValue('meta_title'),
				(string) Tools::getValue('meta_description'),
				(string) Tools::getValue('scope'),
				$lang
			);
			$flash = $result['message'];
			$flashType = !empty($result['success']) ? 'success' : 'danger';
		}
	}

	$titlePlaceholder = '{NAME}';
	$descPlaceholder = '{NAME}';

	if ($type === 'product') {
		$titlePlaceholder = adminT('Auto SEO title example');
		$descPlaceholder = adminT('Auto SEO description example');
	} elseif ($type === 'category') {
		$descPlaceholder = '{NAME} {PARENT}';
	}

	$sample = $type !== '' ? AutoSeo::sample($type, $lang) : null;
	$autoSeoLanguages = [];

	foreach (Lang::getAvailable() as $code) {
		$autoSeoLanguages[] = [
			'code' => $code,
			'label' => Lang::label($code),
		];
	}
	$sampleValues = is_array($sample) ? $sample['values'] : new stdClass();

	$smarty->assign([
		'flash' => $flash,
		'flashType' => $flashType,
		'autoSeoType' => $type,
		'autoSeoLang' => $lang,
		'autoSeoLanguages' => $autoSeoLanguages,
		'autoSeoTypes' => AutoSeo::types(),
		'autoSeoTitle' => $type !== '' ? AutoSeo::template($type, 'title', $lang) : '',
		'autoSeoDescription' => $type !== '' ? AutoSeo::template($type, 'desc', $lang) : '',
		'autoSeoTitlePlaceholder' => $titlePlaceholder,
		'autoSeoDescPlaceholder' => $descPlaceholder,
		'autoSeoSample' => $sample,
		'autoSeoSampleJson' => json_encode($sampleValues, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
		'autoSeoSampleUrl' => is_array($sample) ? $sample['url'] : '',
		'autoSeoSampleName' => is_array($sample) ? $sample['name'] : '',
		'autoSeoSampleFallback' => !empty($sample['fallback']),
	]);

	AdminPage::add('auto-seo', 'Automatic SEO');
