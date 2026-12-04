<div class="marketplace-admin mp-orders-page mp-order-workspace">
	{if $flash}<div class="alert alert-info py-2" role="status">{$flash|escape}</div>{/if}
	<header class="mp-work-toolbar">
		<button type="button" class="mp-work-button" id="mpImportOrderBtn" data-bs-toggle="modal" data-bs-target="#mpImportModal"><i data-lucide="zap" aria-hidden="true"></i> {'Import Order'|adminT}</button>
		<button type="button" class="mp-work-button mp-work-primary" id="mpPrintSelected"><i data-lucide="printer" aria-hidden="true"></i> {'Print'|adminT}</button>
		<a class="mp-work-button" href="{$adminUrl}marketplace-products"><i data-lucide="package" aria-hidden="true"></i> {'Product List'|adminT}</a>
		<a class="mp-work-button" href="{$orderCalcUrl|escape}" aria-label="Kârlılık hesaplayıcısı" title="Kârlılık hesaplayıcısı"><i data-lucide="calculator" aria-hidden="true"></i></a>
	</header>

	<div class="mp-work-statusbar">
		<div class="mp-work-tabs" aria-label="Sipariş durumları">
			{foreach $marketplaceOrderStatuses as $key => $label}
				<button type="button" data-order-status="{$key|escape}" class="mp-work-tab{if $marketplaceOrderFilterStatus == $key} is-current{/if}"{if $marketplaceOrderFilterStatus == $key} aria-current="true"{/if}>
					{$label|escape} <span>{$marketplaceOrderStatusCounts[$key]|default:0}</span>
				</button>
			{/foreach}
		</div>
		<div class="dropdown">
			<button type="button" class="mp-work-more" data-bs-toggle="dropdown" aria-label="Diğer işlemler"><i data-lucide="ellipsis" aria-hidden="true"></i></button>
			<div class="dropdown-menu dropdown-menu-end"><button type="button" class="dropdown-item" id="mpExportBtn">{'Export to Excel'|adminT}</button></div>
		</div>
	</div>

	<form id="mpFilterForm" method="get" action="{$ordersUrl|escape}">
		<input type="hidden" name="order_status" value="{$marketplaceOrderFilterStatus|escape}">
		<div class="mp-work-filters">
			<div class="mp-work-search">
				<i data-lucide="search" aria-hidden="true"></i>
				<input type="search" name="q" aria-label="{'Search'|adminT}" placeholder="{'Search..'|adminT}" value="{$marketplaceOrderSearch|escape}">
				<button type="submit" class="visually-hidden">{'Search'|adminT}</button>
				<button type="button" class="mp-work-button mp-work-filter-toggle" data-bs-toggle="collapse" data-bs-target="#mpAdvancedFilters" aria-controls="mpAdvancedFilters" aria-expanded="false"><i data-lucide="list-filter" aria-hidden="true"></i> {'Filter'|adminT}</button>
			</div>
			<details class="mp-work-dates">
				<summary><i data-lucide="calendar-days" aria-hidden="true"></i> <span>{$marketplaceOrderDateLabel|escape}</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
				<div class="mp-work-date-popover">
					<label>{'Start'|adminT} <input type="date" name="start_date" class="form-control" value="{$marketplaceOrderStartDate|escape}"></label>
					<label>{'End'|adminT} <input type="date" name="end_date" class="form-control" value="{$marketplaceOrderEndDate|escape}"></label>
					<button type="submit" class="mp-work-button mp-work-primary">{'Filter'|adminT}</button>
				</div>
			</details>
			<label class="mp-work-platform">
				<i data-lucide="store" aria-hidden="true"></i>
				<select name="marketplace_platform" aria-label="Pazaryeri" onchange="this.form.requestSubmit()">
					<option value="all">{'All Platform'|adminT}</option>
					{foreach $marketplacePlatforms as $platform}
						{if !$platform.settings_only}
							<option value="{$platform.key|escape}"{if $marketplaceOrderPlatform == $platform.key} selected{/if}>{$platform.label|escape}</option>
						{/if}
					{/foreach}
				</select>
			</label>
		</div>
		<div id="mpAdvancedFilters" class="collapse{if $marketplaceOrderFilterOrderNumber || $marketplaceOrderFilterCustomerName || $marketplaceOrderFilterProductQuery} show{/if}">
			<div class="mp-work-advanced">
				<label>{'Order No'|adminT} <input name="order_number" class="form-control" value="{$marketplaceOrderFilterOrderNumber|escape}"></label>
				<label>{'Customer'|adminT} <input name="customer_name" class="form-control" value="{$marketplaceOrderFilterCustomerName|escape}"></label>
				<label>{'Stock Code'|adminT} <input name="product_query" class="form-control" value="{$marketplaceOrderFilterProductQuery|escape}"></label>
				<button type="submit" class="mp-work-button mp-work-primary">{'Filter'|adminT}</button>
			</div>
		</div>
	</form>

	<div class="mp-work-panel">
		<div class="mp-work-table-scroll">
			<table class="mp-work-table">
				<thead><tr>
					<th scope="col"><input type="checkbox" class="form-check-input mp-order-check" id="mpSelectAll" aria-label="Tüm siparişleri seç"{if !$marketplaceOrders} disabled{/if}></th>
					<th scope="col">{'Product'|adminT}</th>
					<th scope="col">{'Order'|adminT}</th>
					<th scope="col">{'Customer'|adminT}</th>
					<th scope="col">{'Total'|adminT}</th>
					<th scope="col">{'Profit'|adminT}</th>
					<th scope="col">{'Cargo'|adminT}</th>
					<th scope="col">{'Order Status'|adminT}</th>
					<th scope="col" class="mp-work-order-menu">{'Detail'|adminT}</th>
				</tr></thead>
				<tbody>
					{foreach $marketplaceOrders as $ord}
					<tr class="mp-work-row" data-order="{$ord.detail_json|escape}">
						<td><input type="checkbox" class="form-check-input mp-order-check mp-order-row-check" value="{$ord.platform|escape}::{$ord.order_number|escape}::{$ord.shipment_package_id|escape}" aria-label="{$ord.order_number|escape} {'select'|adminT}"></td>
						<td><div class="mp-work-items ps-order-thumbs" title="{$ord.item_count} {'product'|adminT} · {$ord.total_qty} {'item'|adminT}">
							{foreach $ord.thumb_urls as $thumb}
								<img src="{$thumb|escape}" alt="" width="40" height="40">
							{foreachelse}
								{if $ord.thumb_url}<img src="{$ord.thumb_url|escape}" alt="" width="40" height="40">{else}—{/if}
							{/foreach}
							<span class="visually-hidden">{$ord.item_count} {'product'|adminT} · {$ord.total_qty} {'item'|adminT}</span>
						</div></td>
						<td><div class="mp-work-buyer">
							<span class="mp-work-channel"><img src="{$domain}templates/admin/img/icons/{$ord.platform_icon_file|escape}" alt="{$ord.platform_label|escape}" onerror="this.hidden=true;this.nextElementSibling.hidden=false;"><span hidden>{$ord.platform_icon|escape}</span></span>
							<button type="button" class="mp-work-reference js-mp-open-detail"># {$ord.order_number|escape}</button>
						</div></td>
						<td><div class="mp-work-buyer">
							<div>{$ord.customer_name|default:'—'|escape}
								{if $ord.location}<small class="smallText">{$ord.location|escape}</small>{/if}
							</div>
						</div></td>
						<td class="mp-work-total">
							<div>{$ord.total_formatted|escape}</div>
							<small class="smallText">{$ord.date_list|escape}</small>
						</td>
						<td class="mp-work-total{if $ord.net_profit < 0} text-danger{elseif $ord.net_profit > 0} text-success{/if}">
							<div>{$ord.net_profit_formatted|escape}</div>
							{if $ord.net_profit_estimated}<small class="text-muted fw-normal">{'Estimated'|adminT}</small>{/if}
						</td>
						<td><div class="mp-work-cargo">
							{if $ord.tracking_url}<a href="{$ord.tracking_url|escape}" target="_blank" rel="noopener">{/if}
								{if $ord.cargo_logo_url}
									<img src="{$ord.cargo_logo_url|escape}" alt="{$ord.cargo_name|escape}" height="30">
								{elseif $ord.cargo_name}
									<span class="ps-order-card__cargo-name">{$ord.cargo_name|escape}</span>
								{elseif $ord.tracking_url}{'Shipping'|adminT}{else}—{/if}
							{if $ord.tracking_url}</a>{/if}
						</div></td>
						<td><span class="mp-order-status-pill {$ord.status_tone|escape}">{$ord.status_label|escape}</span></td>
						<td class="mp-work-order-menu">
							<div class="dropdown">
								<button type="button" class="mp-work-more js-mp-order-menu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{$ord.order_number|escape} numaralı siparişin işlemleri"><i data-lucide="ellipsis" aria-hidden="true"></i></button>
								<div class="dropdown-menu dropdown-menu-end">
									<button type="button" class="dropdown-item d-flex align-items-center gap-2 js-mp-open-detail"><i data-lucide="file-text" aria-hidden="true"></i> {'Order Detail'|adminT}</button>
									<button type="button" class="dropdown-item d-flex align-items-center gap-2 js-mp-order-api"><i data-lucide="code" aria-hidden="true"></i> {'Api Detail'|adminT}</button>
									<a class="dropdown-item d-flex align-items-center gap-2" href="{$ord.print_url|escape}" target="_blank" rel="noopener"><i data-lucide="printer" aria-hidden="true"></i> {'Print'|adminT}</a>
									<button type="button" class="dropdown-item d-flex align-items-center gap-2 js-mp-refresh-order"><i data-lucide="refresh-cw" aria-hidden="true"></i> {'Current Status'|adminT}l</button>
									<button type="button" class="dropdown-item d-flex align-items-center gap-2 js-mp-order-profit"><i data-lucide="chart-pie" aria-hidden="true"></i> {'See the profitability'|adminT}</button>
									<hr class="dropdown-divider">
									<button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger js-mp-delete-order"><i data-lucide="trash-2" aria-hidden="true"></i> {'Delete Order'|adminT}</button>
								</div>
							</div>
						</td>
					</tr>
					{foreachelse}
					<tr><td colspan="9" class="mp-work-empty">{'Order not found'|adminT}</td></tr>
					{/foreach}
				</tbody>
			</table>
		</div>
		<footer class="mp-work-footer">
			<span>{if $pagination.total}{$pagination.offset+1}–{$pagination.offset+$marketplaceOrders|@count} / {/if}{$pagination.total} {'order'|adminT}</span>
			<label>Sayfa başına
				<select name="per_page" form="mpFilterForm" class="form-select form-select-sm" onchange="this.form.requestSubmit()">
					{foreach [25,50,100] as $size}<option value="{$size}"{if $pagination.per_page == $size} selected{/if}>{$size}</option>{/foreach}
				</select>
			</label>
			{if $pagination.total_pages > 1}
				<nav aria-label="Sipariş sayfaları">
					{if $pagination.has_prev}<a class="mp-work-more" href="{$pagination.prev_url|escape}" aria-label="{'Previus'|adminT}"><i data-lucide="chevron-left" aria-hidden="true"></i></a>{/if}
					<span>{$pagination.page} / {$pagination.total_pages}</span>
					{if $pagination.has_next}<a class="mp-work-more" href="{$pagination.next_url|escape}" aria-label="{'Next'|adminT}"><i data-lucide="chevron-right" aria-hidden="true"></i></a>{/if}
				</nav>
			{/if}
		</footer>
	</div>
