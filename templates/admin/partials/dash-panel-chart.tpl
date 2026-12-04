<div class="dash-nx-panel dash-nx-panel--chart" data-panel="chart" data-label="{'Sales of the last 7 days'|adminT|escape}">
	<section class="dash-nx-card">
		<div class="dash-nx-card__head">
			<div class="dash-nx-card__title">
				{include file='admin/partials/dash-panel-tools.tpl'}
				<h2 id="nxChartTitle">{'Sales of the last 7 days'|adminT}</h2>
			</div>
			<div class="dash-nx-card__tools">
				<div class="dash-nx-range" role="group" aria-label="{'Data period'|adminT}">
					<button type="button" class="is-active" data-nx-range="7">{'7 days'|adminT}</button>
					<button type="button" data-nx-range="30">{'30 days'|adminT}</button>
				</div>
				<a href="{$adminUrl}orders" class="dash-nx-link">{'Sales report'|adminT} ›</a>
			</div>
		</div>
		<div class="dash-nx-legend">
			<span><i class="is-rev"></i> {'Revenue'|adminT} <b data-nx-rev>{$retail.series.7.revenue_formatted|escape}</b></span>
			<span><i class="is-profit"></i> {'Gross profit'|adminT} <b data-nx-profit>{$retail.series.7.profit_formatted|escape}</b></span>
			<span><i class="is-mp"></i> {'Marketplace revenue'|adminT} <b data-nx-mp>{$retail.series.7.marketplace_formatted|escape}</b></span>
		</div>
		<div class="dash-nx-chart">
			<canvas id="nxSalesChart"></canvas>
		</div>
	</section>
</div>
