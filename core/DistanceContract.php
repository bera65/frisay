<?php

/**
 * Mesafeli satış sözleşmesi. Metin CMS slug `mesafeli-satis` içindedir.
 * Siparişe göre değişen yerler {musteri_adi} biçiminde yazılır.
 */
class DistanceContract
{
	public static function render(?array $order = null): string
	{
		return self::apply(self::sourceHtml(), $order);
	}

	public static function download(array $order): void
	{
		$html = self::render($order);
		$ref = preg_replace('/[^A-Za-z0-9_-]+/', '', (string) ($order['reference'] ?? 'siparis'));
		if (!is_string($ref) || $ref === '') {
			$ref = 'siparis';
		}

		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		$safeRef = htmlspecialchars($ref, ENT_QUOTES, 'UTF-8');
		header('Content-Type: text/html; charset=UTF-8');
		echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mesafeli Satış Sözleşmesi '
			. $safeRef
			. '</title><style>body{font-family:Arial,sans-serif;max-width:760px;margin:24px auto;padding:0 16px;color:#1a1a1a;line-height:1.5}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #ddd;padding:6px 4px;text-align:left}.print-bar{display:flex;justify-content:flex-end;margin:0 0 16px}.print-bar button{height:40px;padding:0 16px;border:0;border-radius:8px;background:#17345f;color:#fff;font:inherit;font-weight:700;cursor:pointer}@media print{.print-bar{display:none}body{margin:0}}</style></head><body><div class="print-bar"><button type="button" onclick="window.print()">Yazdır</button></div>'
			. $html
			. '</body></html>';
		exit;
	}

	public static function editUrl(): string
	{
		$idCms = (int) DB::getValue(
			'SELECT id_cms FROM cms_lang WHERE slug = ? LIMIT 1',
			['mesafeli-satis']
		);

		if ($idCms <= 0 || !class_exists('Admin', false)) {
			return '';
		}

		return Admin::url('cms-edit?id=' . $idCms);
	}

	private static function sourceHtml(): string
	{
		if (class_exists('Cms', false)) {
			Cms::ensureSchema();
		}

		$page = class_exists('Cms', false) ? Cms::getBySlug('mesafeli-satis') : null;
		$html = trim((string) ($page['content'] ?? ''));

		$generated = strpos($html, '<h2>2. Alıcı</h2>') !== false
			&& strpos($html, '{musteri_adi}') !== false
			&& strpos($html, '<!--siparis-->') === false;

		if ($html === '' || strpos($html, '{$') !== false || $generated) {
			$html = self::defaultHtml();
			DB::execute(
				'UPDATE cms_lang SET content = ? WHERE slug = ?',
				[$html, 'mesafeli-satis']
			);
		}

		return $html;
	}

	/** @param array<string, mixed>|null $order */
	private static function apply(string $html, ?array $order): string
	{
		if ($order === null) {
			$html = preg_replace('/<!--siparis-->.*?<!--\/siparis-->/s', '', $html) ?? $html;
		}

		$map = self::tokens($order);

		$rendered = preg_replace_callback('/\{([a-z0-9_]+)\}/', static function (array $match) use ($map): string {
			$key = $match[1];

			if (!array_key_exists($key, $map)) {
				return $match[0];
			}

			return $map[$key];
		}, $html);

		return is_string($rendered) ? $rendered : $html;
	}

	/** @param array<string, mixed>|null $order
	 *  @return array<string, string>
	 */
	private static function tokens(?array $order): array
	{
		$blank = '—';
		$siteName = trim((string) Settings::get('SITE_NAME')) ?: 'Mağaza';
		$shop = [
			'magaza_adi' => self::plain($siteName),
			'magaza_eposta' => self::plain((string) Settings::get('CONTACT_EMAIL'), $blank),
			'magaza_telefon' => self::plain((string) (Settings::get('CONTACT_PHONE') ?: Settings::get('CONTACT_PHONE_TEL')), $blank),
			'magaza_adres' => self::plain((string) Settings::get('CONTACT_ADDRESS'), $blank),
			'magaza_sehir' => self::plain((string) Settings::get('CONTACT_CITY'), $blank),
			'magaza_ulke' => self::plain((string) Settings::get('CONTACT_COUNTRY'), $blank),
			'site_url' => self::plain(self::siteUrl()),
		];

		if ($order === null) {
			foreach (self::orderTokenKeys() as $key) {
				$shop[$key] = '';
			}

			return $shop;
		}

		$city = trim((string) ($order['address_city'] ?? ''));
		$district = trim((string) ($order['address_district'] ?? ''));
		$street = trim((string) ($order['address_text'] ?? ''));
		$address = trim($city . ($city !== '' && $district !== '' ? ' / ' : '') . $district);
		if ($street !== '') {
			$address = trim($address . "\n" . $street);
		}

		$company = trim((string) ($order['company_name'] ?? ''));
		$buyer = trim((string) ($order['customer_name'] ?? ''));
		$discount = (float) ($order['coupon_discount'] ?? 0)
			+ (float) ($order['promotion_discount'] ?? 0)
			+ (float) ($order['payment_discount'] ?? 0)
			+ (float) ($order['manual_discount'] ?? 0);

		$shop['siparis_no'] = self::plain((string) ($order['reference'] ?? ''), $blank);
		$shop['siparis_tarihi'] = self::plain((string) ($order['date_formatted'] ?? ''), $blank);
		$shop['musteri_adi'] = self::plain($buyer, $blank);
		$shop['musteri_eposta'] = self::plain((string) ($order['customer_email'] ?? ''), $blank);
		$shop['musteri_telefon'] = self::plain((string) ($order['customer_phone'] ?? ''), $blank);
		$shop['musteri_adres'] = self::plain($address, $blank);
		$shop['fatura_unvan'] = self::plain($company !== '' ? $company : $buyer, $blank);
		$shop['vergi_dairesi'] = self::plain((string) ($order['tax_office'] ?? ''), $blank);
		$shop['vergi_no'] = self::plain((string) ($order['tax_number'] ?? ''), $blank);
		$shop['odeme_yontemi'] = self::plain((string) ($order['payment_label'] ?? ''), $blank);
		$shop['ara_toplam'] = self::plain((string) ($order['subtotal_formatted'] ?? ''), $blank);
		$shop['indirim'] = self::plain(Tools::displayPrice($discount));
		$shop['kargo_ucreti'] = self::plain((string) ($order['shipping_formatted'] ?? ''), $blank);
		$shop['toplam'] = self::plain((string) ($order['total_formatted'] ?? ''), $blank);
		$shop['kargo_firmasi'] = self::plain((string) ($order['cargo_company'] ?? ''), $blank);
		$shop['takip_no'] = self::plain((string) ($order['tracking_number'] ?? ''), $blank);
		$shop['urunler'] = self::productTable(is_array($order['items'] ?? null) ? $order['items'] : []);

		return $shop;
	}

