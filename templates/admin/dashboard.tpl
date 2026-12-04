<div class="dash-nx">
	{if !empty($adminUpdateVersion)}
	<div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<span><strong>{'Remote update available'|adminT}</strong> <code>{$adminUpdateVersion|escape}</code></span>
		<a href="{$adminUrl}upgrade" class="btn btn-sm btn-outline-dark">{'View updates'|adminT}</a>
	</div>
	{/if}
	{if $adminHooks.admin_dashboard_top}
	<div class="dash-hook dash-hook--top">
		{$adminHooks.admin_dashboard_top nofilter}
	</div>
	{/if}

	<section class="dash-sales" aria-labelledby="dashSalesHeading">
		<div class="dash-sales__head">
			<h2 id="dashSalesHeading">{'Financial summary'|adminT}</h2>
			<time datetime="{$salesSummary.date_to|escape}">{$dashWhen|escape}</time>
		</div>
		<div class="dash-sales__hero">
			<div class="dash-sales__total">
				<div class="dash-sales__eyebrow"><span class="dash-sales__icon"><i data-lucide="trending-up" aria-hidden="true"></i></span>{'Total sales'|adminT}</div>
				<strong class="dash-sales__amount">{$salesSummary.total|escape}</strong>
				<span class="dash-sales__count">{$salesSummary.orders|number_format:0:',':'.'} {'orders'|adminT}</span>
			</div>
			<div class="dash-sales__channels">
				<form class="dash-sales__period" method="get" action="{$adminUrl}dashboard">
					<label for="dashSalesPeriod" class="visually-hidden">{'Data period'|adminT}</label>
					<select name="period" id="dashSalesPeriod" onchange="this.form.requestSubmit()">
						{foreach $periodPills as $pill}
							<option value="{$pill.key|escape}"{if $period == $pill.key} selected{/if}>{$pill.label|adminT}</option>
						{/foreach}
					</select>
					<noscript><button type="submit" class="btn btn-light btn-sm">{'Apply'|adminT}</button></noscript>
				</form>
				<div class="dash-sales__split">
					<a href="{$storeOrdersUrl|escape}">
						<span class="dash-sales__label"><span>{'Store sales'|adminT}</span><i data-lucide="arrow-up-right" aria-hidden="true"></i></span>
						<strong>{$salesSummary.store|escape}</strong>
						<span class="dash-sales__count">{$salesSummary.store_orders|number_format:0:',':'.'} {'orders'|adminT}</span>
					</a>
					<a href="{$marketplaceOrdersUrl|escape}">
						<span class="dash-sales__label"><span>{'Marketplace sales'|adminT}</span><i data-lucide="arrow-up-right" aria-hidden="true"></i></span>
						<strong>{$salesSummary.marketplace|escape}</strong>
						<span class="dash-sales__count">{$salesSummary.marketplace_orders|number_format:0:',':'.'} {'orders'|adminT}</span>
					</a>
				</div>
				{if $salesSummary.has_sales}
					<div class="dash-sales__bar" aria-hidden="true"><span style="width:{$salesSummary.store_share|escape}%"></span></div>
				{/if}
			</div>
		</div>
	</section>

	{if $adminHooks.admin_dashboard_kpi}
	<div class="dash-hook dash-hook--kpi">
		{$adminHooks.admin_dashboard_kpi nofilter}
	</div>
	{/if}

	{if $adminHooks.admin_dashboard_widgets}
	<div class="dash-hook dash-hook--widgets">
		{$adminHooks.admin_dashboard_widgets nofilter}
	</div>
	{/if}

	<div class="dash-nx-board" id="dashPanelBoard">
	{foreach $dashPanels as $panelKey}
	{include file="admin/partials/dash-panel-`$panelKey`.tpl"}
	{/foreach}
	</div>
	<p class="dash-nx-empty-widgets" id="dashPanelEmpty" hidden>{'No boxes on the dashboard'|adminT}</p>
	<div id="dashPanelPool" hidden>
	{foreach $dashPanelPool as $panelKey}
	{include file="admin/partials/dash-panel-`$panelKey`.tpl"}
	{/foreach}
	</div>

	{if $adminHooks.admin_dashboard_main_left}
	<div class="dash-hook dash-hook--main-left">
		{$adminHooks.admin_dashboard_main_left nofilter}
	</div>
	{/if}
	{if $adminHooks.admin_dashboard_main_right}
	<div class="dash-hook dash-hook--main-right">
		{$adminHooks.admin_dashboard_main_right nofilter}
	</div>
	{/if}
	{if $adminHooks.admin_dashboard_bottom}
	<div class="dash-hook dash-hook--bottom">
		{$adminHooks.admin_dashboard_bottom nofilter}
	</div>
	{/if}

	<div class="dash-nx-adder" id="dashPanelAdder" data-token="{$adminToken|escape}" data-action="{$adminUrl}dashboard?period={$period|escape}" data-select="{'Select a widget'|adminT|escape}" data-empty="{'No widgets left to add'|adminT|escape}" data-saved="{'Dashboard layout saved'|adminT|escape}" data-error="{'Invalid request'|adminT|escape}" data-edit="{'Edit the page'|adminT|escape}" data-done="{'Finish editing'|adminT|escape}">
		<button type="button" class="dash-nx-adder__edit" id="dashPanelEdit" aria-pressed="false">{'Edit the page'|adminT}</button>
		<select id="dashPanelPick" aria-label="{'Select a widget'|adminT|escape}"></select>
		<button type="button" id="dashPanelAdd">{'Add widget'|adminT}</button>
		<span class="dash-nx-adder__note" id="dashPanelNote" hidden></span>
	</div>
