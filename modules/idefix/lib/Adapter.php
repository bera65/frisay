<?php

namespace Idefix;

final class Adapter
{
	private IdefixApi $api;

	private ?array $inventoryByBarcode = null;

	public function findRemoteProduct(string $code): ?array
	{
		$row = $this->inventoryRow($code);
		if (!$row || empty($row['barcode'])) {
			return null;
		}

		return [
			'code' => (string) $row['barcode'],
			'salePrice' => (float) ($row['price'] ?? $row['salePrice'] ?? 0),
			'listPrice' => (float) ($row['comparePrice'] ?? $row['price'] ?? 0),
		];
	}

	public function __construct(array $credentials = [])
	{
		$this->api = new IdefixApi(
			(string) ($credentials['api_key'] ?? ''),
			(string) ($credentials['api_secret'] ?? ''),
			(string) ($credentials['vendor_id'] ?? '')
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
		$start = $end->modify('-15 days');
		if (!empty($filters['date_from'])) {
			$parsed = self::parseDay((string) $filters['date_from'], $tz);
			if ($parsed !== null) {
				$start = $parsed;
			}
		}
		if (!empty($filters['date_to'])) {
			$parsed = self::parseDay((string) $filters['date_to'], $tz);
			if ($parsed !== null) {
				$end = $parsed->setTime(23, 59, 59);
			}
		}
		if ($end <= $start) {
			$end = $start->modify('+1 day');
		}

		$query = [
			'startDate' => $start->format('Y/m/d H:i:s'),
			'endDate' => $end->format('Y/m/d H:i:s'),
			'limit' => isset($filters['limit']) ? max(1, min(100, (int) $filters['limit'])) : 50,
			'sortByField' => 'updateAt',
			'sortDirection' => 'desc',
		];
		if (!empty($filters['orderNumber'])) {
			$query['orderNumber'] = (string) $filters['orderNumber'];
		}
		if (!empty($filters['ids'])) {
			$query['ids'] = (string) $filters['ids'];
		}
		if (!empty($filters['state'])) {
			$query['state'] = (string) $filters['state'];
		}
		return $this->collectShipments($query);
	}

	public function fetchOrdersByNumber(string $orderNumber): array
	{
		$orderNumber = trim($orderNumber);
		if ($orderNumber === '' || !$this->isConfigured()) {
			return [];
		}
		try {
			$byNumber = $this->collectShipments([
				'orderNumber' => $orderNumber,
				'limit' => 50,
				'sortByField' => 'updateAt',
				'sortDirection' => 'desc',
			]);
		} catch (\Throwable $e) {
			if (!ctype_digit($orderNumber)) {
				throw $e;
			}
			$byNumber = [];
		}
		if ($byNumber !== []) {
			return $byNumber;
		}
		if (ctype_digit($orderNumber)) {
			return $this->collectShipments([
				'ids' => $orderNumber,
				'limit' => 20,
			]);
		}
		return [];
	}

	private function collectShipments(array $query): array
	{
		$limit = isset($query['limit']) ? (int) $query['limit'] : 50;
		$out = [];
		$seen = [];
		$page = 1;
		while ($page <= 40) {
			$query['page'] = $page;
			$result = $this->api->shipmentList($query);
			if (!is_array($result) || IdefixApi::isApiError($result)) {
				if ($page === 1 && $out === []) {
					$msg = $this->api->lastError();
					if ($msg === '' && is_array($result)) {
						$msg = (string) ($result['message'] ?? '');
					}
					throw new \RuntimeException($msg !== '' ? $msg : 'İdefix sevkiyat listesi alınamadı');
				}
				break;
			}
			$rows = $result['items'] ?? [];
			if (!is_array($rows) || $rows === [] || isset($rows['_list'])) {
				break;
			}
			$added = 0;
			foreach ($rows as $row) {
				if (!is_array($row) || !isset($row['id'])) {
					continue;
				}
				$key = (string) $row['id'];
				if ($key === '' || isset($seen[$key])) {
					continue;
				}
				$seen[$key] = true;
				$out[] = $row;
				$added++;
			}
			if ($added === 0) {
				break;
			}
			$pageCount = (int) ($result['pageCount'] ?? 0);
			if ($pageCount > 0 && $page >= $pageCount) {
				break;
			}
			if ($added < $limit) {
				break;
			}
			$page++;
		}
		return $out;
	}

	private static function parseDay(string $value, \DateTimeZone $tz): ?\DateTimeImmutable
	{
		$value = trim($value);
		if ($value === '') {
			return null;
		}
		$dt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($value, 0, 10), $tz);
		return $dt instanceof \DateTimeImmutable ? $dt->setTime(0, 0, 0) : null;
	}

