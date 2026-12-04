{if $sonuc}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast dark show" role="alert">
			<div class="toast-icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-icon lucide-check"><path d="M20 6 9 17l-5-5"/></svg>
			</div>
			<div class="toast-body p-0">
				<div class="toast-message">
					{$sonuc|escape}
				</div>
			</div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}
<section class="product-overview row g-3 mb-3" aria-label="{'Product summary'|adminT}">
	{foreach $productOverview as $metric}
	<div class="col-6 col-xl-3">
		<div class="admin-panel product-overview__card h-100">
			<div class="product-overview__label">
				<i data-lucide="{$metric.icon|escape}" aria-hidden="true"></i>
				<span>{$metric.label|adminT}</span>
			</div>
			<strong>{$metric.value|escape}</strong>
			{if $metric.hint}<small>{$metric.hint|adminT}</small>{/if}
		</div>
	</div>
	{/foreach}
</section>
<div class="admin-panel p-0 mb-3">
	<form method="get" action="{$adminUrl}products" class="adm-products-quick" id="admProductsFilterForm">
		<input type="hidden" name="sort" value="{$listSort|default:'id'|escape}">
		<input type="hidden" name="dir" value="{$listDir|default:'desc'|escape}">
		<input type="text" id="prd_q" name="q" value="{$searchQuery|escape}" placeholder="{'Product name'|adminT}" aria-label="{'Product name'|adminT}">
		<input type="text" id="prd_stock_code" name="stock_code" value="{$stockCodeFilter|default:''|escape}" placeholder="{'Stock code'|adminT}" aria-label="{'Stock code'|adminT}">
		<select id="prd_category" name="category" aria-label="{'Category'|adminT}">
			<option value="0">{'Category'|adminT}</option>
			{foreach $categoryOptions as $cat}
			<option value="{$cat.id_category}"{if $categoryFilter == $cat.id_category} selected{/if}>{if isset($cat.depth) && $cat.depth > 0}{for $i=1 to $cat.depth}—{/for} {/if}{$cat.category_name|escape}</option>
			{/foreach}
		</select>
		<select id="prd_brand" name="brand" aria-label="{'Brand'|adminT}">
			<option value="0">{'Brand'|adminT}</option>
			{foreach $brandOptions as $b}
			<option value="{$b.id_brand}"{if $brandFilter == $b.id_brand} selected{/if}>{$b.brand_name|escape}</option>
			{/foreach}
		</select>
		<select id="prd_supplier" name="supplier" aria-label="{'Supplier'|adminT}">
			<option value="0">{'Supplier'|adminT}</option>
			{foreach $supplierOptions as $s}
			<option value="{$s.id_supplier}"{if $supplierFilter == $s.id_supplier} selected{/if}>{$s.supplier_name|escape}</option>
			{/foreach}
		</select>
		<select id="prd_active" name="active" aria-label="{'Status'|adminT}">
			<option value="-1"{if $activeFilter == -1} selected{/if}>{'Status'|adminT}</option>
			<option value="1"{if $activeFilter == 1} selected{/if}>{'Active'|adminT}</option>
			<option value="0"{if $activeFilter == 0} selected{/if}>{'Inactive'|adminT}</option>
		</select>
		<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
	</form>
</div>
<section class="product-workspace__list">
		<form method="post" id="productsBulkForm" class="adm-products-bulk" hidden>
			<input type="hidden" name="token" value="{$adminToken}">
			<input type="hidden" name="bulkProductToken" value="{$adminToken}">
			<span class="small text-muted" id="productsBulkCount">0 {'selected'|adminT}</span>
			<button type="submit" name="bulkProductAction" value="activate" class="btn btn-sm btn-outline-success js-bulk-product-submit">{'Active'|adminT}</button>
			<button type="submit" name="bulkProductAction" value="deactivate" class="btn btn-sm btn-outline-secondary js-bulk-product-submit">{'Deactive'|adminT}</button>
			<button type="submit" name="bulkProductAction" value="delete" class="btn btn-sm btn-outline-danger js-bulk-product-submit js-admin-confirm" data-confirm-title="{'Delete'|adminT}" data-confirm-message="{'Selected items will be permanently deleted. Do you want to continue?'|adminT}" data-confirm-require-checked=".js-product-select" data-confirm-empty-message="{'Select at least one product'|adminT}">{'Delete'|adminT}</button>
		</form>
