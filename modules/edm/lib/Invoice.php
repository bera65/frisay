<?php

namespace Edm;

final class Invoice
{
	private const NS = [
		'cbc' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2',
		'cac' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2',
		'ext' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2',
	];

	public static function buyer(array $order): array
	{
		return [
			'tax_id' => trim((string) ($order['tax_number'] ?? '')),
			'name' => trim((string) (($order['company_name'] ?? '') ?: ($order['customer_name'] ?? ''))),
			'tax_office' => trim((string) ($order['tax_office'] ?? '')),
			'address' => trim((string) ($order['address_text'] ?? '')),
			'city' => trim((string) ($order['address_city'] ?? '')),
			'district' => trim((string) ($order['address_district'] ?? '')),
			'email' => trim((string) ($order['customer_email'] ?? '')),
		];
	}

	public static function validateParty(array $party, string $label): void
	{
		if (!preg_match('/^(?:[0-9]{10}|[0-9]{11})$/D', $party['tax_id'] ?? '')
			|| empty($party['name']) || empty($party['address']) || empty($party['city']) || empty($party['district'])
			|| (strlen($party['tax_id']) === 10 && empty($party['tax_office']))) {
			throw new \RuntimeException($label . ' için VKN/TCKN, ad veya unvan, adres, il, ilçe ve şirketlerde vergi dairesi gerekli.');
		}
		if (strlen($party['tax_id']) === 11 && !preg_match('/\S\s+\S/u', $party['name'])) {
			throw new \RuntimeException($label . ' için ad ve soyad gerekli.');
		}
	}

	public static function lines(array $order, string $serviceVat): array
	{
		$lines = [];
		foreach ($order['items'] ?? [] as $item) {
			$qty = (float) ($item['qty'] ?? 0);
			$rate = $item['vat'] ?? null;
			$gross = (int) round((float) ($item['total'] ?? 0) * 100);
			if ($qty <= 0 || !is_numeric($rate) || (float) $rate <= 0 || (float) $rate > 100 || $gross < 0) {
				throw new \RuntimeException('Siparişte eksik miktar, tutar veya desteklenmeyen KDV bilgisi var.');
			}
			$lines[] = [
				'name' => (string) $item['product_name'] . (!empty($item['variation_label']) ? ' – ' . $item['variation_label'] : ''),
				'qty' => $qty, 'gross' => $gross, 'rate' => (float) $rate,
				'unit' => ($item['sale_unit'] ?? '') === 'm2' ? 'MTK' : 'NIU',
			];
		}
		$subtotal = array_sum(array_column($lines, 'gross'));
		$shipping = (int) round((float) ($order['shipping'] ?? 0) * 100);
		$gift = (int) round((float) ($order['gift_wrap_fee'] ?? 0) * 100);
		$total = (int) round((float) ($order['total'] ?? 0) * 100);
		$discount = 0;
		foreach (['coupon_discount', 'promotion_discount', 'payment_discount', 'manual_discount'] as $key) {
			$discount += (int) round((float) ($order[$key] ?? 0) * 100);
		}
		$effectiveDiscount = $subtotal + $shipping + $gift - $total;
		if ($lines === [] || $total <= 0 || $shipping < 0 || $gift < 0 || $effectiveDiscount < 0
			|| $effectiveDiscount > $subtotal || abs($effectiveDiscount - min($discount, $subtotal)) > 1) {
			throw new \RuntimeException('Fatura kalemleri ve indirimler sipariş toplamıyla uyuşmuyor.');
		}
		$remainingBase = $subtotal;
		$remainingDiscount = $effectiveDiscount;
		foreach ($lines as &$line) {
			$gross = $line['gross'];
			$share = $remainingBase > 0 ? (int) round($remainingDiscount * ($gross / $remainingBase)) : 0;
			$line['gross'] -= $share;
			$remainingBase -= $gross;
			$remainingDiscount -= $share;
		}
		unset($line);

		foreach (['Kargo' => $shipping, 'Hediye paketi' => $gift] as $name => $gross) {
			if ($gross > 0) {
				if (!is_numeric($serviceVat) || (float) $serviceVat <= 0 || (float) $serviceVat > 100) {
					throw new \RuntimeException('Kargo ve hediye paketi için EDM ayarlarında hizmet KDV oranı gerekli.');
				}
				$lines[] = ['name' => $name, 'qty' => 1, 'gross' => $gross, 'rate' => (float) $serviceVat, 'unit' => 'NIU'];
			}
		}
		return $lines;
	}