	public function fetchQuestions(array $filters = []): array
	{
		$kind = strtolower(trim((string) ($filters['kind'] ?? 'product')));
		if ($kind === 'order') {
			return $this->fetchOrderQuestions($filters);
		}
		return $this->fetchProductQuestions($filters);
	}

	private function fetchProductQuestions(array $filters): array
	{
		$empty = ['items' => [], 'error' => '', 'totalPages' => 0, 'page' => 1];
		if (!$this->isConfigured()) {
			$empty['error'] = 'İdefix API bilgileri eksik.';
			return $empty;
		}

		$page = max(1, (int) ($filters['page'] ?? 1));
		$limit = max(1, min(50, (int) ($filters['size'] ?? $filters['limit'] ?? 50)));
		$extra = [];
		if (!empty($filters['barcode'])) {
			$extra['barcode'] = (string) $filters['barcode'];
		}
		if (!empty($filters['sort']) && in_array($filters['sort'], ['newest', 'oldest'], true)) {
			$extra['sort'] = (string) $filters['sort'];
		}

		$result = $this->api->questionFilter($page, $limit, $extra);
		if (!is_array($result) || IdefixApi::isApiError($result)) {
			$empty['error'] = $this->api->lastError() !== '' ? $this->api->lastError() : 'İdefix ürün soruları alınamadı.';
			return $empty;
		}

		$items = self::unwrapQuestionItems($result);
		$totalPages = max(1, (int) ($result['pageCount'] ?? 1));
		if ($totalPages === 1 && isset($result['totalCount'], $result['limit'])) {
			$tc = (int) $result['totalCount'];
			$lim = max(1, (int) $result['limit']);
			if ($tc > $lim) {
				$totalPages = (int) ceil($tc / $lim);
			}
		}

		return [
			'items' => $items,
			'error' => '',
			'totalPages' => $totalPages,
			'page' => $page,
		];
	}

	private function fetchOrderQuestions(array $filters): array
	{
		$empty = ['items' => [], 'error' => '', 'totalPages' => 0, 'page' => 1];
		if (!$this->isConfigured()) {
			$empty['error'] = 'İdefix API bilgileri eksik.';
			return $empty;
		}

		$page = max(1, (int) ($filters['page'] ?? 1));
		$limit = max(1, min(50, (int) ($filters['size'] ?? $filters['limit'] ?? 50)));
		$extra = [];
		$status = strtolower(trim((string) ($filters['status'] ?? '')));
		if ($status === 'answered' || $status === 'unanswered') {
			$extra['status'] = $status;
		}
		if (!empty($filters['orderNumber'])) {
			$extra['orderNumber'] = (string) $filters['orderNumber'];
		}

		$result = $this->api->orderQuestionFilter($page, $limit, $extra);
		if (!is_array($result) || IdefixApi::isApiError($result)) {
			$empty['error'] = $this->api->lastError() !== '' ? $this->api->lastError() : 'İdefix sipariş soruları alınamadı.';
			return $empty;
		}

		$items = self::unwrapQuestionItems($result);
		$syncStatus = $status !== '' ? $status : 'unanswered';
		foreach ($items as $idx => $row) {
			if (is_array($row)) {
				$row['_idefixOrderStatus'] = $syncStatus;
				$items[$idx] = $row;
			}
		}

		$totalPages = max(1, (int) ($result['pageCount'] ?? 1));
		if ($totalPages === 1 && isset($result['totalCount'], $result['limit'])) {
			$tc = (int) $result['totalCount'];
			$lim = max(1, (int) $result['limit']);
			if ($tc > $lim) {
				$totalPages = (int) ceil($tc / $lim);
			}
		}

		return [
			'items' => $items,
			'error' => '',
			'totalPages' => $totalPages,
			'page' => $page,
		];
	}

