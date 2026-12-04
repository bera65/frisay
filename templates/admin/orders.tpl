{if $flash|default:''}
<div class="alert alert-{$flashType|default:'info'|escape} py-2" role="status">{$flash|escape}</div>
{/if}

<section class="marketplace-admin mp-orders-page mp-order-workspace">
	<header class="mp-work-toolbar">
		<button type="button" class="mp-work-button" id="admOrdersPrintSelected" disabled><i data-lucide="printer" aria-hidden="true"></i> {'Print'|adminT}</button>
		<a href="{$adminUrl|escape}order-create" class="mp-work-button mp-work-primary"><i data-lucide="plus" aria-hidden="true"></i> {'Add Order'|adminT}</a>
	</header>

	<div class="mp-work-statusbar">
		<nav class="mp-work-tabs" aria-label="Sipariş durumları">
			{foreach $orderStatusTabs as $tab}
				<a href="{$tab.url|escape}" class="mp-work-tab{if $statusFilter == $tab.id} is-current{/if}"{if $statusFilter == $tab.id} aria-current="page"{/if}>
					{$tab.label|escape} <span>{$tab.count}</span>
				</a>
			{/foreach}
		</nav>
	</div>

	<form method="get" action="{$adminUrl|escape}orders" id="admOrdersFilterForm">
		<input type="hidden" name="status" value="{$statusFilter}">
		<input type="hidden" name="sort" value="{$listSort|escape}">
		<input type="hidden" name="dir" value="{$listDir|escape}">
		{foreach ['product_id','time_range','id_min','id_max','total_min','total_max'] as $key}
			{if $orderFilters[$key]}<input type="hidden" name="{$key}" value="{$orderFilters[$key]|escape}">{/if}
		{/foreach}
		<div class="mp-work-filters">
			<div class="mp-work-search">
				<i data-lucide="search" aria-hidden="true"></i>
				<input type="search" name="q" aria-label="{'Search'|adminT}" placeholder="{'Order No, Product Code, User Name'|adminT}" value="{$orderFilters.q|escape}">
				<button type="submit" class="visually-hidden">{'Search'|adminT}</button>
				<button type="button" class="mp-work-button mp-work-filter-toggle" data-bs-toggle="collapse" data-bs-target="#admOrdersAdvanced" aria-controls="admOrdersAdvanced" aria-expanded="{if $orderFilters.reference || $orderFilters.customer || $orderFilters.sku || $orderFilters.payment_method || $orderFilters.cargo_company || $orderFilters.tracking_number || $orderFilters.product_name}true{else}false{/if}">
					<i data-lucide="list-filter" aria-hidden="true"></i> {'Filter'|adminT}
				</button>
			</div>
			<details class="mp-work-dates">
				<summary><i data-lucide="calendar-days" aria-hidden="true"></i> <span>{$orderReportRangeLabel|escape}</span><small>{$orderReportDatesLabel|escape}</small><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
				<div class="mp-work-date-popover">
					<label class="w-100">{'Date'|adminT}
						<select name="range" id="admOrdersRange" class="form-select">
							{foreach ['today' => 'Today'|adminT, '7' => 'Last 7 days'|adminT, '30' => 'Last 30 days'|adminT, 'month' => 'This Mounth'|adminT, 'custom' => 'Date'|adminT] as $range => $label}
								<option value="{$range}"{if $orderReportRange == $range} selected{/if}>{$label|escape}</option>
							{/foreach}
						</select>
					</label>
					<label data-order-custom-date{if $orderReportRange != 'custom'} hidden{/if}>{'Start'|adminT} <input type="date" name="date_from" class="form-control" value="{$orderFilters.date_from|escape}"></label>
					<label data-order-custom-date{if $orderReportRange != 'custom'} hidden{/if}>{'End'|adminT} <input type="date" name="date_to" class="form-control" value="{$orderFilters.date_to|escape}"></label>
					<button type="submit" class="mp-work-button mp-work-primary">{'Filter'|adminT}</button>
				</div>
			</details>
			<label class="mp-work-platform">
				<i data-lucide="store" aria-hidden="true"></i>
				<select name="channel" aria-label="Satış kanalı" onchange="this.form.requestSubmit()">
					<option value="all">{'All Platform'|adminT}</option>
					<option value="pos"{if $orderFilters.channel == 'pos'} selected{/if}>{'Pos'|adminT}</option>
					<option value="store"{if $orderFilters.channel == 'store'} selected{/if}>{'Web Site'|adminT}</option>
				</select>
			</label>
		</div>
		<div id="admOrdersAdvanced" class="collapse{if $orderFilters.reference || $orderFilters.customer || $orderFilters.sku || $orderFilters.payment_method || $orderFilters.cargo_company || $orderFilters.tracking_number || $orderFilters.product_name} show{/if}">
			<div class="mp-work-advanced">
				<label>{'Order No'|adminT} <input type="text" name="reference" class="form-control" value="{$orderFilters.reference|escape}"></label>
				<label>{'Customer'|adminT} <input type="text" name="customer" class="form-control" value="{$orderFilters.customer|escape}"></label>
				<label>{'Stock Code'|adminT} <input type="text" name="sku" class="form-control" value="{$orderFilters.sku|escape}"></label>
				<label>{'Product'|adminT} <input type="text" name="product_name" class="form-control" value="{$orderFilters.product_name|escape}"></label>
				<label>{'Traking Number'|adminT} <input type="text" name="tracking_number" class="form-control" value="{$orderFilters.tracking_number|escape}"></label>
				<label>{'Payment'|adminT} <select name="payment_method" class="form-select"><option value="">{'All'|adminT}</option><option value="wire"{if $orderFilters.payment_method == 'wire'} selected{/if}>Havale / EFT</option>{foreach $paymentFilterOptions as $key => $label}<option value="{$key|escape}"{if $orderFilters.payment_method == $key} selected{/if}>{$label|escape}</option>{/foreach}</select></label>
				<label>{'Cargo'|adminT} <select name="cargo_company" class="form-select"><option value="">{'All'|adminT}</option>{foreach $cargoFilterOptions as $key => $label}<option value="{$key|escape}"{if $orderFilters.cargo_company == $key} selected{/if}>{$label|escape}</option>{/foreach}</select></label>
				<button type="submit" class="mp-work-button mp-work-primary">{'Filter'|adminT}</button>
			</div>
		</div>
	</form>

	<div class="mp-work-panel">
		<div class="mp-work-table-scroll">
			<table class="mp-work-table">
				<thead><tr>
					<th scope="col"><input type="checkbox" class="form-check-input" id="admOrdersSelectAll" aria-label="Tüm siparişleri seç"{if !$orders} disabled{/if}></th>
					<th scope="col">{'Product'|adminT}</th>
					<th scope="col">{'Order Number'|adminT}</th>
					<th scope="col">{'User'|adminT}</th>
					<th scope="col">{'Total'|adminT}</th>
					<th scope="col">{'Cargo'|adminT}</th>
					<th scope="col">{'Order Status'|adminT}</th>
					<th scope="col">{'Print and Detail'|adminT}</th>
				</tr></thead>
				<tbody>
				{foreach $orders as $row}
				{assign var=thumbs value=$row.thumb_urls|default:[]}
					<tr class="mp-work-row">
						<td><input type="checkbox" class="form-check-input adm-order-select" value="{$row.id_order}" aria-label="{$row.reference|escape} numaralı siparişi seç"></td>
						<td><div class="mp-work-items ps-order-thumbs">
							{if $thumbs|@count}
								{foreach $thumbs as $thumb}
								<img src="{$thumb|escape}" alt="{$row.thumb_product|escape}" width="40" height="40">
								{/foreach}
							{else}
								<img src="{$row.thumb_url|escape}" alt="{$row.thumb_product|escape}" width="40" height="40">
							{/if}
						</div></td>
						<td>{$row.reference|escape}</td>
						<td><div class="mp-work-buyer">
							<div>{$row.customer_name|default:'—'|escape}
							{if $row.location}
							<small class="smallText">{$row.location|escape}</small>
							{/if}
							</div>
						</div></td>
						<td class="mp-work-total">
							<div>{$row.total_formatted|escape}</div>
							<small class="smallText">{$row.date_list|escape}</small>
						</td>
						<td><div class="mp-work-cargo">
							{if $row.cargo_logo_url}
							<img src="{$row.cargo_logo_url|escape}" alt="{$row.cargo_name|escape}" height="30px" width="auto">
							{elseif $row.cargo_name}
							<span class="ps-order-card__cargo-name">{$row.cargo_name|escape}</span>
							{else}—{/if}
						</div></td>
						<td><div class="mp-work-actions">
							<select class="ps-order-status-select ps-status-select--{$row.status_class|escape}" data-order-id="{$row.id_order}" data-current="{$row.status}" aria-label="Sipariş durumu">
								{foreach $statusOptions as $id => $label}
									<option value="{$id}"{if $row.status == $id} selected{/if}>{$label|escape}</option>
								{/foreach}
							</select>
						</div></td>
						<td>
							<a class="mp-work-more" href="{$adminUrl|escape}order-print?id={$row.id_order}&amp;auto=1" target="_blank" rel="noopener"><i data-lucide="printer" aria-hidden="true"></i></a>
							<a class="mp-work-more" href="{$adminUrl|escape}order?id={$row.id_order}" aria-label="Sipariş detayını aç"><i data-lucide="search" aria-hidden="true"></i></a>
							{if $row.package == 1 && $row.packed_at}
								<span class="mp-work-more text-success" tabindex="0" role="img" title="Paketlendi: {$row.packed_at|date_format:'%d.%m.%Y %H:%M:%S'|escape}" aria-label="Paketlendi: {$row.packed_at|date_format:'%d.%m.%Y %H:%M:%S'|escape}"><i data-lucide="package-check" aria-hidden="true"></i></span>
							{/if}
						</td>
					</tr>
				{foreachelse}
					<tr><td colspan="7" class="mp-work-empty">{'Order not found'|adminT}</td></tr>
				{/foreach}
				</tbody>
			</table>
		</div>
		<footer class="mp-work-footer">
			<span>{if $pagination.total}{$pagination.offset+1}–{$pagination.offset+$orders|@count} / {/if}{$pagination.total} {'orders'|adminT}</span>
			<label>{'By Page'|adminT}
				<select name="per_page" form="admOrdersFilterForm" class="form-select form-select-sm" onchange="this.form.requestSubmit()">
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
</section>

