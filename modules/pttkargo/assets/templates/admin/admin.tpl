{if $pttFlash}
<div class="alert {if $pttFlash.success}alert-success{else}alert-danger{/if}" role="status">{$pttFlash.message|escape}</div>
{/if}
{if !$pttSoapAvailable}
<div class="alert alert-warning">Gönderi işlemleri için sunucuda PHP SOAP eklentisini etkinleştirin.</div>
{/if}

<div class="admin-panel p-3">
	<h2 class="h6 mb-3">PTT Kargo ayarları</h2>
	<form method="post" autocomplete="off">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<input type="hidden" name="savePttSettings" value="1">
		<div class="row g-3">
			<div class="col-md-6">
				<label for="pttAccount" class="form-label">PTT müşteri numarası</label>
				<input id="pttAccount" name="account" class="form-control" value="{$pttAccount|escape}" inputmode="numeric" pattern="[0-9]+" maxlength="15" required>
			</div>
			<div class="col-md-6">
				<label for="pttPassword" class="form-label">PTT SOAP parolası</label>
				<input id="pttPassword" type="password" name="password" class="form-control" autocomplete="new-password"{if $pttHasPassword} placeholder="Kayıtlı · Değiştirmek için girin"{else} required{/if}>
			</div>
			<div class="col-md-6">
				<label for="pttStart" class="form-label">Başlangıç barkodu</label>
				<input id="pttStart" name="barcode_start" class="form-control" value="{$pttStart|escape}" inputmode="numeric" pattern="[0-9]+" required>
			</div>
			<div class="col-md-6">
				<label for="pttEnd" class="form-label">Bitiş barkodu</label>
				<input id="pttEnd" name="barcode_end" class="form-control" value="{$pttEnd|escape}" inputmode="numeric" pattern="[0-9]+" required>
			</div>
			<div class="col-md-6">
				<label for="pttCarrier" class="form-label">FShop kargo firması</label>
				<select id="pttCarrier" name="carrier" class="form-select">
					<option value="0">Kargo firması seçin</option>
					{foreach $pttCarriers as $carrier}
						<option value="{$carrier.id_cargo|escape}"{if $pttCarrier == $carrier.id_cargo} selected{/if}>{$carrier.name|escape}</option>
					{/foreach}
				</select>
			</div>
			<div class="col-md-3">
				<label for="pttWeight" class="form-label">Varsayılan ağırlık (g)</label>
				<input type="number" id="pttWeight" name="weight" class="form-control" min="1" value="{$pttWeight|escape}" required>
			</div>
			<div class="col-md-3">
				<label for="pttDesi" class="form-label">Varsayılan desi</label>
				<input type="number" id="pttDesi" name="desi" class="form-control" min="1" value="{$pttDesi|escape}" required>
			</div>
		</div>
		<div class="form-check mt-3">
			<input class="form-check-input" type="checkbox" value="1" name="automatic" id="pttAutomatic"{if $pttAuto} checked{/if}>
			<label class="form-check-label" for="pttAutomatic">Seçili kargo firmasının onaylanan siparişlerini otomatik gönder</label>
		</div>
		<button type="submit" class="btn btn-dark mt-3">Kaydet</button>
	</form>
</div>

{if $pttCronUrl}
<div class="admin-panel p-3 mt-3">
	<label class="h6" for="pttCron">Gönderi durumlarını sorgulama adresi</label>
	<input class="form-control font-monospace" id="pttCron" value="{$pttCronUrl|escape}" readonly>
	<div class="form-text">Zamanlayıcı her çağrıda bekleyen en eski beş gönderiyi sorgular.</div>
</div>
{/if}
