<?php

/**
 * Vitrinde fiyatı kapatır. Ayar settings tablosundadır; tema değişince davranmaz.
 * Kapalıyken fiyat yazısı da sepete ekle de gösterilmez.
 */
class PriceVisibility
{
	public static function shouldHide(): bool
	{
		if (defined('IN_ADMIN') && IN_ADMIN) {
			return false;
		}

		if (!self::pricesHidden()) {
			return false;
		}

		if (self::membersCanSee() && class_exists('Customer', false) && Customer::isLoggedIn()) {
			return false;
		}

		if (!self::isStorefrontRequest()) {
			return false;
		}

		$trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8);

		foreach ($trace as $frame) {
			$class = (string) ($frame['class'] ?? '');

			if ($class === 'Order' || $class === 'Mail' || $class === 'WebApi') {
				return false;
			}
		}

		return true;
	}

	public static function pricesHidden(): bool
	{
		$show = (string) Settings::get('SHOW_PRICES');
		if ($show === '') {
			return (string) Settings::get('PRICE_MEMBERS_ONLY') === '1';
		}

		return $show === '0';
	}

	public static function membersCanSee(): bool
	{
		return (string) Settings::get('PRICE_AUDIENCE') === 'members';
	}

	public static function message(): string
	{
		return '';
	}

	public static function format(float $amount, string $suffix = ''): string
	{
		if (self::shouldHide()) {
			return self::message();
		}

		return Tools::displayPrice($amount) . $suffix;
	}

	/** @param array<string, mixed> $row */
	public static function applyToRow(array $row): array
	{
		if (!self::shouldHide()) {
			return $row;
		}

		$row['price_hidden'] = true;
		$row['price_login_text'] = self::message();
		$row['price_formatted'] = self::message();
		$row['old_price_formatted'] = '';
		$row['havale_price_formatted'] = '';
		$row['has_discount'] = false;

		return $row;
	}

	/**
	 * Vitrin HTML'inde kalan sayısal fiyatları siler. Sepet hesabına dokunmaz.
	 */
	public static function scrubHtml(string $html): string
	{
		if ($html === '') {
			return $html;
		}

		$html = preg_replace('/\bdata-base-price="[0-9]+(?:[.,][0-9]+)?"/', 'data-base-price="0"', $html) ?? $html;
		$html = preg_replace('/\bdata-price="[0-9]+(?:[.,][0-9]+)?"/', 'data-price="0"', $html) ?? $html;
		$html = preg_replace('/"(price|old_price|havale_price)"\s*:\s*"?[0-9]+(?:\.[0-9]+)?"?/', '"$1":0', $html) ?? $html;
		$html = preg_replace('/<button\b[^>]*\bclass="[^"]*\baddtocart\b[^"]*"[^>]*>.*?<\/button>/is', '', $html) ?? $html;
		$html = preg_replace('/<a\b[^>]*\bclass="[^"]*\baddtocart\b[^"]*"[^>]*>.*?<\/a>/is', '', $html) ?? $html;
		$html = preg_replace('/<a\b[^>]*\bclass="[^"]*\bms-card__cart\b[^"]*"[^>]*>.*?<\/a>/is', '', $html) ?? $html;

		return $html;
	}

	private static function isStorefrontRequest(): bool
	{
		$script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

		foreach (['/index.php', '/api/product.php', '/api/search-suggest.php', '/api/cart.php', '/api/favorite.php'] as $name) {
			if ($script !== '' && substr($script, -strlen($name)) === $name) {
				return true;
			}
		}

		return false;
	}
}