<script>
(function () {
	var range = document.getElementById('admOrdersRange');
	var dateFields = document.querySelectorAll('[data-order-custom-date]');
	range.addEventListener('change', function () {
		dateFields.forEach(function (field) { field.hidden = range.value !== 'custom'; });
	});

	var selectAll = document.getElementById('admOrdersSelectAll');
	var rows = Array.from(document.querySelectorAll('.mp-order-workspace .adm-order-select'));
	var printButton = document.getElementById('admOrdersPrintSelected');

	function checkedRows() {
		return rows.filter(function (row) { return row.checked; });
	}
	function updateSelection() {
		var count = checkedRows().length;
		printButton.disabled = count === 0;
		selectAll.checked = rows.length > 0 && count === rows.length;
		selectAll.indeterminate = count > 0 && count < rows.length;
	}
	selectAll.addEventListener('change', function () {
		rows.forEach(function (row) { row.checked = selectAll.checked; });
		updateSelection();
	});
	rows.forEach(function (row) { row.addEventListener('change', updateSelection); });
	updateSelection();
	printButton.addEventListener('click', function () {
		var ids = checkedRows().map(function (row) { return row.value; });
		if (ids.length) {
			window.open({$adminUrl|js nofilter} + 'order-print?auto=1&ids=' + encodeURIComponent(ids.join(',')), '_blank', 'noopener');
		}
	});
})();
</script>