	/** @return string[] */
	private static function orderTokenKeys(): array
	{
		return [
			'siparis_no',
			'siparis_tarihi',
			'musteri_adi',
			'musteri_eposta',
			'musteri_telefon',
			'musteri_adres',
			'fatura_unvan',
			'vergi_dairesi',
			'vergi_no',
			'odeme_yontemi',
			'ara_toplam',
			'indirim',
			'kargo_ucreti',
			'toplam',
			'kargo_firmasi',
			'takip_no',
			'urunler',
		];
	}

	/** @param array<int, array<string, mixed>> $items */
	private static function productTable(array $items): string
	{
		if ($items === []) {
			return '—';
		}

		$rows = '';

		foreach ($items as $item) {
			$name = trim((string) ($item['product_name'] ?? ''));
			$variation = trim((string) ($item['variation_label'] ?? ''));
			if ($variation !== '') {
				$name .= ' (' . $variation . ')';
			}
			$qty = trim((string) ($item['qty_label'] ?? ''));
			if ($qty === '') {
				$qty = (string) ($item['qty'] ?? '');
			}
			$total = (string) ($item['total_formatted'] ?? '');
			$rows .= '<tr><td>' . self::plain($name) . '</td><td>' . self::plain($qty) . '</td><td>' . self::plain($total) . '</td></tr>';
		}

		return '<table><thead><tr><th>Ürün</th><th>Adet</th><th>Tutar</th></tr></thead><tbody>' . $rows . '</tbody></table>';
	}

	private static function plain(string $value, string $fallback = ''): string
	{
		$value = trim($value);

		if ($value === '') {
			$value = $fallback;
		}

		return nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'), false);
	}

	private static function siteUrl(): string
	{
		global $domain;

		return rtrim((string) $domain, '/') . '/';
	}

	private static function defaultHtml(): string
	{
		return <<<'HTML'
<p>Bu sözleşme, 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği kapsamında düzenlenmiştir.</p>
<h2>1. Satıcı</h2>
<p>
<strong>Ünvan:</strong> {magaza_adi}<br>
<strong>Adres:</strong> {magaza_adres} {magaza_sehir} / {magaza_ulke}<br>
<strong>E-posta:</strong> {magaza_eposta}<br>
<strong>Telefon:</strong> {magaza_telefon}<br>
<strong>Site:</strong> {site_url}
</p>
<!--siparis-->
<h2>2. Alıcı</h2>
<p>
<strong>Ad soyad:</strong> {musteri_adi}<br>
<strong>E-posta:</strong> {musteri_eposta}<br>
<strong>Telefon:</strong> {musteri_telefon}<br>
<strong>Teslimat adresi:</strong> {musteri_adres}<br>
<strong>Fatura ünvanı:</strong> {fatura_unvan}<br>
<strong>Vergi dairesi / no:</strong> {vergi_dairesi} {vergi_no}
</p>
<h2>3. Sipariş</h2>
<p>
<strong>Sipariş no:</strong> {siparis_no}<br>
<strong>Tarih:</strong> {siparis_tarihi}<br>
<strong>Ödeme:</strong> {odeme_yontemi}<br>
<strong>Kargo:</strong> {kargo_firmasi} {takip_no}
</p>
<h2>4. Ürünler ve bedel</h2>
{urunler}
<p>
<strong>Ara toplam:</strong> {ara_toplam}<br>
<strong>İndirim:</strong> {indirim}<br>
<strong>Kargo:</strong> {kargo_ucreti}<br>
<strong>Toplam:</strong> {toplam}
</p>
<!--/siparis-->
<h2>5. Teslimat ve cayma</h2>
<p>Ürünlerin temel nitelikleri ve vergiler dahil satış bedeli yukarıdadır. Cayma hakkı, kanunda belirtilen istisnalar saklı kalmak üzere 14 gündür.</p>
HTML;
	}
}
