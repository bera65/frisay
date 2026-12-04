<div class="admin-panel mt-3">
	<div class="admin-panel__head"><h2 class="h6 mb-0">MNG Kargo · DHL eCommerce</h2></div>
	<div class="admin-panel__body">
		{if $mngOrderFlash}
			<div class="alert {if $mngOrderFlash.success}alert-success{else}alert-warning{/if} py-2" role="status">{$mngOrderFlash.message|escape}</div>
		{/if}
		{if $mngShipment}
			<dl class="small mb-3">
				<dt>Gönderi referansı</dt><dd>{$mngShipment.reference|escape}</dd>
				{if $mngShipment.tracking_number}<dt>Takip numarası</dt><dd>{$mngShipment.tracking_number|escape}</dd>{/if}
				<dt>Durum</dt><dd>{$mngShipment.status_text|default:'MNG onayı bekleniyor'|escape}</dd>
			</dl>
		{/if}
		{if !$mngReady}
			<a class="btn btn-sm btn-outline-secondary" href="{$mngConfigUrl|escape}">MNG ayarlarını tamamla</a>
		{else}
			<form method="post" action="{$mngOrderUrl|escape}">
				<input type="hidden" name="token" value="{$adminToken|escape}">
				<input type="hidden" name="id_order" value="{$mngOrderId|escape}">
				{if $mngShipment}
					<button type="submit" name="operation" value="refresh" class="btn btn-sm btn-outline-secondary">Durumu sorgula</button>
					{if !$mngShipment.confirmed}
						<button type="submit" name="operation" value="create" class="btn btn-sm btn-outline-secondary">Aynı referansla tekrar dene</button>
					{/if}
				{else}
					<div class="row g-2 mb-3">
						<div class="col-6"><label class="form-label" for="mngWidth">En (cm)</label><input id="mngWidth" name="width" type="number" min="0.01" step="0.01" value="10" class="form-control form-control-sm" required></div>
						<div class="col-6"><label class="form-label" for="mngHeight">Boy (cm)</label><input id="mngHeight" name="height" type="number" min="0.01" step="0.01" value="10" class="form-control form-control-sm" required></div>
						<div class="col-6"><label class="form-label" for="mngDepth">Yükseklik (cm)</label><input id="mngDepth" name="depth" type="number" min="0.01" step="0.01" value="10" class="form-control form-control-sm" required></div>
						<div class="col-6"><label class="form-label" for="mngWeight">Ağırlık (kg)</label><input id="mngWeight" name="weight" type="number" min="0.01" step="0.01" value="1" class="form-control form-control-sm" required></div>
					</div>
					<div class="form-check mb-2">
						<input class="form-check-input" type="checkbox" id="mngCod" name="cod" value="1">
						<label class="form-check-label" for="mngCod">Kapıda ödeme</label>
					</div>
					<label class="form-label" for="mngCodAmount">Kapıda tahsil edilecek tutar (TL)</label>
					<input id="mngCodAmount" name="cod_amount" class="form-control form-control-sm mb-3" inputmode="decimal" value="{$mngCodDefault|escape}">
					<button type="submit" name="operation" value="create" class="btn btn-sm btn-dark">MNG gönderisi oluştur</button>
				{/if}
			</form>
		{/if}
		{if $mngShipment && $mngShipment.confirmed}
			<a class="btn btn-sm btn-outline-secondary mt-2" href="{$mngLabelUrl|escape}" target="_blank" rel="noopener">Kargo etiketi yazdır</a>
		{/if}
	</div>
</div>
