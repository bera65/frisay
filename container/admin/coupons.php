<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$promotionTab = ($_GET['tab'] ?? '') === 'promotions';

	if (Tools::isSubmit('deleteCoupon')) {
		$promotionTab = false;
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
		} else {
			$result = Coupon::delete((int) Tools::getValue('id_coupon'));
			$flash = $result['message'];
		}
	}

	if (Tools::isSubmit('deletePromotion')) {
		$promotionTab = true;
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals($adminToken, $postToken)) {
			$flash = adminT('Invalid request');
		} else {
			$result = CartPromotion::delete((int) Tools::getValue('id_promotion'));
			$flash = $result['message'];
		}
	}

	$searchQuery = $_GET['q'] ?? '';
	$searchQuery = is_string($searchQuery) ? trim($searchQuery) : '';
	$coupons = Coupon::getAdminList();
	$promotions = CartPromotion::getAdminList();
	if ($searchQuery !== '') {
		if ($promotionTab) {
			$promotions = array_filter($promotions, static function (array $row) use ($searchQuery): bool {
				return mb_stripos($row['name'], $searchQuery, 0, 'UTF-8') !== false;
			});
		} else {
			$coupons = array_filter($coupons, static function (array $row) use ($searchQuery): bool {
				return mb_stripos($row['code'], $searchQuery, 0, 'UTF-8') !== false;
			});
		}
	}

	$smarty->assign([
		'coupons' => $coupons,
		'promotions' => $promotions,
		'promotionTab' => $promotionTab,
		'searchQuery' => $searchQuery,
		'flash' => $flash,
	]);

	AdminPage::add('coupons', 'Coupons & Promotions');