<div class="admin-panel p-0">
		<div class="product-list-heading">
		<h2>{'Products'|adminT}</h2>
		<div class="d-flex flex-wrap align-items-center gap-2">
		<div class="dropdown">
			<button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">{'Bulk operations'|adminT}</button>
			<div class="dropdown-menu dropdown-menu-end product-list-quick-menu">
			{if $productExcelEnabled}
			<button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#exportExcelImportModal"><i data-lucide="upload" aria-hidden="true"></i>{'Bulk product upload'|adminT}</button>
			<button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#exportExcelPriceStockModal"><i data-lucide="boxes" aria-hidden="true"></i>{'Bulk stock update'|adminT}</button>
			{else}
			<a class="dropdown-item" href="{$adminUrl}module?name=export-excel"><i data-lucide="upload" aria-hidden="true"></i>{'Bulk product upload'|adminT}</a>
			<a class="dropdown-item" href="{$adminUrl}module?name=export-excel"><i data-lucide="boxes" aria-hidden="true"></i>{'Bulk stock update'|adminT}</a>
			{/if}
			<a class="dropdown-item" href="{$productBulkPricingUrl|escape}"><i data-lucide="tags" aria-hidden="true"></i>{'Bulk price update'|adminT}</a>
			</div>
		</div>
			<a class="btn btn-primary d-inline-flex align-items-center gap-1" href="{$adminUrl}product"><i data-lucide="plus" aria-hidden="true"></i>{'Add new product'|adminT}</a>
		</div>
	</div>
	<div class="table-responsive adm-table-overflow">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th style="width:36px">
						<input type="checkbox" class="form-check-input" id="productsSelectAll" aria-label="{'Select all'|adminT}">
					</th>
					<th></th>
					{include file='admin/partials/sortable-th.tpl' col='id' label='ID' sortLinks=$sortLinks class='text-muted'}
					{include file='admin/partials/sortable-th.tpl' col='name' label='Product' sortLinks=$sortLinks}
					{include file='admin/partials/sortable-th.tpl' col='category' label='Category' sortLinks=$sortLinks}
					{include file='admin/partials/sortable-th.tpl' col='brand' label='Brand' sortLinks=$sortLinks}
					{include file='admin/partials/sortable-th.tpl' col='supplier' label='Supplier' sortLinks=$sortLinks}
					{include file='admin/partials/sortable-th.tpl' col='price' label='Price' sortLinks=$sortLinks}
					{include file='admin/partials/sortable-th.tpl' col='stock' label='Stock' sortLinks=$sortLinks}
					{include file='admin/partials/sortable-th.tpl' col='status' label='Status' sortLinks=$sortLinks}
					<th></th>
				</tr>
			</thead>
			<tbody>
				{if $products|@count}
				{foreach $products as $row}
				<tr>
					<td>
						<input type="checkbox" form="productsBulkForm" name="productIds[]" value="{$row.id_product}" class="form-check-input js-product-select" aria-label="Ürün #{$row.id_product} seç">
					</td>
					<td style="width:48px"><img src="{$row.image_url|escape}" alt="" width="40" height="40" style="object-fit:contain"></td>
					<td class="text-muted small">{$row.id_product}</td>
					<td>
						{$row.product_name|escape|truncate:40}{if $row.product_type|default:'physical' == 'virtual'} <span class="badge bg-info">{'Virtual'|adminT}</span>{/if}
						{if $row.stock_code|default:'' != ''}
						<div class="text-muted small">{$row.stock_code|escape}</div>
						{/if}
					</td>
					<td>{$row.category_name|escape}</td>
					<td>{$row.brand_name|escape}</td>
					<td>{if $row.supplier_name|default:'' != ''}{$row.supplier_name|escape}{else}—{/if}</td>
					<td>{$row.price_formatted}</td>
					<td>{$row.stock_formatted|default:$row.stock}</td>
					<td>
						<form action="" method="post" class="adm-status-switch mb-0">
							<input type="hidden" name="token" value="{$adminToken|escape}">
							<input type="hidden" name="idProduct" value="{$row.id_product}">
							<input type="hidden" name="toggleProductActive" value="{$adminToken|escape}">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input" type="checkbox" role="switch" {if $row.active}checked{/if} onchange="this.form.submit()" title="{if $row.active}{'Active'|adminT}{else}{'Inactive'|adminT}{/if}" aria-label="{if $row.active}{'Active'|adminT}{else}{'Inactive'|adminT}{/if}">
							</div>
						</form>
					</td>
					<td class="text-end text-nowrap adm-actions-cell">
						<div class="adm-row-actions">
							<a href="{$adminUrl}product?id={$row.id_product}" class="adm-icon-btn" title="{'Edit'|adminT}" aria-label="{'Edit'|adminT}"><i data-lucide="pencil" aria-hidden="true"></i></a>
							<button type="button" class="adm-icon-btn js-product-stats" data-product-id="{$row.id_product}" data-product-name="{$row.product_name|escape:'htmlattr'}" data-orders-url="{$adminUrl}orders" data-stats-url="{$adminUrl}products?productStats={$row.id_product}" title="Ürün satış istatistikleri" aria-label="Ürün satış istatistikleri"><i data-lucide="chart-line" aria-hidden="true"></i></button>
							<div class="dropdown">
								<button type="button" class="adm-icon-btn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="{'More actions'|adminT}" aria-label="{'More actions'|adminT}">
									<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
								</button>
								<ul class="dropdown-menu dropdown-menu-end">
									<li>
										<a class="dropdown-item" href="{$row.preview_url|escape}" target="_blank" rel="noopener">{'Preview'|adminT}</a>
									</li>
									<li>
										<form action="" method="POST" class="m-0">
											<input type="hidden" name="token" value="{$adminToken}">
											<input type="hidden" name="idProduct" value="{$row.id_product}">
											<button type="submit" name="copyProduct" value="{$adminToken}" class="dropdown-item">{'Copy'|adminT}</button>
										</form>
									</li>
									<li><hr class="dropdown-divider"></li>
									<li>
										<form action="" method="POST" class="m-0">
											<input type="hidden" name="token" value="{$adminToken}">
											<input type="hidden" name="idProduct" value="{$row.id_product}">
											<button type="submit" name="deleteProduct" value="{$adminToken}" class="dropdown-item text-danger js-admin-confirm" data-confirm-title="{'Delete product'|adminT}" data-confirm-message="{'Are you sure you want to delete this product? The product and related images will be permanently removed.'|adminT}">{'Delete'|adminT}</button>
										</form>
									</li>
								</ul>
							</div>
						</div>
					</td>
				</tr>
				{/foreach}
				{else}
				<tr><td colspan="11" class="text-muted">{'No records found.'|adminT}</td></tr>
				{/if}
			</tbody>
		</table>
	</div>
