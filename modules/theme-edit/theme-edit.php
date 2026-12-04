<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

require_once dirname(__DIR__, 2) . '/core/ModuleBase.php';
require_once __DIR__ . '/lib/ThemeEditSource.php';
require_once __DIR__ . '/lib/ThemeEditFiles.php';

class ThemeEditModule extends ModuleBase
{
	public string $name = 'theme-edit';
	public string $title = 'Görsel Tema Editörü';
	public string $description = 'Temanın kendi ana sayfa şablonunu görsel olarak düzenler.';
	public string $version = '1.0.0';
	public string $author = 'FShop';
	public array $adminStylesheets = ['editor.css'];
	public array $adminScripts = ['editor.js'];

	private const SESSION_DRAFTS = 'theme_edit_home_drafts';

	public function install(): bool
	{
		return true;
	}

	public function uninstall(): bool
	{
		// Published templates and their restore points belong to the shop.
		return true;
	}

	public function boot(): void
	{
		if (defined('IN_ADMIN')) {
			return;
		}
		Module::registerHook('front.home.source', function ($smarty): ?string {
			$theme = basename(rtrim(str_replace('\\', '/', _THEME_BASE_DIR_), '/'));
			try {
				$path = ThemeEditSource::path($theme);
				$prefix = @file_get_contents($path, false, null, 0, strlen(ThemeEditSource::PUBLISHED));
				$native = $prefix === ThemeEditSource::PUBLISHED ? $path : null;
				$token = Tools::getValue('theme_edit_preview');
				$draft = is_string($token) ? ($_SESSION[self::SESSION_DRAFTS][$token] ?? null) : null;
				if (!is_array($draft) || $draft['theme'] !== $theme || $draft['expires'] < time()
					|| empty($_SESSION['id_admin']) || $draft['admin'] !== (int) $_SESSION['id_admin']
					|| Admin::getCurrent() === null) {
					return $native;
				}

				header('Cache-Control: private, no-store');
				header('Referrer-Policy: no-referrer');
				if ($draft['source'] === ThemeEditSource::read($path)) {
					return $path;
				}
				$file = ThemeEditFiles::stage($path, $draft['source']);
				register_shutdown_function(static function () use ($smarty, $file): void {
					ThemeEditFiles::removeStage($smarty, $file);
				});
				return $file;
			} catch (Throwable $error) {
				error_log('Theme Edit preview: ' . $error->getMessage());
				return null;
			}
		});
	}

	private function previewUrl(string $theme, string $source): string
	{
		global $domain;
		$token = bin2hex(random_bytes(24));
		$drafts = $_SESSION[self::SESSION_DRAFTS] ?? [];
		$drafts = array_filter($drafts, static function (array $draft): bool {
			return $draft['expires'] >= time();
		});
		$drafts[$token] = [
			'theme' => $theme, 'source' => $source, 'expires' => time() + 900, 'admin' => Admin::getId(),
		];
		$_SESSION[self::SESSION_DRAFTS] = array_slice($drafts, -5, null, true);

		return rtrim((string) $domain, '/') . '/?' . http_build_query([
			'theme_preview' => $theme,
			'theme_edit_preview' => $token,
		]);
	}

	public function adminPage(): void
	{
		global $smarty, $adminToken;

		$theme = Tools::getValue('theme', Theme::resolveActive((string) (Settings::get('THEME') ?: 'default')));
		$theme = is_string($theme) ? $theme : '';
		$posted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
		$error = '';
		$state = [];
		try {
			if (!Module::isEnabled($this->name)) {
				throw new RuntimeException('Görsel Tema Editörü modülünü etkinleştirin.');
			}
			$path = ThemeEditSource::path($theme);
			$source = ThemeEditSource::read($path);
			if ($posted) {
				$this->handleAction($smarty, $adminToken, $theme, $path, $source);
			}

			$layout = ThemeEditSource::inspect($source, $theme);
			$state = [
				'blocks' => array_map(static function (array $block): array {
					return ['id' => $block['id'], 'label' => $block['label']];
				}, $layout['blocks']),
				'banner' => $layout['banner'],
				'version' => hash('sha256', $source),
				'preview' => $this->previewUrl($theme, $source),
				'canRestore' => ThemeEditFiles::previous($theme, $source) !== null,
				'canPublish' => !Admin::isDemoMode() && is_writable($path) && is_writable(dirname($path)),
			];
		} catch (RuntimeException $exception) {
			$error = $exception->getMessage();
		} catch (Throwable $exception) {
			error_log('Theme Edit: ' . $exception->getMessage());
			$error = 'Tema düzenleyicisi işlemi tamamlanamadı.';
		}
		if ($posted) {
			$this->respond(['success' => false, 'message' => $error], 400);
		}

		$smarty->assign([
			'themeEditTheme' => $theme,
			'themeEditError' => $error,
			'themeEditState' => Security::jsonForHtmlScript($state),
			'themeEditUrl' => Admin::url($this->getAdminSlug()) . '?theme=' . rawurlencode($theme),
			'themeEditSettingsUrl' => Admin::url('theme-customize') . '?theme=' . rawurlencode($theme) . '&settings=1',
			'themeEditThemesUrl' => Admin::url('templates'),
		]);
	}

	private function handleAction($smarty, string $adminToken, string $theme, string $path, string $source): void
	{
		$token = $_POST['token'] ?? null;
		if ($adminToken === '' || !is_string($token) || !hash_equals($adminToken, $token)) {
			$this->respond(['success' => false, 'message' => 'Geçersiz istek.'], 403);
		}
		$action = $_POST['operation'] ?? '';
		if (!in_array($action, ['preview', 'publish', 'restore'], true)) {
			throw new RuntimeException('Geçersiz düzenleme işlemi.');
		}
		$version = $_POST['version'] ?? null;
		if (!is_string($version) || !hash_equals(hash('sha256', $source), $version)) {
			throw new RuntimeException('Şablon değişti. Düzenleyiciyi yenileyin.');
		}
		$data = json_decode(is_string($_POST['layout'] ?? null) ? $_POST['layout'] : '', true);
		$build = static function (string $current) use ($theme, $action, $data): string {
			if ($action === 'restore') {
				$previous = ThemeEditFiles::previous($theme, $current);
				if ($previous === null) {
					throw new RuntimeException('Geri yüklenebilecek bir sürüm bulunamadı.');
				}
				return $previous;
			}
			if (!is_array($data['order'] ?? null)) {
				throw new RuntimeException('Bölüm sırası okunamadı.');
			}
			$layout = ThemeEditSource::inspect($current, $theme);
			return ThemeEditSource::rewrite($current, $layout, $data['order'], $data['banner'] ?? []);
		};

		if ($action === 'preview') {
			$this->respond(['success' => true, 'preview' => $this->previewUrl($theme, $build($source))]);
		}
		if (Admin::isDemoMode()) {
			$this->respond(['success' => false, 'message' => 'Demo modunda tema dosyası kaydedilemez.'], 403);
		}
		if ($smarty->getRegisteredPlugin('modifier', 'translate') === null) {
			$smarty->registerPlugin('modifier', 'translate', [Lang::class, 'translate']);
		}
		$changed = ThemeEditFiles::publish($smarty, $theme, $path, $version, $build);
		$this->respond([
			'success' => true,
			'message' => !$changed ? 'Şablon zaten güncel.' : ($action === 'restore' ? 'Önceki şablon geri yüklendi.' : 'Ana sayfa yayımlandı.'),
		]);
	}

	private function respond(array $result, int $status = 200): void
	{
		http_response_code($status);
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
		exit;
	}
}
