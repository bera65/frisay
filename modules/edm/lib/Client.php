<?php

namespace Edm;

final class Client
{
	private const ENDPOINTS = [
		'test' => 'https://test.edmbilisim.com.tr/EFaturaEDM21ea/EFaturaEDM.svc',
		'live' => 'https://portal2.edmbilisim.com.tr/EFaturaEDM/EFaturaEDM.svc',
	];

	private \SoapClient $soap;
	private string $session = '-1';

	public function __construct(string $environment)
	{
		if (!class_exists(\SoapClient::class) || !isset(self::ENDPOINTS[$environment])) {
			throw new \RuntimeException('EDM ortamını ve PHP SOAP uzantısını kontrol edin.');
		}
		$endpoint = self::ENDPOINTS[$environment];
		$this->soap = new \SoapClient($endpoint . '?singleWsdl', [
			'location' => $endpoint,
			'soap_version' => SOAP_1_1,
			'connection_timeout' => 10,
			'cache_wsdl' => WSDL_CACHE_DISK,
			'stream_context' => stream_context_create(['http' => ['timeout' => 25, 'follow_location' => 0]]),
		]);
	}

	public static function uuid(): string
	{
		$value = random_bytes(16);
		$value[6] = chr((ord($value[6]) & 0x0f) | 0x40);
		$value[8] = chr((ord($value[8]) & 0x3f) | 0x80);
		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($value), 4));
	}

	private function call(string $operation, array $payload = [], ?string $transactionId = null): object
	{
		$params = ['REQUEST_HEADER' => [
			'SESSION_ID' => $this->session,
			'CLIENT_TXN_ID' => $transactionId ?? self::uuid(),
			'ACTION_DATE' => date(DATE_ATOM),
			'REASON' => 'FriSay e-Fatura',
			'APPLICATION_NAME' => 'FriSay',
			'HOSTNAME' => gethostname() ?: 'FriSay',
			'CHANNEL_NAME' => 'HTTP',
			'COMPRESSED' => 'N',
		]] + $payload;
		$result = $this->soap->__soapCall($operation, [$params]);
		if (!is_object($result)) {
			throw new \RuntimeException('EDM geçerli bir servis yanıtı döndürmedi.');
		}
		return $result;
	}

	public function login(string $user, string $password): void
	{
		$result = $this->call('Login', ['USER_NAME' => $user, 'PASSWORD' => $password]);
		$this->session = (string) ($result->SESSION_ID ?? '');
		if ($this->session === '' || $this->session === '-1') {
			throw new \RuntimeException('EDM oturumu açılamadı.');
		}
	}

	public function logout(): void
	{
		if ($this->session !== '-1' && $this->session !== '') {
			try {
				$this->call('Logout');
			} catch (\Throwable $e) {
				// Logout cannot change the result of the invoice request.
			}
		}
	}

	public function recipientAlias(string $taxId): ?string
	{
		$result = $this->call('CheckUser', ['USER' => ['IDENTIFIER' => $taxId]]);
		$list = $result->USER ?? [];
		foreach (is_array($list) ? $list : [$list] as $entry) {
			$alias = trim((string) ($entry->ALIAS ?? ''));
			if ((string) ($entry->IDENTIFIER ?? '') === $taxId && strtoupper((string) ($entry->UNIT ?? 'PK')) === 'PK' && $alias !== '') {
				return $alias;
			}
		}
		if ($list !== []) {
			throw new \RuntimeException('EDM alıcı kaydı döndürdü ancak geçerli e-Fatura posta kutusu seçilemedi.');
		}
		return null;
	}

	public function sendInvoice(string $uuid, array $seller, array $buyer, string $xml, array $internetSale = []): object
	{
		$invoice = ['TRXID' => 0, 'UUID' => $uuid, 'CONTENT' => ['_' => $xml]];
		$params = ['SENDER' => ['vkn' => $seller['tax_id'], 'alias' => $seller['alias']]];
		if ($internetSale !== []) {
			$invoice['HEADER'] = [
				'SENDER' => $seller['tax_id'], 'FROM' => $seller['alias'],
				'RECEIVER' => $buyer['tax_id'], 'PROFILEID' => 'EARSIVFATURA',
				'EARCHIVE' => true, 'INTERNETSALES' => true, 'INTERNETSALESDETAILS' => $internetSale,
				'EARCHIVE_REPORT_SENDDATE' => '0001-01-01',
				'CANCEL_EARCHIVE_REPORT_SENDDATE' => '0001-01-01',
				'OTHER_ENTEGRATION' => 0,
			];
		} else {
			$params['RECEIVER'] = ['vkn' => $buyer['tax_id'], 'alias' => $buyer['alias']];
		}
		$params['INVOICE'] = [$invoice];
		return $this->call('SendInvoice', $params, $uuid);
	}

	public function invoiceStatus(string $uuid): object
	{
		return $this->call('GetInvoiceStatus', ['INVOICE' => ['TRXID' => 0, 'UUID' => $uuid]]);
	}
}