<section class="admin-panel p-3">
	<h2 class="h5">EDM e-Fatura ayarları</h2>
	{if $edmFlash}<div class="alert {if $edmFlash.ok}alert-success{else}alert-danger{/if}" role="status">{$edmFlash.message|escape}</div>{/if}
	{if !$edmSoapAvailable}<p class="alert alert-warning">PHP SOAP ve DOM uzantılarını etkinleştirin.</p>{/if}
	<form method="post">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="edm-environment">EDM ortamı</label>
				<select class="form-select" id="edm-environment" name="edm_environment">
					<option value="test"{if $edmMode == 'test'} selected{/if}>Test</option>
					<option value="live"{if $edmMode == 'live'} selected{/if}>Canlı</option>
				</select>
			</div>
			{foreach $edmFields as $field}
			<div class="col-md-6">
				<label class="form-label" for="edm-{$field.key|escape}">{$field.label|escape}</label>
				<input class="form-control" id="edm-{$field.key|escape}" name="{$field.key|escape}" type="{if $field.secret}password{else}text{/if}" value="{$field.value|escape}"{if $field.secret} autocomplete="new-password"{/if}{if $field.stored} placeholder="Kayıtlı"{/if}>
			</div>
			{/foreach}
		</div>
		<button class="btn btn-primary mt-3" type="submit" name="edmAction" value="save">Kaydet</button>
	</form>
	<form method="post" class="mt-2">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<button class="btn btn-outline-secondary" type="submit" name="edmAction" value="test">Bağlantıyı Test Et</button>
	</form>
</section>