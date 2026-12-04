<?php

namespace Pazarama;

final class Adapter
{
	private PazaramaApi $api;


	public function __construct(array $credentials = [])
	{
		$this->api = new PazaramaApi(
			(string) ($credentials['client_id'] ?? $credentials['api_key'] ?? ''),
			(string) ($credentials['client_secret'] ?? $credentials['api_secret'] ?? '')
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
		$orderNumber = isset($filters['orderNumber']) ? trim((string) $filters['orderNumber']) : '';
		$pageSize = isset($filters['size']) ? max(1, min(500, (int) $filters['size'])) : 500;

		$tz = new \DateTimeZone('Europe/Istanbul');
		$end = new \DateTimeImmutable('tomorrow', $tz);
		$start = $end->modify('-28 days');
		if (!empty($filters['date_from'])) {
			$parsed = self::istanbulDay((string) $filters['date_from'], $tz);
			if ($parsed !== null) {
				$start = $parsed;
			}
		}
		if (!empty($filters['date_to'])) {
			$parsed = self::istanbulDay((string) $filters['date_to'], $tz);
			if ($parsed !== null) {
				$end = $parsed->modify('+1 day');
			}
		}
		if ($end <= $start) {
			$end = $start->modify('+1 day');
		}

		$out = [];
		$seen = [];
		$cursor = $start;
		while ($cursor < $end) {
			$winEnd = $cursor->modify('+28 days');
			if ($winEnd > $end) {
				$winEnd = $end;
			}
			$page = 1;
			while ($page <= 40) {
				$result = $this->api->getOrdersForApi(
					$cursor->format('Y-m-d'),
					$winEnd->format('Y-m-d'),
					$page,
					$pageSize,
					$orderNumber
				);
				if (!is_array($result) || PazaramaApi::isApiError($result)) {
					if ($page === 1 && $out === []) {
						$msg = $this->api->lastError();
						if ($msg === '' && is_array($result)) {
							$msg = (string) ($result['message'] ?? $result['userMessage'] ?? '');
						}
						throw new \RuntimeException($msg !== '' ? $msg : 'Pazarama sipariş listesi alınamadı');
					}
					break;
				}
				$rows = self::unwrapOrderList($result);
				if ($rows === []) {
					break;
				}
				foreach ($rows as $row) {
					if (!is_array($row)) {
						continue;
					}
					$key = self::orderKey($row);
					if ($key !== '' && isset($seen[$key])) {
						continue;
					}
					if ($key !== '') {
						$seen[$key] = true;
					}
					$out[] = $row;
				}
				if (count($rows) < $pageSize) {
					break;
				}
				$page++;
			}
			$cursor = $winEnd;
		}
		return $out;
	}

	public function fetchOrdersByNumber(string $orderNumber): array
	{
		$orderNumber = trim($orderNumber);
		if ($orderNumber === '' || !$this->isConfigured()) {
			return [];
		}

		$detail = $this->api->getOrder($orderNumber);
		if (is_array($detail) && !PazaramaApi::isApiError($detail)) {
			$rows = self::unwrapOrderList($detail);
			if ($rows !== []) {
				return $rows;
			}
			$data = $detail['data'] ?? $detail;
			if (is_array($data) && (isset($data['orderNumber']) || isset($data['items']) || isset($data['orderItems']))) {
				return [$data];
			}
		}

		try {
			$list = $this->fetchOrders([
				'orderNumber' => $orderNumber,
				'date_from' => (new \DateTimeImmutable('-28 days', new \DateTimeZone('Europe/Istanbul')))->format('Y-m-d'),
				'date_to' => (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Istanbul')))->format('Y-m-d'),
			]);
		} catch (\Throwable $e) {
			$list = [];
		}
		$matched = [];
		foreach ($list as $row) {
			if (!is_array($row)) {
				continue;
			}
			$num = self::orderKey($row);
			if ($num !== '' && strcasecmp($num, $orderNumber) === 0) {
				$matched[] = $row;
			}
		}
		return $matched;
	}

	private static function unwrapOrderList(array $result): array
	{
		$payload = $result;
		if (isset($result['data']) && is_array($result['data'])) {
			$payload = $result['data'];
		}
		if (isset($payload['orderNumber']) || isset($payload['OrderNumber'])) {
			return [$payload];
		}
		foreach (['orders', 'orderList', 'content', 'items'] as $k) {
			if (!isset($payload[$k]) || !is_array($payload[$k])) {
				continue;
			}
			$list = $payload[$k];
			if ($list === []) {
				return [];
			}
			if (isset($list['orderNumber']) || isset($list['OrderNumber'])) {
				return [$list];
			}
			if (isset($list[0]) && is_array($list[0])) {
				$first = $list[0];
				$looksLikeOrder = isset($first['orderNumber']) || isset($first['OrderNumber'])
					|| isset($first['orderNo']) || isset($first['items']) || isset($first['orderItems']);
				if ($k === 'items' && !$looksLikeOrder) {
					continue;
				}
				return array_values(array_filter($list, 'is_array'));
			}
		}
		if (isset($payload[0]) && is_array($payload[0])) {
			return array_values(array_filter($payload, 'is_array'));
		}
		return [];
	}

	private static function istanbulDay(string $raw, \DateTimeZone $tz): ?\DateTimeImmutable
	{
		$raw = trim($raw);
		if ($raw === '') {
			return null;
		}
		try {
			$dt = new \DateTimeImmutable($raw);
			return $dt->setTimezone($tz)->setTime(0, 0, 0);
		} catch (\Exception $e) {
			$ts = strtotime($raw);
			if ($ts === false) {
				return null;
			}
			return (new \DateTimeImmutable('@' . $ts))->setTimezone($tz)->setTime(0, 0, 0);
		}
	}

	private static function orderKey(array $row): string
	{
		foreach (['orderNumber', 'OrderNumber', 'orderNo', 'order_number'] as $k) {
			if (!empty($row[$k])) {
				return trim((string) $row[$k]);
			}
		}
		return '';
	}

	public function fetchQuestions(array $filters = []): array
	{
		$empty = ['items' => [], 'error' => '', 'totalPages' => 0, 'page' => 1];
		if (!$this->isConfigured()) {
			$empty['error'] = 'Pazarama API bilgileri eksik.';
			return $empty;
		}

		$page = max(1, (int) ($filters['page'] ?? $filters['pageIndex'] ?? 1));
		$size = max(1, min(100, (int) ($filters['size'] ?? $filters['pageSize'] ?? 50)));
		$statusFilter = null;
		if (isset($filters['questionStatus']) && $filters['questionStatus'] !== '' && $filters['questionStatus'] !== null) {
			$statusFilter = (int) $filters['questionStatus'];
		} elseif (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null && is_numeric($filters['status'])) {
			$statusFilter = (int) $filters['status'];
		}

		$result = $this->api->getApprovalAnswersByMerchant($page, $size, $statusFilter);
		if (!is_array($result) || PazaramaApi::isApiError($result)) {
			$empty['error'] = $this->api->lastError() !== '' ? $this->api->lastError() : 'Pazarama soru listesi alınamadı.';
			return $empty;
		}

		$data = isset($result['data']) && is_array($result['data']) ? $result['data'] : [];
		$list = isset($data['approvalAnswersByMerchant']) && is_array($data['approvalAnswersByMerchant'])
			? $data['approvalAnswersByMerchant']
			: [];
		$pageResp = isset($data['pageResponse']) && is_array($data['pageResponse']) ? $data['pageResponse'] : [];
		$totalPages = max(1, (int) ($pageResp['totalPages'] ?? 1));

		$items = [];
		foreach ($list as $summary) {
			if (!is_array($summary)) {
				continue;
			}
			$qid = trim((string) ($summary['questionId'] ?? ''));
			if ($qid === '') {
				continue;
			}
			$detailRes = $this->api->getApprovalAnswerById($qid);
			if (!is_array($detailRes) || PazaramaApi::isApiError($detailRes)) {
				continue;
			}
			$detail = isset($detailRes['data']) && is_array($detailRes['data']) ? $detailRes['data'] : null;
			if ($detail === null) {
				continue;
			}
			if (!isset($detail['questionId']) || trim((string) $detail['questionId']) === '') {
				$detail['questionId'] = $qid;
			}
			if (!isset($detail['questionStatus']) && isset($summary['questionStatus'])) {
				$detail['questionStatus'] = $summary['questionStatus'];
			}
			if (!isset($detail['questionDate']) && isset($summary['questionDate'])) {
				$detail['questionDate'] = $summary['questionDate'];
			}
			if (!isset($detail['productName']) && isset($summary['productName'])) {
				$detail['productName'] = $summary['productName'];
			}
			$items[] = $detail;
		}

		return [
			'items' => $items,
			'error' => $items === [] && $list !== [] ? 'Soru detayları alınamadı.' : '',
			'totalPages' => $totalPages,
			'page' => $page,
		];
	}

	public function answerQuestion(string $questionId, string $answer): bool
	{
		if (!$this->isConfigured()) {
			return false;
		}
		$result = $this->api->sellerAnswer($questionId, $answer);
		return is_array($result) && !PazaramaApi::isApiError($result);
	}

	public function updateStock(string $code, int $stock): bool
	{
		$result = $this->api->updateStock([['code' => $code, 'stockCount' => max(0, $stock)]]);
		return is_array($result) && !PazaramaApi::isApiError($result);
	}

	public function updateStockPrice(string $sku, float $listPrice, float $salePrice, int $stock): bool
	{
		if (!$this->isConfigured() || trim($sku) === '') {
			return false;
		}
		$result = $this->api->updateStockPrice($sku, $listPrice, $salePrice, $stock);
		return !empty($result['ok']);
	}

	public function findRemoteProduct(string $code): ?array
	{
		$code = trim($code);
		if ($code === '' || !$this->isConfigured()) {
			return null;
		}
		$result = $this->api->getProductDetail($code);
		if (!is_array($result) || PazaramaApi::isApiError($result)) {
			return null;
		}
		$data = $result['data'] ?? null;
		if (!is_array($data)) {
			return null;
		}
		$remoteCode = trim((string) ($data['code'] ?? $data['Code'] ?? $code));
		$sale = (float) ($data['salePrice'] ?? $data['SalePrice'] ?? 0);
		$list = (float) ($data['listPrice'] ?? $data['ListPrice'] ?? 0);
		if ($sale <= 0 && $list > 0) {
			$sale = $list;
		}
		if ($list <= 0 && $sale > 0) {
			$list = $sale;
		}
		return [
			'externalId' => $remoteCode !== '' ? $remoteCode : $code,
			'code' => $remoteCode !== '' ? $remoteCode : $code,
			'salePrice' => $sale,
			'listPrice' => $list,
			'stock' => (int) ($data['stockCount'] ?? $data['StockCount'] ?? 0),
			'name' => (string) ($data['displayName'] ?? $data['name'] ?? ''),
			'raw' => $data,
		];
	}
}
