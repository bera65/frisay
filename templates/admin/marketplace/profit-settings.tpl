{if !empty($profitSettings)}
<div class="admin-panel p-3 mt-3">
	<h2 class="h6 mb-3">Sipariş kârlılık ayarları</h2>
	{if $profitSettingsFlash}
	<div class="alert {if $profitSettingsSaved}alert-success{else}alert-danger{/if} py-2" role="status">{$profitSettingsFlash|escape}</div>
	{/if}
	<form method="post">
		<input type="hidden" name="saveMarketplaceProfit" value="1">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<div class="row g-3 mb-3">
			{foreach $profitSettings as $key => $field}
			<div class="col-sm-6 col-xl-3">
				<label class="form-label" for="mpProfitSetting-{$key|escape}">{$field.label|escape}</label>
				{if $key == 'fee' && $profitHasFeeType}<div class="input-group">{/if}
				<input class="form-control" id="mpProfitSetting-{$key|escape}" name="{$key|escape}" value="{$field.value|default:''|escape}" inputmode="decimal"{if $key == 'fee' || $key == 'withholding'} required{/if}>
				{if $key == 'fee' && $profitHasFeeType}
					<select class="form-select" name="feeType" aria-label="İşlem ücreti türü">
						<option value="fixed"{if $profitFeeType == 'fixed'} selected{/if}>TL</option>
						<option value="percent"{if $profitFeeType == 'percent'} selected{/if}>%</option>
					</select>
				</div>
				{/if}
			</div>
			{/foreach}
		</div>
		<p class="small text-muted">Komisyon ve kargo varsayılanları, siparişte ilgili tutar bulunmadığında kullanılır.</p>
		<button type="submit" class="btn btn-dark">Kârlılık ayarlarını kaydet</button>
	</form>
</div>
{/if}
