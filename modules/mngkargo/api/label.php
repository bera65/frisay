<?php

if (!defined('IN_SCRIPT') || !isset($module) || !($module instanceof MngKargoModule)) {
	exit;
}

header('Cache-Control: no-store');
if (!Admin::isLoggedIn()) {
	http_response_code(403);
	exit('Yetkisiz erişim.');
}

$idOrder = filter_var($_GET['id_order'] ?? null, FILTER_VALIDATE_INT);
$label = $idOrder !== false && $idOrder > 0 ? $module->renderLabel($idOrder) : null;
if ($label === null) {
	http_response_code(404);
	exit('Yazdırılabilir MNG gönderisi bulunamadı.');
}
header('Content-Type: text/html; charset=utf-8');
echo $label;
