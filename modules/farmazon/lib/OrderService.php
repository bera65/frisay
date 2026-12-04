<?php

namespace Farmazon;

final class OrderService
{
	private const STATUSES = [
		1 => 'Created', 2 => 'ReadyToShip', 4 => 'Shipped',
		32 => 'Delivered', 64 => 'Cancelled', 512 => 'Shipped',
	];

	public static function syncOrders(?string $start = null, ?string $end = null): array
	{
		$count = 0;
		try {
			$today = new \DateTimeImmutable('today');
			$first = self::date($start, $today->modify('-29 days'));
			$last = min(self::date($end, $today), $today);
			if ($last < $first) {
				throw new \RuntimeException('Farmazon sipariş tarih aralığı geçersiz.');
			}
			$limit = $last->modify('+1 day');
			for ($from = $first; $from < $limit; $from = $to) {
				$to = min($from->modify('+30 days'), $limit);
				for ($page = 1; ; $page++) {
					$orders = Api::call('GET', '/Solds/GetOrders', [
						'startDate' => $from->format('Y-m-d'),
						'endDate' => $to->format('Y-m-d'),
						'orderState' => 0, 'page' => $page, 'count' => 100,
					]);
					if (!is_array($orders) || array_values($orders) !== $orders) {
						throw new \RuntimeException('Farmazon sipariş listesi geçersiz formattadır.');
					}
					foreach ($orders as $order) {
						self::save($order);
						$count++;
					}
					if (count($orders) < 100) {
						break;
					}
				}
			}
		} catch (\RuntimeException $e) {
			return ['ok' => false, 'count' => $count, 'message' => $e->getMessage()];
		}

		return ['ok' => true, 'count' => $count, 'message' => $count . ' Farmazon siparişi senkronize edildi.'];
	}

	private static function date(?string $value, \DateTimeImmutable $default): \DateTimeImmutable
	{
		if ($value === null || $value === '') {
			return $default;
		}
		$day = substr($value, 0, 10);
		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
		if (!$date || $date->format('Y-m-d') !== $day) {
			throw new \RuntimeException('Farmazon sipariş tarihi geçersiz.');
		}

		return $date;
	}

	public static function previewByOrderNumber(string $orderNumber): array
	{
		$known = \MarketplaceTables::findOrder('farmazon', $orderNumber);
		$id = (string) ($known['shipment_package_id'] ?? $orderNumber);
		if (!ctype_digit($id) || ltrim($id, '0') === '') {
			return ['ok' => false, 'message' => 'Yeni sipariş için Farmazon sayısal sipariş kimliğini girin. Referans numarası daha önce aktarılan siparişlerde kullanılabilir.'];
		}
		try {
			$order = Api::call('GET', '/Solds/GetOrder', ['orderId' => $id]);
			if (!is_array($order) || (string) ($order['orderId'] ?? '') !== ltrim($id, '0')) {
				throw new \RuntimeException('Farmazon siparişi bulunamadı.');
			}
			return ['ok' => true, 'payload' => $order];
		} catch (\RuntimeException $e) {
			return ['ok' => false, 'message' => $e->getMessage()];
		}
	}

	public static function importByOrderNumber(string $orderNumber): array
	{
		$preview = self::previewByOrderNumber($orderNumber);
		if (!$preview['ok']) {
			return $preview;
		}
		try {
			self::save($preview['payload']);
		} catch (\RuntimeException $e) {
			return ['ok' => false, 'message' => $e->getMessage()];
		}

		return ['ok' => true, 'count' => 1, 'message' => 'Farmazon siparişi aktarıldı.'];
	}

	private static function save(array $order): void
	{
		global $db;

		$row = self::map($order);
		$number = $row['order_number'];
		$lock = 'fshop-farmazon-' . sha1($row['shipment_package_id']);
		\MarketplaceTables::ensureSchema();
		\StockAnalysis::ensureSchema();
		if ((int) \DB::getValue('SELECT GET_LOCK(?, 10)', [$lock]) !== 1) {
			throw new \RuntimeException('Farmazon siparişi başka bir işlemde senkronize ediliyor.');
		}

		$changes = [];
		$warnings = [];
		$lines = json_decode($row['lines_json'], true);
		try {
			$db->beginTransaction();
			$existing = \MarketplaceTables::findOrder('farmazon', $number, $row['shipment_package_id']);
			$previous = json_decode((string) ($existing['raw_json'] ?? ''), true);
			$raw = json_decode($row['raw_json'], true);
			// Existing imports and first-time historical deliveries may already be reflected in local stock.
			$applied = $existing ? ($previous['fshop_stock_applied'] ?? null)
				: (in_array($row['status'], ['Created', 'ReadyToShip', 'Shipped'], true) ? [] : null);

			if (is_array($applied)) {
				$cancelled = $row['status'] === 'Cancelled';
				$quantities = [];
				if ($cancelled) {
					$quantities = $applied;
				} else {
					foreach ($lines as $line) {
						$id = (int) $line['id_product'];
						if ($id > 0 && $line['quantity'] > 0) {
							$quantities[$id] = ($quantities[$id] ?? 0) + $line['quantity'];
						}
					}
				}

				ksort($quantities, SORT_NUMERIC);
				foreach ($quantities as $id => $quantity) {
					$quantity = $cancelled ? $quantity : $quantity - ($applied[$id] ?? 0);
					if ($quantity <= 0) {
						continue;
					}

					$stock = $cancelled ? $quantity : -$quantity;
					$change = self::moveStock((int) $id, (int) $stock);
					if ($change === null) {
						$warnings[$id] = 'Farmazon siparişi ' . $number . ' için stok güncellenemedi. Ürün türünü ve stok miktarını kontrol edin.';
						continue;
					}
					$changes[$id] = $change;
					if ($cancelled) {
						unset($applied[$id]);
					} else {
						$applied[$id] = ($applied[$id] ?? 0) + $quantity;
					}
				}
			}

			$raw['fshop_stock_applied'] = $applied;
			$row['raw_json'] = json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
			$orderId = \MarketplaceTables::upsertOrder('farmazon', $row);
			$state = $applied ? 1 : ($row['status'] === 'Cancelled' && is_array($applied) ? 2 : 0);
			if (!$orderId || !\DB::execute('UPDATE marketplace_orders SET stock_deducted = ?, raw_json = ? WHERE id = ?', [$state, $row['raw_json'], $orderId])) {
				throw new \RuntimeException('Farmazon siparişi ve stok hareketi kaydedilemedi.');
			}
			$db->commit();
		} catch (\Throwable $e) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			throw $e;
		} finally {
			\DB::getValue('SELECT RELEASE_LOCK(?)', [$lock]);
		}

