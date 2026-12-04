<section class="admin-panel p-3 mt-3">
	<div class="d-flex align-items-center justify-content-between gap-2">
		<h2 class="h6 mb-0">EDM e-Fatura</h2>
		<span class="badge text-bg-light">{if $edmMode == 'live'}Canlı{else}Test{/if}</span>
	</div>
	{if $edmFlash}<p class="alert {if $edmFlash.ok}alert-success{else}alert-danger{/if} mt-2 mb-2" role="status">{$edmFlash.message|escape}</p>{/if}
	{if $edmInvoice}
		{if $edmInvoice.invoice_no}<p class="mb-1 mt-2"><strong>Fatura no</strong> {$edmInvoice.invoice_no|escape}</p>{/if}
		<p class="small mb-1 mt-2"><strong>ETTN</strong> <span class="text-break">{$edmInvoice.uuid|escape}</span></p>
		<p class="small text-muted mb-2">{$edmInvoice.message|escape}</p>
	{/if}
	<form method="post" action="{$edmUrl|escape}" class="mt-2">
		<input type="hidden" name="token" value="{$edmToken|escape}">
		<input type="hidden" name="id_order" value="{$edmOrderId|escape}">
		{if !$edmInvoice || $edmInvoice.status == 'rejected'}
			<details class="mb-2" {if $edmArchiveOpen}open{/if}>
				<summary class="small fw-semibold mb-2">e-Arşiv bilgileri</summary>
				<p class="small text-muted">Ödeme ve gönderim tarihleri sipariş tarihiyle doldurulur. Gerçek tarihler farklıysa göndermeden önce düzeltin.</p>
				<label class="form-label small d-block mb-2">Ödeme şekli
					<select class="form-select form-select-sm" name="edm_archive[payment]">
						<option value="">Seçin</option>
						<option value="card"{if $edmArchiveFields.payment|default:'' == 'card'} selected{/if}>Kredi kartı / Banka kartı</option>
						<option value="transfer"{if $edmArchiveFields.payment|default:'' == 'transfer'} selected{/if}>EFT / Havale</option>
						<option value="provider"{if $edmArchiveFields.payment|default:'' == 'provider'} selected{/if}>Ödeme aracısı</option>
					</select>
				</label>
				<label class="form-label small d-block mb-2">Ödeme aracısı adı
					<input class="form-control form-control-sm" name="edm_archive[payment_provider]" value="{$edmArchiveFields.payment_provider|default:''|escape}" maxlength="120">
				</label>
				<label class="form-label small d-block mb-2">Ödeme tarihi
					<input type="date" class="form-control form-control-sm" name="edm_archive[payment_date]" value="{$edmArchiveFields.payment_date|default:''|escape}">
				</label>
				<label class="form-label small d-block mb-2">Gönderim tarihi
					<input type="date" class="form-control form-control-sm" name="edm_archive[ship_date]" value="{$edmArchiveFields.ship_date|default:''|escape}">
				</label>
				<label class="form-label small d-block mb-2">Taşıyıcının adı veya unvanı
					<input class="form-control form-control-sm" name="edm_archive[carrier_name]" value="{$edmArchiveFields.carrier_name|default:''|escape}" maxlength="120">
				</label>
				<label class="form-label small d-block mb-2">Taşıyıcının VKN/TCKN’si
					<input class="form-control form-control-sm" name="edm_archive[carrier_tax_id]" value="{$edmArchiveFields.carrier_tax_id|default:''|escape}" placeholder="Örn. 2222222222" inputmode="numeric" maxlength="11">
				</label>
			</details>
			{if $edmMode == 'live'}
				<label class="form-check mb-2">
					<input class="form-check-input" type="checkbox" name="confirm_live" value="1" required>
					<span class="form-check-label">Canlı ortamda fatura göndermeyi onaylıyorum.</span>
				</label>
			{/if}
			<button class="btn btn-primary btn-sm" type="submit" name="edmAction" value="send">Fatura Oluştur ve Gönder</button>
		{/if}
		{if $edmInvoice}<button class="btn btn-outline-secondary btn-sm" type="submit" name="edmAction" value="status" formnovalidate>Durumu Sorgula</button>{/if}
	</form>
	<a href="{$edmUrl|escape}" class="small d-inline-block mt-2">EDM ayarları</a>
</section>