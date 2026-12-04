<?php

/**
 * Raster görselleri WebP olarak kaydetme ve mevcut ürün dosyalarını çözümleme.
 */
class ImageWebp
{
	public const DEFAULT_QUALITY = 86;

	public const PRODUCT_EXT = 'webp';

	public const LEGACY_PRODUCT_EXT = 'jpg';

	public static function canEncode(): bool
	{
		return function_exists('imagewebp') && function_exists('imagecreatefromstring');
	}

	/**
	 * @param resource|\GdImage $img
	 */
	public static function prepareAlpha($img): void
	{
		if (!is_resource($img) && !is_object($img)) {
			return;
		}

		if (function_exists('imagepalettetotruecolor')) {
			@imagepalettetotruecolor($img);
		}

		imagealphablending($img, true);
		imagesavealpha($img, true);
	}

	/**
	 * @return resource|\GdImage|null
	 */
	public static function createFromBinary(string $binary)
	{
		if ($binary === '') {
			return null;
		}

		$img = @imagecreatefromstring($binary);

		if (!$img) {
			return null;
		}

		self::prepareAlpha($img);

		return $img;
	}

	/**
	 * @param resource|\GdImage $img
	 */
	public static function saveToPath($img, string $destPath, int $quality = self::DEFAULT_QUALITY): bool
	{
		$ext = strtolower(pathinfo($destPath, PATHINFO_EXTENSION));
		$quality = max(0, min(100, $quality));

		if ($ext === 'webp' && self::canEncode()) {
			return imagewebp($img, $destPath, $quality);
		}

		if ($ext === 'jpg' || $ext === 'jpeg') {
			return imagejpeg($img, $destPath, $quality);
		}

		if ($ext === 'png' && function_exists('imagepng')) {
			return imagepng($img, $destPath, 6);
		}

		if ($ext === 'gif' && function_exists('imagegif')) {
			return imagegif($img, $destPath);
		}

		return false;
	}

	public static function writeRasterBinary(string $binary, string $destPath, int $quality = self::DEFAULT_QUALITY): bool
	{
		$img = self::createFromBinary($binary);

		if (!$img) {
			return false;
		}

		$ok = self::saveToPath($img, $destPath, $quality);
		imagedestroy($img);

		return $ok;
	}

	/** @var array<int, string> */
	private static $slugByImage = [];

	/**
	 * Dosya adı: urun-slug-12.webp
	 */
	public static function imageSlug(string $slug): string
	{
		$slug = strtolower(trim($slug));
		$slug = str_replace(['_', ' '], '-', $slug);
		$slug = preg_replace('/[^a-z0-9-]+/', '-', $slug) ?? '';
		$slug = preg_replace('/-+/', '-', $slug) ?? '';
		$slug = trim($slug, '-');

		if (strlen($slug) > 80) {
			$slug = rtrim(substr($slug, 0, 80), '-');
		}

		return $slug !== '' ? $slug : 'urun';
	}

	public static function productFilePath(int $idImage, string $slug, string $ext): string
	{
		$ext = strtolower($ext) === 'jpeg' ? 'jpg' : strtolower($ext);

		return self::productsDir() . '/' . self::imageSlug($slug) . '-' . $idImage . '.' . $ext;
	}

	public static function slugForImage(int $idImage): string
	{
		if ($idImage <= 0) {
			return 'urun';
		}

		if (isset(self::$slugByImage[$idImage])) {
			return self::$slugByImage[$idImage];
		}

		$link = '';

		if (class_exists('DB', false)) {
			$value = DB::getValue(
				'SELECT p.product_link FROM images i INNER JOIN products p ON p.id_product = i.id_product WHERE i.id_image = ? LIMIT 1',
				[$idImage]
			);
			$link = is_string($value) ? $value : '';
		}

		self::$slugByImage[$idImage] = self::imageSlug($link);

		return self::$slugByImage[$idImage];
	}

	public static function syncProductImageNames(int $idProduct): void
	{
		if ($idProduct <= 0 || !class_exists('DB', false)) {
			return;
		}

		$link = DB::getValue('SELECT product_link FROM products WHERE id_product = ? LIMIT 1', [$idProduct]);
		$slug = self::imageSlug(is_string($link) ? $link : '');
		$rows = DB::execute('SELECT id_image FROM images WHERE id_product = ?', [$idProduct]) ?: [];

		foreach ($rows as $row) {
			$idImage = (int) ($row['id_image'] ?? 0);

			if ($idImage <= 0) {
				continue;
			}

			unset(self::$slugByImage[$idImage]);
			self::resolveProductImagePath($idImage, $slug);
		}
	}

	/**
	 * Ürün görseli dosya yolu. Eski sayısal ad varsa slug-id dosyasına taşınır.
	 */
	public static function resolveProductImagePath(int $idImage, ?string $slug = null): ?string
	{
		if ($idImage <= 0) {
			return null;
		}

		$slug = self::imageSlug($slug !== null && $slug !== '' ? $slug : self::slugForImage($idImage));
		$dir = self::productsDir();

		foreach (self::productExtensions() as $ext) {
			$file = $dir . '/' . $slug . '-' . $idImage . '.' . $ext;

			if (is_file($file)) {
				return $file;
			}
		}

		$found = self::findLegacyProductFile($idImage);

		if ($found === null) {
			return null;
		}

		$ext = strtolower(pathinfo($found, PATHINFO_EXTENSION));
		$ext = $ext === 'jpeg' ? 'jpg' : $ext;
		$target = $dir . '/' . $slug . '-' . $idImage . '.' . $ext;

		if ($found !== $target) {
			if (is_file($target)) {
				@unlink($target);
			}

			if (!@rename($found, $target)) {
				return $found;
			}
		}

		self::removeLegacyNumeric($idImage);

		return $target;
	}

