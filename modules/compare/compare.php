<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/ModuleBase.php';

class CompareModule extends ModuleBase
{
	public const LIMIT = 4;

	public string $name = 'compare';
	public string $title = 'Ürün Karşılaştırma';
	public string $version = '1.0.0';
	public string $description = 'En fazla dört ürünü mağazada yan yana karşılaştırır.';
	public string $author = 'FShop';

	public array $displayHooks = ['product_inf' => 'Ürün karşılaştırma düğmesi'];
	public array $defaultDisplayHooks = ['product_inf'];
	public array $frontStylesheets = ['compare.css'];
	public array $frontScripts = ['compare.js'];
	public array $routes = ['compare-products' => 'front/compare.php'];

	public function install(): bool
	{
		return true;
	}

	public function uninstall(): bool
	{
		return true;
	}

	public function renderDisplayHook(string $hook, array $context = []): ?string
	{
		$id = (int) ($context['id_product'] ?? 0);
		if ($hook !== 'product_inf' || $id <= 0) {
			return null;
		}

		return $this->renderFrontTemplate('button', ['compareProductId' => $id]);
	}
}
