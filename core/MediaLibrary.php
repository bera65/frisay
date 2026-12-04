<?php

class MediaLibrary
{
	private const ALLOWED_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
	private const DOCUMENT_MIMES = [
		'pdf' => ['application/pdf'],
		'zip' => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip'],
		'txt' => ['text/plain', 'application/octet-stream'],
		'doc' => ['application/msword', 'application/vnd.ms-word'],
		'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
	];
	private const HIDDEN_DIRS = ['contact', 'returns'];
	private const UPLOAD_ROOTS = ['media', 'document'];
	public const MODE_IMAGE = 'image';
	public const MODE_DOCUMENTS = 'documents';

	public static function baseDir(): string
	{
		return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img';
	}

	public static function list(string $path = '', string $mode = self::MODE_IMAGE): array
	{
		$mode = self::normalizeMode($mode);
		$relative = self::normalizePath($path);
		$dir = self::resolveDir($relative);

		if ($dir === null || !is_dir($dir)) {
			return [
				'success' => false,
				'message' => 'Klasör bulunamadı',
				'path' => $relative,
				'items' => [],
				'breadcrumbs' => self::breadcrumbs($relative),
				'can_upload' => false,
				'can_mkdir' => false,
			];
		}

		$items = [];
		$entries = @scandir($dir) ?: [];

		foreach ($entries as $name) {
			if ($name === '.' || $name === '..' || $name === 'index.php' || $name === '.htaccess') {
				continue;
			}

			if ($name[0] === '.') {
				continue;
			}

			$full = $dir . DIRECTORY_SEPARATOR . $name;
			$itemPath = $relative === '' ? $name : $relative . '/' . $name;

			if (is_dir($full)) {
				if ($relative === '' && in_array(strtolower($name), self::HIDDEN_DIRS, true)) {
					continue;
				}

				$items[] = [
					'type' => 'dir',
					'name' => $name,
					'path' => $itemPath,
					'url' => '',
					'mtime' => (int) @filemtime($full),
				];
				continue;
			}

			if (!is_file($full) || !self::isAllowedFile($name, $mode)) {
				continue;
			}

			$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
			$items[] = [
				'type' => 'file',
				'name' => $name,
				'path' => $itemPath,
				'url' => self::publicUrl($itemPath),
				'size' => (int) @filesize($full),
				'mtime' => (int) @filemtime($full),
				'is_image' => self::isImageExtension($ext),
				'ext' => $ext,
			];
		}

		usort($items, static function (array $a, array $b): int {
			if ($a['type'] !== $b['type']) {
				return $a['type'] === 'dir' ? -1 : 1;
			}

			return strcasecmp($a['name'], $b['name']);
		});

		return [
			'success' => true,
			'message' => '',
			'path' => $relative,
			'items' => $items,
			'breadcrumbs' => self::breadcrumbs($relative),
			'can_upload' => self::canWrite($relative),
			'can_mkdir' => self::canWrite($relative),
		];
	}

	public static function upload(array $file, string $path = '', string $mode = self::MODE_IMAGE): array
	{
		$mode = self::normalizeMode($mode);
		$relative = self::normalizePath($path);

		if (!self::canWrite($relative)) {
			return self::fail('Yükleme için media veya document klasörünü kullanın.');
		}

		$dir = self::resolveDir($relative);

		if ($dir === null) {
			return self::fail('Klasör bulunamadı');
		}

		if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
			return self::fail('Geçerli bir dosya seçin');
		}

		$original = (string) ($file['name'] ?? 'file');
		$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

		if (!self::isAllowedUploadExtension($ext, $mode)) {
			if ($mode === self::MODE_DOCUMENTS) {
				return self::fail('JPG, PNG, WEBP, GIF, PDF, ZIP, TXT, DOC veya DOCX yükleyebilirsiniz');
			}

			return self::fail('Sadece JPG, PNG, WEBP veya GIF yükleyebilirsiniz');
		}