</div>


<div class="mp-drawer-overlay" id="mpDrawerOverlay"></div>
<aside class="mp-drawer" id="mpDrawer" aria-hidden="true">
	<div class="mp-drawer-head">
		<div class="mp-drawer-kicker">{'Order Detail'|adminT}</div>
		<div class="mp-drawer-top">
			<div class="mp-drawer-order" id="mpDrawerOrderNo">#—</div>
			<div style="display:flex;align-items:center;gap:8px;">
				<span class="mp-order-status-pill" id="mpDrawerStatusPill"><span id="mpDrawerStatus">—</span></span>
				<button type="button" class="mp-drawer-close" id="mpDrawerClose" aria-label="Kapat">&times;</button>
			</div>
		</div>
		<div class="mp-drawer-meta">
			<span class="mp-chip">
				<img id="mpDrawerPlatformIcon" src="" alt="" onerror="this.style.display='none'">
				<span id="mpDrawerPlatform">—</span>
			</span>
			<span class="mp-chip" id="mpDrawerDate">—</span>
			<span class="mp-chip">{'Marketplace'|adminT}</span>
		</div>
	</div>

	<div class="mp-drawer-body">
		<div class="mp-card">
			<div class="mp-grid-2">
				<div>
					<div class="mp-card-label">{'Total'|adminT}</div>
					<div class="mp-soft-box blue" id="mpDrawerTotal">—</div>
				</div>
				<div>
					<div class="mp-card-label">{'Paymet'|adminT}</div>
					<div class="mp-soft-box gray">{'Marketplace'|adminT}</div>
				</div>
			</div>
		</div>

		<div class="mp-stepper">
			<div class="mp-stepper-top">
				<div class="mp-stepper-title">{'Order Status'|adminT}</div>
				<div id="mpDrawerStatusRight" style="font-weight:700;color:#166534;">—</div>
			</div>
			<div class="mp-steps" id="mpDrawerSteps">
				<div class="mp-step" data-step="1"><div class="mp-step-dot"></div><div class="mp-step-label">{'New'|adminT}</div></div>
				<div class="mp-step" data-step="2"><div class="mp-step-dot"></div><div class="mp-step-label">{'Picking'|adminT}</div></div>
				<div class="mp-step" data-step="3"><div class="mp-step-dot"></div><div class="mp-step-label">{'Shipped'|adminT}</div></div>
				<div class="mp-step" data-step="4"><div class="mp-step-dot"></div><div class="mp-step-label">{'Delivered'|adminT}</div></div>
			</div>
		</div>

		<div class="mp-card">
			<div class="mp-card-label">{'Customer'|adminT}</div>
			<div class="mp-customer">
				<div class="mp-avatar" id="mpDrawerInitials">?</div>
				<div>
					<div class="mp-customer-name" id="mpDrawerCustomer">—</div>
					<div class="mp-customer-sub" id="mpDrawerCustomerSub">—</div>
					<div class="mp-customer-sub" id="mpDrawerCustomerPhone"></div>
					<div class="mp-customer-sub" id="mpDrawerDeliveryAddress"></div>
				</div>
			</div>
		</div>

		<div class="mp-card mp-card-muted">
			<div class="mp-card-label">{'Product(s)'|adminT}</div>
			<ul class="mp-items" id="mpDrawerItems"></ul>
		</div>

		<div class="mp-card">
			<div class="mp-card-label">{'Cargo'|adminT}</div>
			<div id="mpDrawerCargo" style="font-weight:700;">—</div>
			<div class="mp-customer-sub" id="mpDrawerTracking"></div>
		</div>
	</div>

	<div class="mp-drawer-foot">
		<a href="#" target="_blank" rel="noopener" class="mp-drawer-btn" id="mpDrawerPrintBtn">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
			{'Print'|adminT}
		</a>
		<a href="#" target="_blank" rel="noopener" class="mp-drawer-btn primary" id="mpDrawerTrackBtn">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
			{'Shipping'|adminT}
		</a>
	</div>
