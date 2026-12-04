<div class="admin-panel mt-3">
	<div class="admin-panel__head"><h2 class="h6 mb-0">PTT Kargo</h2></div>
	<div class="admin-panel__body">
		{if $pttOrderFlash}
			<div class="alert {if $pttOrderFlash.success}alert-success{else}alert-danger{/if} py-2" role="status">{$pttOrderFlash.message|escape}</div>
		{/if}
		{if $pttShipment}
			<dl class="mb-2">
				<dt>Barkod</dt><dd>{$pttShipment.barcode|escape}</dd>
				<dt>PTT durumu</dt><dd>{$pttShipment.status_text|default:'PTT onayı bekleniyor'|escape}</dd>
			</dl>
			{if $pttShipment.last_error}<p class="small text-danger">{$pttShipment.last_error|escape}</p>{/if}
		{/if}
		{if !$pttReady}
			<p class="small">PTT hesabını ve barkod aralığını girin. Sunucuda PHP SOAP eklentisi gerekli.</p>
			<a class="btn btn-sm btn-outline-secondary" href="{$pttConfigUrl|escape}">PTT ayarları</a>
		{else}
			<form method="post" action="{$pttOrderAction|escape}" class="d-flex flex-wrap gap-2">
				<input type="hidden" name="token" value="{$adminToken|escape}">
				<input type="hidden" name="id_order" value="{$pttOrderId|escape}">
				{if $pttShipment && $pttShipment.accepted}
					<button type="submit" name="operation" value="refresh" class="btn btn-sm btn-outline-secondary">PTT durumunu sorgula</button>
					{if !$pttTrackingSaved}<button type="submit" name="operation" value="create" class="btn btn-sm btn-outline-secondary">Barkodu siparişe yaz</button>{/if}
				{else}
					<button type="submit" name="operation" value="create" class="btn btn-sm btn-dark">{if $pttShipment}PTT gönderimini tekrar dene{else}PTT gönderisi oluştur{/if}</button>
				{/if}
			</form>
		{/if}
		{if $pttShipment && $pttShipment.accepted && $pttTrackingSaved}
			<a class="btn btn-sm btn-outline-secondary mt-2" href="{$pttPrintUrl|escape}" target="_blank" rel="noopener">Kargo etiketi yazdır</a>
		{/if}
	</div>
</div>
