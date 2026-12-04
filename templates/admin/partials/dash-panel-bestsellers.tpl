<div class="dash-nx-panel dash-nx-panel--bestsellers" data-panel="bestsellers" data-label="{'Best sellers'|adminT|escape}">
	<section class="dash-nx-card">
		<div class="dash-nx-card__head">
			<div class="dash-nx-card__title">
				{include file='admin/partials/dash-panel-tools.tpl'}
				<h2>{'Best sellers'|adminT} <span>· {$retail.as_of|escape}</span></h2>
			</div>
			<a href="{$adminUrl}products" class="dash-nx-link">{'Product report'|adminT} ›</a>
		</div>
		{if $retail.bestsellers|@count}
		<ol class="dash-nx-best">
			{foreach $retail.bestsellers as $prod name=best}
			<li>
				<a href="{$prod.edit_url|escape}">
					<span class="dash-nx-best__rank">{$smarty.foreach.best.iteration}</span>
					<span class="dash-nx-best__body">
						<strong>{$prod.product_name|escape}</strong>
						<small>{$prod.revenue_formatted|escape}</small>
						<span class="dash-nx-best__bar"><span style="width: {$prod.bar|escape}%"></span></span>
					</span>
					<em>{$prod.qty_label|escape} {'unit short'|adminT}</em>
				</a>
			</li>
			{/foreach}
		</ol>
		{else}
		<p class="dash-nx-empty">{'No sales in this period.'|adminT}</p>
		{/if}
	</section>
</div>
