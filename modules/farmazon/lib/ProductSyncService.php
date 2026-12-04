<?php

namespace Farmazon;

final class ProductSyncService
{
	public static function isConfigured(): bool
	{
		return Api::isConfigured();
	}

	public static function findMapping(int $idProduct): ?array
	{
		$row = \DB::getRowSafe('farmazon_products', 'id_product = ?', [$idProduct]);
		return is_array($row) ? $row : null;
	}

	public static function findProductId(string $listing): int
	{
		return ctype_digit($listing)
			? (int) \DB::getValue('SELECT id_product FROM farmazon_products WHERE listing_id = ?', [$listing])
			: 0;
	}

	public static function isLinked(?array $mapping): bool
	{
		return !empty($mapping['listing_id']);
	}

	public static function linkExistingProduct(int $idProduct, string $listing = ''): array
	{
		$listing = ltrim(trim($listing), '0');
		if (!ctype_digit($listing) || !\Product::getByIdAdmin($idProduct)) {
			return ['ok' => false, 'message' => 'Geçerli bir FShop ürün kimliği ve Farmazon ilan kimliği girin.'];
		}
		try {
			$remote = Api::call('GET', '/Listings/GetListing', ['listingId' => $listing]);
			if (!is_array($remote) || (string) ($remote['id'] ?? '') !== $listing) {
				throw new \RuntimeException('Farmazon ilanı bulunamadı.');
			}
			$price = self::remotePrice($remote);
			self::ensurePriceColumn();
			$current = self::findMapping($idProduct);
			if ((string) ($current['listing_id'] ?? '') !== $listing) {
				$saved = $current
					? \DB::update('farmazon_products', ['listing_id' => $listing, 'sale_price' => $price], 'id_product = :product', ['product' => $idProduct])
					: \DB::execute('INSERT INTO farmazon_products (id_product, listing_id, sale_price) VALUES (?, ?, ?)', [$idProduct, $listing, $price]);
				if ($saved === false) {
					$linkedProduct = self::findProductId($listing);
					if ($linkedProduct !== $idProduct) {
						throw new \RuntimeException($linkedProduct > 0
							? 'Bu Farmazon ilanı FShop ürün #' . $linkedProduct . ' ile zaten eşleşmiş.'
							: 'Farmazon eşlemesi veritabanına kaydedilemedi.');
					}
				}
			} else {
				self::savePrice($idProduct, $listing, $price);
			}
			return ['ok' => true, 'message' => 'Farmazon ilanı eşlendi.', 'mapping' => self::findMapping($idProduct)];
		} catch (\RuntimeException $e) {
			return ['ok' => false, 'message' => $e->getMessage()];
		}
	}

	public static function unlinkProduct(int $idProduct): array
	{
		$ok = \DB::execute('DELETE FROM farmazon_products WHERE id_product = ?', [$idProduct]) !== false;
		return ['ok' => $ok, 'message' => $ok ? 'Farmazon ilan eşlemesi kaldırıldı.' : 'İlan eşlemesi kaldırılamadı.'];
	}

	public static function refreshPrice(int $idProduct): array
	{
		$listing = (string) (self::findMapping($idProduct)['listing_id'] ?? '');
		try {
			if ($listing === '') {
				throw new \RuntimeException('Önce Farmazon ilanını ürüne bağlayın.');
			}
			$remote = Api::call('GET', '/Listings/GetListing', ['listingId' => $listing]);
			$price = self::remotePrice($remote);
			self::savePrice($idProduct, $listing, $price);

			return self::priceResult($idProduct, $listing, true, 'Farmazon fiyatı alındı.', 'fetch', $price);
		} catch (\RuntimeException $e) {
			return self::priceResult($idProduct, $listing, false, $e->getMessage(), 'fetch');
		}
	}