</div>

{include file='admin/plugin/pagination.tpl'}
</section>

<div class="modal fade" id="productStatsModal" tabindex="-1" aria-labelledby="productStatsTitle" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-lg product-stats-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<div><h5 class="modal-title" id="productStatsTitle">Ürün satış istatistikleri</h5><div class="small text-muted" data-stats-product-name></div></div>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
			</div>
			<div class="modal-body">
				<div class="product-stats-loading text-center py-5" data-stats-loading>İstatistikler yükleniyor…</div>
				<div class="alert alert-danger d-none" data-stats-error></div>
				<div class="product-stats-grid d-none" data-stats-content>
					{foreach [7, 30] as $days}
					<div class="product-stats-card" data-stats-period="{$days}">
						<h6>Son {$days} gün</h6>
						<div class="product-stats-gauge">
							<svg viewBox="0 0 120 72" role="img" aria-label="Kâr marjı">
								<path class="product-stats-gauge-track" pathLength="100" d="M 12 62 A 48 48 0 0 1 108 62" />
								<path class="product-stats-gauge-value" pathLength="100" data-stat-gauge d="M 12 62 A 48 48 0 0 1 108 62" />
								<text x="60" y="58" data-stat-margin>0%</text>
							</svg>
							<div class="product-stats-gauge-label">Tahmini kâr marjı</div>
						</div>
						<dl class="product-stats-metrics">
							<div><dt>Satış</dt><dd data-stat-sales>—</dd></div>
							<div><dt>Tahmini ürün kârı</dt><dd data-stat-profit>—</dd></div>
							<div><dt>Satılan adet</dt><dd data-stat-qty>—</dd></div>
							<div><dt>Sipariş</dt><dd data-stat-orders>—</dd></div>
						</dl>
					</div>
					{/foreach}
				</div>
				<div class="product-stats-sales-link-wrap d-none" data-stats-sales-link-wrap>
					<a class="btn btn-outline-primary" data-stats-sales-link href="#">Bu ürüne ait son satışları göster</a>
				</div>
				<p class="product-stats-note mb-0">Kâr, ürünün güncel maliyetine göre tahmin edilir; kargo ve ödeme komisyonları dahil değildir.</p>
			</div>
		</div>
	</div>
