<?php

if (!defined('IN_ADMIN')) {
	exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['integrationAction'])) {
	$token = $_POST['token'] ?? '';
	$name = $_POST['module'] ?? '';
	$action = $_POST['integrationAction'];
	$result = ['success' => false, 'message' => adminT('Invalid request')];

	if (is_string($token) && hash_equals($adminToken, $token) && is_string($name) && $name !== '') {
		switch ($action) {
			case 'install':
				$result = Module::install($name);
				break;
			case 'enable':
			case 'disable':
				$result = Module::setActive($name, $action === 'enable');
				break;
		}
	}

	$_SESSION['admin_integration_flash'] = $result;
	header('Location: ' . Admin::url('integration'), true, 303);
	exit;
}

$flash = $_SESSION['admin_integration_flash'] ?? null;
unset($_SESSION['admin_integration_flash']);
$hookList = Module::getIntegrationList();

$categories = [
    'cargo' => [
        'title' => adminT('Shipping Integrations'),
        'icon' => 'truck',
        'modules' => [],
    ],
    'marketplace' => [
        'title' => adminT('Marketplace Integrations'),
        'icon' => 'shopping-bag',
        'modules' => [],
    ],
    'ecommerce' => [
        'title' => adminT('Payment Integrations'),
        'icon' => 'credit-card',
        'modules' => [],
    ],
    'e_invoice' => [
        'title' => adminT('Invoice Integrations'),
        'icon' => 'file-text',
        'modules' => [],
    ],
    'accounting' => [
        'title' => adminT('Accounting Integrations'),
        'icon' => 'calculator',
        'modules' => [],
    ],
	'other' => [
        'title' => adminT('Other Integrations'),
        'icon' => 'calculator',
        'modules' => [],
    ],
];

foreach ($hookList as $module) {
    $category = $module['category'] ?? 'other';

    if (!isset($categories[$category])) {
        $categories[$category] = [
            'title' => 'Diğer Entegrasyonlar',
            'icon' => 'puzzle',
            'modules' => [],
        ];
    }

    $categories[$category]['modules'][] = $module;
}

$smarty->assign([
    'integrationCategories' => $categories,
    'integrationFlash' => $flash,
    'i' => 1,
]);


AdminPage::add('integration', 'Integrations');