		if ((int) ($file['size'] ?? 0) > 15 * 1024 * 1024) {
			return self::fail('Dosya boyutu 15 MB sınırını aşıyor');
		}

		$binary = file_get_contents($file['tmp_name']);

		if (!is_string($binary) || $binary === '') {
			return self::fail('Dosya okunamadı');
		}

		if (self::isImageExtension($ext)) {
			if (!@getimagesizefromstring($binary)) {
				return self::fail('Dosya bir görsel değil');
			}
		} else {
			if (!self::matchesDocumentType($file['tmp_name'], $ext)) {
				return self::fail('Dosya içeriği uzantıyla eşleşmiyor');
			}
		}

		$writeBinary = $binary;
		if (self::isImageExtension($ext)) {
			$converted = ImageWebp::normalizeUploadToWebp($ext, $binary);
			if ($converted !== null) {
				$ext = $converted['ext'];
				$writeBinary = $converted['binary'];
			}
		}

		$base = self::sanitizeFilename(str_replace('.', '-', pathinfo($original, PATHINFO_FILENAME)));
		if ($base === '') {
			$base = self::isImageExtension($ext) ? 'image' : 'file';
		}

		$fileExt = $ext === 'jpeg' ? 'jpg' : $ext;
		$filename = $base . '.' . $fileExt;
		$dest = $dir . DIRECTORY_SEPARATOR . $filename;
		$i = 1;

		while (file_exists($dest) || is_link($dest)) {
			$filename = $base . '-' . $i . '.' . $fileExt;
			$dest = $dir . DIRECTORY_SEPARATOR . $filename;
			$i++;
		}

		if ($writeBinary !== $binary) {
			if (@file_put_contents($dest, $writeBinary) === false) {
				return self::fail('Dosya kaydedilemedi');
			}
		} elseif (!move_uploaded_file($file['tmp_name'], $dest)) {
			if (@file_put_contents($dest, $writeBinary) === false) {
				return self::fail('Dosya kaydedilemedi');
			}
		}

		$itemPath = $relative === '' ? $filename : $relative . '/' . $filename;

		$fileExt = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