</aside>

<script>
(function () {
	var form = document.getElementById('mpFilterForm');
	document.querySelectorAll('.mp-work-tab[data-order-status]').forEach(function (button) {
		button.addEventListener('click', function () {
			form.elements.order_status.value = button.dataset.orderStatus;
			form.requestSubmit();
		});
	});
})();

(function () {
	var all = document.getElementById('mpSelectAll');
	if (!all) return;
	all.addEventListener('change', function () {
		document.querySelectorAll('.mp-order-row-check').forEach(function (el) {
			el.checked = all.checked;
		});
	});
})();

(function () {
	var exportBtn = document.getElementById('mpExportBtn');
	var form = document.getElementById('mpFilterForm');
	if (!exportBtn || !form) return;
	exportBtn.addEventListener('click', function (e) {
		e.preventDefault();
		var exportForm = document.createElement('form');
		exportForm.method = 'post';
		exportForm.action = {$exportOrdersUrl|js nofilter};
		var fields = new FormData(form);
		fields.set('token', {$adminToken|js nofilter});
		fields.forEach(function (value, name) {
			var input = document.createElement('input');
			input.type = 'hidden';
			input.name = name;
			input.value = value;
			exportForm.appendChild(input);
		});
		document.body.appendChild(exportForm);
		exportForm.submit();
		exportForm.remove();
	});
})();