</div>

<script>
(function () {
	'use strict';

	var selectAll = document.getElementById('productsSelectAll');
	var bulkForm = document.getElementById('productsBulkForm');
	var countEl = document.getElementById('productsBulkCount');

	function getBoxes() {
		return document.querySelectorAll('.js-product-select');
	}

	function updateBulkBar() {
		var checked = document.querySelectorAll('.js-product-select:checked');
		var total = getBoxes().length;
		var selected = checked.length;

		if (bulkForm) {
			bulkForm.hidden = selected === 0;
		}

		if (countEl) {
			countEl.textContent = selected + ' ürün seçildi';
		}

		if (!selectAll) {
			return;
		}

		selectAll.checked = total > 0 && selected === total;
		selectAll.indeterminate = selected > 0 && selected < total;
	}

	if (selectAll) {
		selectAll.addEventListener('change', function () {
			getBoxes().forEach(function (box) {
				box.checked = selectAll.checked;
			});
			updateBulkBar();
		});
	}

	document.addEventListener('change', function (event) {
		if (event.target && event.target.classList.contains('js-product-select')) {
			updateBulkBar();
		}
	});

	document.querySelectorAll('.js-bulk-product-submit').forEach(function (btn) {
		btn.addEventListener('click', function (event) {
			if (document.querySelectorAll('.js-product-select:checked').length === 0) {
				event.preventDefault();
				event.stopPropagation();
				if (window.AdminToast) {
					AdminToast.show('{'Select at least one product'|adminT|escape:'javascript'}', 'warning');
				}
			}
		});
	});

	var statsModal = document.getElementById('productStatsModal');
	if (statsModal) {
		var loading = statsModal.querySelector('[data-stats-loading]');
		var errorBox = statsModal.querySelector('[data-stats-error]');
		var content = statsModal.querySelector('[data-stats-content]');
		var salesLinkWrap = statsModal.querySelector('[data-stats-sales-link-wrap]');
		var salesLink = statsModal.querySelector('[data-stats-sales-link]');
		var numberFormat = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 3 });
		document.addEventListener('click', function (event) {
			var button = event.target.closest('.js-product-stats');
			if (!button) return;
			statsModal.querySelector('[data-stats-product-name]').textContent = button.dataset.productName || '';
			var ordersUrl = new URL(button.dataset.ordersUrl, window.location.href);
			ordersUrl.searchParams.set('product_id', button.dataset.productId);
			ordersUrl.searchParams.set('sort', 'date');
			ordersUrl.searchParams.set('dir', 'desc');
			salesLink.href = ordersUrl.toString();
			salesLinkWrap.classList.remove('d-none');
			loading.classList.remove('d-none'); errorBox.classList.add('d-none'); content.classList.add('d-none');
			bootstrap.Modal.getOrCreateInstance(statsModal).show();
			fetch(button.dataset.statsUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
				.then(function (response) { if (!response.ok) throw new Error('İstatistikler alınamadı.'); return response.json(); })
				.then(function (data) {
					if (!data.success) throw new Error(data.message || 'İstatistikler alınamadı.');
					[7, 30].forEach(function (days) {
						var card = statsModal.querySelector('[data-stats-period="' + days + '"]');
						var period = data.periods[String(days)];
						card.querySelector('[data-stat-sales]').textContent = period.sales_formatted;
						card.querySelector('[data-stat-profit]').textContent = period.profit_formatted;
						card.querySelector('[data-stat-qty]').textContent = numberFormat.format(period.qty);
						card.querySelector('[data-stat-orders]').textContent = numberFormat.format(period.orders);
						card.querySelector('[data-stat-margin]').textContent = numberFormat.format(period.margin) + '%';
						card.querySelector('[data-stat-gauge]').style.strokeDasharray = Math.max(0, Math.min(100, period.margin)) + ' 100';
					});
					loading.classList.add('d-none'); content.classList.remove('d-none');
				})
				.catch(function (error) { loading.classList.add('d-none'); errorBox.textContent = error.message; errorBox.classList.remove('d-none'); });
		});
	}
})();
</script>
