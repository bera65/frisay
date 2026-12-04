{if $mngFlash}
	<div class="alert {if $mngFlash.success}alert-success{else}alert-danger{/if}" role="status">{$mngFlash.message|escape}</div>
{/if}
{if !$mngAvailable}
	<div class="alert alert-warning">Bu modül için PHP cURL ve SimpleXML eklentileri gerekli.</div>
{/if}

<div class="admin-panel p-3">
	<h2 class="h6 mb-3">MNG Kargo ayarları</h2>
	<form method="post" autocomplete="off">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<input type="hidden" name="saveMngSettings" value="1">
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label" for="mngUsername">SOAP kullanıcı adı / müşteri numarası</label>
				<input class="form-control" id="mngUsername" name="username" value="{$mngUsername|escape}" required>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="mngPassword">SOAP parolası</label>
				<input type="password" class="form-control" id="mngPassword" name="password" autocomplete="new-password"{if $mngHasPassword} placeholder="Kayıtlı · Değiştirmek için girin"{else} required{/if}>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="mngCarrier">FShop kargo firması</label>
				<select class="form-select" id="mngCarrier" name="carrier">
					<option value="0">MNG Kargo</option>
					{foreach $mngCarriers as $carrier}
						<option value="{$carrier.id_cargo|escape}"{if $mngCarrier == $carrier.id_cargo} selected{/if}>{$carrier.name|escape}</option>
					{/foreach}
				</select>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="mngCodFee">Kapıda ödeme ek ücreti (TL)</label>
				<input class="form-control" id="mngCodFee" name="cod_fee" inputmode="decimal" value="{$mngCodFee|escape}" required>
			</div>
		</div>
		<button type="submit" class="btn btn-dark mt-3">Kaydet</button>
	</form>
</div>

{if $mngCronUrl}
	<div class="admin-panel p-3 mt-3">
		<label class="h6" for="mngCron">Gönderi durumlarını sorgulama adresi</label>
		<input class="form-control font-monospace" id="mngCron" value="{$mngCronUrl|escape}" readonly>
		<div class="form-text">Zamanlayıcı her çağrıda bekleyen en eski beş gönderiyi sorgular.</div>
	</div>
{/if}
