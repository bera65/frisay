<div class="rpt">
	<div class="rpt-head">
		<p class="rpt-period"><i data-lucide="calendar-days" aria-hidden="true"></i> {$report.period_label|escape}</p>
		<nav class="rpt-pills" aria-label="Rapor dönemi">
			{foreach $periodPills as $pill}
			<a href="{$adminUrl}reports?period={$pill.key|escape}" class="rpt-pill{if $period == $pill.key} is-on{/if}"{if $period == $pill.key} aria-current="page"{/if}>{$pill.label|adminT}</a>
			{/foreach}
		</nav>
	</div>

	<div class="rpt-kpis">
		{foreach $report.channels as $channel}
		<article class="rpt-kpi rpt-kpi--{$channel.tone|escape}">
			<div class="rpt-kpi__head">
				<span class="rpt-kpi__icon"><i data-lucide="{if $channel.tone == 'site'}store{elseif $channel.tone == 'pos'}credit-card{elseif $channel.tone == 'mp'}shopping-bag{else}chart-no-axes-combined{/if}" aria-hidden="true"></i></span>
				<span class="rpt-kpi__label">{$channel.label|escape}</span>
			</div>
			<strong class="rpt-kpi__value">{$channel.revenue_formatted|escape}</strong>
			<span class="rpt-kpi__meta">{$channel.orders_label|escape} · {'Average basket'|adminT} {$channel.aov_formatted|escape}</span>
		</article>
		{/foreach}
	</div>

	<div class="rpt-grid rpt-grid--overview">
		<section class="rpt-card">
			<div class="rpt-card__head"><h2>{'Daily sales trend'|adminT}</h2></div>
			<div class="rpt-chart-wrap">
				<canvas id="rptSalesChart" height="220" role="img" aria-label="{'Daily sales trend'|adminT|escape}"></canvas>
				<p id="rptChartEmpty" class="rpt-empty" hidden>{'No sales in this period'|adminT}</p>
			</div>
		</section>
		<section class="rpt-card">
			<div class="rpt-card__head"><h2>{'Order status breakdown'|adminT}</h2></div>
			<div class="rpt-bars">
				{foreach $report.statuses as $bar}
				<div class="rpt-bar">
					<div class="rpt-bar__top">
						<span>{$bar.label|escape}</span>
						<b>{$bar.count} · {$bar.revenue_formatted|escape}</b>
					</div>
					<div class="rpt-track"><span class="is-{$bar.tone|escape}" style="width:{$bar.width}%"></span></div>
				</div>
				{/foreach}
			</div>
		</section>
	</div>

	{if $report.platforms}
	<section class="rpt-card">
		<div class="rpt-card__head"><h2>{'Marketplace sales'|adminT}</h2></div>
		<div class="rpt-platforms">
		{foreach $report.platforms as $platform}
		<div class="rpt-platform">
			<div class="rpt-platform__top">
				<span>{$platform.label|escape}</span>
				<b>{$platform.revenue_formatted|escape}</b>
			</div>
			<div class="rpt-track"><span style="width:{$platform.width}%"></span></div>
			<small>{$platform.orders_label|escape}</small>
		</div>
		{/foreach}
		</div>
	</section>
	{/if}

	<section class="rpt-card rpt-map-card">
		<div class="rpt-card__head">
			<h2>{'Sales by province'|adminT}</h2>
			<div class="rpt-scale">
				<span>{'Darker means higher revenue'|adminT}</span>
				<i class="rpt-scale__bar" aria-hidden="true"></i>
			</div>
		</div>
		<div class="rpt-map-layout">
			<div class="rpt-map">
				{include file='admin/partials/turkey-map.tpl'}
				<div id="rptTip" class="rpt-tip" hidden></div>
			</div>
			<div class="rpt-rank">
				{if $report.ranked}
					{foreach $report.ranked as $city}
					<div class="rpt-rank__row">
						<div class="rpt-rank__top">
							<span>{$city.name|escape}</span>
							<b>{$city.label|escape}</b>
						</div>
						<div class="rpt-track"><span style="width:{$city.width}%"></span></div>
						<small>{$city.count} {'orders unit'|adminT}</small>
					</div>
					{/foreach}
				{else}
					<p class="rpt-empty">{'No sales in this period'|adminT}</p>
				{/if}
				{if $report.unmapped}
				<div class="rpt-unmapped">
					<h3>{'Addresses without a province'|adminT}</h3>
					{foreach $report.unmapped as $place}
					<p><span>{$place.name|escape}</span><b>{$place.label|escape}</b></p>
					{/foreach}
				</div>
				{/if}
			</div>
		</div>
	</section>

	<div class="rpt-grid">
		<section class="rpt-card">
			<div class="rpt-card__head"><h2>{'Payment methods'|adminT}</h2></div>
			<div class="rpt-bars">
				{if $report.payments}
					{foreach $report.payments as $bar}
					<div class="rpt-bar">
						<div class="rpt-bar__top">
							<span>{$bar.label|escape}</span>
							<b>{$bar.count} · {$bar.revenue_formatted|escape}</b>
						</div>
						<div class="rpt-track"><span style="width:{$bar.width}%"></span></div>
					</div>
					{/foreach}
				{else}
					<p class="rpt-empty">{'No sales in this period'|adminT}</p>
				{/if}
			</div>
		</section>
		<section class="rpt-card">
			<div class="rpt-card__head"><h2>{'Top selling products'|adminT}</h2></div>
			<div class="rpt-bars">
				{if $report.products}
					{foreach $report.products as $product}
					<div class="rpt-bar">
						<div class="rpt-bar__top">
							<span>{$product.name|escape}</span>
							<b>{$product.revenue_formatted|escape}</b>
						</div>
						<div class="rpt-track"><span style="width:{$product.width}%"></span></div>
						<small>{$product.qty_label|escape}</small>
					</div>
					{/foreach}
				{else}
					<p class="rpt-empty">{'No sales in this period'|adminT}</p>
				{/if}
			</div>
		</section>
	</div>
