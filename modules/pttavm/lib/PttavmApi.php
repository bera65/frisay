<?php

namespace Pttavm;

/**
 * PttAVM entegrasyon API.
 * Base: https://integration-api.pttavm.com/api/v1
 * Kimlik: Api-Key + Access-Token (panelden alınan değerler).
 */
class PttavmApi
{
	private $apiKey;
	private $accessToken;
	private $baseUri = 'https://integration-api.pttavm.com/api/v1/';
	/** @var string */
	private $lastError = '';

	public function __construct(string $apiKey, string $accessToken)
	{
		$this->apiKey = self::cleanCredential($apiKey);
		$this->accessToken = self::cleanCredential($accessToken);
	}

	private static function cleanCredential(string $value): string
	{
		$value = trim($value);
		$value = preg_replace('/^[\x{FEFF}\x{200B}]+/u', '', $value) ?? $value;
		$value = str_replace(["\r", "\n", "\t"], '', $value);
		$value = trim($value);
		$value = preg_replace('/^Bearer\s+/i', '', $value) ?? $value;
		if ($value !== '' && preg_match('/^•+$/u', $value)) {
			return '';
		}
		return $value;
	}

	public function isConfigured(): bool
	{
		return $this->apiKey !== '' && $this->accessToken !== '';
	}

	public function lastError(): string
	{
		return $this->lastError;
	}

	/**
	 * @param array<string, mixed>|null $result
	 */
	public static function isApiError($result): bool
	{
		if (!is_array($result)) {
			return true;
		}
		if (array_key_exists('ok', $result) && $result['ok'] === false) {
			return true;
		}
		if (array_key_exists('success', $result) && $result['success'] === false) {
			return true;
		}
		return false;
	}

	/**
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>|null
	 */
	public function request(string $method, string $endpoint, array $data = [], bool $jsonContentType = true): ?array
	{
		$this->lastError = '';
		if (!$this->isConfigured()) {
			$this->lastError = 'PttAVM API Key veya Access Token eksik';
			return ['ok' => false, 'success' => false, 'message' => $this->lastError];
		}
		if (!function_exists('curl_init')) {
			$this->lastError = 'cURL eklentisi yok';
			return ['ok' => false, 'success' => false, 'message' => $this->lastError];
		}

		$url = $this->baseUri . ltrim($endpoint, '/');
		$method = strtoupper($method);
		$headers = [
			'Api-Key: ' . $this->apiKey,
			'Access-Token: ' . $this->accessToken,
			'X-Correlation-Id: ' . self::correlationId(),
			'Accept: application/json',
		];
		if ($jsonContentType) {
			$headers[] = 'Content-Type: application/json';
		}

		$ch = curl_init();
		if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
		} elseif ($method === 'GET' && $data !== []) {
			$url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($data);
		}

