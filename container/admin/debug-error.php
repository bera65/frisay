<?php
	if (!defined('IN_ADMIN')) {
		exit;
	}

	if (!Admin::isLoggedIn() || !App::isDebug()) {
		http_response_code(404);
		AdminPage::add('404', 'Sayfa Bulunamadı');
		return;
	}

	throw new RuntimeException('FriSay hata sayfası testi. Bu hata bilerek oluşturuldu.');