		foreach ($warnings as $id => $warning) {
			\MarketplaceLog::write(\MarketplaceLog::TYPE_STOCK_CHANGE, $warning, 'farmazon', $number, (int) $id);
		}
		foreach ($changes as $id => [$before, $after]) {
			\MarketplaceLog::stockChange('farmazon', (string) $id, $before, $after,
				($after > $before ? 'ORDER_CANCEL' : 'ORDER') . ' [' . $number . ']', (int) $id, $number);
			foreach (\Marketplace::syncProductStockAcrossPlatforms((int) $id, 'farmazon') as $platform => $result) {
				if (empty($result['ok'])) {
					\MarketplaceLog::write(\MarketplaceLog::TYPE_STOCK_CHANGE,
						$platform . ' stok gönderimi başarısız: ' . ($result['message'] ?? 'Bilinmeyen hata'),
						'farmazon', $number, (int) $id, ['target' => $platform]);
				}
			}
		}
	}

	private static function moveStock(int $idProduct, int $quantity): ?array
	{
		$row = \DB::execute('SELECT stock FROM products WHERE id_product = ? FOR UPDATE', [$idProduct]);
		$product = $row ? \Product::getByIdAdmin($idProduct) : null;
		if (!$product || \Product::isPackProduct($product) || \ProductVariation::hasVariations($idProduct)
			|| \VirtualProduct::isVirtualProduct($product)) {
			return null;
		}

		$before = (float) $row[0]['stock'];
		if ($quantity < 0) {
			if (!\Product::decreaseStock($idProduct, -$quantity)) {
				return null;
			}
		} elseif (!\DB::execute('UPDATE products SET stock = stock + ? WHERE id_product = ?', [$quantity, $idProduct])) {
			throw new \RuntimeException('İptal edilen Farmazon siparişinin stoğu iade edilemedi.');
		} else {
			\StockAnalysis::touchStockEmptyAt($idProduct, $before, $before + $quantity);
		}

		return [$before, $before + $quantity];
	}

	public static function map(array $order): array
	{
		$id = (string) ($order['orderId'] ?? '');
		if (!ctype_digit($id) || $id === '0') {
			throw new \RuntimeException('Farmazon sipariş kimliği geçersiz.');
		}
		$lines = [];
		$productId = 0;
		foreach ($order['orderDetails'] ?? [] as $line) {
			$listing = (string) ($line['orderDetailListingId'] ?? '');
			$local = ProductSyncService::findProductId($listing);
			$productId = $productId ?: $local;
			$lines[] = [
				'id_product' => $local,
				'productName' => (string) ($line['orderDetailProductName'] ?? ''),
				'barcode' => (string) ($line['orderDetailProductBarcode'] ?? ''),
				'stockCode' => (string) ($line['orderDetailSKU'] ?? ''),
				'quantity' => (int) ($line['orderDetailListingCount'] ?? 0),
				'price' => (float) ($line['orderDetailListingPrice'] ?? 0),
			];
		}
		$date = strtotime((string) ($order['orderDate'] ?? ''));
		$tracking = trim((string) ($order['shipmentFollowUpNo'] ?? ''));
		$raw = $order;
		$raw['shipmentAddress'] = [
			'address1' => (string) ($order['buyerDeliveryAddress'] ?? ''),
			'city' => (string) ($order['buyerDeliveryCity'] ?? ''),
			'district' => (string) ($order['buyerDeliveryTown'] ?? ''),
		];
		$trackingLink = (string) ($order['shipmentFollowUpLink'] ?? '');
		return [
			'order_number' => trim((string) ($order['orderReferenceNo'] ?? '')) ?: $id,
			'shipment_package_id' => $id,
			'status' => self::STATUSES[(int) ($order['orderStateId'] ?? 0)] ?? (string) ($order['orderState'] ?? ''),
			'customer_name' => mb_substr((string) ($order['buyerFullName'] ?? ''), 0, 255),
			'total_price' => (float) ($order['orderPrice'] ?? 0),
			'total_price_confirmed' => isset($order['orderPrice']),
			'cargo_provider' => (string) ($order['shipmentCompany'] ?? ''),
			'cargo_tracking_number' => $tracking !== '' ? $tracking : (string) ($order['shipmentCargoCode'] ?? ''),
			'cargo_tracking_link' => preg_match('~^https?://~i', $trackingLink) ? $trackingLink : '',
			'id_product' => $productId,
			'lines_json' => json_encode($lines, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
			'raw_json' => json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
			'order_date' => $date === false ? null : date('Y-m-d H:i:s', $date),
		];
	}
}