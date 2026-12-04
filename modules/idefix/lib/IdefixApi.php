<?php

namespace Idefix;

/**
 * İdefix satıcı ürün API (canlı).
 * Base: https://merchantapi.idefix.com
 * Kimlik: X-API-KEY = base64(ApiKey:ApiSecret), yollarda vendorId.
 */
class IdefixApi
{
	private $apiKey;
	private $apiSecret;
	private $vendorId;
	private $baseUri = 'https://merchantapi.idefix.com/';
	/** @var string */
	private $lastError = '';

	public function __construct(string $apiKey, string $apiSecret, string $vendorId)
	{
		$this->apiKey = self::cleanCredential($apiKey);
		$this->apiSecret = self::cleanCredential($apiSecret);
		$this->vendorId = self::cleanCredential($vendorId);
	}

	private static function cleanCredential(string $value): string
	{
		$value = trim($value);
		$value = preg_replace('/^[\x{FEFF}\x{200B}]+/u', '', $value) ?? $value;
		$value = str_replace(["\r", "\n", "\t"], '', $value);
		$value = trim($value);
		if ($value !== '' && preg_match('/^•+$/u', $value)) {
			return '';
		}
		return $value;
	}

	public function isConfigured(): bool
	{
		return $this->apiKey !== '' && $this->apiSecret !== '' && $this->vendorId !== '';
	}

	public function vendorId(): string
	{
		return $this->vendorId;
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
		$http = (int) ($result['_http'] ?? 0);
		if ($http >= 400) {
			return true;
		}
		if (array_key_exists('ok', $result) && $result['ok'] === false) {
			return true;
		}
		return false;
	}

