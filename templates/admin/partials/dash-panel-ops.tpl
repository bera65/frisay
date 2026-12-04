<div class="dash-nx-panel dash-nx-panel--ops" data-panel="ops" data-label="{'Operation status'|adminT|escape}">
	<section class="dash-nx-card">
		<div class="dash-nx-card__head">
			<div class="dash-nx-card__title">
				{include file='admin/partials/dash-panel-tools.tpl'}
				<h2>{'Operation status'|adminT}</h2>
			</div>
			<a href="{$adminUrl}orders" class="dash-nx-link">{'View all'|adminT} ›</a>
		</div>
		<div class="dash-nx-split">
			<div class="dash-nx-ring" style="background: conic-gradient({$retail.ops.gradient|escape})"></div>
			<ul class="dash-nx-pay">
				{foreach $retail.ops.items as $item}
				<li>
					<a href="{$item.url|escape}">
						<span class="dash-nx-pay__label"><i class="is-{$item.key|escape}"></i><b>{$item.label|adminT}</b></span>
						<span class="dash-nx-pay__fig">
							<strong>%{$item.pct_label|escape}</strong>
							<small>{$item.count_label|escape}</small>
						</span>
					</a>
				</li>
				{/foreach}
			</ul>
		</div>
	</section>
</div>
