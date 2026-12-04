<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

header('Content-Type: application/json; charset=utf-8');

if (!Admin::isLoggedIn()) {
	echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim'], JSON_UNESCAPED_UNICODE);
	exit;
}

$platform = strtolower(trim((string) Tools::getValue('platform', 'trendyol')));
$text = (string) Tools::getValue('answer_text', Tools::getValue('text', ''));

$provider = Marketplace::provider($platform);
$result = $provider === null || !$provider->supportsMarketplaceQuestions()
	? ['ok' => false, 'message' => 'Soru yanıtlama desteklenmiyor.']
	: $provider->answerMarketplaceQuestion((string) Tools::getValue('question_id', ''), $text);

echo json_encode([
	'success' => $result['ok'],
	'message' => $result['message'],
	'platform' => $platform,
], JSON_UNESCAPED_UNICODE);
exit;