	/**
	 * @param array<int, array<string, mixed>> $items
	 * @return array<string, mixed>|null
	 */
	public function inventoryUpload(array $items): ?array
	{
		return $this->request('POST', 'pim/catalog/' . rawurlencode($this->vendorId) . '/inventory-upload', [], [
			'items' => array_values($items),
		]);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function inventoryList(): ?array
	{
		return $this->request('GET', 'pim/catalog/' . rawurlencode($this->vendorId) . '/inventory/list');
	}

	/**
	 * @param array<string, scalar> $query
	 * @return array<string, mixed>|null
	 */
	public function shipmentList(array $query = []): ?array
	{
		return $this->request('GET', 'oms/' . rawurlencode($this->vendorId) . '/list', $query);
	}

	/**
	 * Ürün soruları listesi (PIM question/filter).
	 *
	 * @param array<string, scalar> $extra barcode, startDate, endDate (ms), sort
	 * @return array<string, mixed>|null
	 */
	public function questionFilter(int $page = 1, int $limit = 10, array $extra = []): ?array
	{
		$query = array_merge([
			'page' => max(1, $page),
			'limit' => max(1, min(50, $limit)),
			'sort' => 'newest',
		], $extra);
		return $this->request(
			'GET',
			'pim/vendor/' . rawurlencode($this->vendorId) . '/question/filter',
			$query
		);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function answerProductQuestion(string $questionId, string $answerBody): ?array
	{
		$questionId = trim($questionId);
		$answerBody = trim($answerBody);
		if ($questionId === '' || $answerBody === '') {
			$this->lastError = 'Soru ID ve cevap metni gerekli';
			return ['ok' => false, 'message' => $this->lastError, '_http' => 0];
		}
		return $this->request(
			'POST',
			'pim/vendor/' . rawurlencode($this->vendorId) . '/question/' . rawurlencode($questionId) . '/answer',
			[],
			['answer_body' => $answerBody]
		);
	}

	/**
	 * Sipariş soruları listesi.
	 *
	 * @param array<string, scalar> $extra orderNumber, startDate, endDate (ms), sort, status, shipmentId
	 * @return array<string, mixed>|null
	 */
	public function orderQuestionFilter(int $page = 1, int $limit = 10, array $extra = []): ?array
	{
		$query = array_merge([
			'page' => max(1, $page),
			'limit' => max(1, min(50, $limit)),
			'sort' => 'newest',
		], $extra);
		return $this->request(
			'GET',
			'pim/vendor/' . rawurlencode($this->vendorId) . '/order-question/filter',
			$query
		);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function answerOrderQuestion(string $questionId, string $answerBody, int $type = 1): ?array
	{
		$questionId = trim($questionId);
		$answerBody = trim($answerBody);
		if ($questionId === '' || $answerBody === '') {
			$this->lastError = 'Soru ID ve cevap metni gerekli';
			return ['ok' => false, 'message' => $this->lastError, '_http' => 0];
		}
		return $this->request(
			'POST',
			'pim/vendor/' . rawurlencode($this->vendorId) . '/order-question/' . rawurlencode($questionId) . '/answer',
			[],
			[
				'answer_body' => $answerBody,
				'type' => $type,
			]
		);
	}

	/**
	 * @param array<string, scalar> $query
	 * @param array<string, mixed>|null $body
	 * @return array<string, mixed>|null
	 */
	public function request(string $method, string $path, array $query = [], ?array $body = null): ?array
	{
		$this->lastError = '';
		if (!$this->isConfigured()) {
			$this->lastError = 'İdefix API Key, Secret veya Satıcı ID eksik';
			return ['ok' => false, 'message' => $this->lastError, '_http' => 0];
		}
		if (!function_exists('curl_init')) {
			$this->lastError = 'cURL eklentisi yok';
			return ['ok' => false, 'message' => $this->lastError, '_http' => 0];
		}

		$url = $this->baseUri . ltrim($path, '/');
		if ($query !== []) {
			$url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
		}

		$token = base64_encode($this->apiKey . ':' . $this->apiSecret);
		$headers = [
			'Accept: application/json',
			'X-API-KEY: ' . $token,
		];
		$payload = null;
		if ($body !== null) {
			$payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			if (!is_string($payload)) {
				$this->lastError = 'İstek gövdesi oluşturulamadı';
				return ['ok' => false, 'message' => $this->lastError, '_http' => 0];
			}
			$headers[] = 'Content-Type: application/json';
		}

		$ch = curl_init($url);
		if ($ch === false) {
			$this->lastError = 'İdefix isteği başlatılamadı';
			return ['ok' => false, 'message' => $this->lastError, '_http' => 0];
		}
		$opts = [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CUSTOMREQUEST => strtoupper($method),
			CURLOPT_HTTPHEADER => $headers,
			CURLOPT_TIMEOUT => 60,
			CURLOPT_CONNECTTIMEOUT => 15,
		];
		if ($payload !== null) {
			$opts[CURLOPT_POSTFIELDS] = $payload;
		}
		curl_setopt_array($ch, $opts);
		$raw = curl_exec($ch);
		$errno = curl_errno($ch);
		$err = curl_error($ch);
		$http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($errno !== 0) {
			$this->lastError = 'İdefix bağlantı hatası: ' . ($err !== '' ? $err : ('curl ' . $errno));
			return ['ok' => false, 'message' => $this->lastError, '_http' => $http];
		}

		$text = is_string($raw) ? trim($raw) : '';
		$decoded = $text === '' ? [] : json_decode($text, true);
		if (!is_array($decoded)) {
			$snippet = function_exists('mb_substr') ? mb_substr($text, 0, 900) : substr($text, 0, 900);
			$this->lastError = 'İdefix yanıtı okunamadı (HTTP ' . $http . ')' . ($snippet !== '' ? (': ' . $snippet) : '');
			if ($http >= 400) {
			}
			return ['ok' => false, 'message' => $this->lastError, '_http' => $http, '_detail' => $snippet];
		}

		if (isset($decoded[0]) && !isset($decoded['message']) && !isset($decoded['products']) && !isset($decoded['items'])) {
			$decoded = ['items' => $decoded, '_list' => true];
		}
		$decoded['_http'] = $http;

		$tokenMessage = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
		if ($http === 401 || $tokenMessage === 'VENDOR_TOKEN_NOT_EXIST') {
			$this->lastError = 'İdefix yetkisi geçersiz. API Key, Secret ve Satıcı ID canlı ortam bilgileri olmalı.';
			$decoded['ok'] = false;
			$decoded['message'] = $this->lastError;
			return $decoded;
		}
		if ($http >= 400) {
			$this->lastError = self::describeError($decoded, $text, $http);
			$decoded['ok'] = false;
			$decoded['message'] = $this->lastError;
			$decoded['_detail'] = function_exists('mb_substr') ? mb_substr($text, 0, 2000) : substr($text, 0, 2000);
			return $decoded;
		}

		return $decoded;
	}

	/**
	 * @param array<string, mixed> $decoded
	 */
	private static function describeError(array $decoded, string $raw, int $http): string
	{
		$parts = [];
		self::collectMessages($decoded, $parts, 0);
		$clean = [];
		foreach ($parts as $part) {
			$part = trim($part);
			if ($part === '' || strcasecmp($part, 'An error occurred') === 0) {
				continue;
			}
			if (preg_match('/^https?:\/\//i', $part)) {
				continue;
			}
			$clean[$part] = true;
			if (count($clean) >= 8) {
				break;
			}
		}
		$text = implode(' · ', array_keys($clean));
		$snippet = trim($raw);
		if (function_exists('mb_substr')) {
			$snippet = mb_substr($snippet, 0, 900);
		} else {
			$snippet = substr($snippet, 0, 900);
		}
		if ($text === '') {
			return 'İdefix HTTP ' . $http . ($snippet !== '' ? (': ' . $snippet) : '');
		}
		return 'İdefix HTTP ' . $http . ': ' . $text;
	}

	/**
	 * @param mixed $node
	 * @param array<int, string> $parts
	 */
	private static function collectMessages($node, array &$parts, int $depth): void
	{
		if ($depth > 6 || count($parts) >= 12) {
			return;
		}
		if (is_string($node)) {
			$node = trim($node);
			if ($node !== '') {
				$parts[] = $node;
			}
			return;
		}
		if (!is_array($node)) {
			return;
		}
		$keys = ['propertyPath', 'field', 'path', 'message', 'detail', 'title', 'description', 'error', 'errorMessage', 'reason', 'failureReasons'];
		$label = '';
		foreach (['propertyPath', 'field', 'path'] as $key) {
			if (isset($node[$key]) && is_string($node[$key]) && trim($node[$key]) !== '') {
				$label = trim($node[$key]);
				break;
			}
		}
		foreach ($keys as $key) {
			if (!array_key_exists($key, $node)) {
				continue;
			}
			$value = $node[$key];
			if (is_string($value) && trim($value) !== '') {
				$line = trim($value);
				if ($label !== '' && $key !== 'propertyPath' && $key !== 'field' && $key !== 'path') {
					$line = $label . ': ' . $line;
				}
				$parts[] = $line;
			} elseif (is_array($value)) {
				self::collectMessages($value, $parts, $depth + 1);
			}
		}
		$isList = array_keys($node) === range(0, count($node) - 1);
		if ($isList) {
			foreach ($node as $child) {
				self::collectMessages($child, $parts, $depth + 1);
			}
			return;
		}
		foreach (['errors', 'violations', 'error', 'data'] as $key) {
			if (isset($node[$key]) && is_array($node[$key])) {
				self::collectMessages($node[$key], $parts, $depth + 1);
			}
		}
	}

}