(function () {
	var printBtn = document.getElementById('mpPrintSelected');
	if (!printBtn) return;

	var adminBase = {$adminUrl|js nofilter};
	printBtn.addEventListener('click', function () {
		var selected = [];
		document.querySelectorAll('.mp-order-row-check:checked').forEach(function (el) {
			selected.push(el.value);
		});

		if (selected.length === 0) {
			if (window.AdminToast) {
				AdminToast.show('Lütfen yazdırmak için en az 1 sipariş seçin.', 'warning');
			}
			return;
		}

		var url = adminBase + 'marketplace-order-print?auto=1&keys='
			+ encodeURIComponent(selected.join('|'));
		window.open(url, '_blank', 'noopener');
	});
})();

(function () {
	var drawer = document.getElementById('mpDrawer');
	var overlay = document.getElementById('mpDrawerOverlay');
	var closeBtn = document.getElementById('mpDrawerClose');
	var domain = {$domain|js nofilter};
	var adminBase = {$adminUrl|js nofilter};

	if (!drawer || !overlay) return;

	function openDrawer(order) {
		if (!order) return;

		document.getElementById('mpDrawerOrderNo').textContent = '#' + (order.order_number || '—');
		document.getElementById('mpDrawerStatus').textContent = order.status || '—';
		document.getElementById('mpDrawerStatusRight').textContent = order.status || '—';

		var pill = document.getElementById('mpDrawerStatusPill');
		pill.className = 'mp-order-status-pill ' + (order.status_tone || 'muted');

		document.getElementById('mpDrawerPlatform').textContent = order.platform_label || order.platform || '—';
		var icon = document.getElementById('mpDrawerPlatformIcon');
		icon.style.display = '';
		icon.src = domain + 'templates/admin/img/icons/' + (order.platform_icon_file || '');

		var dateText = order.date_day || '—';
		if (order.date_time) dateText += ' • ' + order.date_time;
		document.getElementById('mpDrawerDate').textContent = dateText;

		document.getElementById('mpDrawerTotal').textContent = order.total_price || '—';
		document.getElementById('mpDrawerInitials').textContent = order.customer_initials || '?';
		document.getElementById('mpDrawerCustomer').textContent = order.customer_name || '—';
		document.getElementById('mpDrawerCustomerSub').textContent = order.customer_sub || '';
		document.getElementById('mpDrawerCustomerPhone').textContent = order.customer_phone || '';
		document.getElementById('mpDrawerDeliveryAddress').textContent = [order.delivery_address, order.location].filter(Boolean).join(' · ');

		document.getElementById('mpDrawerCargo').textContent = order.cargo_provider || '—';
		document.getElementById('mpDrawerTracking').textContent = order.cargo_tracking_number
			? ('Takip: ' + order.cargo_tracking_number)
			: '';

		var itemsEl = document.getElementById('mpDrawerItems');
		itemsEl.innerHTML = '';
		(order.items || []).forEach(function (it) {
			var li = document.createElement('li');
			li.innerHTML = '<span></span><strong></strong>';
			li.children[0].textContent = (it.name || '—') + (it.sku ? ' · ' + it.sku : '');
			li.children[1].textContent = (it.quantity || 1) + ' adet';
			itemsEl.appendChild(li);
		});
		if (!(order.items || []).length) {
			itemsEl.innerHTML = "<li><span>{'Not Found'|adminT}</span><strong></strong></li>";
		}

		var step = parseInt(order.status_step || 1, 10);
		document.querySelectorAll('#mpDrawerSteps .mp-step').forEach(function (el) {
			var n = parseInt(el.getAttribute('data-step'), 10);
			el.classList.remove('active', 'done');
			if (step <= 0) return;
			if (n < step) el.classList.add('done');
			if (n === step) el.classList.add('active');
			if (step === 4 && n === 4) el.classList.add('done');
		});

		var printUrl = adminBase + 'marketplace-order-print?auto=1'
			+ '&platform=' + encodeURIComponent(order.platform || '')
			+ '&order_number=' + encodeURIComponent(order.order_number || '')
			+ '&package_id=' + encodeURIComponent(order.shipment_package_id || '');
		document.getElementById('mpDrawerPrintBtn').href = printUrl;

		var trackBtn = document.getElementById('mpDrawerTrackBtn');
		var trackLink = (order.cargo_tracking_link || '').trim();
		if (trackLink && /^https?:\/\//i.test(trackLink)) {
			trackBtn.href = trackLink;
			trackBtn.style.opacity = '1';
		} else if (order.cargo_tracking_number) {
			trackBtn.href = 'https://www.google.com/search?q=' + encodeURIComponent(order.cargo_tracking_number + ' ' + (order.cargo_provider || 'kargo'));
			trackBtn.style.opacity = '1';
		} else {
			trackBtn.href = '#';
			trackBtn.style.opacity = '.6';
		}

		drawer.classList.add('open');
		overlay.classList.add('open');
		drawer.setAttribute('aria-hidden', 'false');
		document.body.style.overflow = 'hidden';
	}

	function closeDrawer() {
		drawer.classList.remove('open');
		overlay.classList.remove('open');
		drawer.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
	}

	document.querySelectorAll('.js-mp-open-detail').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.preventDefault();
			var row = btn.closest('.mp-work-row');
			if (!row) return;
			try {
				openDrawer(JSON.parse(row.getAttribute('data-order') || '{}'));
			} catch (err) {}
		});
	});

	function toggleMpDetail(id) {
		var row = document.querySelector('.mp-order-row[data-order-id="' + id + '"]');
		var detail = document.getElementById('adm-order-detail-' + id);
		if (!detail) return;
		var open = !detail.classList.contains('is-open');
		detail.classList.toggle('is-open', open);
		detail.hidden = !open;
		if (row) row.classList.toggle('is-open', open);
		if (window.lucide) window.lucide.createIcons();
	}

	document.querySelectorAll('.mp-order-row').forEach(function (row) {
		row.addEventListener('click', function (e) {
			if (e.target.closest('a, button, input, select, .dropdown-menu, .adm-order-select-cell, .adm-order-action-cell')) {
				return;
			}
			toggleMpDetail(row.getAttribute('data-order-id'));
		});
		row.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' || e.key === ' ') {
				e.preventDefault();
				toggleMpDetail(row.getAttribute('data-order-id'));
			}
		});
	});

	document.querySelectorAll('.mp-order-row [data-order-expand]').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			toggleMpDetail(btn.getAttribute('data-order-expand'));
		});
	});

	closeBtn && closeBtn.addEventListener('click', closeDrawer);
	overlay.addEventListener('click', closeDrawer);
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') closeDrawer();
	});

	var params = new URLSearchParams(window.location.search);
	if (params.get('open') === '1' && params.get('order_number')) {
		var wantPlatform = params.get('platform') || '';
		var wantOrder = params.get('order_number') || '';
		var wantPackage = params.get('package_id') || '';
		document.querySelectorAll('.mp-work-row').forEach(function (row) {
			try {
				var order = JSON.parse(row.getAttribute('data-order') || '{}');
				if (String(order.order_number) === String(wantOrder)
					&& (!wantPlatform || order.platform === wantPlatform)
					&& (!wantPackage || String(order.shipment_package_id) === String(wantPackage))) {
					openDrawer(order);
				}
			} catch (err) {}
		});
	}

	if (window.lucide) window.lucide.createIcons();
})();
</script>