	public static function updatePriceStock(int $idProduct, ?float $saleOverride = null): array
	{
		$product = \Product::getByIdAdmin($idProduct);
		$mapping = self::findMapping($idProduct);
		$listing = (string) ($mapping['listing_id'] ?? '');
		$price = round($saleOverride ?? (float) ($mapping['sale_price'] ?? $product['price'] ?? 0), 2);
		if (!$product || $listing === '' || !is_finite($price) || $price <= 0) {
			return self::priceResult($idProduct, $listing, false, 'Farmazon ilanı eşlenmiş olmalı ve satış fiyatı sıfırdan büyük olmalıdır.', 'send');
		}
		try {
			self::ensurePriceColumn();
			$result = self::send('/Listings/UpdateListingsPriceAndStockOnly', [
				'id' => (int) $listing, 'price' => $price,
				'stock' => max(0, (int) \Product::getStock($product)),
			]);
			if ($result['ok']) {
				self::savePrice($idProduct, $listing, $price);
			}

			return self::priceResult($idProduct, $listing, $result['ok'], $result['message'], 'send', $price);
		} catch (\RuntimeException $e) {
			return self::priceResult($idProduct, $listing, false, $e->getMessage(), 'send', $price);
		}
	}

	private static function remotePrice($remote): float
	{
		$price = $remote['price'] ?? null;
		if (!is_numeric($price) || (float) $price <= 0) {
			throw new \RuntimeException('Farmazon ilanı için geçerli bir satış fiyatı dönmedi.');
		}
		return (float) $price;
	}

	private static function ensurePriceColumn(): void
	{
		static $ready = false;
		if ($ready) {
			return;
		}
		$query = "SELECT COUNT(*) FROM information_schema.columns
			WHERE table_schema = DATABASE() AND table_name = 'farmazon_products' AND column_name = 'sale_price'";
		if (!(int) \DB::getValue($query)
			&& !\DB::execute('ALTER TABLE farmazon_products ADD COLUMN sale_price DECIMAL(15,2) NULL')
			&& !(int) \DB::getValue($query)) {
			throw new \RuntimeException('Farmazon fiyat alanı oluşturulamadı.');
		}
		$ready = true;
	}

	private static function savePrice(int $idProduct, string $listing, float $price): void
	{
		self::ensurePriceColumn();
		if (!\DB::execute('UPDATE farmazon_products SET sale_price = ? WHERE id_product = ? AND listing_id = ?', [$price, $idProduct, $listing])) {
			throw new \RuntimeException('Farmazon fiyatı yerel veritabanına kaydedilemedi.');
		}
	}

	private static function priceResult(int $idProduct, string $listing, bool $ok, string $message, string $operation, ?float $price = null): array
	{
		\MarketplaceLog::write(\MarketplaceLog::TYPE_PRICE_UPDATE, ($ok ? 'Başarılı: ' : 'Başarısız: ') . $message,
			'farmazon', $listing, $idProduct, ['operation' => $operation, 'ok' => $ok, 'price' => $price]);

		return ['ok' => $ok, 'message' => $message];
	}

	public static function syncStock(int $idProduct): ?array
	{
		$mapping = self::findMapping($idProduct);
		if (!self::isLinked($mapping)) {
			return null;
		}
		$product = \Product::getByIdAdmin($idProduct);
		if (!$product) {
			return null;
		}
		$id = (int) $mapping['listing_id'];
		$stock = max(0, (int) \Product::getStock($product));
		if ($stock > 0) {
			return self::send('/Listings/UpdateListingsStockOnly', ['id' => $id, 'stock' => $stock]);
		}

		try {
			$remote = Api::call('GET', '/Listings/GetListing', ['listingId' => $id]);
			if ((float) ($remote['price'] ?? 0) <= 0) {
				throw new \RuntimeException('Farmazon ilanının geçerli fiyatı alınamadı.');
			}
			return self::send('/Listings/UpdateListingsPriceAndStockOnly', ['id' => $id, 'stock' => 0, 'price' => (float) $remote['price']]);
		} catch (\RuntimeException $e) {
			return ['ok' => false, 'message' => $e->getMessage()];
		}
	}

	private static function send(string $path, array $listing): array
	{
		try {
			$result = Api::call('PUT', $path, [], [$listing]);
			if (($result[0]['success'] ?? false) !== true) {
				$error = $result[0]['errors'][0] ?? [];
				$code = (int) ($error['statusCode'] ?? 0);
				$detail = mb_substr(trim(strip_tags((string) ($error['message'] ?? ''))), 0, 350);
				throw new \RuntimeException('Farmazon ilan güncellemesini reddetti' . ($code ? ' (kod ' . $code . ')' : '') . ($detail !== '' ? ': ' . $detail : '.'));
			}
			return ['ok' => true, 'message' => 'Farmazon ilanı güncellendi.'];
		} catch (\RuntimeException $e) {
			return ['ok' => false, 'message' => $e->getMessage()];
		}
	}
}