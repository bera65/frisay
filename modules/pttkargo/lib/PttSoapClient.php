<?php

namespace FShopPtt;

if (!\defined('IN_SCRIPT') && !\defined('IN_ADMIN')) {
	exit;
}

final class PttSoapClient
{
	private const BASE_URL = 'https://pttws.ptt.gov.tr/';

	private string $account;
	private string $password;
	private array $clients = [];

	public function __construct(string $account, string $password)
	{
		$this->account = $account;
		$this->password = $password;
	}

	public function create(array $recipient, string $barcode, int $weight, int $desi): void
	{
		$response = $this->call('PttVeriYukleme', 'kabulEkle2', [
			'dongu' => [array_merge($recipient, [
				'agirlik' => $weight,
				'desi' => $desi,
				'barkodNo' => $barcode,
				'aliciSms' => 'Evet',
			])],
			'dosyaAdi' => 'Dosya_' . $barcode,
			'gonderiTip' => 'Dosya',
			'gonderiTur' => 'Dosya',
			'musteriId' => (int) $this->account,
		]);
		$code = (string) ($response->hataKodu ?? '');
		if ($code === '-5') {
			throw new \RuntimeException('PTT barkodun kullanıldığını bildirdi. Barkodun bu siparişe ait olduğunu PTT panelinden kontrol edin.');
		}
		if ($code !== '1') {
			throw new \RuntimeException(is_numeric($code)
				? 'PTT gönderi oluşturmayı reddetti. Hata kodu ' . $code
				: 'PTT gönderi için kabul onayı göndermedi.');
		}
	}

	public function status(string $barcode): string
	{
		$response = $this->call('GonderiHareketV2', 'barkodSorgu', [
			'barkod' => $barcode,
			'musteri_no' => (int) $this->account,
		]);
		$status = trim((string) ($response->sonIslemAciklama ?? ''));
		if ($status === '') {
			throw new \RuntimeException('PTT bu barkod için gönderi hareketi döndürmedi.');
		}

		return $status;
	}

	private function call(string $service, string $operation, array $input): object
	{
		if (!class_exists(\SoapClient::class)) {
			throw new \RuntimeException('PHP SOAP eklentisini etkinleştirin.');
		}
		try {
			if (!isset($this->clients[$service])) {
				$endpoint = self::BASE_URL . $service . '/services/Sorgu';
				$this->clients[$service] = new \SoapClient($endpoint . '?wsdl', [
					'exceptions' => true,
					'location' => $endpoint,
					'connection_timeout' => 8,
					'stream_context' => stream_context_create(['http' => ['timeout' => 8]]),
				]);
			}
			$response = $this->clients[$service]->__soapCall($operation, [[
				'input' => $input + ['kullanici' => $this->account, 'sifre' => $this->password],
			]]);
		} catch (\SoapFault $fault) {
			throw new \RuntimeException('PTT SOAP servisi geçerli bir yanıt vermedi.');
		}
		if (!is_object($response->return ?? null)) {
			throw new \RuntimeException('PTT beklenen SOAP yanıtını göndermedi.');
		}
		return $response->return;
	}
}