<div class="modal fade" id="mpImportModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">{'Import Order'|adminT}</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
			</div>
			<div class="modal-body">
				<div class="mb-3">
					<label class="form-label">{'Marketplace'|adminT}</label>
					<select id="mpImportPlatform" class="form-select form-select-sm">
						{foreach $marketplacePlatforms as $platform}
							{if !$platform.settings_only}
								<option value="{$platform.key|escape}">{$platform.label|escape}</option>
							{/if}
						{/foreach}
					</select>
				</div>
				<div class="mb-2">
					<label class="form-label">{'Order Number'|adminT}</label>
					<input type="text" id="mpImportOrderNo" class="form-control form-control-sm" placeholder="Sipariş no">
				</div>
				<div class="small text-muted">{'If it exists, it is updated; if not, it is added—but cancelled orders are not transferred.'|adminT}</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-dark btn-sm me-auto" id="mpImportPreview">{'Api'|adminT}</button>
				<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
				<button type="button" class="btn btn-primary btn-sm" id="mpImportSubmit">{'Import'|adminT}</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="mpImportPreviewModal" tabindex="-1" aria-labelledby="mpImportPreviewTitle" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="mpImportPreviewTitle">{'Api Detail'|adminT}</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
			</div>
			<div class="modal-body">
				<div id="mpImportPreviewStatus" role="status"></div>
				<pre class="mb-0" hidden><code id="mpImportPreviewPayload"></code></pre>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{'Close'|adminT}</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="mpProfitModal" tabindex="-1" aria-labelledby="mpProfitTitle" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="mpProfitTitle">{'Order Profit'|adminT}</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
			</div>
			<div class="modal-body">
				<p id="mpProfitStatus" class="mb-0" role="status"></p>
				<div id="mpProfitResult" hidden>
					<div class="mp-profit-chart" aria-hidden="true"><div id="mpProfitRing" class="mp-profit-ring"></div></div>
					<div class="text-center mb-3">
						<div id="mpProfitNetLabel" class="small text-muted"></div>
						<strong class="fs-4" id="mpProfitNet"></strong>
					</div>
					<p id="mpProfitMissing" class="alert alert-warning py-2 small" hidden></p>
					<dl class="mp-profit-legend small mb-0" id="mpProfitLegend"></dl>
					<details class="mt-3 small"><summary>{'Tax'|adminT}</summary><dl class="mp-profit-legend mt-2 mb-0" id="mpProfitTax"></dl></details>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="mpCancelModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">{'Cancel Order'|adminT}</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
			</div>
			<div class="modal-body">
				<p class="mb-2"><strong>{'The transaction cannot be undone; cancellation only takes place here.'|adminT}</p>
				<p class="mb-2" id="mpCancelOrderLabel"></p>
				<label class="form-label">{'Add Stock'|adminT}</label>
				<div class="form-check">
					<input class="form-check-input" type="radio" name="mpCancelStock" id="mpStockRestore" value="restore" checked>
					<label class="form-check-label" for="mpStockRestore">{'Yes'|adminT}</label>
				</div>
				<div class="form-check">
					<input class="form-check-input" type="radio" name="mpCancelStock" id="mpStockZero" value="zero">
					<label class="form-check-label" for="mpStockZero">{'Set stock to 0'|adminT}</label>
				</div>
				<div class="form-check mb-0">
					<input class="form-check-input" type="radio" name="mpCancelStock" id="mpStockKeep" value="keep">
					<label class="form-check-label" for="mpStockKeep">{'No'|adminT}</label>
				</div>
				<div class="small text-muted mt-2">{'If the stock changes, it is sent to other marketplaces.'|adminT}</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{'No'|adminT}</button>
				<button type="button" class="btn btn-danger btn-sm" id="mpCancelSubmit">{'Yes'|adminT}</button>
			</div>
		</div>
	</div>
