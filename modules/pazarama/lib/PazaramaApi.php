<?php

namespace Pazarama;

/**
 * Pazarama İş Ortağım API (Merchant Gateway).
 * Token: isortagimgiris · API: isortagimapi.pazarama.com
 */
class PazaramaApi
{
	private $clientId;
	private $clientSecret;
	private $baseUri = 'https://isortagimapi.pazarama.com/';
	private $tokenUri = 'https://isortagimgiris.pazarama.com/connect/token';
	/** @var string */
	private $accessToken = '';
	/** @var int */
	private $tokenExpiresAt = 0;
	/** @var string */
	private $lastError = '';

	public function __construct(string $clientId, string $clientSecret)
	{
		$this->clientId = self::cleanCredential($clientId);
		$this->clientSecret = self::cleanCredential($clientSecret);
	}

	private static function cleanCredential(string $value): string
	{
		$value = trim($value);
		$value = preg_replace('/^[\x{FEFF}\x{200B}]+/u', '', $value) ?? $value;
		$value = trim($value);
		if ($value !== '' && preg_match('/^•+$/u', $value)) {
			return '';
		}
		return $value;
	}

	public function isConfigured(): bool
	{
		return $this->clientId !== '' && $this->clientSecret !== '';
	}

	public function lastError(): string
	{
		return $this->lastError;
	}

	/**
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>|null
	 */
	public function request(string $method, string $endpoint, array $data = [], bool $asForm = false): ?array
	{
		$this->lastError = '';
		if (!$this->isConfigured()) {
			$this->lastError = 'Pazarama API kimlik bilgileri eksik';
			return ['ok' => false, 'success' => false, 'message' => $this->lastError];
		}
		if (!function_exists('curl_init')) {
			$this->lastError = 'cURL eklentisi yok';
			return ['ok' => false, 'success' => false, 'message' => $this->lastError];
		}

		$token = $this->getAccessToken();
		if ($token === '') {
			$msg = $this->lastError !== '' ? $this->lastError : 'Pazarama token alınamadı (Client ID/Secret kontrol edin)';
			$this->lastError = $msg;
			return ['ok' => false, 'success' => false, 'message' => $msg];
		}

		$url = $this->baseUri . ltrim($endpoint, '/');
		$method = strtoupper($method);
		$ch = curl_init();
		$headers = [
			'Authorization: Bearer ' . $token,
			'Accept: application/json',
		];

		if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
			if ($asForm) {
				$headers[] = 'Content-Type: application/x-www-form-urlencoded';
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
			} else {
				$headers[] = 'Content-Type: application/json';
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
			}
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
			if (!is_array($decoded)) {
				return ['ok' => true, 'success' => true, 'httpStatus' => $httpCode, 'raw' => (string) $response];
			}
			if (!array_key_exists('ok', $decoded)) {
				$decoded['ok'] = !empty($decoded['success']) || $httpCode < 300;
			}
			return $decoded;
		}

		$message = $error !== '' ? $error : ('HTTP ' . $httpCode);
		if (is_array($decoded)) {
			foreach (['userMessage', 'message', 'errorMessage', 'error', 'title'] as $k) {
				if (!empty($decoded[$k]) && is_string($decoded[$k])) {
					$message = $decoded[$k];
					break;
				}
			}
			if (!empty($decoded['data']['error']['message']) && is_string($decoded['data']['error']['message'])) {
				$message = $decoded['data']['error']['message'];
			}
		} elseif (is_string($response) && $response !== '' && strlen($response) < 300) {
			$message .= ' · ' . trim(strip_tags($response));
		}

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
	 * Barkod / Code ile ürün detayı.
	 *
	 * @return array<string, mixed>|null
	 */
	public function getProductDetail(string $code): ?array
	{
		$code = trim($code);
		if ($code === '') {
			return ['ok' => false, 'success' => false, 'message' => 'Code gerekli'];
		}
		return $this->request('POST', 'product/getProductDetail', ['Code' => $code]);
	}

	/**
	 * @param list<array{code:string,listPrice:float,salePrice:float}> $items
	 * @return array<string, mixed>|null
	 */
	public function updatePrice(array $items): ?array
	{
		return $this->request('POST', 'product/updatePrice-v2', ['items' => $items]);
	}

	/**
	 * @param list<array{code:string,stockCount:int}> $items
	 * @return array<string, mixed>|null
	 */
	public function updateStock(array $items): ?array
	{
		return $this->request('POST', 'product/updateStock-v2', ['items' => $items]);
	}

