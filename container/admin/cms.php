<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';

	if (Tools::isSubmit('deleteCms')) {
		$postToken = (string) Tools::getValue('token');
		$idCms = (int) Tools::getValue('id');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
		} elseif ($idCms > 0) {
			$result = Cms::delete($idCms);
			$flash = $result['message'];
		}
	}

	$cmsSearch = trim((string) Tools::getValue('q', ''));
	$cmsActiveFilter = (int) Tools::getValue('active', -1);
	$cmsFooterFilter = (int) Tools::getValue('show_footer', -1);
	$cmsActiveFilter = in_array($cmsActiveFilter, [-1, 0, 1], true) ? $cmsActiveFilter : -1;
	$cmsFooterFilter = in_array($cmsFooterFilter, [-1, 0, 1], true) ? $cmsFooterFilter : -1;

	$smarty->assign([
		'cmsPages' => Cms::getAdminList($cmsSearch, $cmsActiveFilter, $cmsFooterFilter),
		'cmsSearch' => $cmsSearch,
		'cmsActiveFilter' => $cmsActiveFilter,
		'cmsFooterFilter' => $cmsFooterFilter,
		'flash' => $flash,
	]);

	AdminPage::add('cms', 'CMS Pages');