</div>

<script>
(function () {
	var actionUrl = {$orderActionUrl|js nofilter};
	var csrfToken = {$adminToken|@json_encode nofilter};
	var shopName = {$siteName|@json_encode nofilter};
	var cancelCtx = null;

	function parseOrder(row) {
		try { return JSON.parse(row.getAttribute('data-order') || '{}'); }
		catch (e) { return null; }
	}

	function toast(message, type) {
		if (window.AdminToast) {
			AdminToast.show(message, type || 'info');
		}
	}

	function busyStart(btn) {
		if (window.AdminBusy) {
			AdminBusy.start(btn);
		} else if (btn) {
			btn.disabled = true;
		}
	}

	function busyStop(btn) {
		if (window.AdminBusy) {
			AdminBusy.stop(btn);
		} else if (btn) {
			btn.disabled = false;
		}
	}

	function postAction(payload, signal) {
		var data = Object.assign({}, payload || {}, { token: csrfToken });
		var body = new URLSearchParams(data);

		return fetch(actionUrl, {
			method: 'POST',
			signal: signal,
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
				'X-CSRF-TOKEN': csrfToken || ''
			},
			body: body.toString()
		}).then(function (r) { return r.json(); });
	}

	var importSubmit = document.getElementById('mpImportSubmit');
	var importPreview = document.getElementById('mpImportPreview');
	var importModal = document.getElementById('mpImportModal');
	var previewModal = document.getElementById('mpImportPreviewModal');
	var previewTitle = document.getElementById('mpImportPreviewTitle');
	var previewBaseTitle = previewTitle.textContent;
	var previewStatus = document.getElementById('mpImportPreviewStatus');
	var previewPayload = document.getElementById('mpImportPreviewPayload');
	var previewRequest;
	var previewFromImport = false;
	var previewTrigger;

	function openApiPreview(payload, trigger, fromImport) {
		previewFromImport = fromImport;
		previewTrigger = trigger;
		previewTitle.textContent = previewBaseTitle + ' · #' + payload.order_number;
		previewStatus.textContent = "{'Waiting for API response...'|adminT}";
		previewPayload.textContent = '';
		previewPayload.parentElement.hidden = true;
		var request = new AbortController();
		previewRequest = request;
		bootstrap.Modal.getOrCreateInstance(previewModal).show(trigger);

		postAction(payload, request.signal)
			.then(function (res) {
				if (request.signal.aborted) return;
				if (!res.success || typeof res.payload !== 'string') {
					previewStatus.textContent = res.message || "{'Could not receive API response'|adminT}";
					return;
				}

				previewStatus.textContent = fromImport ? '' : "{'Saved API response'|adminT}";
				previewPayload.textContent = res.payload;
				previewPayload.parentElement.hidden = false;
			})
			.catch(function () {
				if (!request.signal.aborted) {
					previewStatus.textContent = "{'API request failed'|adminT}";
				}
			});
	}

	importPreview.addEventListener('click', function () {
		var platform = document.getElementById('mpImportPlatform').value;
		var orderNo = document.getElementById('mpImportOrderNo').value.trim();
		if (!orderNo) {
			toast("{'Please enter an order number'|adminT}", 'warning');
			return;
		}

		importModal.addEventListener('hidden.bs.modal', function () {
			openApiPreview({ op: 'preview', platform: platform, order_number: orderNo }, importPreview, true);
		}, { once: true });

		bootstrap.Modal.getOrCreateInstance(importModal).hide();
	});

	document.querySelectorAll('.js-mp-order-api').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var order = parseOrder(btn.closest('.mp-work-row'));
			if (!order || !order.order_number) return;

			openApiPreview({
				op: 'stored-preview',
				platform: order.platform,
				order_number: order.order_number,
				package_id: order.shipment_package_id || ''
			}, btn.closest('.dropdown').querySelector('.js-mp-order-menu'), false);
		});
	});

	previewModal.addEventListener('hidden.bs.modal', function () {
		if (previewRequest) {
			previewRequest.abort();
		}

		previewPayload.textContent = '';
		previewPayload.parentElement.hidden = true;

		if (!previewFromImport) {
			if (previewTrigger) previewTrigger.focus();
			return;
		}

		importModal.addEventListener('shown.bs.modal', function () {
			importPreview.focus();
		}, { once: true });

		bootstrap.Modal.getOrCreateInstance(importModal).show();
	});

	if (importSubmit) {
		importSubmit.addEventListener('click', function () {
			var platform = document.getElementById('mpImportPlatform').value;
			var orderNo = (document.getElementById('mpImportOrderNo').value || '').trim();

			if (!orderNo) {
				toast("{'Please enter an order number'|adminT}", 'warning');
				return;
			}

			importPreview.disabled = true;
			busyStart(importSubmit);

			postAction({
				op: 'import',
				platform: platform,
				order_number: orderNo
			})
				.then(function (res) {
					toast(
						res.message || (res.success ? "{'Completed'|adminT}" : "{'Error'|adminT}"),
						res.success ? 'success' : 'danger'
					);

					if (res.success) {
						window.location.reload();
					}
				})
				.catch(function () {
					toast("{'Request failed'|adminT}", 'danger');
				})
				.finally(function () {
					importPreview.disabled = false;
					busyStop(importSubmit);
				});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.js-mp-order-menu').forEach(function (toggle) {
			bootstrap.Dropdown.getOrCreateInstance(toggle, {
				popperConfig: function (config) {
					return Object.assign({}, config, {
						strategy: 'fixed'
					});
				}
			});
		});
	});

	var profitModal = document.getElementById('mpProfitModal');
	var profitStatus = document.getElementById('mpProfitStatus');
	var profitResult = document.getElementById('mpProfitResult');

	var profitMoney = new Intl.NumberFormat('tr-TR', {
		style: 'currency',
		currency: 'TRY'
	});

	var profitPercent = new Intl.NumberFormat('tr-TR', {
		maximumFractionDigits: 2
	});

	var profitRequest;

	function profitLegend(id, entries) {
		var legend = document.getElementById(id);
		legend.replaceChildren();

		entries.forEach(function (entry) {
			var label = document.createElement('dt');

			if (entry[2]) {
				var dot = document.createElement('span');
				dot.className = 'mp-profit-dot';
				dot.style.backgroundColor = entry[2];
				dot.setAttribute('aria-hidden', 'true');
				label.appendChild(dot);
			}

			label.append(entry[0]);

			var amount = document.createElement('dd');
			amount.textContent = profitMoney.format(entry[1]);

			legend.append(label, amount);
		});
	}

	function renderProfit(data) {
		var resultLabel = data.net < 0
			? "{'Net Loss'|adminT}"
			: "{'Net Profit'|adminT}";

		var expenses = [
			["{'Cost'|adminT}", data.cost, '#6366f1'],
			["{'Commission'|adminT}", data.commission, '#d97706'],
			[
				"{'Transaction Fee'|adminT}" +
				(data.feeRate === null ? '' : ' (%' + profitPercent.format(data.feeRate) + ')'),
				data.fee,
				'#a855f7'
			],
			[
				"{'Stoppage'|adminT} (%" + profitPercent.format(data.withholdingRate) + ')',
				data.withholding,
				'#64748b'
			],
			["{'Cargo'|adminT}", data.shipping, '#0891b2'],
			["{'Tax'|adminT}", data.netVat, '#db2777'],
			[resultLabel, data.net, data.net < 0 ? '#dc2626' : '#16a34a']
		];

		var total = expenses.reduce(function (sum, entry) {
			return sum + Math.abs(entry[1]);
		}, 0);

		var angle = 0;

		var segments = expenses
			.filter(function (entry) {
				return entry[1] !== 0;
			})
			.map(function (entry) {
				var start = angle;
				angle += Math.abs(entry[1]) / total * 180;

				return entry[2] + ' ' + start + 'deg ' + Math.min(angle, 180) + 'deg';
			});

		segments.push('#e2e8f0 ' + Math.min(angle, 180) + 'deg 360deg');

		document.getElementById('mpProfitRing').style.background =
			'conic-gradient(from 270deg, ' +
			segments.join(', ') +
			', transparent 360deg)';

		document.getElementById('mpProfitNetLabel').textContent =
			(data.missing.length ? "{'Estimated'|adminT} · " : '') + resultLabel;

		document.getElementById('mpProfitNet').textContent =
			profitMoney.format(data.net);

		var missing = document.getElementById('mpProfitMissing');

		missing.hidden = !data.missing.length;

		missing.textContent = data.missing.length
			? "{'Missing Data'|adminT}: " +
				data.missing.join(', ') +
				". {'The result was calculated using the available data.'|adminT}"
			: '';

		profitLegend('mpProfitLegend', [
			["{'Total'|adminT}", data.sale, '#0f172a']
		].concat(expenses));

		profitLegend('mpProfitTax', [
			["{'Pre-Tax Profit'|adminT}", data.gross],
			[
				"{'Profit Tax'|adminT} (" +
				profitPercent.format(data.effectiveCommissionRate) + '%)',
				data.grossVat
			],
			["{'Commission Tax'|adminT}", data.commissionVat],
			["{'Cargo Tax'|adminT}", data.shippingVat]
		]);

		profitStatus.textContent = '';
		profitResult.hidden = false;
	}

	document.querySelectorAll('.js-mp-order-profit').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var order = parseOrder(btn.closest('.mp-work-row'));

			if (!order) return;

			profitResult.hidden = true;
			profitStatus.textContent = "{'Calculating'|adminT}...";

			profitModal.querySelector('details').open = false;

			profitRequest = new AbortController();

			bootstrap.Modal.getOrCreateInstance(profitModal).show(btn);

			postAction({
				op: 'profit',
				platform: order.platform,
				order_number: order.order_number,
				package_id: order.shipment_package_id
			}, profitRequest.signal)
				.then(function (data) {
					if (data.success) {
						renderProfit(data);
					} else {
						profitStatus.textContent = data.message || "{'Error'|adminT}";
					}
				})
				.catch(function (error) {
					if (error.name !== 'AbortError') {
						profitStatus.textContent = "{'Error'|adminT}";
					}
				});
		});
	});

	profitModal.addEventListener('hidden.bs.modal', function () {
		if (profitRequest) {
			profitRequest.abort();
		}
	});

	document.querySelectorAll('.js-mp-refresh-order').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var row = btn.closest('.mp-work-row');
			var order = row ? parseOrder(row) : null;

			if (!order) return;

			busyStart(btn);

			postAction({
				op: 'refresh',
				platform: order.platform || '',
				order_number: order.order_number || '',
				package_id: order.shipment_package_id || ''
			})
				.then(function (res) {
					toast(
						res.message || (
							res.success
								? "{'Updated'|adminT}"
								: "{'Error'|adminT}"
						),
						res.success ? 'success' : 'danger'
					);

					if (res.success) {
						window.location.reload();
					}
				})
				.catch(function () {
					toast("{'Request failed'|adminT}", 'danger');
				})
				.finally(function () {
					busyStop(btn);
				});
		});
	});

	document.querySelectorAll('.js-mp-delete-order').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var row = btn.closest('.mp-work-row');
			var order = row ? parseOrder(row) : null;

			if (!order) return;

			var ask = window.AdminConfirm && AdminConfirm.ask
				? AdminConfirm.ask({
					title: "{'Delete Order'|adminT}",
					message: "{'This action cannot be undone. The order will only be deleted from this system.'|adminT}"
				})
				: Promise.resolve(false);

			ask.then(function (ok) {
				if (!ok) return;

				busyStart(btn);

				postAction({
					op: 'delete',
					platform: order.platform || '',
					order_number: order.order_number || '',
					package_id: order.shipment_package_id || ''
				})
					.then(function (res) {
						toast(
							res.message || (
								res.success
									? "{'Deleted'|adminT}"
									: "{'Error'|adminT}"
							),
							res.success ? 'success' : 'danger'
						);

						if (res.success) {
							window.location.reload();
						}
					})
					.catch(function () {
						toast("{'Request failed'|adminT}", 'danger');
					})
					.finally(function () {
						busyStop(btn);
					});
			});
		});
	});

	document.querySelectorAll('.js-mp-cancel-order').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var row = btn.closest('.mp-work-row');
			var order = row ? parseOrder(row) : null;

			if (!order) return;

			cancelCtx = order;

			document.getElementById('mpCancelOrderLabel').textContent =
				'#' + (order.order_number || '') +
				' · ' +
				(order.platform_label || order.platform || '');

			document.getElementById('mpStockRestore').checked = true;

			var cancelEl = document.getElementById('mpCancelModal');

			if (window.bootstrap && bootstrap.Modal && cancelEl) {
				bootstrap.Modal.getOrCreateInstance(cancelEl).show();
			} else if (cancelEl) {
				cancelEl.classList.add('show');
				cancelEl.style.display = 'block';
				cancelEl.removeAttribute('aria-hidden');
			}
		});
	});

	var cancelSubmit = document.getElementById('mpCancelSubmit');

	if (cancelSubmit) {
		cancelSubmit.addEventListener('click', function () {
			if (!cancelCtx) return;

			var mode = 'restore';

			var checked = document.querySelector(
				'input[name="mpCancelStock"]:checked'
			);

			if (checked) {
				mode = checked.value;
			}

			cancelSubmit.disabled = true;

			if (window.AdminBusy) {
				AdminBusy.start(cancelSubmit);
			}

			postAction({
				op: 'cancel',
				platform: cancelCtx.platform || '',
				order_number: cancelCtx.order_number || '',
				package_id: cancelCtx.shipment_package_id || '',
				stock_mode: mode
			})
				.then(function (res) {
					if (window.AdminToast) {
						AdminToast.show(
							res.message || (
								res.success
									? "{'Cancelled'|adminT}"
									: "{'Error'|adminT}"
							),
							res.success ? 'success' : 'danger'
						);
					}

					if (res.success) {
						window.location.reload();
					}
				})
				.catch(function () {
					if (window.AdminToast) {
						AdminToast.show(
							"{'Request failed'|adminT}",
							'danger'
						);
					}
				})
				.finally(function () {
					cancelSubmit.disabled = false;

					if (window.AdminBusy) {
						AdminBusy.stop(cancelSubmit);
					}
				});
		});
	}
})();
</script>