	public static function xml(string $uuid, string $reference, array $seller, array $buyer, array $lines, bool $archive = false): string
	{
		$doc = new \DOMDocument('1.0', 'UTF-8');
		$root = $doc->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:Invoice-2', 'Invoice');
		$doc->appendChild($root);
		foreach (self::NS as $prefix => $uri) {
			$root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:' . $prefix, $uri);
		}
		self::add(self::add(self::add($root, 'ext:UBLExtensions'), 'ext:UBLExtension'), 'ext:ExtensionContent');
		foreach ([
			'UBLVersionID' => '2.1', 'CustomizationID' => 'TR1.2', 'ProfileID' => $archive ? 'EARSIVFATURA' : 'TEMELFATURA',
			'ID' => 'ABC2009123456789', 'CopyIndicator' => 'false', 'UUID' => $uuid,
			'IssueDate' => date('Y-m-d'), 'IssueTime' => date('H:i:s'), 'InvoiceTypeCode' => 'SATIS',
			'Note' => 'Sipariş ' . $reference, 'DocumentCurrencyCode' => 'TRY', 'LineCountNumeric' => (string) count($lines),
		] as $tag => $text) {
			self::add($root, 'cbc:' . $tag, $text);
		}
		self::party($root, 'AccountingSupplierParty', $seller);
		self::party($root, 'AccountingCustomerParty', $buyer);
		$groups = [];
		$netTotal = 0;
		$grossTotal = 0;
		foreach ($lines as &$line) {
			$line['net'] = (int) round($line['gross'] / (1 + $line['rate'] / 100));
			$line['tax'] = $line['gross'] - $line['net'];
			$key = (string) $line['rate'];
			$groups[$key]['net'] = ($groups[$key]['net'] ?? 0) + $line['net'];
			$groups[$key]['tax'] = ($groups[$key]['tax'] ?? 0) + $line['tax'];
			$netTotal += $line['net'];
			$grossTotal += $line['gross'];
		}
		unset($line);
		self::tax($root, $groups);
		$amounts = self::add($root, 'cac:LegalMonetaryTotal');
		foreach (['LineExtensionAmount' => $netTotal, 'TaxExclusiveAmount' => $netTotal, 'TaxInclusiveAmount' => $grossTotal, 'PayableAmount' => $grossTotal] as $name => $cents) {
			self::money($amounts, $name, $cents);
		}
		foreach ($lines as $index => $line) {
			$node = self::add($root, 'cac:InvoiceLine');
			self::add($node, 'cbc:ID', (string) ($index + 1));
			self::add($node, 'cbc:InvoicedQuantity', number_format($line['qty'], 3, '.', ''))->setAttribute('unitCode', $line['unit']);
			self::money($node, 'LineExtensionAmount', $line['net']);
			self::tax($node, [(string) $line['rate'] => $line]);
			self::add(self::add($node, 'cac:Item'), 'cbc:Name', $line['name']);
			self::add(self::add($node, 'cac:Price'), 'cbc:PriceAmount', number_format($line['net'] / 100 / $line['qty'], 8, '.', ''))
				->setAttribute('currencyID', 'TRY');
		}
		return (string) $doc->saveXML();
	}

	private static function party(\DOMElement $root, string $tag, array $data): void
	{
		$node = self::add(self::add($root, 'cac:' . $tag), 'cac:Party');
		$person = strlen($data['tax_id']) === 11;
		self::add(self::add($node, 'cac:PartyIdentification'), 'cbc:ID', $data['tax_id'])->setAttribute('schemeID', $person ? 'TCKN' : 'VKN');
		self::add(self::add($node, 'cac:PartyName'), 'cbc:Name', $data['name']);
		$address = self::add($node, 'cac:PostalAddress');
		self::add($address, 'cbc:StreetName', $data['address']);
		self::add($address, 'cbc:CitySubdivisionName', $data['district']);
		self::add($address, 'cbc:CityName', $data['city']);
		$country = self::add($address, 'cac:Country');
		self::add($country, 'cbc:IdentificationCode', 'TR');
		self::add($country, 'cbc:Name', 'Türkiye');
		if (!empty($data['tax_office'])) {
			self::add(self::add(self::add($node, 'cac:PartyTaxScheme'), 'cac:TaxScheme'), 'cbc:Name', $data['tax_office']);
		}
		if (!empty($data['email'])) {
			self::add(self::add($node, 'cac:Contact'), 'cbc:ElectronicMail', $data['email']);
		}
		if ($person) {
			$name = preg_split('/\s+/u', $data['name']);
			$last = array_pop($name);
			$contact = self::add($node, 'cac:Person');
			self::add($contact, 'cbc:FirstName', implode(' ', $name));
			self::add($contact, 'cbc:FamilyName', $last);
		}
	}

	private static function tax(\DOMElement $root, array $groups): void
	{
		$tax = self::add($root, 'cac:TaxTotal');
		self::money($tax, 'TaxAmount', array_sum(array_column($groups, 'tax')));
		foreach ($groups as $rate => $amounts) {
			$subtotal = self::add($tax, 'cac:TaxSubtotal');
			self::money($subtotal, 'TaxableAmount', $amounts['net']);
			self::money($subtotal, 'TaxAmount', $amounts['tax']);
			self::add($subtotal, 'cbc:Percent', (string) $rate);
			$scheme = self::add(self::add($subtotal, 'cac:TaxCategory'), 'cac:TaxScheme');
			self::add($scheme, 'cbc:Name', 'KDV');
			self::add($scheme, 'cbc:TaxTypeCode', '0015');
		}
	}

	private static function money(\DOMElement $root, string $name, int $cents): void
	{
		self::add($root, 'cbc:' . $name, number_format($cents / 100, 2, '.', ''))->setAttribute('currencyID', 'TRY');
	}

	private static function add(\DOMElement $parent, string $tag, string $text = ''): \DOMElement
	{
		$doc = $parent->ownerDocument;
		$node = $doc->createElementNS(self::NS[explode(':', $tag)[0]], $tag);
		if ($text !== '') {
			$node->appendChild($doc->createTextNode($text));
		}
		$parent->appendChild($node);
		return $node;
	}
}