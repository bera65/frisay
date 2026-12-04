<!doctype html>
<html lang="tr">
<head>
	<meta charset="utf-8">
	<title>MNG Kargo etiketi</title>
	<style>
		{literal}
		body { margin: 12px; font: 14px Arial, sans-serif; color: #000; }
		main { max-width: 95mm; padding: 10px; border: 1px solid; overflow-wrap: anywhere; }
		svg { display: block; max-width: 100%; height: auto; margin-top: 12px; }
		@media print { button { display: none; } }
		{/literal}
	</style>
</head>
<body>
	<main>
		<strong>MNG Kargo · DHL eCommerce</strong>
		<p>Sipariş {$mngLabelOrder.reference|escape}</p>
		<strong>{$mngLabelOrder.customer_name|escape}</strong>
		<div>{$mngLabelOrder.address_text|escape}</div>
		<div>{$mngLabelOrder.address_district|escape} / {$mngLabelOrder.address_city|escape}</div>
		<div>{$mngLabelOrder.customer_phone|escape}</div>
		{$mngLabelBarcode nofilter}
		<div>{$mngLabelReference|escape}</div>
	</main>
	<p><button type="button" onclick="window.print()">Yazdır</button></p>
</body>
</html>
