<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	require_once dirname(__DIR__, 2) . '/core/Seo.php';
	require_once dirname(__DIR__, 2) . '/core/SeoRedirect.php';

	Seo::ensureSchema();

	$flash = '';
	$flashType = 'info';
	$pageId = trim((string) Tools::getValue('page'));
	$cmsId = (int) Tools::getValue('cms');
	$redirectId = (int) Tools::getValue('redirect');

	if (Tools::isSubmit('saveSeoPage')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Seo::savePage(
				trim((string) Tools::getValue('page_id')),
				(string) Tools::getValue('slug'),
				(string) Tools::getValue('meta_title'),
				(string) Tools::getValue('meta_description'),
				(string) Tools::getValue('robots')
			);
			$flash = $result['message'];
			$flashType = $result['success'] ? 'success' : 'danger';
			$pageId = trim((string) Tools::getValue('page_id'));
		}
	}

	if (Tools::isSubmit('saveCmsSeo')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Cms::saveSeo(
				(int) Tools::getValue('id_cms'),
				(string) Tools::getValue('slug'),
				(string) Tools::getValue('meta_title'),
				(string) Tools::getValue('meta_description'),
				(int) Tools::getValue('robots') === 1 ? 1 : 0
			);
			$flash = $result['message'];
			$flashType = $result['success'] ? 'success' : 'danger';
			$cmsId = (int) Tools::getValue('id_cms');
		}
	}

	if (Tools::isSubmit('saveUrlPatterns')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Seo::saveUrlPatterns([
				'product' => (string) Tools::getValue('url_product'),
				'category' => (string) Tools::getValue('url_category'),
				'brand' => (string) Tools::getValue('url_brand'),
				'page' => (string) Tools::getValue('url_page'),
			]);

			if ($result['success'] && !Seo::saveTitleSuffix((string) Tools::getValue('seo_title_suffix'))) {
				$result = ['success' => false, 'message' => adminT('SEO settings could not be saved')];
			}

			if ($result['success'] && !Seo::saveSchemaOrg([
				'SCHEMA_ORG_STREET' => (string) Tools::getValue('schema_org_street'),
				'SCHEMA_ORG_CITY' => (string) Tools::getValue('schema_org_city'),
				'SCHEMA_ORG_POSTAL' => (string) Tools::getValue('schema_org_postal'),
				'SCHEMA_ORG_LAT' => (string) Tools::getValue('schema_org_lat'),
				'SCHEMA_ORG_LNG' => (string) Tools::getValue('schema_org_lng'),
				'SCHEMA_FACEBOOK_URL' => (string) Tools::getValue('schema_facebook_url'),
				'SCHEMA_INSTAGRAM_URL' => (string) Tools::getValue('schema_instagram_url'),
				'SCHEMA_YOUTUBE_URL' => (string) Tools::getValue('schema_youtube_url'),
			])) {
				$result = ['success' => false, 'message' => adminT('Schema.org settings could not be saved')];
			}

			$flash = $result['message'];
			$flashType = $result['success'] ? 'success' : 'warning';
		}
	}

	if (Tools::isSubmit('saveRedirect')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = SeoRedirect::save(
				(int) Tools::getValue('id_redirect'),
				(string) Tools::getValue('source_path'),
				(string) Tools::getValue('target_url')
			);
			$flash = $result['message'];
			$flashType = $result['success'] ? 'success' : 'danger';
			$redirectId = $result['success'] ? 0 : (int) Tools::getValue('id_redirect');
		}
	}

	if (Tools::isSubmit('deleteRedirect')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = SeoRedirect::delete((int) Tools::getValue('id_redirect'));
			$flash = $result['message'];
			$flashType = $result['success'] ? 'success' : 'danger';
			$redirectId = 0;
		}
	}

	$editPage = isset(Seo::getPageDefinitions()[$pageId]) ? Seo::getPageDefinitions()[$pageId] : null;
	$editCms = $cmsId > 0 ? Cms::getById($cmsId) : null;
	$editRedirect = $redirectId > 0 ? SeoRedirect::find($redirectId) : null;
	$rows = Seo::adminPageRows();

	foreach ($rows as &$row) {
		if ($row['kind'] === 'cms') {
			$row['edit_url'] = Admin::url('seo') . '?cms=' . (int) $row['id'];
		} else {
			$row['edit_url'] = Admin::url('seo') . '?page=' . rawurlencode((string) $row['id']);
		}
	}
	unset($row);

	$smarty->assign([
		'seoRows' => $rows,
		'editPageId' => $editPage ? $pageId : '',
		'editPage' => $editPage,
		'editPageSlug' => $editPage ? Seo::publicSlug($pageId) : '',
		'editPageTitle' => $editPage ? Seo::raw($editPage['title_key']) : '',
		'editPageDescription' => $editPage ? Seo::raw($editPage['desc_key']) : '',
		'editPageRobots' => $editPage ? (Seo::raw($editPage['robots_key']) !== '' ? Seo::raw($editPage['robots_key']) : $editPage['default_robots']) : 'index',
		'editCms' => $editCms,
		'seoTitleSuffix' => Seo::getTitleSuffix(),
		'siteNameSetting' => Settings::get('SITE_NAME'),
		'schemaOrg' => Seo::getSchemaOrgFields(),
		'urlPatterns' => [
			'product' => Seo::urlPattern('product'),
			'category' => Seo::urlPattern('category'),
			'brand' => Seo::urlPattern('brand'),
			'page' => Seo::urlPattern('page'),
		],
		'sitemapUrl' => Seo::sitemapUrl(),
		'seoRedirects' => SeoRedirect::all(),
		'editRedirect' => $editRedirect,
		'titleMin' => Seo::TITLE_MIN,
		'descMin' => Seo::DESC_MIN,
		'flash' => $flash,
		'flashType' => $flashType,
	]);

	AdminPage::add('seo', 'SEO settings');