	private static function unwrapQuestionItems(array $result): array
	{
		if (isset($result['items']) && is_array($result['items'])) {
			return array_values(array_filter($result['items'], 'is_array'));
		}
		return [];
	}

	public function answerQuestion(string $questionId, string $answer): bool
	{
		if (!$this->isConfigured()) {
			return false;
		}
		$questionId = trim($questionId);
		$answer = trim($answer);
		if ($questionId === '' || $answer === '') {
			return false;
		}

		$kind = 'product';
		$apiId = $questionId;
		if (strpos($questionId, 'o') === 0 && strlen($questionId) > 1) {
			$kind = 'order';
			$apiId = substr($questionId, 1);
		} elseif (strpos($questionId, 'p') === 0 && strlen($questionId) > 1) {
			$apiId = substr($questionId, 1);
		}

		if ($kind === 'order') {
			$result = $this->api->answerOrderQuestion($apiId, $answer, 1);
		} else {
			$result = $this->api->answerProductQuestion($apiId, $answer);
		}

		return is_array($result) && !IdefixApi::isApiError($result);
	}

	public function updateStockPrice(string $sku, float $listPrice, float $salePrice, int $stock): bool
	{
		$barcode = trim($sku);
		if ($barcode === '' || !$this->isConfigured() || $salePrice <= 0) {
			return false;
		}
		$compare = $listPrice > 0 ? $listPrice : $salePrice;
		if ($compare < $salePrice) {
			$compare = $salePrice;
		}
		$result = $this->api->inventoryUpload([[
			'barcode' => $barcode,
			'price' => round($salePrice, 2),
			'comparePrice' => round($compare, 2),
			'inventoryQuantity' => max(0, $stock),
			'deliveryDuration' => 1,
			'deliveryType' => 'regular',
		]]);
		if (!is_array($result) || IdefixApi::isApiError($result)) {
			return false;
		}
		$status = strtolower((string) ($result['status'] ?? ''));
		if ($status === 'failed' || $status === 'decline') {
			$reason = self::firstFailure($result);
			if ($reason !== '') {
				return false;
			}
			return false;
		}
		$items = $result['items'] ?? [];
		if (is_array($items)) {
			foreach ($items as $item) {
				if (!is_array($item)) {
					continue;
				}
				$itemStatus = strtolower((string) ($item['status'] ?? ''));
				if ($itemStatus === 'decline' || $itemStatus === 'failed') {
					return false;
				}
			}
		}
		return true;
	}

	private static function firstFailure(array $result): string
	{
		$items = $result['items'] ?? [];
		if (!is_array($items)) {
			return '';
		}
		foreach ($items as $item) {
			if (is_array($item) && !empty($item['failureReasons'])) {
				return (string) $item['failureReasons'];
			}
		}
		return '';
	}

	private function inventoryRow(string $barcode): ?array
	{
		$barcode = trim($barcode);
		if ($barcode === '' || !$this->isConfigured()) {
			return null;
		}
		if ($this->inventoryByBarcode === null) {
			$this->inventoryByBarcode = [];
			$result = $this->api->inventoryList();
			if (is_array($result) && !IdefixApi::isApiError($result)) {
				foreach (self::productRowsFromResponse($result) as $item) {
					if (!is_array($item)) {
						continue;
					}
					foreach (['barcode', 'vendorStockCode', 'stockCode', 'sku'] as $field) {
						$key = strtolower(trim((string) ($item[$field] ?? '')));
						if ($key !== '') {
							$this->inventoryByBarcode[$key] = $item;
						}
					}
				}
			}
		}
		return $this->inventoryByBarcode[strtolower($barcode)] ?? null;
	}

	private static function productRowsFromResponse(array $result): array
	{
		foreach (['products', 'items', 'content', 'data'] as $key) {
			$rows = $result[$key] ?? null;
			if (!is_array($rows) || $rows === []) {
				continue;
			}
			if (isset($rows[0]) && is_array($rows[0])) {
				$out = [];
				foreach ($rows as $row) {
					if (is_array($row)) {
						$out[] = $row;
					}
				}
				return $out;
			}
		}
		return [];
	}
}
