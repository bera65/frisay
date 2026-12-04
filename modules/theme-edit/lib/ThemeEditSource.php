<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

final class ThemeEditSource
{
	public const PUBLISHED = '{* theme-edit:published *}';
	public const BANNER = 'theme_edit_banner';

	public static function path(string $theme): string
	{
		$root = realpath(Theme::templatesPath());
		$path = $root . DIRECTORY_SEPARATOR . $theme . DIRECTORY_SEPARATOR . 'home.tpl';
		if ($root === false || $theme === 'admin' || !Theme::isValidName($theme) || realpath($path) !== $path || !is_file($path)) {
			throw new RuntimeException('Bu temanın ana sayfa şablonu bulunamadı.');
		}
		return $path;
	}

	public static function read(string $path): string
	{
		$source = @file_get_contents($path);
		if ($source === false || strlen($source) > 262144) {
			throw new RuntimeException('Ana sayfa şablonu okunamadı veya düzenleme boyutu sınırını aşıyor.');
		}
		return $source;
	}

	public static function inspect(string $source, string $theme): array
	{
		$blocks = [];
		$banner = ['image' => '', 'link' => '', 'alt' => ''];
		$pattern = '~^\h*\{\* theme-edit:start ([a-z0-9_-]+)(?: \| ([^\r\n]*?))? \*\}\R.*?^\h*\{\* theme-edit:end \1 \*\}(?:\R|$)~ms';
		preg_match_all($pattern, $source, $marked, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
		foreach ($marked as $match) {
			$id = $match[1][0];
			if ($id === self::BANNER) {
				if (!preg_match('~\{\* theme-edit:banner ([A-Za-z0-9+/=]+) \*\}~', $match[0][0], $meta)) {
					throw new RuntimeException('Düzenlenebilir banner bilgisi okunamadı.');
				}
				$banner = self::banner(json_decode((string) base64_decode($meta[1], true), true));
			}
			$blocks[] = self::block($id, $match[2][0] ?? $id, $match[0]);
		}
		$declared = preg_match_all('~^\h*\{\* theme-edit:(?:start|end) ~m', $source);
		if ($declared !== count($marked) * 2) {
			throw new RuntimeException('Şablondaki düzenlenebilir bölümlerin başlangıç ve bitiş işaretleri eşleşmiyor.');
		}

		$custom = array_filter($blocks, static function (array $block): bool {
			return $block['id'] !== self::BANNER;
		});
		if ($custom === [] && in_array($theme, ['default', 'organic', 'trend'], true)) {
			$patterns = [
				'benefits' => ['Mağaza avantajları', '~^(\h*)<section class="nx-footer-benefits"[^\r\n]*\R.*?^\1</section>(?:\R|$)~ms'],
				'features' => ['Öne çıkan bannerlar', '~^\h*(?:\{if [^\r\n]*?)?\{include file=\'\./partials/ms-featured\.tpl\'\}(?:\{/if\})?\h*(?:\R|$)~m'],
				'categories' => ['Kategoriler', '~^\h*\{include file=\'\./partials/ms-categories\.tpl\'\}\h*(?:\R|$)~m'],
			];
			foreach ([
				'products' => ['Ürünler', '\$themeOptions\.show_products'],
				'promo' => ['Kampanya sliderı', '\$hooks\.home_promo_slider'],
				'deals' => ['Fırsatlar', '\$themeOptions\.show_deals'],
				'modules' => ['Ana sayfa altı modülleri', '\$hooks\.home_bottom'],
			] as $id => [$label, $condition]) {
				$patterns[$id] = [$label, '~^(\h*)\{if ' . $condition . '[^\r\n]*\R.*?^\1\{/if\}(?:\R|$)~ms'];
			}
			foreach ($patterns as $id => [$label, $pattern]) {
				$count = preg_match_all($pattern, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
				if ($count > 1) {
					throw new RuntimeException('Bu temada aynı ana sayfa bölümü birden fazla kez bulundu.');
				}
				if ($count === 1) {
					$blocks[] = self::block($id, $label, $matches[0][0]);
				}
			}
		}

		usort($blocks, static function (array $a, array $b): int {
			return $a['offset'] <=> $b['offset'];
		});
		$end = 0;
		$ids = [];
		foreach ($blocks as $block) {
			if ($block['offset'] < $end || isset($ids[$block['id']])) {
				throw new RuntimeException('Ana sayfa bölümleri iç içe geçiyor veya aynı kimliği kullanıyor.');
			}
			$end = $block['offset'] + $block['length'];
			$ids[$block['id']] = true;
		}
		if (count($ids) - (int) isset($ids[self::BANNER]) < 2) {
			throw new RuntimeException('Bu şablonda en az iki düzenlenebilir ana sayfa bölümü tanımlanmalı.');
		}
		if (!isset($ids[self::BANNER])) {
			$blocks[] = ['id' => self::BANNER, 'label' => 'Özel banner', 'offset' => $end, 'length' => 0, 'source' => ''];
		}
		return ['blocks' => $blocks, 'banner' => $banner, 'marked' => $custom !== []];
	}

	private static function block(string $id, string $label, array $match): array
	{
		return ['id' => $id, 'label' => $label, 'offset' => $match[1], 'length' => strlen($match[0]), 'source' => $match[0]];
	}

	private static function banner($input): array
	{
		$result = [];
		foreach (['image', 'link', 'alt'] as $key) {
			$value = is_array($input) ? ($input[$key] ?? '') : '';
			$result[$key] = is_string($value) ? trim($value) : '';
		}
		foreach (['image', 'link'] as $key) {
			$url = $result[$key];
			if ($url !== '' && (strlen($url) > 2048 || preg_match('/[\\\\\x00-\x20\x7f]/', $url)
				|| !preg_match('~^(?:https?://[^/]+|/(?!/)|img/)~i', $url))) {
				throw new RuntimeException('Banner için HTTP(S) adresi veya mağazaya ait bir yol girin.');
			}
		}
		$result['alt'] = mb_substr($result['alt'], 0, 180, 'UTF-8');
		return $result;
	}

	private static function bannerSource(array $banner, string $newline): string
	{
		if ($banner['image'] === '') {
			return '';
		}
		$escape = static function (string $value): string {
			return str_replace(['{', '}'], ['&#123;', '&#125;'], htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
		};
		$url = static function (string $value) use ($escape): string {
			return (strpos($value, 'img/') === 0 ? '{$domain|escape}' : '') . $escape($value);
		};
		$image = '<img src="' . $url($banner['image']) . '" alt="' . $escape($banner['alt']) . '" loading="lazy" style="display:block;width:100%;height:auto">';
		if ($banner['link'] !== '') {
			$image = '<a href="' . $url($banner['link']) . '">' . $image . '</a>';
		}
		return implode($newline, [
			"\t\t{* theme-edit:start " . self::BANNER . ' | Özel banner *}',
			"\t\t{* theme-edit:banner " . base64_encode(json_encode($banner, JSON_INVALID_UTF8_SUBSTITUTE)) . ' *}',
			"\t\t" . '<section class="theme-edit-banner" style="margin-block:1.5rem">' . $image . '</section>',
			"\t\t{* theme-edit:end " . self::BANNER . ' *}',
			'',
		]);
	}

	public static function rewrite(string $source, array $layout, array $order, $bannerInput): string
	{
		$blocks = array_column($layout['blocks'], null, 'id');
		$order = array_values($order);
		foreach ($order as $id) {
			if (!is_string($id)) {
				throw new RuntimeException('Bölüm sırası okunamadı.');
			}
		}
		$expected = array_keys($blocks);
		$submitted = $order;
		sort($expected);
		sort($submitted);
		if ($expected !== $submitted) {
			throw new RuntimeException('Bölüm listesi değişti. Düzenleyiciyi yeniden açın.');
		}
		$banner = self::banner($bannerInput);
		if ($order === array_keys($blocks) && $banner === $layout['banner']) {
			return $source;
		}
		$newline = strpos($source, "\r\n") === false ? "\n" : "\r\n";
		$blocks[self::BANNER]['source'] = self::bannerSource($banner, $newline);
		$cursor = 0;
		$result = '';
		foreach ($layout['blocks'] as $index => $slot) {
			$result .= substr($source, $cursor, $slot['offset'] - $cursor) . $blocks[$order[$index]]['source'];
			$cursor = $slot['offset'] + $slot['length'];
		}
		$result .= substr($source, $cursor);

		// These shipped theme variables are shared across sortable sections.
		if (!$layout['marked']) {
			$pattern = '~^\h*\{assign var=(?:msGridProducts|msGridMore|trendNewProducts) [^\r\n]+\}\h*\R~m';
			preg_match_all($pattern, $result, $assignments);
			$result = implode('', $assignments[0]) . preg_replace($pattern, '', $result);
		}
		if (strpos($result, self::PUBLISHED) === false) {
			$result = self::PUBLISHED . $newline . $result;
		}
		return $result;
	}
}
