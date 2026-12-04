<?php

namespace Farmazon;

final class Api
{
	private const BASE_URL = 'https://lab.farmazon.com.tr';
	private const HUB = '/api/v1/IntegrationHub';

	private static function credentials(): array
	{
		$file = dirname(__DIR__) . '/client.local.php';
		$client = is_file($file) ? require $file : [];
		return [
			'clientName' => (string) ($client['clientName'] ?? ''),
			'clientSecretKey' => (string) ($client['clientSecretKey'] ?? ''),
			'username' => (string) \Settings::get('FARMAZON_USERNAME'),
			'password' => (string) \Settings::get('FARMAZON_PASSWORD'),
		];
	}

	public static function isConfigured(): bool
	{
		return !in_array('', self::credentials(), true);
	}

	public static function test(): array
	{
		try {
			self::call('GET', '/Solds/GetOrders', ['page' => 1, 'count' => 1]);
			return ['ok' => true, 'message' => 'Farmazon bağlantısı ve satış siparişi erişimi doğrulandı.'];
		} catch (\RuntimeException $e) {
			return ['ok' => false, 'message' => $e->getMessage()];
		}
	}

	public static function call(string $method, string $path, array $query = [], ?array $payload = null)
	{
		$token = self::token();
		$url = self::HUB . $path . ($query !== [] ? '?' . http_build_query($query) : '');
		try {
			return self::request($method, $url, $payload === null ? null : json_encode($payload, JSON_THROW_ON_ERROR), $token);
		} catch (\RuntimeException $e) {
			if ($e->getCode() === 401) {
				\Settings::set('FARMAZON_TOKEN_CACHE', '');
			}
			throw $e;
		}
	}

	private static function token(): string
	{
		$credentials = self::credentials();
		if (in_array('', $credentials, true)) {
			throw new \RuntimeException('Farmazon bağlantı bilgilerini kaydedin.');
		}
		$fingerprint = hash('sha256', serialize($credentials));
		$cache = json_decode((string) \Settings::get('FARMAZON_TOKEN_CACHE'), true);
		if (($cache['fingerprint'] ?? '') === $fingerprint) {
			if (!empty($cache['token']) && ($cache['expires'] ?? 0) > time() + 60) {
				return $cache['token'];
			}
			if (($cache['retry_after'] ?? 0) > time()) {
				throw new \RuntimeException('Farmazon giriş denemesini reddetti. Bağlantı bilgilerini kontrol edin ve tekrar denemeden önce bekleyin.');
			}
		}

		try {
			$result = self::request('POST', '/api/v1/Account/SignIn', $credentials + ['isPersistent' => 'false']);
		} catch (\RuntimeException $e) {
			if (in_array($e->getCode(), [401, 1001, 1069], true)) {
				\Settings::set('FARMAZON_TOKEN_CACHE', json_encode(['fingerprint' => $fingerprint, 'retry_after' => time() + 120]));
			}
			throw $e;
		}

		$token = $result['token'] ?? '';
		$expires = strtotime((string) ($result['tokenExpireDate'] ?? ''));
		if (!is_string($token) || $token === '' || preg_match('/[\r\n]/', $token) || !$expires) {
			throw new \RuntimeException('Farmazon geçerli bir oturum bilgisi döndürmedi.');
		}
		\Settings::set('FARMAZON_TOKEN_CACHE', json_encode(['fingerprint' => $fingerprint, 'token' => $token, 'expires' => $expires]));

		return $token;
	}

	private static function request(string $method, string $path, $body, string $token = '')
	{
		if (!function_exists('curl_init')) {
			throw new \RuntimeException('Farmazon bağlantısı için PHP cURL uzantısı gerekli.');
		}
		$headers = ['Accept: application/json'];
		if ($token !== '') {
			$headers[] = 'Authorization: Bearer ' . $token;
		}
		if (is_string($body)) {
			$headers[] = 'Content-Type: application/json';
		}
		$curl = curl_init(self::BASE_URL . $path);
		curl_setopt_array($curl, [
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 8,
			CURLOPT_TIMEOUT => 25,
			CURLOPT_HTTPHEADER => $headers,
			CURLOPT_USERAGENT => 'FShop Farmazon Integration',
		]);
		if ($body !== null) {
			curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
		}
		$raw = curl_exec($curl);
		$http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);
		if ($raw === false) {
			throw new \RuntimeException('Farmazon API bağlantısı kurulamadı.');
		}
		$response = json_decode($raw, true);
		$status = (int) ($response['statusCode'] ?? $http);
		if ($http < 200 || $http >= 300 || $status < 200 || $status >= 300 || !is_array($response) || !array_key_exists('result', $response)) {
			$errorCode = (int) ($response['errors'][0]['statusCode'] ?? 0);
			$code = $errorCode ?: ($status ?: $http);
			throw new \RuntimeException('Farmazon API isteği başarısız oldu (kod ' . $code . ').', $code);
		}

		return $response['result'];
	}
}