	public static function productImageRelativeUrl(int $idImage, ?string $slug = null): ?string
	{
		$file = self::resolveProductImagePath($idImage, $slug);

		if ($file === null) {
			return null;
		}

		return 'img/products/' . basename($file);
	}

	/**
	 * @return array{success: bool, message?: string, ext?: string}
	 */
	public static function writeProductImage(int $idImage, string $binary, ?string $slug = null): array
	{
		if ($idImage <= 0 || $binary === '') {
			return ['success' => false, 'message' => 'Geçersiz görsel'];
		}

		$dir = dirname(__DIR__) . '/img/products';

		if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
			return ['success' => false, 'message' => 'Görsel klasörü oluşturulamadı'];
		}

		$img = self::createFromBinary($binary);

		if (!$img) {
			return ['success' => false, 'message' => 'Görsel işlenemedi'];
		}

		self::unlinkProductImage($idImage);
		$slug = self::imageSlug($slug ?? self::slugForImage($idImage));
		$legacy = self::productFilePath($idImage, $slug, self::LEGACY_PRODUCT_EXT);
		$webp = self::productFilePath($idImage, $slug, self::PRODUCT_EXT);

		if (self::canEncode() && self::saveToPath($img, $webp)) {
			imagedestroy($img);

			return ['success' => true, 'ext' => self::PRODUCT_EXT];
		}

		if (self::saveToPath($img, $legacy)) {
			imagedestroy($img);

			return ['success' => true, 'ext' => self::LEGACY_PRODUCT_EXT];
		}

		imagedestroy($img);

		return ['success' => false, 'message' => 'Görsel kaydedilemedi'];
	}

	public static function unlinkProductImage(int $idImage): void
	{
		if ($idImage <= 0) {
			return;
		}

		self::removeLegacyNumeric($idImage);
		$dir = self::productsDir();

		foreach (self::productExtensions() as $ext) {
			$matches = glob($dir . '/*-' . $idImage . '.' . $ext);

			if (!is_array($matches)) {
				continue;
			}

			foreach ($matches as $match) {
				if (is_file($match) && self::fileBelongsToImage($match, $idImage)) {
					@unlink($match);
				}
			}
		}

		unset(self::$slugByImage[$idImage]);
	}

	private static function productsDir(): string
	{
		return dirname(__DIR__) . '/img/products';
	}

	/** @return string[] */
	private static function productExtensions(): array
	{
		return [self::PRODUCT_EXT, self::LEGACY_PRODUCT_EXT, 'jpeg', 'png'];
	}

	private static function findLegacyProductFile(int $idImage): ?string
	{
		$dir = self::productsDir();

		foreach (self::productExtensions() as $ext) {
			$file = $dir . '/' . $idImage . '.' . $ext;

			if (is_file($file)) {
				return $file;
			}
		}

		foreach (self::productExtensions() as $ext) {
			$matches = glob($dir . '/*-' . $idImage . '.' . $ext);

			if (!is_array($matches)) {
				continue;
			}

			foreach ($matches as $match) {
				if (is_file($match) && self::fileBelongsToImage($match, $idImage)) {
					return $match;
				}
			}
		}

		return null;
	}

	private static function removeLegacyNumeric(int $idImage): void
	{
		$dir = self::productsDir();

		foreach (self::productExtensions() as $ext) {
			$file = $dir . '/' . $idImage . '.' . $ext;

			if (is_file($file)) {
				@unlink($file);
			}
		}
	}

	private static function fileBelongsToImage(string $file, int $idImage): bool
	{
		$base = pathinfo($file, PATHINFO_FILENAME);
		$suffix = '-' . $idImage;

		return strlen($base) > strlen($suffix) && substr($base, -strlen($suffix)) === $suffix;
	}

	/**
	 * Medya / kategori yüklemelerinde JPG ve PNG → WebP (GIF olduğu gibi kalır).
	 *
	 * @return array{ext: string, binary: string}|null
	 */
	public static function normalizeUploadToWebp(string $ext, string $binary): ?array
	{
		$ext = $ext === 'jpeg' ? 'jpg' : strtolower($ext);

		if ($ext === 'gif' || $ext === 'webp') {
			return null;
		}

		if (!in_array($ext, ['jpg', 'png'], true)) {
			return null;
		}

		if (!self::canEncode()) {
			return null;
		}

		$img = self::createFromBinary($binary);

		if (!$img) {
			return null;
		}

		$tmp = tempnam(sys_get_temp_dir(), 'fshop_webp_');

		if ($tmp === false) {
			imagedestroy($img);

			return null;
		}

		$webpPath = $tmp . '.webp';
		@unlink($tmp);

		if (!imagewebp($img, $webpPath, self::DEFAULT_QUALITY)) {
			imagedestroy($img);
			@unlink($webpPath);

			return null;
		}

		imagedestroy($img);
		$out = @file_get_contents($webpPath);
		@unlink($webpPath);

		if (!is_string($out) || $out === '') {
			return null;
		}

		return ['ext' => 'webp', 'binary' => $out];
	}

	public static function mimeForExtension(string $ext): string
	{
		switch (strtolower($ext)) {
			case 'webp':
				return 'image/webp';
			case 'png':
				return 'image/png';
			case 'gif':
				return 'image/gif';
			case 'jpg':
			case 'jpeg':
			default:
				return 'image/jpeg';
		}
	}
}
