<?php

function productFilesResponse(array $data, int $code = 200): void
{
	http_response_code($code);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($data);
	exit;
}

if (!defined('IN_SCRIPT') || !Admin::isLoggedIn()) {
	productFilesResponse(['success' => false, 'message' => 'Yönetici oturumu bulunamadı'], 403);
}

require_once dirname(__DIR__, 3) . '/core/MediaLibrary.php';

// /api/module.php admin bootstrap'i kullanmadığı için token'ı oturumdan doğrula.
$expectedToken = (string) ($_SESSION['admin_csrf_token'] ?? '');
$token = (string) Tools::getValue('token');
if ($expectedToken === '' || !hash_equals($expectedToken, $token)) {
	productFilesResponse(['success' => false, 'message' => 'Geçersiz istek (CSRF token eşleşmedi)'], 403);
}

$id = (int) Tools::getValue('id_product');
if ($id < 1 || !Product::getByIdAdmin($id)) {
	productFilesResponse(['success' => false, 'message' => 'Önce ürünü kaydedin'], 422);
}

$kind = (string) Tools::getValue('kind');

$deleteModuleUpload = static function (string $relativePath): void {
	$relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');

	if ($relativePath === '' || strpos($relativePath, 'uploads/') !== 0) {
		return;
	}

	$full = dirname(__DIR__) . '/' . $relativePath;

	if (is_file($full)) {
		@unlink($full);
	}
};

$base = dirname(__DIR__) . '/uploads/' . $id;
if (!is_dir($base) && !mkdir($base, 0755, true) && !is_dir($base)) {
	productFilesResponse(['success' => false, 'message' => 'Yükleme klasörü oluşturulamadı'], 500);
}

if ($kind === 'documents') {
	$titles = $_POST['document_titles'] ?? [];
	$files = $_FILES['documents'] ?? null;
	if (!$files || !is_array($files['name'] ?? null)) {
		productFilesResponse(['success' => false, 'message' => 'Yüklemek için dosya seçin'], 422);
	}
	$inserted = 0;
	$count = count($files['name']);
	for ($i = 0; $i < $count; $i++) {
		if ((int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
		if ((int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $files['tmp_name'][$i])) {
			productFilesResponse(['success' => false, 'message' => 'Dosyalardan biri yüklenemedi'], 422);
		}
		$original = basename((string) $files['name'][$i]);
		$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
		if (!in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt'], true) || (int) $files['size'][$i] > 15 * 1024 * 1024) {
			productFilesResponse(['success' => false, 'message' => 'Yalnız PDF, resim ve TXT dosyaları kabul edilir (dosya başına en fazla 15 MB)'], 422);
		}
		$mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $files['tmp_name'][$i]);
		$allowedMime = ['pdf' => ['application/pdf'], 'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'gif' => ['image/gif'], 'webp' => ['image/webp'], 'txt' => ['text/plain', 'application/octet-stream']];
		if (!in_array($mime, $allowedMime[$ext] ?? [], true)) {
			productFilesResponse(['success' => false, 'message' => 'Dosya içeriği uzantıyla eşleşmiyor: ' . $original], 422);
		}
		$stored = 'document-' . bin2hex(random_bytes(16)) . '.' . $ext;
		if (!move_uploaded_file((string) $files['tmp_name'][$i], $base . '/' . $stored)) {
			productFilesResponse(['success' => false, 'message' => 'Dosya kaydedilemedi'], 500);
		}
		$title = trim(strip_tags((string) ($titles[$i] ?? '')));
		if ($title === '') $title = pathinfo($original, PATHINFO_FILENAME);
		DB::execute('INSERT INTO product_files_documents (id_product, title, file_path, file_name) VALUES (?, ?, ?, ?)', [$id, mb_substr($title, 0, 255), 'uploads/' . $id . '/' . $stored, $original]);
		$inserted++;
	}
	productFilesResponse(['success' => $inserted > 0, 'message' => $inserted . ' indirilebilir dosya eklendi']);
}

if ($kind === 'document_media') {
	$titles = $_POST['document_titles'] ?? [];
	$paths = $_POST['document_media_paths'] ?? [];

	if (!is_array($titles) || !is_array($paths)) {
		productFilesResponse(['success' => false, 'message' => 'Dosya verisi okunamadı'], 422);
	}

	$inserted = 0;
	$count = max(count($titles), count($paths));

	for ($i = 0; $i < $count; $i++) {
		$mediaPath = trim((string) ($paths[$i] ?? ''));

		if ($mediaPath === '') {
			continue;
		}

		$validPath = MediaLibrary::validateSelectablePath($mediaPath, 'document');

		if ($validPath === null) {
			productFilesResponse(['success' => false, 'message' => 'Medya kütüphanesinden geçerli bir dosya seçin'], 422);
		}

		$title = trim(strip_tags((string) ($titles[$i] ?? '')));

		if ($title === '') {
			$title = pathinfo($validPath, PATHINFO_FILENAME);
		}

		$fileName = basename($validPath);
		DB::execute(
			'INSERT INTO product_files_documents (id_product, title, file_path, file_name) VALUES (?, ?, ?, ?)',
			[$id, mb_substr($title, 0, 255), $validPath, $fileName]
		);
		$inserted++;
	}

	productFilesResponse([
		'success' => $inserted > 0,
		'message' => $inserted > 0 ? $inserted . ' dosya ürüne eklendi' : 'Eklemek için medyadan dosya seçin',
	]);
}

if ($kind === 'logo_media') {
	$mediaPath = trim((string) Tools::getValue('logo_media_path'));

	if ($mediaPath === '') {
		productFilesResponse(['success' => false, 'message' => 'Medya kütüphanesinden logo seçin'], 422);
	}

	$validPath = MediaLibrary::validateSelectablePath($mediaPath, 'image');

	if ($validPath === null) {
		productFilesResponse(['success' => false, 'message' => 'Geçerli bir görsel seçin (medya klasörü)'], 422);
	}

	$fileName = basename($validPath);
	DB::execute(
		'INSERT INTO product_files_assets (id_product, logo_path, logo_name) VALUES (?, ?, ?)
		ON DUPLICATE KEY UPDATE logo_path = VALUES(logo_path), logo_name = VALUES(logo_name)',
		[$id, $validPath, $fileName]
	);
	productFilesResponse(['success' => true, 'message' => 'Ürün logosu kaydedildi']);
}

if ($kind === 'logo') {
	$file = $_FILES['logo_file'] ?? null;
	if (!$file || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
		productFilesResponse(['success' => false, 'message' => 'Yüklemek için bir logo seçin'], 422);
	}
	$original = basename((string) $file['name']);
	$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
	if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true) || (int) $file['size'] > 15 * 1024 * 1024) {
		productFilesResponse(['success' => false, 'message' => 'Logo PNG, JPG, GIF veya WEBP olmalı ve 15 MB sınırını aşmamalı'], 422);
	}
	$mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
	$allowed = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp'];
	if (($allowed[$ext] ?? '') !== $mime) productFilesResponse(['success' => false, 'message' => 'Logo dosyasının içeriği doğrulanamadı'], 422);
	$rows = DB::getAssocRow('product_files_assets', 'id_product = ' . $id);
	$row = is_array($rows[0] ?? null) ? $rows[0] : [];
	$stored = 'logo-' . bin2hex(random_bytes(16)) . '.' . $ext;
	if (!move_uploaded_file((string) $file['tmp_name'], $base . '/' . $stored)) productFilesResponse(['success' => false, 'message' => 'Logo kaydedilemedi'], 500);
	if (!empty($row['logo_path'])) @unlink(dirname(__DIR__) . '/' . $row['logo_path']);
	DB::execute('INSERT INTO product_files_assets (id_product, logo_path, logo_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE logo_path = VALUES(logo_path), logo_name = VALUES(logo_name)', [$id, 'uploads/' . $id . '/' . $stored, $original]);
	productFilesResponse(['success' => true, 'message' => 'Ürün logosu yüklendi']);
}

