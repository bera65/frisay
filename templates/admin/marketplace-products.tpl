<div class="marketplace-admin mp-catalog-page">
	{if $flash}<div class="alert alert-info py-2" role="status">{$flash|escape}</div>{/if}
	<div class="admin-panel adm-products-toolbar mb-3">
		<div class="adm-products-toolbar__left">
			<button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#trendyolProductImportModal"><i data-lucide="download" aria-hidden="true"></i> {'Import Product'|adminT}</button>
		</div>
	</div>

	<div class="admin-panel p-0">
		<form method="get" action="{$productsUrl|escape}" class="adm-products-quick mp-catalog-filters" id="mpProductsFilterForm">
			<input type="search" name="q" placeholder="{'Product name or barcode'|adminT}" aria-label="{'Product name or barcode'|adminT}" value="{$searchQuery|escape}">
			<input type="search" name="stock_code" placeholder="{'Stock code'|adminT}" aria-label="{'Stock code'|adminT}" value="{$catalogFilters.stock_code|escape}">
			<select name="category" aria-label="{'Category'|adminT}">
				<option value="0">{'Category'|adminT}</option>
				{foreach $categoryOptions as $cat}
					<option value="{$cat.id_category}"{if $catalogFilters.category == $cat.id_category} selected{/if}>{if $cat.depth|default:0 > 0}{for $i=1 to $cat.depth}—{/for} {/if}{$cat.category_name|escape}</option>
				{/foreach}
			</select>
			<select name="brand" aria-label="{'Brand'|adminT}">
				<option value="0">{'Brand'|adminT}</option>
				{foreach $brandOptions as $brand}
					<option value="{$brand.id_brand}"{if $catalogFilters.brand == $brand.id_brand} selected{/if}>{$brand.brand_name|escape}</option>
				{/foreach}
			</select>
			<select name="active" aria-label="{'Status'|adminT}">
				<option value="-1">{'Status'|adminT}</option>
				<option value="1"{if $catalogFilters.active == '1'} selected{/if}>{'Active'|adminT}</option>
				<option value="0"{if $catalogFilters.active == '0'} selected{/if}>{'Inactive'|adminT}</option>
			</select>
			<select name="filter" aria-label="Pazaryeri bağlantısı">
				<option value="all">Pazaryeri bağlantısı</option>
				<option value="linked"{if $linkFilter == 'linked'} selected{/if}>{'Marketplace Products'|adminT}</option>
				<option value="unlinked"{if $linkFilter == 'unlinked'} selected{/if}>{'Store Products'|adminT}</option>
			</select>
			<div class="d-flex gap-2">
				<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
				<a href="{$productsUrl|escape}" class="btn btn-outline-secondary d-inline-flex align-items-center">{'Clean'|adminT}</a>
			</div>
		</form>

		{function name=marketplaceMetricButton variation=0}
			<button type="button" class="{if $variation}mp-variant-chip{else}mp-metric-chip{/if} js-mp-metric" data-field="{$field|escape}" data-label="{$label|escape}" data-value="{$value|escape}"{if $variation} data-variation="{$variation}"{/if} aria-label="{$label|escape} düzenle">
				{if $variation}<span>{$label|escape} ·</span>{else}<small>{$label|escape}</small>{/if}
				<span class="mp-metric-value{if $field == 'stock' && !$variation} stock-display-val{/if}">{$formatted|escape}</span>
			</button>
		{/function}

	</div>
	<div class="marketplace-catalog ty-marketplace-catalog vstack gap-3 mt-3">
		{foreach $catalogProducts as $item}
			{assign var=row value=$item.row}
			<article class="mp-product-card mp-catalog-product" id="mp-item-{$row.id_product}" data-product-id="{$row.id_product}" data-product-name="{$row.product_name|escape}">
				<div class="mp-product-card-main">
					<div class="mp-product-media"><img src="{$row.image_url|escape}" alt="" width="80" height="80"></div>
					<div class="mp-product-info">
						<a class="mp-product-title" href="{$row.edit_url|escape}">{$row.product_name|escape}</a>
						<div class="mp-product-sub">
							{if $row.brand_name}<span>{$row.brand_name|escape}</span>{/if}
							{if !$row.active}<span class="badge text-bg-secondary">{'Inactive'|adminT}</span>{/if}
						</div>
						<div class="mp-product-cat">
							{if $row.category_name}<span>{$row.category_name|escape}</span>{/if}
							{if $row.barcode && $row.barcode != $row.stock_code}<span>{$row.barcode|escape}</span>{/if}
						</div>
						{if $row.variation_chips|@count}
							<div class="mp-variant-chips">
								{foreach $row.variation_chips as $chip}
									{marketplaceMetricButton field='stock' label=$chip.label formatted=$chip.stock_formatted value=$chip.stock variation=$chip.id}
								{/foreach}
							</div>
						{/if}
					</div>
					<div class="mp-product-side">
						{marketplaceMetricButton field='cost' label='Maliyet' formatted=$row.cost_formatted value=$row.cost}
						{if $row.stock_code}<span class="mp-metric-chip" title="{'Stock code'|adminT}">{$row.stock_code|escape}</span>{/if}
						{if $row.stock_editable}
							{marketplaceMetricButton field='stock' label='Stok' formatted=$row.stock_formatted value=$row.stock}
						{else}
							<span class="mp-metric-chip"><small>Stok</small><strong class="stock-display-val">{$row.stock_formatted|escape}</strong></span>
						{/if}
						<a class="mp-metric-chip mp-catalog-edit" href="{$row.edit_url|escape}"><i data-lucide="pencil" aria-hidden="true"></i> {'Edit'|adminT}</a>
						<p class="w-100 text-end">
						{foreach $row.panels as $key => $panel}
						<button type="button" class="mp-channel-shortcut{if $panel.linked} on{else} off{/if}" data-bs-toggle="modal" data-bs-target="#{$panel.id|escape}" title="{$panel.label|escape}">
							<img src="{$domain}templates/admin/img/{$key|escape}.png" alt="" width="28" height="28" onerror="this.style.display='none';this.nextElementSibling.hidden=false;">
							<span hidden>{$panel.label|escape}</span>
						</button>
						{/foreach}
						</p>
					</div>
				</div>
				<div class="mp-catalog-channels">
					
			<div class="mp-product-listings">
			{if $row.listings|@count}
				{foreach $row.listings as $listing}
				<div class="mp-listing-card status-{$listing.status|escape}" data-marketplace="{$listing.platform|escape}" data-product-id="{$row.id_product}" data-status="{$listing.status|escape}">
					<div class="mp-listing-row1">
						<img class="mp-listing-mp-img" src="{$domain}templates/admin/img/{$listing.platform|escape}.png" alt="" width="22" height="22" onerror="this.style.display='none'">
						{if $listing.status == 'sale'}
						<span class="mp-sale-dot" title="Satışta"></span>
						{elseif $listing.status == 'pending'}
						<span class="mp-sale-dot pending" title="Onay bekliyor"></span>
						{elseif $listing.status == 'paused'}
						<span class="mp-sale-dot paused" title="Duraklatıldı"></span>
						{else}
						<span class="mp-sale-dot off" title="Bağlı"></span>
						{/if}
						{if $listing.modal_id}<button type="button" class="mp-listing-price" data-bs-toggle="modal" data-bs-target="#{$listing.modal_id|escape}">{$listing.price_formatted|escape}</button>{else}<span>{$listing.price_formatted|escape}</span>{/if}
						<div class="dropdown ms-auto">
							<button type="button" class="btn btn-sm btn-light py-0 px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{$listing.label|escape} işlemleri"><i data-lucide="ellipsis" aria-hidden="true"></i></button>
							<ul class="dropdown-menu dropdown-menu-end mp-listing-menu">
								{if $listing.modal_id}<li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#{$listing.modal_id|escape}"><i data-lucide="pencil" aria-hidden="true"></i> Düzenle</button></li>{/if}
								{if $listing.platform == 'trendyol'}
								{if $listing.status == 'paused'}
								<li><button type="button" class="dropdown-item js-listing-sale-toggle" data-paused="0"><i data-lucide="play" aria-hidden="true"></i> Satışa başlat</button></li>
								{else}
								<li><button type="button" class="dropdown-item js-listing-sale-toggle" data-paused="1"><i data-lucide="pause" aria-hidden="true"></i> Satışa durdur</button></li>
								{/if}
								{if $row.has_variations || $row.stock_editable}<li><button type="button" class="dropdown-item js-listing-stock"{if $row.has_variations} data-variants="1"{/if}><i data-lucide="package" aria-hidden="true"></i> {if $row.has_variations}Varyasyon stoklarını gönder{else}Stok güncelle{/if}</button></li>{/if}
								<li><button type="button" class="dropdown-item js-listing-refresh"><i data-lucide="refresh-cw" aria-hidden="true"></i> Güncel durum al</button></li>
								{if $listing.product_url}
								<li><a class="dropdown-item" href="{$listing.product_url|escape}" target="_blank" rel="noopener"><i data-lucide="external-link" aria-hidden="true"></i> Pazaryerinde aç</a></li>
								{else}
								<li><button type="button" class="dropdown-item js-listing-open"><i data-lucide="external-link" aria-hidden="true"></i> Pazaryerinde aç</button></li>
								{/if}
								{else}
								{if $row.has_variations || $row.stock_editable}<li><button type="button" class="dropdown-item js-listing-stock"><i data-lucide="package" aria-hidden="true"></i> Stok güncelle</button></li>{/if}
								{/if}
								<li><hr class="dropdown-divider"></li>
								<li><button type="button" class="dropdown-item text-danger js-listing-unlink"><i data-lucide="unlink" aria-hidden="true"></i> Bağlantıyı sil</button></li>
							</ul>
						</div>
					</div>
					<div class="mp-listing-row2">
						<span class="mp-listing-store">{$listing.label|escape}</span>
					</div>
				</div>
				{/foreach}
			{else}
				<div class="mp-listing-empty">Pazaryeri bağlantısı yok</div>
			{/if}
			</div>
				</div>
			</article>
		{foreachelse}
			<div class="admin-panel p-3 text-muted">{'No records found.'|adminT}</div>
		{/foreach}
	</div>

	{foreach $catalogProducts as $item}
		{assign var=row value=$item.row}

		{foreach $row.panels as $panel}
		<div class="modal fade" id="{$panel.id|escape}" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header"><div><h5 class="modal-title">{$panel.label|escape}</h5><div class="small text-muted">{$row.product_name|escape}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
					<div class="modal-body">{$panel.html nofilter}</div>
				</div>
			</div>
		</div>
		{/foreach}
	{/foreach}

	<div class="modal fade" id="mpMetricModal" tabindex="-1" aria-labelledby="mpMetricTitle" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-sm">
			<form class="modal-content" id="mpMetricForm">
				<div class="modal-header">
					<div>
						<h5 class="modal-title" id="mpMetricTitle"></h5>
						<div id="mpMetricProduct" class="small text-muted"></div>
					</div>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
				</div>
				<div class="modal-body">
					<label id="mpMetricLabel" class="form-label" for="mpMetricValue"></label>
					<input id="mpMetricValue" name="value" type="text" inputmode="decimal" class="form-control" required>
					<div id="mpMetricSync" class="form-check mt-3" hidden>
						<input type="checkbox" class="form-check-input" name="sync_marketplaces" id="mpMetricSyncInput" checked>
						<label class="form-check-label" for="mpMetricSyncInput">Stoğu pazaryerlerine gönder</label>
					</div>
					<div class="mp-metric-status small mt-2" role="status"></div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Vazgeç</button>
					<button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
				</div>
			</form>
		</div>
	</div>

{if $pagination.total_pages > 1}
<div class="mt-3">
	{include file='admin/plugin/pagination.tpl'}
</div>
{/if}

{include file='admin/marketplace/import_modal.tpl'}

<script>
window.trendyolBrandsApiUrl = {$brandsUrl|@json_encode nofilter};
window.trendyolCategoriesApiUrl = {$categoriesUrl|@json_encode nofilter};
window.trendyolAttributesApiUrl = {$attributesUrl|@json_encode nofilter};
window.trendyolUpdateStockApiUrl = {$updateStockUrl|@json_encode nofilter};
window.trendyolSalePauseApiUrl = {$salePauseUrl|@json_encode nofilter};
window.trendyolUnlinkApiUrl = {$unlinkUrl|@json_encode nofilter};
window.trendyolRefreshApiUrl = {$refreshUrl|@json_encode nofilter};
window.trendyolPriceApiUrl = {$priceUrl|@json_encode nofilter};
window.__adminCsrfToken = {$adminToken|@json_encode nofilter};
</script>
<script src="{$importJsUrl|escape}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
	if (window.TrendyolAdmin && typeof window.TrendyolAdmin.bindProductActions === 'function') {
		window.TrendyolAdmin.bindProductActions();
	}
});
</script>

</div>
