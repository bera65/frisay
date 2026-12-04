<div class="dash-nx-panel dash-nx-panel--orders" data-panel="orders" data-label="{'Last orders'|adminT|escape}">
	<div class="admin-panel adm-orders-table-panel dash-nx-orders">
		<div class="adm-orders-table-panel__hd">
			<div class="dash-nx-card__title">
				{include file='admin/partials/dash-panel-tools.tpl'}
				<div>
					<h2 class="h6 mb-0">{'Last orders'|adminT}</h2>
					<p class="text-muted small mb-0">{$recentOrders|@count} {'records'|adminT}</p>
				</div>
			</div>
			<a href="{$adminUrl}orders" class="dash-nx-link">{'View all'|adminT} ›</a>
		</div>
		<div class="p-0">
			{if $recentOrders|@count}
			<div class="ps-order-list dash-nx-orders__scroll" tabindex="0" role="region" aria-label="{'Last orders'|adminT|escape}">
				{include file='admin/partials/order-rows.tpl' orders=$recentOrders}
			</div>
			{else}
			<p class="text-muted p-4 mb-0">{'No orders yet.'|adminT}</p>
			{/if}
		</div>
	</div>
</div>
