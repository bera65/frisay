<div class="dash-nx-panel dash-nx-panel--payments" data-panel="payments" data-label="{'Payment split'|adminT|escape}">
	<section class="dash-nx-card">
		<div class="dash-nx-card__head">
			<div class="dash-nx-card__title">
				{include file='admin/partials/dash-panel-tools.tpl'}
				<h2>{'Payment split'|adminT} <span>· {$retail.as_of|escape}</span></h2>
			</div>
		</div>
		<div class="dash-nx-split">
			<div class="dash-nx-ring" style="background: conic-gradient({$retail.payments.gradient|escape})"></div>
			<ul class="dash-nx-pay">
				{foreach $retail.payments.items as $pay}
				<li>
					<span class="dash-nx-pay__label"><i class="is-{$pay.key|escape}"></i><b>{$pay.label|adminT}</b></span>
					<span class="dash-nx-pay__fig">
						<strong>%{$pay.pct_label|escape}</strong>
						<small>{$pay.amount_formatted|escape}</small>
					</span>
				</li>
				{/foreach}
			</ul>
		</div>
	</section>
</div>
