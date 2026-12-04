<?php

final class MarketplaceOrderStock
{
	public static function save(string $platform, array $row): void
	{
		global $db;

		$number = $row['order_number'];
		$lock = 'fshop-marketplace-' . sha1($platform . ':' . $row['shipment_package_id']);
		\MarketplaceTables::ensureSchema();
		\StockAnalysis::ensureSchema();
		if ((int) \DB::getValue('SELECT GET_LOCK(?, 10)', [$lock]) !== 1) {
			throw new \RuntimeException('Pazaryeri siparişi başka bir işlemde senkronize ediliyor.');
		}

		$changes = [];
		$warnings = [];
		$lines = json_decode($row['lines_json'], true);
		try {
			$db->beginTransaction();
			$existing = \MarketplaceTables::findOrder($platform, $number, $row['shipment_package_id'], true);
			$previous = json_decode((string) ($existing['raw_json'] ?? ''), true);
			$raw = json_decode($row['raw_json'], true);
			// Existing imports and first-time historical deliveries may already be reflected in local stock.
			$applied = $existing ? ($previous['fshop_stock_applied'] ?? null)
				: (in_array($row['status'], ['Delivered', 'Cancelled', 'Returned', 'UnSupplied', 'UnDelivered'], true) ? null : []);

			if (is_array($applied)) {
				$cancelled = in_array($row['status'], ['Cancelled', 'Returned', 'UnSupplied'], true);
				$eligible = $cancelled || in_array($row['status'], ['Created', 'Picking', 'ReadyToShip', 'Invoiced', 'Shipped', 'AtCollectionPoint', 'Delivered'], true);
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
					if (!$eligible || $quantity <= 0) {
						continue;
					}

					$stock = $cancelled ? $quantity : -$quantity;
					$change = self::moveStock((int) $id, (int) $stock);
					if ($change === null) {
						$warnings[$id] = 'Pazaryeri siparişi ' . $number . ' için stok güncellenemedi. Ürün türünü ve stok miktarını kontrol edin.';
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
			$orderId = \MarketplaceTables::upsertOrder($platform, $row, true, true);
			$state = $applied ? 1 : ($existing && in_array($row['status'], ['Cancelled', 'Returned', 'UnSupplied'], true) && is_array($applied) ? 2 : 0);
			if (!$orderId || !\DB::execute('UPDATE marketplace_orders SET stock_deducted = ?, raw_json = ? WHERE id = ?', [$state, $row['raw_json'], $orderId])) {
				throw new \RuntimeException('Pazaryeri siparişi ve stok hareketi kaydedilemedi.');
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
			\MarketplaceLog::write(\MarketplaceLog::TYPE_STOCK_CHANGE, $warning, $platform, $number, (int) $id);
		}
		foreach ($changes as $id => [$before, $after]) {
			\MarketplaceLog::stockChange($platform, (string) $id, $before, $after,
				($after > $before ? 'ORDER_CANCEL' : 'ORDER') . ' [' . $number . ']', (int) $id, $number);
			foreach (\Marketplace::syncProductStockAcrossPlatforms((int) $id, $platform) as $target => $result) {
				if (empty($result['ok'])) {
					\MarketplaceLog::write(\MarketplaceLog::TYPE_STOCK_CHANGE,
						$target . ' stok gönderimi başarısız: ' . ($result['message'] ?? 'Bilinmeyen hata'),
						$platform, $number, (int) $id, ['target' => $target]);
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
			throw new \RuntimeException('İptal edilen pazaryeri siparişinin stoğu iade edilemedi.');
		} else {
			\StockAnalysis::touchStockEmptyAt($idProduct, $before, $before + $quantity);
		}

		return [$before, $before + $quantity];
	}
}
