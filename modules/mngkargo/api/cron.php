<?php

if (!defined('IN_SCRIPT') || !isset($module) || !($module instanceof MngKargoModule)) {
	exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$stored = (string) Settings::get('MNGKARGO_CRON_TOKEN');
$provided = $_GET['token'] ?? null;
if ($stored === '' || !is_string($provided) || !hash_equals($stored, $provided)) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Geçersiz erişim.'], JSON_UNESCAPED_UNICODE);
	exit;
}

if (session_status() === PHP_SESSION_ACTIVE) {
	session_write_close();
}
echo json_encode($module->refreshPendingShipments(), JSON_UNESCAPED_UNICODE);
