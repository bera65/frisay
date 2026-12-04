<?php

final class OrderPacking
{
	private const WAITING = 'package = 0 AND status IN (?, ?, ?)';
	private const STATUSES = [Order::STATUS_PENDING, Order::STATUS_PAID, Order::STATUS_PROCESSING];

	public static function countWaiting(): int
	{
		return (int) DB::getValue('SELECT COUNT(*) FROM orders WHERE ' . self::WAITING, self::STATUSES);
	}

	public static function getWaiting(int $limit, int $offset): array
	{
		return DB::execute(
			'SELECT id_order, reference, customer_name, tracking_number, date_add FROM orders WHERE '
			. self::WAITING . ' ORDER BY id_order ASC LIMIT ' . $limit . ' OFFSET ' . $offset,
			self::STATUSES
		) ?: [];
	}

	public static function find(string $code, int $idOrder): array
	{
		if ($idOrder > 0) {
			$matches = DB::execute('SELECT id_order, reference, package, status FROM orders WHERE id_order = ?', [$idOrder]);
		} else {
			$orderNumber = ltrim($code, '#');
			$numericId = ctype_digit($orderNumber) && strlen($orderNumber) <= 10 ? (int) $orderNumber : 0;
			$matches = DB::execute(
				'SELECT id_order, reference, package, status FROM orders
				WHERE tracking_number = ? OR reference = ? OR id_order = ? LIMIT 2',
				[$code, $orderNumber, $numericId]
			);
		}

		if (!$matches) {
			return self::fail('Sipariş bulunamadı.');
		}
		if (count($matches) > 1) {
			return self::fail('Bu kod birden fazla siparişle eşleşti. Listeden ilgili siparişi açın.');
		}
		$order = $matches[0];
		if ((int) $order['package'] === 1) {
			return self::fail('Bu sipariş zaten paketlendi.');
		}
		if (!in_array((int) $order['status'], self::STATUSES, true)) {
			return self::fail('Sipariş durumu paketlemeye uygun değil.');
		}

		$lines = DB::execute(
			'SELECT od.id_order_detail, od.id_product, od.id_variation, od.product_name, od.variation_label, od.qty,
				COALESCE(NULLIF(TRIM(pv.barcode), \'\'), TRIM(p.barcode), \'\') AS barcode
			FROM order_detail od
			LEFT JOIN products p ON p.id_product = od.id_product
			LEFT JOIN product_variations pv ON pv.id_variation = od.id_variation AND pv.id_product = od.id_product
			WHERE od.id_order = ? ORDER BY od.id_order_detail',
			[(int) $order['id_order']]
		);
		if (!$lines) {
			return self::fail('Siparişte paketlenecek ürün bulunamadı.');
		}

		$items = [];
		foreach ($lines as $line) {
			$items[] = [
				'id' => (int) $line['id_order_detail'],
				'product' => $line['id_product'] . ':' . $line['id_variation'],
				'name' => $line['product_name'],
				'variation' => $line['variation_label'],
				'barcode' => $line['barcode'],
				'quantity' => self::quantityUnits($line['qty']),
			];
		}

		return ['success' => true, 'id' => (int) $order['id_order'], 'reference' => $order['reference'], 'items' => $items];
	}

	public static function complete(int $idOrder, array $quantities): array
	{
		global $db;

		$db->beginTransaction();
		try {
			$stmt = $db->prepare('SELECT * FROM orders WHERE id_order = ? FOR UPDATE');
			$stmt->execute([$idOrder]);
			$order = $stmt->fetch(PDO::FETCH_ASSOC);
			if (!$order) {
				$db->rollBack();
				return self::fail('Sipariş bulunamadı.');
			}
			if ((int) $order['package'] === 1) {
				$db->rollBack();
				return ['success' => true, 'packed_at' => $order['packed_at']];
			}

			$oldStatus = (int) $order['status'];
			if (!in_array($oldStatus, self::STATUSES, true)) {
				$db->rollBack();
				return self::fail('Sipariş durumu paketlemeye uygun değil.');
			}

			$stmt = $db->prepare('SELECT id_order_detail, qty FROM order_detail WHERE id_order = ? FOR UPDATE');
			$stmt->execute([$idOrder]);
			$lines = $stmt->fetchAll(PDO::FETCH_ASSOC);
			$expected = [];
			foreach ($lines as $line) {
				$expected[(int) $line['id_order_detail']] = self::quantityUnits($line['qty']);
			}

			ksort($expected);
			ksort($quantities);
			if ($expected === [] || $expected !== $quantities) {
				$db->rollBack();
				return self::fail('Ürün adetleri eşleşmedi. Siparişi yeniden açıp kontrol edin.');
			}

			$changes = [
				'package' => 1,
				'packed_at' => date('Y-m-d H:i:s'),
				'status' => Order::STATUS_PROCESSING,
			];
			$stmt = $db->prepare('UPDATE orders SET package = ?, packed_at = ?, status = ? WHERE id_order = ?');
			$stmt->execute([$changes['package'], $changes['packed_at'], $changes['status'], $idOrder]);
			$db->commit();
		} catch (Throwable $error) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			throw $error;
		}

		Order::dispatchAdminUpdate($idOrder, $order, $oldStatus, $changes);

		return ['success' => true, 'packed_at' => $changes['packed_at']];
	}

	private static function quantityUnits($quantity): int
	{
		// Sipariş adetleri veritabanında üç ondalık basamakla tutulur.
		return (int) round((float) $quantity * 1000);
	}

	private static function fail(string $message): array
	{
		return ['success' => false, 'message' => $message];
	}
}