if ($kind === 'delete_document') {
	$idDocument = (int) Tools::getValue('id_document');

	if ($idDocument < 1) {
		productFilesResponse(['success' => false, 'message' => 'Geçersiz dosya'], 422);
	}

	$row = DB::execute(
		'SELECT * FROM product_files_documents WHERE id_document = ? AND id_product = ? LIMIT 1',
		[$idDocument, $id]
	);
	$doc = is_array($row[0] ?? null) ? $row[0] : null;

	if (!$doc) {
		productFilesResponse(['success' => false, 'message' => 'Dosya bulunamadı'], 404);
	}

	$deleteModuleUpload((string) ($doc['file_path'] ?? ''));
	DB::execute('DELETE FROM product_files_documents WHERE id_document = ? AND id_product = ?', [$idDocument, $id]);
	productFilesResponse(['success' => true, 'message' => 'Dosya kaldırıldı']);
}

if ($kind === 'delete_logo') {
	$rows = DB::getAssocRow('product_files_assets', 'id_product = ' . $id);
	$row = is_array($rows[0] ?? null) ? $rows[0] : [];

	if (!empty($row['logo_path'])) {
		$deleteModuleUpload((string) $row['logo_path']);
	}

	DB::execute(
		'INSERT INTO product_files_assets (id_product, logo_path, logo_name) VALUES (?, \'\', \'\')
		ON DUPLICATE KEY UPDATE logo_path = \'\', logo_name = \'\'',
		[$id]
	);
	productFilesResponse(['success' => true, 'message' => 'Logo kaldırıldı']);
}

if ($kind === 'links') {
	$titles = $_POST['link_title'] ?? [];
	$urls = $_POST['link_url'] ?? [];
	$newTabs = $_POST['link_new_tab'] ?? [];
	if (!is_array($titles) || !is_array($urls)) {
		productFilesResponse(['success' => false, 'message' => 'Link verisi okunamadı'], 422);
	}

	DB::execute('DELETE FROM product_files_links WHERE id_product = ?', [$id]);

	$inserted = 0;
	$count = max(count($titles), count($urls));
	for ($i = 0; $i < $count; $i++) {
		$title = trim(strip_tags((string) ($titles[$i] ?? '')));
		$url = trim((string) ($urls[$i] ?? ''));
		if ($title === '' && $url === '') {
			continue;
		}
		if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
			productFilesResponse(['success' => false, 'message' => 'Geçerli bir link URL girin (https://…)'], 422);
		}
		if ($title === '') {
			$title = 'Link';
		}
		$openNew = is_array($newTabs) && in_array((string) $i, array_map('strval', $newTabs), true) ? 1 : 0;
		DB::execute(
			'INSERT INTO product_files_links (id_product, title, url, open_new_tab, sort_order) VALUES (?, ?, ?, ?, ?)',
			[$id, mb_substr($title, 0, 255), mb_substr($url, 0, 2048), $openNew, $i]
		);
		$inserted++;
	}

	productFilesResponse(['success' => true, 'message' => $inserted . ' ürün linki kaydedildi']);
}

productFilesResponse(['success' => false, 'message' => 'Geçersiz işlem'], 400);
