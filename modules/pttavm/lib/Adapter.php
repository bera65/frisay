<?php

namespace Pttavm;

final class Adapter
{
	private PttavmApi $api;


	public function __construct(array $credentials = [])
	{
		$this->api = new PttavmApi(
			(string) ($credentials['api_key'] ?? ''),
			(string) ($credentials['access_token'] ?? $credentials['api_secret'] ?? '')
		);
	}

	public function isConfigured(): bool
	{
		return $this->api->isConfigured();
	}

	public function lastError(): string
	{
		return $this->api->lastError();
	}

	public function fetchOrders(array $filters = []): array
	{
		if (!$this->isConfigured()) {
			return [];
		}

		$tz = new \DateTimeZone('Europe/Istanbul');
		$end = new \DateTimeImmutable('now', $tz);
		$start = $end->modify('-39 days');
		if (!empty($filters['date_from'])) {
			$parsed = self::istanbulDay((string) $filters['date_from'], $tz);
			if ($parsed !== null) {
				$start = $parsed;
			}
		}
		if (!empty($filters['date_to'])) {
			$parsed = self::istanbulDay((string) $filters['date_to'], $tz);
			if ($parsed !== null) {
				$end = $parsed->setTime(23, 59, 59);
			}
		}
		if ($end <= $start) {
			$end = $start->modify('+1 day');
		}

		$activeOnly = !empty($filters['active_only']);
		$out = [];
		$seen = [];
		$cursor = $start;
		while ($cursor < $end) {
			$winEnd = $cursor->modify('+39 days');
			if ($winEnd > $end) {
				$winEnd = $end;
			}
			$result = $this->api->searchOrders(
				$cursor->format('Y-m-d\TH:i:s'),
				$winEnd->format('Y-m-d\TH:i:s'),
				$activeOnly
			);
			if (!is_array($result) || PttavmApi::isApiError($result)) {
				if ($out === []) {
					$msg = $this->api->lastError();
					if ($msg === '' && is_array($result)) {
						$msg = (string) ($result['message'] ?? '');
					}
					throw new \RuntimeException($msg !== '' ? $msg : 'PttAVM sipariş listesi alınamadı');
				}
				break;
			}
			foreach (self::unwrapOrders($result) as $row) {
				$key = self::orderKey($row);
				if ($key !== '' && isset($seen[$key])) {
					continue;
				}
				if ($key !== '') {
					$seen[$key] = true;
				}
				$out[] = $row;
			}
			$cursor = $winEnd->modify('+1 second');
		}
		return $out;
	}

	public function fetchOrdersByNumber(string $orderNumber): array
	{
		$orderNumber = trim($orderNumber);
		if ($orderNumber === '' || !$this->isConfigured()) {
			return [];
		}
		$detail = $this->api->orderDetail($orderNumber);
		if (is_array($detail) && !PttavmApi::isApiError($detail)) {
			$rows = self::unwrapOrders($detail);
			if ($rows !== []) {
				return $rows;
			}
		}
		return [];
	}

	public function findRemoteProduct(string $code): ?array
	{
		$code = trim($code);
		if ($code === '' || !$this->isConfigured()) {
			return null;
		}
		$result = $this->api->productsByBarcodes([$code]);
		if (!is_array($result) || PttavmApi::isApiError($result)) {
			return null;
		}
		$node = self::productNode($result);
		if ($node === null) {
			return null;
		}
		$matched = self::normalizeProduct($node, $code);
		return $matched['barcode'] === $code ? $matched : null;
	}

	private static function productNode($result): ?array
	{
		if (!is_array($result)) {
			return null;
		}
		if (self::looksLikeProduct($result)) {
			return $result;
		}
		foreach (['items', 'products', 'data', 'product', 'result', 'content'] as $key) {
			if (!isset($result[$key]) || !is_array($result[$key])) {
				continue;
			}
			$val = $result[$key];
			if (isset($val[0]) && is_array($val[0]) && self::looksLikeProduct($val[0])) {
				return $val[0];
			}
			if (self::looksLikeProduct($val)) {
				return $val;
			}
		}
		return null;
	}

	private static function looksLikeProduct(array $node): bool
	{
		foreach (['barkod', 'Barkod', 'barcode', 'urunAdi', 'UrunAdi', 'KDVli', 'urunId'] as $key) {
			if (array_key_exists($key, $node) && $node[$key] !== null && $node[$key] !== '') {
				return true;
			}
		}
		return false;
	}

