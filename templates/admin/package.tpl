<section id="orderPacking" class="container-fluid py-3" data-url="{$packageUrl|escape}" data-token="{$adminToken|escape}">
	<div class="card mb-3">
		<div class="card-body">
			<h1 class="h4 mb-3">Paketleme</h1>
			<form id="packingOrderSearch" class="row g-2 align-items-end">
				<div class="col-sm-8 col-lg-6">
					<label class="form-label" for="packingOrderCode">Kargo barkodu / sipariş numarası</label>
					<input id="packingOrderCode" class="form-control" type="text" maxlength="128" autocomplete="off" autofocus required>
				</div>
				<div class="col-auto"><button class="btn btn-primary" type="submit">Siparişi aç</button></div>
			</form>
		</div>
	</div>

	<div class="card">
		<div class="card-header bg-white d-flex align-items-center justify-content-between">
			<h2 class="h6 mb-0">Paketleme bekleyen siparişler</h2>
			<span id="packingOrderCount" class="text-muted">{$pagination.total}</span>
		</div>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead><tr><th>Sipariş</th><th>Müşteri</th><th>Kargo barkodu</th><th>Tarih</th><th><span class="visually-hidden">İşlem</span></th></tr></thead>
				<tbody id="packingOrderRows">
					{foreach $packageOrders as $order}
						<tr data-order-id="{$order.id_order}">
							<td class="fw-semibold">{$order.reference|escape} <small class="text-muted">#{$order.id_order}</small></td>
							<td>{$order.customer_name|escape}</td>
							<td>{$order.tracking_number|default:'—'|escape}</td>
							<td class="text-nowrap">{$order.date_add|date_format:'%d.%m.%Y %H:%M'|escape}</td>
							<td class="text-end"><button class="btn btn-sm btn-outline-primary" type="button" data-pack-order="{$order.id_order}">Paketle</button></td>
						</tr>
					{/foreach}
					<tr id="packingEmpty" {if $packageOrders}hidden{/if}><td colspan="5" class="text-center text-muted py-4">Bu sayfada paketleme bekleyen sipariş yok.</td></tr>
				</tbody>
			</table>
		</div>
		{if $pagination.total_pages > 1}
			<nav class="card-footer bg-white d-flex align-items-center gap-3" aria-label="Paketleme sırası">
				{if $pagination.has_prev}<a href="{$pagination.prev_url|escape}">Önceki</a>{/if}
				<span>{$pagination.page} / {$pagination.total_pages}</span>
				{if $pagination.has_next}<a href="{$pagination.next_url|escape}">Sonraki</a>{/if}
			</nav>
		{/if}
	</div>

	<div id="packingModal" class="modal fade" tabindex="-1" aria-labelledby="packingModalTitle" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header">
					<h2 id="packingModalTitle" class="modal-title fs-5"></h2>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
				</div>
				<div class="modal-body">
					<form id="packingProductScan" class="row g-2 mb-2">
						<div class="col-4 col-sm-3">
							<label class="form-label" for="packingQuantity">Adet</label>
							<input id="packingQuantity" class="form-control" type="number" min="0.001" step="0.001" value="1" required>
						</div>
						<div class="col-8 col-sm-9">
							<label class="form-label" for="packingBarcode">Ürün barkodu</label>
							<input id="packingBarcode" class="form-control" type="text" maxlength="128" autocomplete="off" required>
						</div>
						<button class="visually-hidden" tabindex="-1" type="submit">Barkodu ekle</button>
					</form>
					<div class="table-responsive">
						<table class="table align-middle mb-0">
							<thead><tr><th>Ürün</th><th class="text-nowrap">Paketlenen / Adet</th><th><span class="visually-hidden">İşlem</span></th></tr></thead>
							<tbody id="packingItems"></tbody>
						</table>
					</div>
				</div>
				<div class="modal-footer">
					<button id="packingRetry" type="button" class="btn btn-primary" hidden>Kaydetmeyi yeniden dene</button>
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kapat</button>
				</div>
			</div>
		</div>
	</div>
</section>
<style>
	#packingToast.packing-toast-success { --bs-toast-bg: #137348; }
	#packingToast.packing-toast-error { --bs-toast-bg: #b42335; }
</style>
<div class="toast-container position-fixed top-0 end-0 p-3" role="status" aria-atomic="true">
	<div id="packingToast" class="toast text-white border-0">
		<div class="toast-body fw-semibold" id="packingToastMessage"></div>
	</div>
</div>
{assign var=packingScriptUrl value=$adminJsDir|cat:'order-packing.js'}
<script src="{$packingScriptUrl|asset_url|escape}" defer></script>
