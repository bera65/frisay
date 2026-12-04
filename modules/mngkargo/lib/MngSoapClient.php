<?php

namespace FShopMng;

if (!\defined('IN_SCRIPT') && !\defined('IN_ADMIN')) {
	exit;
}

final class MngSoapClient
{
	private const ENDPOINT = 'https://service.mngkargo.com.tr/musterikargosiparis/musterikargosiparis.asmx';

	private string $username;
	private string $password;

	public function __construct(string $username, string $password)
	{
		$this->username = $username;
		$this->password = $password;
	}

	public function create(array $order, array $shipment, string $content): void
	{
		$desi = (int) ceil((float) $shipment['width'] * (float) $shipment['height'] * (float) $shipment['depth'] / 3000);
		$cod = (float) $shipment['cod_amount'];
		$this->request('SiparisGirisiDetayliV3', [
			'pChIrsaliyeNo' => $order['reference'],
			'pPrKiymet' => $cod > 0 ? number_format($cod, 2, '.', '') : '',
			'pChBarkod' => $shipment['reference'],
			'pChIcerik' => $content,
			'pGonderiHizmetSekli' => 'NORMAL',
			'pTeslimSekli' => '1',
			'pFlAlSms' => '1',
			'pFlGnSms' => '1',
			'pKargoParcaList' => $desi . ':' . (int) ceil((float) $shipment['weight']) . ':1:Koli:1:;',
			'pAliciMusteriMngNo' => (string) ($order['id_user'] ?? ''),
			'pAliciMusteriBayiNo' => '',
			'pAliciMusteriAdi' => $order['customer_name'],
			'pChSiparisNo' => $shipment['reference'],
			'pLuOdemeSekli' => 'P',
			'pFlAdresFarkli' => '0',
			'pChIl' => $order['address_city'],
			'pChIlce' => $order['address_district'],
			'pChAdres' => $order['address_text'],
			'pChSemt' => '',
			'pChMahalle' => '',
			'pChMeydanBulvar' => '',
			'pChCadde' => '',
			'pChSokak' => '',
			'pChTelEv' => '',
			'pChTelCep' => preg_replace('/[^0-9]/', '', $order['customer_phone']),
			'pChTelIs' => '',
			'pChFax' => '',
			'pChEmail' => $order['customer_email'] ?? '',
			'pChVergiDairesi' => '',
			'pChVergiNumarasi' => '',
			'pFlKapidaOdeme' => $cod > 0 ? '1' : '0',
			'pMalBedeliOdemeSekli' => '',
			'pPlatformKisaAdi' => '',
			'pPlatformSatisKodu' => '',
			'pKullaniciAdi' => $this->username,
			'pSifre' => $this->password,
		]);
	}

	public function find(string $reference): ?array
	{
		$response = $this->request('KargoBilgileriByReferans', [
			'pMusteriNo' => $this->username,
			'pSifre' => $this->password,
			'pSiparisNo' => $reference,
			'pGonderiNo' => '',
			'pFaturaSeri' => '',
			'pFaturaNo' => '',
			'pIrsaliyeNo' => '',
			'pEFaturaNo' => '',
			'pRaporType' => '',
		]);

		return self::trackingResult($response);
	}

	private static function trackingResult(\SimpleXMLElement $response): ?array
	{
		$error = trim((string) ($response->pWsError ?? ''));
		if ($error !== '' && $error !== '0') {
			throw new \RuntimeException('MNG takip servisi sorguyu kabul etmedi.');
		}

		$rows = $response->xpath('.//*[local-name()="KargoBilgileriByReferansResult"]//*[local-name()="Table1"]') ?: [];
		foreach ($rows as $row) {
			$status = trim((string) ($row->KARGO_STATU_ACIKLAMA ?? ''));
			$tracking = trim((string) ($row->MNG_GONDERI_NO ?? ''));
			$code = (int) ($row->KARGO_STATU ?? 0);
			if ($code !== 0 || $status !== '' || $tracking !== '') {
				return ['tracking' => $tracking, 'status' => $status, 'code' => $code];
			}
		}
		return null;
	}

	private function request(string $operation, array $fields): \SimpleXMLElement
	{
		$body = '<?xml version="1.0" encoding="utf-8"?>'
			. '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body>'
			. '<' . $operation . ' xmlns="http://tempuri.org/">';
		foreach ($fields as $field => $value) {
			$body .= '<' . $field . '>' . htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				. '</' . $field . '>';
		}
		$body .= '</' . $operation . '></soap:Body></soap:Envelope>';

		$curl = curl_init(self::ENDPOINT);
		curl_setopt_array($curl, [
			CURLOPT_HTTPHEADER => ['Content-Type: text/xml; charset=utf-8', 'SOAPAction: "http://tempuri.org/' . $operation . '"'],
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $body,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => 10,
		]);
		$xml = curl_exec($curl);
		$code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);
		if (!is_string($xml) || $code < 200 || $code >= 300) {
			throw new \RuntimeException('MNG SOAP servisine bağlanılamadı veya servis hata döndürdü.');
		}
		$envelope = @simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
		$responses = $envelope !== false ? $envelope->xpath('/*[local-name()="Envelope"]/*[local-name()="Body"]/*[local-name()="' . $operation . 'Response"]') : [];
		if (!isset($responses[0])) {
			throw new \RuntimeException('MNG SOAP servisi beklenen yanıtı göndermedi.');
		}
		return $responses[0];
	}
}
