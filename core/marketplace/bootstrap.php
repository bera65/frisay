<?php

require_once dirname(__DIR__) . '/MarketplaceTables.php';
require_once dirname(__DIR__) . '/MarketplaceLog.php';
require_once dirname(__DIR__) . '/MarketplaceOrderOps.php';
require_once __DIR__ . '/Code128Barcode.php';

// Compatibility for callers of the existing namespaced marketplace services.
spl_autoload_register(static function (string $class): void {
	$parts = explode('\\', $class);
	if (count($parts) !== 2 || !preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $parts[0])
		|| !preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $parts[1])) {
		return;
	}

	$name = strtolower($parts[0]);
	$moduleDir = dirname(__DIR__, 2) . '/modules/' . $name;
	$file = $moduleDir . '/lib/' . $parts[1] . '.php';
	if (is_file($moduleDir . '/' . $name . '.php') && is_file($file)) {
		require_once $file;
	}
});