		curl_setopt_array($ch, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_HTTPHEADER => $headers,
			CURLOPT_TIMEOUT => 120,
			CURLOPT_ENCODING => '',
		]);

		$response = curl_exec($ch);
		$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$error = curl_error($ch);
		curl_close($ch);

		$decoded = json_decode((string) $response, true);
		if ($httpCode >= 200 && $httpCode < 300) {
			if (is_array($decoded) && self::isList($decoded)) {
				return ['ok' => true, 'success' => true, 'items' => $decoded, 'httpStatus' => $httpCode];
			}
			if (!is_array($decoded)) {
				return ['ok' => true, 'success' => true, 'httpStatus' => $httpCode, 'raw' => (string) $response];
			}
			if (isset($decoded['success']) && $decoded['success'] === false) {
				$message = self::describeFailure($method, $url, $httpCode, is_string($response) ? $response : '', $decoded);
				$this->lastError = $message;
				$decoded['ok'] = false;
				$decoded['message'] = $message;
				return $decoded;
			}
			if (!array_key_exists('ok', $decoded)) {
				$decoded['ok'] = true;
			}
			return $decoded;
		}

		$message = self::describeFailure(
			$method,
			$url,
			$httpCode,
			is_string($response) ? $response : '',
			is_array($decoded) ? $decoded : null,
			$error
		);
		$this->lastError = $message;
		return [
			'ok' => false,
			'success' => false,
			'httpCode' => $httpCode,
			'message' => $message,
			'body' => is_array($decoded) ? $decoded : (string) $response,
		];
	}

	/**
	 * @param list<string> $barcodes
	 * @return array<string, mixed>|null
	 */
	public function productsByBarcodes(array $barcodes): ?array
	{
		$clean = [];
		foreach ($barcodes as $barcode) {
			$barcode = trim((string) $barcode);
			if ($barcode !== '') {
				$clean[] = $barcode;
			}
		}
		if ($clean === []) {
			return ['ok' => false, 'success' => false, 'message' => 'Barkod boş'];
		}
		return $this->request('POST', 'products/get-by-barcodes', ['barcodes' => array_values($clean)]);
	}

	/**
	 * @param array<int, array<string, mixed>> $items
	 * @return array<string, mixed>|null
	 */
	public function updateStockPrices(array $items): ?array
	{
		if ($items === []) {
			return ['ok' => false, 'success' => false, 'message' => 'Boş ürün listesi gönderilemez'];
		}
		if (count($items) > 1000) {
			return ['ok' => false, 'success' => false, 'message' => 'Tek istekte en fazla 1000 ürün gönderilebilir'];
		}
		return $this->request('POST', 'products/stock-prices', ['items' => array_values($items)]);
	}

	/**
	 * Tarih aralığı en fazla 40 gün.
	 *
	 * @return array<string, mixed>|null
	 */
	public function searchOrders(string $startDate, string $endDate, bool $activeOnly = false): ?array
	{
		return $this->request('GET', 'orders/search', [
			'startDate' => $startDate,
			'endDate' => $endDate,
			'isActiveOrders' => $activeOnly ? 'true' : 'false',
		]);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function orderDetail(string $orderId): ?array
	{
		$orderId = trim($orderId);
		if ($orderId === '') {
			return ['ok' => false, 'success' => false, 'message' => 'Sipariş numarası boş'];
		}
		return $this->request('GET', 'orders/' . rawurlencode($orderId));
	}

	/**
	 * @param array<string, mixed> $decoded
	 */
	private static function errorMessage(array $decoded, string $fallback): string
	{
		if (!empty($decoded['message']) && is_string($decoded['message'])) {
			return $decoded['message'];
		}
		if (!empty($decoded['errorMessage']) && is_string($decoded['errorMessage'])) {
			return $decoded['errorMessage'];
		}
		$error = $decoded['error'] ?? null;
		if (is_array($error)) {
			$msg = (string) ($error['error_message'] ?? $error['errorMessage'] ?? $error['message'] ?? '');
			if ($msg !== '') {
				return $msg;
			}
		}
		if (is_string($error) && $error !== '') {
			return $error;
		}
		return $fallback;
	}

	/**
	 * @param array<mixed> $value
	 */
	private static function isList(array $value): bool
	{
		if ($value === []) {
			return true;
		}
		return array_keys($value) === range(0, count($value) - 1);
	}

	/**
	 * @param array<string, mixed>|null $decoded
	 */
	private static function describeFailure(
		string $method,
		string $url,
		int $httpCode,
		string $raw,
		?array $decoded,
		string $curlError = ''
	): string {
		$parts = [];
		if ($curlError !== '') {
			$parts[] = $curlError;
		}
		$parts[] = 'HTTP ' . $httpCode;
		if (is_array($decoded)) {
			$apiMsg = self::errorMessage($decoded, '');
			if ($apiMsg === '' && !empty($decoded['title']) && is_string($decoded['title'])) {
				$apiMsg = $decoded['title'];
			}
			if ($apiMsg !== '') {
				$parts[] = $apiMsg;
			}
		}
		$snippet = self::bodySnippet($raw);
		$joined = implode(' · ', $parts);
		if ($snippet !== '' && stripos($joined, $snippet) === false) {
			$joined .= ' · ' . $snippet;
		}
		return $joined . ' · ' . $method . ' ' . $url;
	}

	private static function bodySnippet(string $raw): string
	{
		$text = trim(html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		$text = preg_replace('/\s+/u', ' ', $text) ?? $text;
		if ($text === '') {
			return '';
		}
		if (mb_strlen($text) > 280) {
			$text = mb_substr($text, 0, 280) . '…';
		}
		return $text;
	}


	private static function correlationId(): string
	{
		$bytes = random_bytes(16);
		$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
		$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
		$hex = bin2hex($bytes);
		return substr($hex, 0, 8) . '-'
			. substr($hex, 8, 4) . '-'
			. substr($hex, 12, 4) . '-'
			. substr($hex, 16, 4) . '-'
			. substr($hex, 20, 12);
	}
}