	/**
	 * Fiyat + stok (ayrı endpoint’ler).
	 *
	 * @return array{ok:bool,success:bool,message?:string,price?:mixed,stock?:mixed}
	 */
	public function updateStockPrice(string $code, float $listPrice, float $salePrice, int $stock): array
	{
		$code = trim($code);
		if ($code === '') {
			return ['ok' => false, 'success' => false, 'message' => 'Barkod / code gerekli'];
		}
		$priceRes = $this->updatePrice([[
			'code' => $code,
			'listPrice' => round($listPrice, 2),
			'salePrice' => round($salePrice, 2),
		]]);
		$stockRes = $this->updateStock([[
			'code' => $code,
			'stockCount' => max(0, $stock),
		]]);

		$priceOk = !self::isApiError($priceRes);
		$stockOk = !self::isApiError($stockRes);
		$ok = $priceOk && $stockOk;
		$msg = '';
		if (!$priceOk) {
			$msg = (string) ($priceRes['userMessage'] ?? $priceRes['message'] ?? 'Fiyat güncellenemedi');
		} elseif (!$stockOk) {
			$msg = (string) ($stockRes['userMessage'] ?? $stockRes['message'] ?? 'Stok güncellenemedi');
		} else {
			$msg = (string) ($priceRes['userMessage'] ?? $priceRes['message'] ?? 'Fiyat/Stok güncelleme sıraya alındı.');
		}

		$this->lastError = $ok ? '' : $msg;
		return [
			'ok' => $ok,
			'success' => $ok,
			'message' => $msg,
			'price' => $priceRes,
			'stock' => $stockRes,
		];
	}

	/**
	 * Sipariş listesi — POST order/getOrdersForApi
	 * Tarih: YYYY-MM-DD veya YYYY-MM-DDTHH:MM (İstanbul). endDate o günü kapsamaz. Aralık max 1 ay.
	 *
	 * @return array<string, mixed>|null
	 */
	public function getOrdersForApi(string $startDate, string $endDate, int $pageNumber = 1, int $pageSize = 100, string $orderNumber = ''): ?array
	{
		$pageNumber = max(1, $pageNumber);
		$pageSize = max(1, min(500, $pageSize));
		$body = [
			'startDate' => $startDate,
			'endDate' => $endDate,
			'pageNumber' => $pageNumber,
			'pageSize' => $pageSize,
		];
		$orderNumber = trim($orderNumber);
		if ($orderNumber !== '') {
			$body['orderNumber'] = is_numeric($orderNumber) ? (int) $orderNumber : $orderNumber;
		}

		return $this->request('POST', 'order/getOrdersForApi', $body);
	}

	/**
	 * Sipariş no ile sorgu (getOrdersForApi, son 6 ay).
	 *
	 * @return array<string, mixed>|null
	 */
	public function getOrder(string $orderNumber): ?array
	{
		$orderNumber = trim($orderNumber);
		if ($orderNumber === '') {
			return ['ok' => false, 'success' => false, 'message' => 'Sipariş numarası gerekli'];
		}
		$tz = new \DateTimeZone('Europe/Istanbul');
		$end = new \DateTimeImmutable('tomorrow', $tz);
		$cursor = $end->modify('-6 months');
		$last = null;
		while ($cursor < $end) {
			$winEnd = $cursor->modify('+28 days');
			if ($winEnd > $end) {
				$winEnd = $end;
			}
			$last = $this->getOrdersForApi(
				$cursor->format('Y-m-d'),
				$winEnd->format('Y-m-d'),
				1,
				100,
				$orderNumber
			);
			if (!is_array($last) || self::isApiError($last)) {
				return $last;
			}
			$data = $last['data'] ?? null;
			if (is_array($data) && $data !== []) {
				return $last;
			}
			$cursor = $winEnd;
		}
		return $last;
	}

	/**
	 * Satıcıya sorulan ürün soruları (özet liste).
	 *
	 * @return array<string, mixed>|null
	 */
	public function getApprovalAnswersByMerchant(int $pageIndex = 1, int $pageSize = 50, ?int $questionStatus = null): ?array
	{
		$pageIndex = max(1, $pageIndex);
		$pageSize = max(1, min(100, $pageSize));
		$query = [
			'pageIndex' => $pageIndex,
			'pageSize' => $pageSize,
		];
		if ($questionStatus !== null) {
			$query['questionStatus'] = $questionStatus;
		}
		$result = $this->request('GET', 'QuestionAnswer/getApprovalAnswersByMerchant', $query);
		if (is_array($result) && self::isApiError($result)) {
			$alt = [
				'PageIndex' => $pageIndex,
				'PageSize' => $pageSize,
			];
			if ($questionStatus !== null) {
				$alt['QuestionStatus'] = $questionStatus;
			}
			$retry = $this->request('GET', 'QuestionAnswer/getApprovalAnswersByMerchant', $alt);
			if (is_array($retry) && !self::isApiError($retry)) {
				return $retry;
			}
		}
		return $result;
	}