	private static function normalizeProduct(array $node, string $fallbackCode): array
	{
		$barcode = trim((string) ($node['barkod'] ?? $node['Barkod'] ?? $node['barcode'] ?? $fallbackCode));
		$title = trim((string) ($node['urunAdi'] ?? $node['UrunAdi'] ?? $node['name'] ?? ''));
		$price = 0.0;
		foreach (['KDVli', 'kdvli', 'priceWithVAT', 'priceWithVat'] as $key) {
			if (isset($node[$key]) && is_numeric($node[$key]) && (float) $node[$key] > 0) {
				$price = (float) $node[$key];
				break;
			}
		}
		$stock = 0;
		foreach (['miktar', 'Miktar', 'quantity', 'stok'] as $key) {
			if (isset($node[$key]) && is_numeric($node[$key])) {
				$stock = (int) $node[$key];
				break;
			}
		}
		$images = [];
		if (isset($node['resimListesi']) && is_array($node['resimListesi'])) {
			foreach ($node['resimListesi'] as $img) {
				if (is_array($img)) {
					$url = trim((string) ($img['url'] ?? $img['Url'] ?? ''));
					if ($url !== '') {
						$images[] = $url;
					}
				} elseif (is_string($img) && trim($img) !== '') {
					$images[] = trim($img);
				}
			}
		}
		foreach (['resim1Url', 'resim2Url', 'resim3Url'] as $key) {
			$url = trim((string) ($node[$key] ?? ''));
			if ($url !== '') {
				$images[] = $url;
			}
		}
		$vat = 20.0;
		foreach (['KDVOran', 'kdvOran', 'vatRate'] as $key) {
			if (isset($node[$key]) && is_numeric($node[$key])) {
				$vat = (float) $node[$key];
				break;
			}
		}
		return [
			'title' => $title,
			'barcode' => $barcode,
			'stockCode' => $barcode,
			'salePrice' => $price,
			'quantity' => $stock,
			'vatRate' => $vat,
			'description' => trim((string) ($node['uzunAciklama'] ?? $node['UzunAciklama'] ?? $node['Aciklama'] ?? '')),
			'brand' => trim((string) ($node['marka'] ?? $node['Marka'] ?? $node['brand'] ?? '')),
			'categoryName' => trim((string) ($node['kategori'] ?? $node['KategoriAdi'] ?? '')),
			'images' => $images,
			'externalId' => trim((string) ($node['urunId'] ?? $node['UrunId'] ?? $barcode)),
			'raw' => $node,
		];
	}

	public function updateStockPrice(string $sku, float $listPrice, float $salePrice, int $stock): bool
	{
		$sku = trim($sku);
		if (!$this->isConfigured() || $sku === '') {
			return false;
		}
		$item = [
			'barcode' => $sku,
			'quantity' => max(0, min(9999, $stock)),
		];
		if ($salePrice > 0) {
			$item['priceWithVAT'] = round($salePrice, 2);
		}
		$result = $this->api->updateStockPrices([$item]);
		return is_array($result) && !PttavmApi::isApiError($result) && !empty($result['success']);
	}

	private static function unwrapOrders(array $result): array
	{
		if (isset($result['items']) && is_array($result['items'])) {
			$out = [];
			foreach ($result['items'] as $row) {
				if (is_array($row)) {
					$out[] = $row;
				}
			}
			return $out;
		}
		if (isset($result['siparisNo']) || isset($result['SiparisNo']) || isset($result['siparisUrunler'])) {
			return [$result];
		}
		return [];
	}

	private static function orderKey(array $row): string
	{
		foreach (['siparisNo', 'SiparisNo', 'orderId', 'id'] as $k) {
			if (!empty($row[$k])) {
				return (string) $row[$k];
			}
		}
		return '';
	}

	private static function istanbulDay(string $value, \DateTimeZone $tz): ?\DateTimeImmutable
	{
		$value = trim($value);
		if ($value === '') {
			return null;
		}
		$dt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($value, 0, 10), $tz);
		return $dt instanceof \DateTimeImmutable ? $dt->setTime(0, 0, 0) : null;
	}

	public function updateStock(string $code, int $stock): bool
	{
		return $this->updateStockPrice($code, 0, 0, $stock);
	}

	public function fetchQuestions(array $filters = []): array
	{
		$page = max(1, (int) ($filters['page'] ?? 1));
		$result = $this->api->request('GET', 'product-questions/', ['page' => $page, 'pageSize' => 50]);
		if (PttavmApi::isApiError($result)) {
			return ['items' => [], 'error' => $this->lastError() ?: 'PttAVM soruları alınamadı.', 'totalPages' => 1];
		}
		return ['items' => $result['items'] ?? [], 'error' => '', 'totalPages' => min(200, (int) ($result['totalPages'] ?? 1))];
	}

	public function answerQuestion(string $id, string $text): bool
	{
		if (mb_strlen($text) < 5 || mb_strlen($text) > 2000) {
			return false;
		}
		$result = $this->api->request('POST', 'product-questions/' . rawurlencode($id) . '/answer', ['text' => $text]);
		return !PttavmApi::isApiError($result) && !empty($result['submitted']);
	}

}
