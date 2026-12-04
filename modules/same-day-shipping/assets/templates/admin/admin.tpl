<div class="admin-panel p-4" style="max-width: 36rem">
	<h2 class="h5">{'Weekly shipping hours'|adminT|escape}</h2>
	<p id="shippingCutoffHelp" class="text-muted">{'Enter the order cutoff in Türkiye time. Leave non-shipping days blank.'|adminT|escape}</p>
	{if $shippingNotice}
		<div class="alert {if $shippingSaved}alert-success{else}alert-danger{/if}" role="status">{$shippingNotice|escape}</div>
	{/if}
	<form method="post">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<input type="hidden" name="save_shipping_schedule" value="1">
		{foreach $shippingDays as $day => $label}
			<div class="row align-items-center mb-3">
				<label for="shippingCutoff{$day}" class="col-5 col-form-label">{$label|adminT|escape}</label>
				<div class="col-7">
					<input id="shippingCutoff{$day}" name="cutoff[{$day}]" class="form-control" type="text" maxlength="5" placeholder="{'No shipping'|adminT|escape}" value="{$shippingSchedule[$day]|default:''|escape}" aria-describedby="shippingCutoffHelp" autocomplete="off">
				</div>
			</div>
		{/foreach}
		<button class="btn btn-primary" type="submit">{'Save'|adminT|escape}</button>
	</form>
</div>
