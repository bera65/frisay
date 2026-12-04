<a href="{$metric.url|escape}" class="orders-metric{if $metric.tone == 'blue'} orders-metric--sales{/if} dash-summary-metric dash-summary-metric--{$metric.tone|escape}">
	<span class="orders-metric__icon"><i data-lucide="{$metric.icon|escape}"></i></span>
	<span class="orders-metric__content">
		<strong>{$metric.label|escape}</strong>
		<small>{$metric.value|escape}</small>
	</span>
</a>
