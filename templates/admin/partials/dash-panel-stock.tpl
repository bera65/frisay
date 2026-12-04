<div class="dash-nx-panel dash-nx-panel--stock" data-panel="stock" data-label="{'Stock alerts'|adminT|escape}">
	<section class="dash-nx-card">
		<div class="dash-nx-card__head">
			<div class="dash-nx-card__title">
				{include file='admin/partials/dash-panel-tools.tpl'}
				<h2>{'Stock alerts'|adminT} <span>· {$retail.as_of|escape}</span></h2>
			</div>
			<a href="{$adminUrl}products" class="dash-nx-link">{'Go to products'|adminT} ›</a>
		</div>
		<div class="dash-nx-stock">
			<div class="dash-nx-stock__group">
				<div class="dash-nx-stock__title">
					<span>
						<strong>{'Nothing left in stock'|adminT}</strong>
						<small>{'Sold in the last 30 days'|adminT}</small>
					</span>
					<em class="{if $retail.stock.out_count > 0}is-warn{else}is-zero{/if}">{$retail.stock.out_label|escape}</em>
				</div>
				{if $retail.stock.out_items|@count}
				{foreach $retail.stock.out_items as $item}
				<a href="{$item.url|escape}" class="dash-nx-stock__item">
					<span>{$item.name|escape}</span>
					<b>{$item.meta|escape}</b>
				</a>
				{/foreach}
				{else}
				<p class="dash-nx-stock__none">{'No out-of-stock products.'|adminT}</p>
				{/if}
			</div>
			<div class="dash-nx-stock__group">
				<div class="dash-nx-stock__title">
					<span>
						<strong>{'Critical level'|adminT}</strong>
						<small>{'Based on the critical stock threshold'|adminT}</small>
					</span>
					<em class="{if $retail.stock.critical_count > 0}is-danger{else}is-zero{/if}">{$retail.stock.critical_label|escape}</em>
				</div>
				{if $retail.stock.critical_items|@count}
				{foreach $retail.stock.critical_items as $item}
				<a href="{$item.url|escape}" class="dash-nx-stock__item">
					<span>{$item.name|escape}</span>
					<b>{$item.meta|escape}</b>
				</a>
				{/foreach}
				{else}
				<p class="dash-nx-stock__none">{'No products at critical level.'|adminT}</p>
				{/if}
			</div>
		</div>
	</section>
</div>