		return [
			'success' => true,
			'message' => 'Dosya yüklendi',
			'item' => [
				'type' => 'file',
				'name' => $filename,
				'path' => $itemPath,
				'url' => self::publicUrl($itemPath),
				'size' => (int) @filesize($dest),
				'mtime' => time(),
				'is_image' => self::isImageExtension($fileExt),
				'ext' => $fileExt,
			],
		];
	}

	/**
	 * Medya kütüphanesindeki dosyayı doğrular (img/ altında, media/ veya izin verilen kök).
	 *
	 * @param string $purpose image|document
	 */
	public static function validateSelectablePath(string $relative, string $purpose = 'document'): ?string
	{
		$relative = self::normalizePath($relative);

		if (!self::canWrite($relative)) {
			return null;
		}

		$file = self::resolveMediaFile($relative);

		if ($file === null) {
			return null;
		}

		$name = basename($file);
		$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
		$purpose = $purpose === 'image' ? 'image' : 'document';

		if ($purpose === 'image' && !self::isImageExtension($ext)) {
			return null;
		}

		if ($purpose === 'document' && !self::isAllowedFile($name, self::MODE_DOCUMENTS)) {
			return null;
		}

		return $relative;
	}

	public static function mkdir(string $path, string $name): array
	{
		$relative = self::normalizePath($path);

		if (!self::canWrite($relative)) {
			return self::fail('Bu konumda klasör oluşturulamaz');
		}

		$parent = self::resolveDir($relative);

		if ($parent === null) {
			return self::fail('Üst klasör bulunamadı');
		}

		$folder = self::sanitizeFilename($name);

		if ($folder === '') {
			return self::fail('Geçerli bir klasör adı girin');
		}

		$dest = $parent . DIRECTORY_SEPARATOR . $folder;

		if (is_dir($dest)) {
			return self::fail('Bu klasör zaten var');
		}

		if (!mkdir($dest, 0755, true) && !is_dir($dest)) {
			return self::fail('Klasör oluşturulamadı');
		}

		@file_put_contents($dest . DIRECTORY_SEPARATOR . 'index.php', "<?php\nheader('Location: ../');\nexit;\n");

		$itemPath = $relative === '' ? $folder : $relative . '/' . $folder;

		return [
			'success' => true,
			'message' => 'Klasör oluşturuldu',
			'path' => $itemPath,
		];
	}

	public static function attachToProduct(int $idProduct, array $paths): array
	{
		if ($idProduct <= 0 || !Product::getByIdAdmin($idProduct)) {
			return self::fail('Ürün bulunamadı');
		}

		$attached = [];
		$errors = [];

		foreach ($paths as $path) {
			$path = self::normalizePath((string) $path);
			$file = self::resolveFile($path);

			if ($file === null) {
				$errors[] = $path . ': dosya bulunamadı';
				continue;
			}

			$binary = file_get_contents($file);

			if (!is_string($binary) || $binary === '') {
				$errors[] = $path . ': okunamadı';
				continue;
			}

			$result = Product::importImageBinary($idProduct, $binary);

			if (!empty($result['success'])) {
				$attached[] = [
					'id_image' => (int) ($result['id_image'] ?? $result['id'] ?? 0),
					'url' => (string) ($result['url'] ?? ''),
					'cover' => (int) ($result['cover'] ?? 0),
					'source' => $path,
				];
			} else {
				$errors[] = $path . ': ' . (string) ($result['message'] ?? 'eklenemedi');
			}
		}

		return [
			'success' => $attached !== [],
			'message' => $attached !== []
				? count($attached) . ' görsel ürüne eklendi'
				: ($errors[0] ?? 'Görsel eklenemedi'),
			'images' => Product::getImages($idProduct),
			'attached' => $attached,
			'errors' => $errors,
		];
	}

	public static function ensureMediaDir(): void
	{
		foreach (self::UPLOAD_ROOTS as $root) {
			$dir = self::baseDir() . DIRECTORY_SEPARATOR . $root;
			if (!is_dir($dir) && @mkdir($dir, 0755, true)) {
				@file_put_contents($dir . DIRECTORY_SEPARATOR . 'index.php', "<?php\nheader('Location: ../');\nexit;\n");
			}
		}
	}

	private static function canWrite(string $relative): bool
	{
		return in_array(explode('/', $relative, 2)[0], self::UPLOAD_ROOTS, true);
	}

	private static function normalizeMode(string $mode): string
	{
		return $mode === self::MODE_DOCUMENTS ? self::MODE_DOCUMENTS : self::MODE_IMAGE;
	}

	private static function isImageExtension(string $ext): bool
	{
		return in_array(strtolower($ext), self::ALLOWED_IMAGE_EXT, true);
	}

	private static function isAllowedUploadExtension(string $ext, string $mode): bool
	{
		if (self::isImageExtension($ext)) {
			return true;
		}

		if ($mode !== self::MODE_DOCUMENTS) {
			return false;
		}

		return isset(self::DOCUMENT_MIMES[$ext]);
	}

	private static function isAllowedFile(string $name, string $mode): bool
	{
		return self::isAllowedUploadExtension(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $mode);
	}

	private static function isAllowedImage(string $name): bool
	{
		return self::isAllowedFile($name, self::MODE_IMAGE);
	}

	private static function matchesDocumentType(string $path, string $ext): bool
	{
		$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

		if (in_array($mime, self::DOCUMENT_MIMES[$ext] ?? [], true)) {
			return true;
		}

		if (!in_array($ext, ['zip', 'docx'], true) || !class_exists('ZipArchive')) {
			return false;
		}

		$archive = new ZipArchive();
		if ($archive->open($path, ZipArchive::RDONLY) !== true) {
			return false;
		}

		$valid = $ext === 'zip' || ($archive->locateName('[Content_Types].xml') !== false
			&& $archive->locateName('word/document.xml') !== false);
		$archive->close();

		return $valid;
	}

	private static function resolveMediaFile(string $relative): ?string
	{
		if ($relative === '') {
			return null;
		}

		$base = realpath(self::baseDir());

		if ($base === false) {
			return null;
		}

		$target = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
		$real = realpath($target);

		if ($real === false || !is_file($real) || strpos($real, $base . DIRECTORY_SEPARATOR) !== 0
			|| !self::canWrite(str_replace('\\', '/', substr($real, strlen($base) + 1)))) {
			return null;
		}

		return $real;
	}

	private static function sanitizeFilename(string $name): string
	{
		$name = preg_replace('/[^a-zA-Z0-9_\-\.\p{L}\p{N}]+/u', '-', $name) ?? '';
		$name = trim($name, '.-_');

		return mb_substr($name, 0, 120);
	}

	private static function normalizePath(string $path): string
	{
		$path = str_replace('\\', '/', trim($path));
		$path = trim($path, '/');

		if ($path === '' || $path === '.') {
			return '';
		}

		$parts = [];

		foreach (explode('/', $path) as $part) {
			$part = trim($part);
			if ($part === '' || $part === '.' || $part === '..') {
				continue;
			}
			if (!preg_match('/^[\w\-\.\p{L}\p{N}]+$/u', $part)) {
				continue;
			}
			$parts[] = $part;
		}

		return implode('/', $parts);
	}

	private static function resolveDir(string $relative): ?string
	{
		$base = realpath(self::baseDir());

		if ($base === false) {
			return null;
		}

		$target = $relative === '' ? $base : $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

		if ($relative !== '' && !is_dir($target)) {
			if (in_array($relative, self::UPLOAD_ROOTS, true)) {
				self::ensureMediaDir();
			} else {
				return null;
			}
		}

		$real = realpath($target);

		if ($real === false || ($real !== $base && strpos($real, $base . DIRECTORY_SEPARATOR) !== 0)) {
			return null;
		}

		$relCheck = ltrim(str_replace('\\', '/', substr($real, strlen($base))), '/');
		$first = $relCheck === '' ? '' : explode('/', $relCheck)[0];

		if (self::canWrite($relative) && !self::canWrite($relCheck)) {
			return null;
		}

		if ($first !== '' && in_array(strtolower($first), self::HIDDEN_DIRS, true)) {
			return null;
		}

		return $real;
	}

	private static function resolveFile(string $relative): ?string
	{
		if ($relative === '' || !self::isAllowedImage($relative)) {
			return null;
		}

		$base = realpath(self::baseDir());

		if ($base === false) {
			return null;
		}

		$target = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
		$real = realpath($target);

		if ($real === false || !is_file($real) || strpos($real, $base) !== 0) {
			return null;
		}

		$relCheck = ltrim(str_replace('\\', '/', substr($real, strlen($base))), '/');
		$first = explode('/', $relCheck)[0] ?? '';

		if ($first !== '' && in_array(strtolower($first), self::HIDDEN_DIRS, true)) {
			return null;
		}

		return $real;
	}

	private static function publicUrl(string $relative): string
	{
		global $domain;

		$base = rtrim((string) ($domain ?? ''), '/');

		return $base . '/img/' . ltrim(str_replace('\\', '/', $relative), '/');
	}

	private static function breadcrumbs(string $relative): array
	{
		$crumbs = [['label' => '/', 'path' => '']];

		if ($relative === '') {
			return $crumbs;
		}

		$built = '';

		foreach (explode('/', $relative) as $part) {
			$built = $built === '' ? $part : $built . '/' . $part;
			$crumbs[] = ['label' => $part, 'path' => $built];
		}

		return $crumbs;
	}

	private static function fail(string $message): array
	{
		return [
			'success' => false,
			'message' => $message,
		];
	}
}
