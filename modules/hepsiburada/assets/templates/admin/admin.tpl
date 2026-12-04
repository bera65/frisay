{if $marketplaceSettingsFlash}
<div class="alert {if $marketplaceSettingsSaved}alert-success{else}alert-danger{/if}" role="status">{$marketplaceSettingsFlash|escape}</div>
{/if}

<div class="admin-panel p-3">
	<h2 class="h6 mb-3">{$marketplaceSettingsTitle|escape} Ayarları</h2>
	<form method="post">
		<input type="hidden" name="saveMarketplaceSettings" value="1">
		<input type="hidden" name="token" value="{$adminToken|escape}">

		{foreach $marketplaceSettingsFields as $field}
		<div class="mb-3">
			<label for="{$field.key|escape}" class="form-label">{$field.label|escape}</label>
			<input id="{$field.key|escape}" name="{$field.key|escape}" type="{$field.type|escape}" class="form-control" value="{$field.value|escape}"{if $field.numeric} inputmode="numeric" pattern="[0-9]+"{/if}{if $field.type == 'password'} autocomplete="new-password"{/if}{if $field.hasSecret} placeholder="Kayıtlı · Değiştirmek için yeni değeri girin"{/if}{if $field.required} required{/if}>
		</div>
		{/foreach}

		<button type="submit" class="btn btn-dark">Kaydet</button>
	</form>
</div>

{include file='admin/marketplace/profit-settings.tpl'}

<div class="admin-panel p-3 mt-3">
	<h2 class="h6 mb-3">Cron Adresleri</h2>
	<div class="mb-3">
		<label for="marketplaceCronOrders" class="form-label">Siparişleri çek</label>
		<input id="marketplaceCronOrders" type="text" class="form-control font-monospace" value="{$marketplaceCronOrdersUrl|escape}" readonly>
	</div>
	{if $marketplaceCronQuestionsUrl}
	<div>
		<label for="marketplaceCronQuestions" class="form-label">Müşteri sorularını çek</label>
		<input id="marketplaceCronQuestions" type="text" class="form-control font-monospace" value="{$marketplaceCronQuestionsUrl|escape}" readonly>
	</div>
	{/if}
</div>