	/**
	 * Soru detayı (questionId GUID).
	 *
	 * @return array<string, mixed>|null
	 */
	public function getApprovalAnswerById(string $questionId): ?array
	{
		$questionId = trim($questionId);
		if ($questionId === '') {
			return ['ok' => false, 'success' => false, 'message' => 'questionId gerekli'];
		}
		return $this->request('GET', 'QuestionAnswer/getApprovalAnswerById', [
			'questionId' => $questionId,
		]);
	}

	/**
	 * Soruya satıcı cevabı (PUT).
	 *
	 * @return array<string, mixed>|null
	 */
	public function sellerAnswer(string $questionId, string $text): ?array
	{
		$questionId = trim($questionId);
		$text = trim($text);
		if ($questionId === '' || $text === '') {
			return ['ok' => false, 'success' => false, 'message' => 'Cevap veya soru id boş'];
		}
		return $this->request('PUT', 'QuestionAnswer/sellerAnswer', [
			'questionId' => $questionId,
			'text' => $text,
		]);
	}

	public static function isApiError(?array $result): bool
	{
		if ($result === null) {
			return true;
		}
		if (isset($result['success']) && $result['success'] === false) {
			return true;
		}
		if (isset($result['ok']) && $result['ok'] === false) {
			return true;
		}
		return false;
	}

	private function getAccessToken(): string
	{
		if ($this->accessToken !== '' && time() < ($this->tokenExpiresAt - 60)) {
			return $this->accessToken;
		}
		if (!function_exists('curl_init') || !$this->isConfigured()) {
			$this->lastError = 'Pazarama API yapılandırılmamış';
			return '';
		}

		$got = $this->requestToken();
		if ($got['token'] !== '') {
			$this->lastError = '';
			$this->accessToken = $got['token'];
			$this->tokenExpiresAt = time() + max(60, $got['expires']);
			return $this->accessToken;
		}

		$this->accessToken = '';
		$this->tokenExpiresAt = 0;
		$this->lastError = 'Token alınamadı: ' . ($got['message'] !== '' ? $got['message'] : 'geçersiz yanıt')
			. '. Pazarama İş Ortağım → Hesap Bilgileri → Entegrasyon Bilgileri içinden Client ID / API Secret’i kopyalayıp mağazaya kaydedin (secret ekranda bir kez görünür; yenilerseniz eski anahtar düşer).';
		return '';
	}

	/**
	 * Postman ile aynı: form urlencoded grant_type+scope, Basic Auth = clientId:clientSecret.
	 *
	 * @return array{token:string,expires:int,message:string}
	 */
	private function requestToken(): array
	{
		$ch = curl_init();
		curl_setopt_array($ch, [
			CURLOPT_URL => $this->tokenUri,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => http_build_query([
				'grant_type' => 'client_credentials',
				'scope' => 'merchantgatewayapi.fullaccess',
			]),
			CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
			CURLOPT_USERPWD => $this->clientId . ':' . $this->clientSecret,
			CURLOPT_HTTPHEADER => [
				'Content-Type: application/x-www-form-urlencoded',
				'Accept: application/json',
			],
			CURLOPT_TIMEOUT => 30,
		]);
		$response = curl_exec($ch);
		$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlErr = curl_error($ch);
		curl_close($ch);

		$decoded = json_decode((string) $response, true);
		$token = '';
		$expiresIn = 3600;
		if (is_array($decoded)) {
			$token = (string) (
				$decoded['access_token']
				?? $decoded['accessToken']
				?? ($decoded['data']['access_token'] ?? null)
				?? ($decoded['data']['accessToken'] ?? null)
				?? ($decoded['data']['token'] ?? null)
				?? ($decoded['result']['access_token'] ?? null)
				?? ''
			);
			$expiresIn = (int) (
				$decoded['expires_in']
				?? $decoded['expiresIn']
				?? ($decoded['data']['expires_in'] ?? null)
				?? 3600
			);
		}

		if ($httpCode >= 200 && $httpCode < 300 && $token !== '') {
			return ['token' => $token, 'expires' => $expiresIn, 'message' => ''];
		}

		$msg = $curlErr !== '' ? $curlErr : ('HTTP ' . $httpCode);
		if (is_array($decoded)) {
			foreach (['error_description', 'userMessage', 'message', 'error', 'title'] as $k) {
				if (!empty($decoded[$k]) && is_string($decoded[$k])) {
					$msg = $decoded[$k];
					break;
				}
			}
		} elseif (is_string($response) && $response !== '' && strlen($response) < 280) {
			$plain = trim(strip_tags($response));
			if ($plain !== '') {
				$msg .= ' · ' . $plain;
			}
		}
		return ['token' => '', 'expires' => 0, 'message' => $msg];
	}
}
