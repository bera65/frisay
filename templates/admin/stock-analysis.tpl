{if $flash}
<div class="alert alert-{$flashType|default:'info'}">{$flash|escape}</div>
{/if}

<div class="customer-filter-bar admin-panel">
	<form method="get" action="{$adminUrl}stock-analysis" class="customer-filter-form flex-wrap">
		<label for="sa_days" class="mb-0">{'Sales period (days)'|adminT}</label>
		<input type="number" min="1" max="90" id="sa_days" name="days" class="form-control w-auto" value="{$days}" required>
		<button type="submit" class="btn customer-filter-submit">{'Filter'|adminT}</button>
		{if $days != 30}
		<a href="{$adminUrl}stock-analysis" class="btn btn-secondary customer-filter-add">{'Reset'|adminT}</a>
		{/if}
	</form>
</div>

<section class="mb-4">
	<h2 class="h6 mb-2">{'Stock analysis'|adminT}</h2>
	<div class="admin-panel p-0">
		{if $lowStockRows|@count}
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead>
					<tr>
						<th>{'Product'|adminT}</th>
						<th>{'Daily sales'|adminT}</th>
						<th>{'Stock'|adminT}</th>
						<th>{'Stock lifetime'|adminT}</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					{foreach $lowStockRows as $row}
					<tr>
						<td>
							<a href="{$row.edit_url|escape}">{$row.product_name|escape}</a>
							{if $row.stock_code}<br><small class="text-muted">{$row.stock_code|escape}</small>{/if}
						</td>
						<td>{$row.daily_sales|string_format:'%.2f'}</td>
						<td><span class="badge bg-warning text-dark">{$row.stock|string_format:"%.2f"}</span></td>
						<td>{$row.stock_lifetime_label|escape}</td>
						<td class="text-end text-nowrap">
							<button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#stockAddModal" data-product-id="{$row.id_product}" data-product-name="{$row.product_name|escape}">{'Add stock'|adminT}</button>
						</td>
					</tr>
					{/foreach}
				</tbody>
			</table>
		</div>
		{else}
		<p class="text-muted p-4 mb-0">{'No critical stock items found.'|adminT}</p>
		{/if}
	</div>
</section>

<section class="mb-4">
	<h2 class="h6 mb-2">{'Best sellers out of stock'|adminT}</h2>
	<div class="admin-panel p-0">
		{if $outOfStockRows|@count}
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead>
					<tr>
						<th>{'Product'|adminT}</th>
						<th>{'Sold (period)'|adminT}</th>
						<th>{'Daily sales'|adminT}</th>
						<th>{'Stock depleted'|adminT}</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					{foreach $outOfStockRows as $row}
					<tr>
						<td>
							<a href="{$row.edit_url|escape}">{$row.product_name|escape}</a>
							{if $row.stock_code}<br><small class="text-muted">{$row.stock_code|escape}</small>{/if}
						</td>
						<td>{$row.sold_qty}</td>
						<td>{$row.daily_sales|string_format:'%.2f'}</td>
						<td>{$row.stock_empty_label|escape}</td>
						<td class="text-end text-nowrap">
							<button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#stockAddModal" data-product-id="{$row.id_product}" data-product-name="{$row.product_name|escape}">{'Add stock'|adminT}</button>
						</td>
					</tr>
					{/foreach}
				</tbody>
			</table>
		</div>
		{else}
		<p class="text-muted p-4 mb-0">{'No out-of-stock best sellers in this period.'|adminT}</p>
		{/if}
	</div>
</section>

{if $lowStockRows || $outOfStockRows}
<div class="modal fade" id="stockAddModal" tabindex="-1" aria-labelledby="stockAddModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<form method="post" action="{$adminUrl}stock-analysis?days={$days}">
				<input type="hidden" name="quickAddStock" value="1">
				<input type="hidden" name="token" value="{$adminToken|escape}">
				<input type="hidden" name="id_product" id="stockAddProductId">
				<div class="modal-header">
					<h5 class="modal-title" id="stockAddModalLabel">{'Add stock'|adminT}</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
				</div>
				<div class="modal-body">
					<p id="stockAddProductName"></p>
					<label class="form-label" for="stockAddQuantity">{'Add stock'|adminT}</label>
					<input type="number" min="1" name="add_qty" id="stockAddQuantity" class="form-control" required>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
					<button type="submit" class="btn btn-sm btn-primary">{'Save'|adminT}</button>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
{literal}
document.getElementById('stockAddModal').addEventListener('show.bs.modal', function (event) {
	const trigger = event.relatedTarget;
	document.getElementById('stockAddProductId').value = trigger.dataset.productId;
	document.getElementById('stockAddProductName').textContent = trigger.dataset.productName;
	document.getElementById('stockAddQuantity').value = '';
});
{/literal}
</script>
{/if}
