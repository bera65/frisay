{if !$marketConfigured}
	<div class="alert alert-warning mb-0">{$marketLabel|escape} bağlantısı yapılandırılmamış. <a href="{$marketSettingsUrl|escape}" class="alert-link">Ayarlara git</a></div>
{else}
	<form method="post">
		<input type="hidden" name="token" value="{$marketToken|escape}">
		<input type="hidden" name="linkedMarketplace" value="{$marketKey|escape}">
		<input type="hidden" name="id_product" value="{$marketProductId|escape}">
		{if $marketMapping}
			<p>Bağlı barkod <code>{$marketMapping.remote_code|escape}</code></p>
			<label class="form-label">{$marketLabel|escape} satış fiyatı
				<input type="number" class="form-control" name="sale_price" min="0.01" step="0.01" value="{if $marketMapping.sale_price > 0}{$marketMapping.sale_price|escape}{/if}">
			</label>
			<div class="d-flex flex-wrap gap-2">
				<button class="btn btn-dark" type="submit" name="linkedAction" value="update-price">Fiyat / Stok Güncelle</button>
				<button class="btn btn-outline-primary" type="submit" name="linkedAction" value="refresh" formnovalidate>İlan Bilgilerini Al</button>
				<button class="btn btn-outline-danger" type="submit" name="linkedAction" value="unlink" formnovalidate>Bağlantıyı Sil</button>
			</div>
		{else}
			<label class="form-label w-100">{$marketLabel|escape} ilan barkodu
				<input type="text" class="form-control" name="remote_code" required maxlength="120">
			</label>
			<button class="btn btn-primary" type="submit" name="linkedAction" value="link-existing">Ürüne Bağla</button>
		{/if}
	</form>
{/if}