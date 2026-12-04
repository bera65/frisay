<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/ModuleBase.php';

class SameDayShippingModule extends ModuleBase
{
	public string $name = 'same-day-shipping';
	public string $title = 'Bugün Kargoda';
	public string $version = '1.0.0';
	public string $description = 'Ürün sayfasında haftalık kargo çıkış saatine göre canlı geri sayım gösterir.';
	public string $author = 'FriSay';

	public array $displayHooks = ['product_detail' => 'Sepete ekle düğmesinin altına kargo geri sayımı'];
	public array $defaultDisplayHooks = ['product_detail'];
	public array $frontStylesheets = ['shipping-countdown.css'];
	public array $frontScripts = ['shipping-countdown.js'];

	private const SETTING = 'SAME_DAY_SHIPPING_SCHEDULE';
	private const DAYS = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
	private const DEFAULTS = [1 => '16:00', '16:00', '16:00', '16:00', '16:00', '12:00', ''];

	public function install(): bool
	{
		return Settings::get(self::SETTING) !== ''
			|| Settings::set(self::SETTING, json_encode(self::DEFAULTS));
	}

	public function uninstall(): bool
	{
		return Settings::set(self::SETTING, '');
	}

	private function schedule(): array
	{
		$saved = json_decode((string) Settings::get(self::SETTING), true);
		return is_array($saved) ? $saved : self::DEFAULTS;
	}

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		$schedule = $this->schedule();
		$notice = '';
		$saved = false;
		if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['save_shipping_schedule'])) {
			$token = $_POST['token'] ?? null;
			if (!is_string($token) || !hash_equals((string) $adminToken, $token)) {
				$notice = adminT('Invalid request');
			} else {
				$hours = $_POST['cutoff'] ?? [];
				$hours = is_array($hours) ? $hours : [];
				$normalized = [];
				foreach (self::DAYS as $day => $label) {
					$value = $hours[$day] ?? null;
					if (is_string($value)) {
						$schedule[$day] = trim($value);
					}
					if (is_string($value) && trim($value) === '') {
						$normalized[$day] = '';
					} elseif (is_string($value) && preg_match('/\A([01]?[0-9]|2[0-3])(?::([0-5][0-9]))?\z/', trim($value), $parts)) {
						$normalized[$day] = sprintf('%02d:%02d', (int) $parts[1], (int) ($parts[2] ?? 0));
					} elseif ($notice === '') {
						$notice = sprintf(adminT('Enter a valid cutoff for %s, such as 16 or 16:30.'), adminT($label));
					}
				}

				if ($notice === '') {
					$saved = Settings::set(self::SETTING, json_encode($normalized));
					$notice = adminT($saved ? 'Shipping hours saved.' : 'Shipping hours could not be saved.');
					if ($saved) {
						$schedule = $normalized;
						Performance::clearPageCache();
					}
				}
			}
		}

		$smarty->assign([
			'shippingDays' => self::DAYS,
			'shippingSchedule' => $schedule,
			'shippingNotice' => $notice,
			'shippingSaved' => $saved,
		]);
	}

	public function renderDisplayHook(string $hook, array $context = []): ?string
	{
		global $smarty;

		if ($hook !== 'product_detail' || empty($context['id_product']) || !$smarty->getTemplateVars('inStock')) {
			return null;
		}
		$product = $smarty->getTemplateVars('product');
		if (($product['product_type'] ?? '') === 'virtual') {
			return null;
		}

		$schedule = array_filter($this->schedule(), static fn ($hour): bool => $hour !== '');
		if ($schedule === []) {
			return null;
		}

		return $this->renderFrontTemplate('countdown', [
			'shippingScheduleJson' => json_encode($schedule),
			'shippingLocale' => Lang::current(),
			'shippingMessagesJson' => json_encode([
				'today' => Lang::translate('Ships today'),
				'tomorrow' => Lang::translate('Ships tomorrow'),
				'weekday' => Lang::translate('Ships on {day}'),
				'remaining' => Lang::translate('Order within {time}.'),
			], JSON_UNESCAPED_UNICODE),
		]) ?: null;
	}
}
