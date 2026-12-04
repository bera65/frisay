<div class="admin-panel mb-4">
	<h1 class="h5 mb-1">{'Smart product add'|adminT}</h1>
	<p class="text-muted small mb-0">{'Search FiyatTrend by barcode, then add the matching product to the catalog.'|adminT}</p>
</div>

{if $flash}
<div class="alert alert-{$flashType|default:'success'|escape} py-2">{$flash|escape}</div>
{/if}

{if $fiyattrendTokenMissing == 'yes'}
<div class="alert alert-warning py-2">
	{'FiyatTrend API token is required.'|adminT}
	<a href="{$fiyattrendSettingsUrl|escape}">{'FiyatTrend settings'|adminT}</a>
</div>
{/if}

<div class="admin-panel mb-4">
	<form method="post" class="row g-3 align-items-end">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<input type="hidden" name="searchSmartProduct" value="1">
		<div class="col-md-6">
			<label class="form-label" for="smartBarcode">{'Barcode'|adminT}</label>
			<input type="text" class="form-control" id="smartBarcode" name="barcode" value="{$barcode|escape}" placeholder="8690000000000" autocomplete="off"{if $fiyattrendTokenMissing == 'yes'} disabled{/if}>
		</div>
		<div class="col-md-auto">
			<button type="submit" class="btn btn-primary"{if $fiyattrendTokenMissing == 'yes'} disabled{/if}>{'Search by barcode'|adminT}</button>
		</div>
	</form>
</div>

{if $smartPreview}
<div class="admin-panel">
	<div class="d-flex gap-3 align-items-start">
		{if $smartPreview.image}
		<img src="{$smartPreview.image|escape}" alt="" style="width:96px;height:96px;object-fit:contain;border:1px solid var(--adm-border);border-radius:8px;background:#fff;">
		{/if}
		<div class="flex-grow-1">
			<h2 class="h6 mb-1">{$smartPreview.product_name|escape}</h2>
			<p class="small text-muted mb-2">
				{if $smartPreview.brand_name}{$smartPreview.brand_name|escape} · {/if}
				{if $smartPreview.category_name}{$smartPreview.category_name|escape} · {/if}
				{$smartPreview.barcode|escape}
			</p>
			{if $smartPreview.short_description}
			<p class="small mb-3">{$smartPreview.short_description|escape}</p>
			{/if}
			{if $smartPreview.existing_id}
			<a class="btn btn-outline-secondary" href="{$smartPreview.edit_url|escape}">{'This barcode is already in the catalog'|adminT}</a>
			{else}
			<form method="post">
				<input type="hidden" name="token" value="{$adminToken|escape}">
				<input type="hidden" name="addSmartProduct" value="1">
				<input type="hidden" name="barcode" value="{$smartPreview.barcode|escape}">
				<button type="submit" class="btn btn-primary">{'Add this product'|adminT}</button>
			</form>
			{/if}
		</div>
	</div>
</div>
{/if}
