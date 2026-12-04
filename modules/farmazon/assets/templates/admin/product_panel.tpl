<div class="mp-provider-product-panel">
	{if !$configured}
		<div class="alert alert-warning mb-0">
			<strong>Farmazon bağlantısı yapılandırılmamış.</strong>
			<a href="{$settingsUrl|escape}" class="alert-link">Ayarlara git</a>
		</div>
	{elseif $mapping}
		<p class="small text-muted">Farmazon ilan kimliği <code>{$mapping.listing_id|escape}</code></p>
		<form method="post">
			<input type="hidden" name="token" value="{$adminToken|escape}">
			<input type="hidden" name="id_product" value="{$id_product}">
			<label class="form-label">
				Farmazon satış fiyatı
				<input type="number" name="farmazonSalePrice" step="0.01" min="0.01" class="form-control" value="{$mapping.sale_price|default:''|escape}" placeholder="FShop satış fiyatı">
			</label>
			<div class="d-flex flex-wrap gap-2">
				<button type="submit" class="btn btn-dark" name="farmazonListingAction" value="send-price">Fiyat / Stok Güncelle</button>
				<button type="submit" class="btn btn-outline-primary" name="farmazonListingAction" value="fetch-price" formnovalidate>Farmazon’dan Fiyatı Al</button>
			</div>
		</form>
		<div class="d-flex flex-wrap gap-2 mt-2">
			<button type="button" class="btn btn-outline-danger" data-mp-product-action="unlink" data-url="{$unlinkUrl|escape}" data-id="{$id_product}" data-platform="farmazon" data-platform-label="Farmazon">Bağlantıyı Sil</button>
		</div>
	{else}
		<div class="alert alert-light border small">Farmazon’da açtığınız mevcut ilanın kimliğini girin.</div>
		<form method="post">
			<input type="hidden" name="token" value="{$adminToken|escape}">
			<input type="hidden" name="id_product" value="{$id_product}">
			<input type="hidden" name="farmazonListingAction" value="link">
			<label class="form-label" for="farmazon-listing-{$id_product}">Farmazon ilan kimliği</label>
			<div class="input-group">
				<input type="text" id="farmazon-listing-{$id_product}" name="farmazonListingId" class="form-control" inputmode="numeric" pattern="[0-9]+" required>
				<button type="submit" class="btn btn-primary">Ürüne Bağla</button>
			</div>
		</form>
	{/if}
	<div class="mp-provider-action-msg small mt-3" role="status"></div>
</div>