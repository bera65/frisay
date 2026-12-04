<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	require_once dirname(__DIR__, 2) . '/core/Seo.php';

	$flash = '';
	$flashType = 'info';
	$llmsFile = dirname(__DIR__, 2) . '/llms.txt';

	if (Tools::isSubmit('generateLlms')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$siteName = trim((string) Settings::get('SITE_NAME')) ?: 'Mağaza';
			$siteUrl = rtrim((string) Settings::get('DOMAIN'), '/');
			$llmsText = "# " . $siteName . "\n\n"
				. "> " . $siteName . " resmi web sitesi.\n\n"
				. "## Site\n\n"
				. "- [Ana sayfa](" . $siteUrl . "/)\n"
				. "- [Site haritası](" . $siteUrl . "/sitemap.xml)\n\n"
				. "## İçerik\n\n"
				. "Ürünler, kategoriler ve mağaza bilgileri için site sayfalarını ziyaret edin.\n";

			$written = file_put_contents($llmsFile, $llmsText);
			$flash = $written === false ? 'llms.txt yazılamadı' : 'llms.txt otomatik oluşturuldu';
			$flashType = $written === false ? 'danger' : 'success';
		}
	}

	if (Tools::isSubmit('saveLlmsFiles')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$robotsResult = Seo::saveRobots((string) Tools::getValue('robots_txt'));
			$llmsText = str_replace("\0", '', (string) Tools::getValue('llms_txt'));
			$llmsResult = ['success' => false, 'message' => 'llms.txt çok uzun'];

			if (strlen($llmsText) <= 20000) {
				$llmsResult = file_put_contents($llmsFile, $llmsText) === false
					? ['success' => false, 'message' => 'llms.txt yazılamadı']
					: ['success' => true, 'message' => 'llms.txt kaydedildi'];
			}

			if ($robotsResult['success'] && $llmsResult['success']) {
				$flash = 'robots.txt ve llms.txt kaydedildi';
				$flashType = 'success';
			} else {
				$flash = $robotsResult['success'] ? $llmsResult['message'] : $robotsResult['message'];
				$flashType = 'danger';
			}
		}
	}

	$smarty->assign([
		'robotsText' => Seo::robotsText(),
		'llmsText' => is_file($llmsFile) ? (string) file_get_contents($llmsFile) : '',
		'robotsUrl' => rtrim((string) Settings::get('DOMAIN'), '/') . '/robots.txt',
		'llmsUrl' => rtrim((string) Settings::get('DOMAIN'), '/') . '/llms.txt',
		'flash' => $flash,
		'flashType' => $flashType,
	]);

	AdminPage::add('llms', 'LLMs.txt');
