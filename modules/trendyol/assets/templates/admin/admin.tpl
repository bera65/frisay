{if $trendyolFlash}
<div class="alert {if $trendyolSaved}alert-success{else}alert-danger{/if}" role="status">{$trendyolFlash|escape}</div>
{/if}

<div class="admin-panel p-3">
	<h2 class="h6 mb-3">Trendyol Mağaza Bilgileri</h2>
	<form method="post">
		<input type="hidden" name="saveTrendyol" value="1">
		<input type="hidden" name="token" value="{$adminToken|escape}">

		<div class="mb-3">
			<label for="trendyolMerchantId" class="form-label">Satıcı ID (Mağaza ID)</label>
			<input id="trendyolMerchantId" type="text" name="merchant_id" class="form-control" inputmode="numeric" pattern="[0-9]+" value="{$trendyolMerchantId|escape}" required>
		</div>
		<div class="mb-3">
			<label for="trendyolApiKey" class="form-label">API Anahtarı</label>
			<input id="trendyolApiKey" type="password" name="api_key" class="form-control" autocomplete="new-password"{if $trendyolHasApiKey} placeholder="Kayıtlı · Değiştirmek için yeni anahtarı girin"{else} required{/if}>
		</div>
		<div class="mb-3">
			<label for="trendyolApiSecret" class="form-label">API Sırrı</label>
			<input id="trendyolApiSecret" type="password" name="api_secret" class="form-control" autocomplete="new-password"{if $trendyolHasApiSecret} placeholder="Kayıtlı · Değiştirmek için yeni değeri girin"{else} required{/if}>
		</div>
		<button type="submit" class="btn btn-dark">Kaydet</button>
	</form>
</div>

{include file='admin/marketplace/profit-settings.tpl'}

<div class="admin-panel p-3 mt-3">
	<h2 class="h6 mb-3">Cron Adresleri</h2>
	<div class="mb-3">
		<label for="trendyolCronOrders" class="form-label">Siparişleri çek</label>
		<input id="trendyolCronOrders" type="text" class="form-control font-monospace" value="{$trendyolCronOrdersUrl|escape}" readonly>
	</div>
	<div>
		<label for="trendyolCronQuestions" class="form-label">Müşteri sorularını çek</label>
		<input id="trendyolCronQuestions" type="text" class="form-control font-monospace" value="{$trendyolCronQuestionsUrl|escape}" readonly>
	</div>
</div>
