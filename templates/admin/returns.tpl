
<div class="admin-panel p-0">
	<form method="get" action="{$adminUrl}returns" id="admReturnsFilterForm" class="ord-quick">
		<input type="search" name="customer" value="{$returnFilters.customer|escape}" placeholder="{'Customer'|adminT}" aria-label="{'Customer'|adminT}">
		<input type="search" name="order" value="{$returnFilters.order|escape}" placeholder="{'Order'|adminT}" aria-label="{'Order'|adminT}">
		<select name="status" aria-label="{'Status'|adminT}">
			<option value="0"{if $statusFilter == 0} selected{/if}>{'Status'|adminT}</option>
			{foreach $statusOptions as $statusId => $statusLabel}
			<option value="{$statusId}"{if $statusFilter == $statusId} selected{/if}>{$statusLabel|escape}</option>
			{/foreach}
		</select>
		<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
		{if $returnFilters.customer != '' || $returnFilters.order != '' || $statusFilter > 0}
		<a href="{$adminUrl}returns" class="btn btn-outline-secondary">{'Clear'|adminT}</a>
		{/if}
	</form>
	<div class="p-0">
		{if $returns|@count}
		<div class="table-responsive">
			<table class="table table-hover mb-0">
				<thead>
					<tr>
						<th>#</th>
						<th>{'Order'|adminT}</th>
						<th>{'Customer'|adminT}</th>
						<th>{'Date'|adminT}</th>
						<th>{'Status'|adminT}</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					{foreach $returns as $r}
					<tr>
						<td>{$r.id_return}</td>
						<td>
							<a href="{$adminUrl}order?id={$r.id_order}">#{$r.reference|escape}</a>
							<div class="small text-muted">{$r.total_formatted}</div>
						</td>
						<td>
							<div>{$r.customer_name|escape}</div>
							<div class="small text-muted">{$r.customer_phone|escape}</div>
						</td>
						<td>{$r.date_formatted}</td>
						<td><span class="badge {$r.status_badge}">{$r.status_label|escape}</span></td>
						<td class="text-end">
							<a href="{$adminUrl}return?id={$r.id_return}" class="btn btn-sm btn-outline-dark">{'Detail'|adminT}</a>
						</td>
					</tr>
					{/foreach}
				</tbody>
			</table>
		</div>
		{else}
		<p class="text-muted p-4 mb-0">{'No records found.'|adminT}</p>
		{/if}
	</div>
</div>

{if $pagination.total_pages > 1}
<div class="ps-pagination-wrap mt-3">
	{include file='admin/plugin/pagination.tpl'}
</div>
{/if}
