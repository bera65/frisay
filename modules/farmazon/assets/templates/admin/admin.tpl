{if $marketplaceSettingsFlash}
<div class="alert {if $marketplaceSettingsSaved}alert-success{else}alert-danger{/if}" role="status">{$marketplaceSettingsFlash|escape}</div>
{/if}
{if $farmazonResult}
<div class="alert {if $farmazonResult.ok}alert-success{else}alert-danger{/if}" role="status">{$farmazonResult.message|escape}</div>
{/if}

<section class="admin-panel p-3">
	<h2 class="h6">Farmazon bağlantısı</h2>
	<p class="text-muted">Farmazon hesabınızda FShop bağlantısını etkinleştirip oluşturduğunuz entegrasyon şifresini kullanın.</p>
	<form method="post">
		<input type="hidden" name="saveMarketplaceSettings" value="1">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<div class="row g-3 mb-3">
			{foreach $marketplaceSettingsFields as $field}
			<div class="col-md-6">
				<label for="{$field.key|escape}" class="form-label">{$field.label|escape}</label>
				<input id="{$field.key|escape}" name="{$field.key|escape}" type="{$field.type|escape}" class="form-control" value="{$field.value|escape}"{if $field.type == 'password'} autocomplete="new-password"{/if}{if $field.hasSecret} placeholder="Kayıtlı"{/if}{if $field.required} required{/if}>
			</div>
			{/foreach}
		</div>
		<button class="btn btn-dark" type="submit">Kaydet</button>
	</form>
	<form method="post" class="d-flex flex-wrap gap-2 mt-3">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<button class="btn btn-outline-secondary" name="farmazonAction" value="test" type="submit">Bağlantıyı test et</button>
		<button class="btn btn-outline-primary" name="farmazonAction" value="orders" type="submit">Son 30 günün siparişlerini çek</button>
	</form>
</section>

<section class="admin-panel p-3 mt-3">
	<h2 class="h6">Farmazon ilan eşleme</h2>
	<p class="text-muted">Pazaryeri Ürünleri ekranında ürünün Farmazon düğmesini açıp mevcut ilanı ürüne bağlayabilirsiniz.</p>
	<a class="btn btn-outline-primary" href="{$adminUrl}marketplace-products">Pazaryeri Ürünleri</a>
</section>

{include file='admin/marketplace/profit-settings.tpl'}

<section class="admin-panel p-3 mt-3">
	<h2 class="h6">Otomatik sipariş senkronizasyonu</h2>
	<label for="farmazonCronOrders" class="form-label">Sipariş cron adresi</label>
	<input id="farmazonCronOrders" class="form-control font-monospace" value="{$marketplaceCronOrdersUrl|escape}" readonly>
</section>