</div>

<script>
window.__dashboardCharts = window.__dashboardCharts || {};
window.__dashboardCharts.retail = {$chartRetail nofilter};
(function () {
	var board = document.getElementById('dashPanelBoard');
	var pool = document.getElementById('dashPanelPool');
	var adder = document.getElementById('dashPanelAdder');
	var pick = document.getElementById('dashPanelPick');
	var addBtn = document.getElementById('dashPanelAdd');
	var editBtn = document.getElementById('dashPanelEdit');
	var note = document.getElementById('dashPanelNote');
	var empty = document.getElementById('dashPanelEmpty');
	if (!board || !pool || !adder || !pick || !addBtn || !editBtn) return;

	var dragEl = null;
	var noteTimer = null;

	function panels(root) {
		return Array.prototype.slice.call(root.querySelectorAll('[data-panel]'));
	}

	function refreshPick() {
		var current = pick.value;
		pick.innerHTML = '';
		var waiting = panels(pool);
		var placeholder = document.createElement('option');
		placeholder.value = '';
		placeholder.textContent = waiting.length ? adder.getAttribute('data-select') : adder.getAttribute('data-empty');
		pick.appendChild(placeholder);
		waiting.forEach(function (panel) {
			var opt = document.createElement('option');
			opt.value = panel.getAttribute('data-panel');
			opt.textContent = panel.getAttribute('data-label') || opt.value;
			pick.appendChild(opt);
		});
		pick.disabled = waiting.length === 0;
		addBtn.disabled = waiting.length === 0;
		if (current) pick.value = current;
		if (empty) empty.hidden = panels(board).length > 0;
	}

	function flash(ok) {
		note.hidden = false;
		note.textContent = ok ? adder.getAttribute('data-saved') : adder.getAttribute('data-error');
		note.classList.toggle('is-error', !ok);
		clearTimeout(noteTimer);
		noteTimer = setTimeout(function () { note.hidden = true; }, 2200);
	}

	function save() {
		var body = new FormData();
		body.append('token', adder.getAttribute('data-token') || '');
		body.append('panels', panels(board).map(function (panel) {
			return panel.getAttribute('data-panel');
		}).join(','));
		body.append('saveDashPanels', '1');
		body.append('ajax', '1');
		fetch(adder.getAttribute('data-action'), {
			method: 'POST',
			body: body,
			credentials: 'same-origin',
			headers: { 'Accept': 'application/json' }
		}).then(function (response) {
			return response.json();
		}).then(function (data) {
			flash(!!(data && data.ok));
		}).catch(function () {
			flash(false);
		});
	}

	function resizeChart() {
		if (window.__nxRetailChart && typeof window.__nxRetailChart.resize === 'function') {
			window.__nxRetailChart.resize();
		}
	}

	editBtn.addEventListener('click', function () {
		var on = board.classList.toggle('is-editing');
		editBtn.classList.toggle('is-active', on);
		editBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
		editBtn.textContent = on ? adder.getAttribute('data-done') : adder.getAttribute('data-edit');
	});

	addBtn.addEventListener('click', function () {
		var key = pick.value;
		if (!key) return;
		var panel = pool.querySelector('[data-panel="' + key + '"]');
		if (!panel) return;
		board.appendChild(panel);
		refreshPick();
		save();
		if (key === 'chart') requestAnimationFrame(resizeChart);
	});

	board.addEventListener('click', function (event) {
		var remove = event.target.closest('.dash-nx-panel__remove');
		if (!remove || !board.classList.contains('is-editing')) return;
		var panel = remove.closest('[data-panel]');
		if (!panel || panel.parentNode !== board) return;
		pool.appendChild(panel);
		refreshPick();
		pick.value = panel.getAttribute('data-panel') || '';
		save();
	});

	board.addEventListener('dragstart', function (event) {
		var handle = event.target.closest('.dash-nx-panel__drag');
		var panel = handle ? handle.closest('[data-panel]') : null;
		if (!board.classList.contains('is-editing') || !panel || panel.parentNode !== board) return;
		dragEl = panel;
		panel.classList.add('is-dragging');
		event.dataTransfer.effectAllowed = 'move';
		event.dataTransfer.setData('text/plain', panel.getAttribute('data-panel') || '');
		if (event.dataTransfer.setDragImage) event.dataTransfer.setDragImage(panel, 24, 24);
	});

	board.addEventListener('dragover', function (event) {
		if (!dragEl) return;
		event.preventDefault();
		var over = event.target.closest('[data-panel]');
		if (!over || over === dragEl || over.parentNode !== board) return;
		var rect = over.getBoundingClientRect();
		var sameRow = Math.abs(rect.top - dragEl.getBoundingClientRect().top) < 24;
		var after = sameRow
			? (event.clientX - rect.left) > rect.width / 2
			: (event.clientY - rect.top) > rect.height / 2;
		board.insertBefore(dragEl, after ? over.nextSibling : over);
	});

	board.addEventListener('dragend', function () {
		if (!dragEl) return;
		dragEl.classList.remove('is-dragging');
		dragEl = null;
		save();
		requestAnimationFrame(resizeChart);
	});

	refreshPick();
})();
</script>
