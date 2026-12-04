<?php

	if (!defined('IN_ADMIN')) {
		exit;
	}

	require_once dirname(__DIR__, 2) . '/core/marketplace/bootstrap.php';

	$flash = '';
	$flashType = 'success';
	$barcode = trim((string) Tools::getValue('barcode'));
	$preview = null;
	$tokenMissing = trim((string) Settings::get('TRENDYOL_FIYATTREND_TOKEN')) === '' ? 'yes' : '';

	if (Tools::isSubmit('searchSmartProduct') || Tools::isSubmit('addSmartProduct')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals((string) $adminToken, $postToken)) {
			$flash = 'Geçersiz istek';
			$flashType = 'danger';
		} elseif ($tokenMissing) {
			$flash = 'FiyatTrend API token tanımlı değil';
			$flashType = 'danger';
		} else {
			$previewResult = Trendyol\ProductImportService::previewFiyattrend($barcode);

			if (empty($previewResult['success'])) {
				$flash = (string) ($previewResult['message'] ?? 'Ürün bulunamadı');
				$flashType = 'danger';
			} else {
				$preview = $previewResult['item'];

				if (Tools::isSubmit('addSmartProduct')) {
					if ((int) ($preview['existing_id'] ?? 0) > 0) {
						$flash = 'Bu barkod zaten katalogda var';
						$flashType = 'danger';
					} else {
						$options = [
							'category_mode' => 'create',
							'brand_mode' => 'create',
						];

						if (trim((string) ($preview['category_name'] ?? '')) === '') {
							$fallbackCategory = (int) DB::getValue(
								'SELECT id_category FROM categories WHERE active = 1 ORDER BY id_category ASC LIMIT 1'
							);
							$options['category_mode'] = 'select';
							$options['id_category'] = $fallbackCategory;
						}

						if (trim((string) ($preview['brand_name'] ?? '')) === '') {
							$fallbackBrand = (int) DB::getValue(
								'SELECT id_brand FROM brands WHERE active = 1 ORDER BY id_brand ASC LIMIT 1'
							);
							$options['brand_mode'] = 'select';
							$options['id_brand'] = $fallbackBrand;
						}

						$created = Trendyol\ProductImportService::import('fiyattrend', (string) $preview['barcode'], $options);

						if (empty($created['success'])) {
							$flash = (string) ($created['message'] ?? 'Ürün eklenemedi');
							$flashType = 'danger';
						} else {
							header('Location: ' . (string) $created['edit_url']);
							exit;
						}
					}
				}
			}
		}
	}

	$smarty->assign([
		'flash' => $flash,
		'flashType' => $flashType,
		'barcode' => $barcode,
		'smartPreview' => $preview,
		'fiyattrendTokenMissing' => $tokenMissing,
		'fiyattrendSettingsUrl' => Marketplace::settingsUrl('fiyattrend'),
	]);

	AdminPage::add('smart-product', 'Smart product add');