</div>
<script>
window.__reports = {
	chart: {$reportChart nofilter},
	cities: {$reportCities nofilter}
};
document.addEventListener('DOMContentLoaded', function () {
	var cities = window.__reports.cities || {};
	var paths = document.querySelectorAll('#svg-turkey-map path');
	var tip = document.getElementById('rptTip');
	var max = 0;
	Object.keys(cities).forEach(function (key) {
		if (cities[key].revenue > max) max = cities[key].revenue;
	});
	function mix(a, b, t) { return Math.round(a + (b - a) * t); }
	function fillFor(revenue) {
		if (!revenue || !max) return '#e7eef8';
		var t = Math.max(0.08, revenue / max);
		return 'rgb(' + mix(198, 19, t) + ',' + mix(216, 58, t) + ',' + mix(242, 130, t) + ')';
	}
	paths.forEach(function (path) {
		var slug = path.getAttribute('data-city-name') || '';
		var row = cities[slug] || { name: path.getAttribute('title') || slug, label: '₺0,00', revenue: 0 };
		path.setAttribute('fill', fillFor(row.revenue));
		path.addEventListener('mousemove', function (event) {
			if (!tip) return;
			tip.hidden = false;
			tip.textContent = String(row.name || '').toLocaleUpperCase('tr-TR') + '  ' + row.label;
			tip.style.left = (event.clientX + 16) + 'px';
			tip.style.top = (event.clientY + 18) + 'px';
		});
		path.addEventListener('mouseleave', function () {
			if (tip) tip.hidden = true;
		});
	});

	var chartData = window.__reports.chart || {};
	var reportStyles = getComputedStyle(document.querySelector('.rpt'));
	var primaryColor = reportStyles.getPropertyValue('--adm-primary').trim();
	var textColor = reportStyles.getPropertyValue('--adm-text-muted').trim();
	var canvas = document.getElementById('rptSalesChart');
	var empty = document.getElementById('rptChartEmpty');
	var hasPoint = (chartData.site || []).concat(chartData.pos || [], chartData.marketplace || []).some(function (n) { return n > 0; });
	if (!canvas || !window.Chart || !hasPoint) {
		if (canvas) canvas.hidden = true;
		if (empty) empty.hidden = false;
		return;
	}
	new Chart(canvas, {
		type: 'line',
		data: {
			labels: chartData.labels,
			datasets: [
				{ label: chartData.siteLabel, data: chartData.site, borderColor: primaryColor, backgroundColor: 'rgba(37,99,235,.09)', tension: 0.35, fill: true, pointRadius: 2 },
				{ label: chartData.posLabel, data: chartData.pos, borderColor: '#3CB887', backgroundColor: 'rgba(60,184,135,.12)', tension: 0.35, fill: false, pointRadius: 2 },
				{ label: chartData.mpLabel, data: chartData.marketplace, borderColor: '#8B7CDB', backgroundColor: 'rgba(139,124,219,.14)', tension: 0.35, fill: false, pointRadius: 2 }
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: {
				legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, color: textColor } },
				tooltip: {
					callbacks: {
						label: function (ctx) {
							var value = new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(ctx.parsed.y || 0);
							return ctx.dataset.label + ': ' + value;
						}
					}
				}
			},
			scales: {
				x: { grid: { display: false }, ticks: { color: textColor, maxTicksLimit: 8 } },
				y: { beginAtZero: true, ticks: { color: textColor, callback: function (v) { return new Intl.NumberFormat('tr-TR', { notation: 'compact' }).format(v); } } }
			}
		}
	});
});
</script>
