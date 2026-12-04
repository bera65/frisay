<div data-product-files data-api="{$api_url|escape}" data-product="{$id_product}" data-token="{$admin_token|escape}">
	<div class="mb-4">
		<h3 class="h6">İndirilebilir dosyalar</h3>
		<p class="small text-muted">Medya kütüphanesinden PDF, ZIP, TXT veya görsel seçin. Her dosyaya müşterinin göreceği başlığı yazın.</p>
		{if $id_product > 0}
		<div data-document-rows>
			<div class="row g-2 mb-2 align-items-center" data-document-row>
				<div class="col-md-4">
					<input class="form-control" type="text" data-document-title placeholder="Örn. Kullanım Kılavuzu">
				</div>
				<div class="col-md-6">
					<input type="hidden" data-document-media-path value="">
					<div class="input-group">
						<input class="form-control" type="text" data-document-media-label readonly placeholder="Dosya seçilmedi">
						<button type="button" class="btn btn-outline-secondary" data-pick-document-media>Gözat</button>
					</div>
				</div>
				<div class="col-md-2">
					<button type="button" class="btn btn-outline-secondary w-100" data-remove-row aria-label="Satırı kaldır">Kaldır</button>
				</div>
			</div>
		</div>
		<div class="d-flex gap-2 mt-2 flex-wrap">
			<button type="button" class="btn btn-sm btn-outline-secondary" data-add-document>Başka dosya ekle</button>
			<button type="button" class="btn btn-sm btn-primary" data-save-documents>Seçilen dosyaları ekle</button>
			<span class="small align-self-center" data-documents-status></span>
		</div>
		{if $documents}
		<div class="mt-3 small">
			<strong>Yüklü dosyalar:</strong>
			<ul class="mb-0 list-unstyled">
				{foreach $documents as $doc}
				<li class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-1 border-bottom">
					<span>{$doc.title|escape} — {$doc.file_name|escape}</span>
					<button type="button" class="btn btn-sm btn-outline-danger" data-delete-document="{$doc.id_document}">Sil</button>
				</li>
				{/foreach}
			</ul>
		</div>
		{/if}
		{else}
		<div class="alert alert-info mb-0">Önce ürünü kaydedin, ardından dosya ekleyin.</div>
		{/if}
	</div>
	<hr>
	<div class="mt-3 mb-4">
		<h3 class="h6">Ürün logosu</h3>
		<p class="small text-muted">Medya kütüphanesinden logo seçin. Logo ürün sayfasındaki ürün bilgi alanında gösterilir.</p>
		{if $id_product > 0}
		<input type="hidden" data-logo-media-path value="">
		<div class="d-flex flex-wrap gap-2 align-items-center">
			<div class="input-group" style="max-width:520px">
				<input class="form-control" type="text" data-logo-media-label readonly value="{$logo_name|escape}" placeholder="Logo seçilmedi">
				<button type="button" class="btn btn-outline-secondary" data-pick-logo-media>Gözat</button>
			</div>
			<button type="button" class="btn btn-outline-primary" data-save-logo>Logoyu kaydet</button>
			{if $logo_name}<button type="button" class="btn btn-outline-danger" data-delete-logo>Logoyu kaldır</button>{/if}
			<span class="small" data-logo-status></span>
		</div>
		{else}
		<div class="alert alert-info mb-0">Önce ürünü kaydedin, ardından logo seçin.</div>
		{/if}
	</div>
	<hr>
	<div class="mt-3">
		<h3 class="h6">Ürün linkleri</h3>
		<p class="small text-muted">Kitap önizlemesi gibi harici sayfalar için ürün sayfasında buton gösterin (başlık, URL, yeni pencerede aç).</p>
		{if $id_product > 0}
		<div data-link-rows>
			{if $links|@count}
				{foreach $links as $link}
				<div class="row g-2 mb-2 align-items-center" data-link-row>
					<div class="col-md-3"><input class="form-control" type="text" data-link-title placeholder="Örn. Kitap önizlemesi" value="{$link.title|escape}"></div>
					<div class="col-md-5"><input class="form-control" type="url" data-link-url placeholder="https://..." value="{$link.url|escape}"></div>
					<div class="col-md-3"><label class="form-check mb-0"><input class="form-check-input" type="checkbox" data-link-new-tab value="1"{if $link.open_new_tab} checked{/if}> Yeni pencerede aç</label></div>
					<div class="col-md-1 text-end"><button type="button" class="btn btn-outline-secondary btn-sm" data-remove-link-row aria-label="Satırı kaldır">×</button></div>
				</div>
				{/foreach}
			{else}
				<div class="row g-2 mb-2 align-items-center" data-link-row>
					<div class="col-md-3"><input class="form-control" type="text" data-link-title placeholder="Örn. Kitap önizlemesi"></div>
					<div class="col-md-5"><input class="form-control" type="url" data-link-url placeholder="https://..."></div>
					<div class="col-md-3"><label class="form-check mb-0"><input class="form-check-input" type="checkbox" data-link-new-tab value="1" checked> Yeni pencerede aç</label></div>
					<div class="col-md-1 text-end"><button type="button" class="btn btn-outline-secondary btn-sm" data-remove-link-row aria-label="Satırı kaldır">×</button></div>
				</div>
			{/if}
		</div>
		<div class="d-flex gap-2 mt-2 flex-wrap">
			<button type="button" class="btn btn-sm btn-outline-secondary" data-add-link>Başka link ekle</button>
			<button type="button" class="btn btn-sm btn-primary" data-save-links>Linkleri kaydet</button>
			<span class="small align-self-center" data-links-status></span>
		</div>
		{else}
		<div class="alert alert-info mb-0">Önce ürünü kaydedin, ardından link ekleyin.</div>
		{/if}
	</div>
	{if $id_product > 0}
	{literal}
	<script>
	(function () {
		var box = document.querySelector('[data-product-files]'); if (!box || box.dataset.ready) return; box.dataset.ready = '1';
		function send(kind, fill, status) {
			var data = new FormData(); data.set('kind', kind); data.set('id_product', box.dataset.product); data.set('token', box.dataset.token); fill(data);
			status.textContent = 'Yükleniyor…';
			fetch(box.dataset.api, {method:'POST', body:data, credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){status.textContent=r.message||''; if(r.success) setTimeout(function(){location.reload();},700);}).catch(function(){status.textContent='İstek başarısız oldu';});
		}
		function pickMedia(mode, multi, onPick) {
			if (!window.FShopMediaPicker || !window.FShopMediaPicker.available) {
				alert('Medya kütüphanesi bu sayfada kullanılamıyor.');
				return;
			}
			window.FShopMediaPicker.open({
				multi: !!multi,
				mode: mode,
				confirmLabel: 'Seç',
				onSelect: function (items) {
					if (typeof onPick === 'function') onPick(items || []);
				}
			});
		}
		function normalizeMediaPath(path) {
			path = String(path || '').trim().replace(/^\/+/, '');
			if (path.indexOf('img/') === 0) path = path.slice(4);
			return path;
		}
		box.addEventListener('click', function (e) {
			var delDoc = e.target.closest('[data-delete-document]');
			if (delDoc) {
				if (!window.confirm('Bu dosyayı üründen kaldırmak istiyor musunuz?')) {
					return;
				}
				send('delete_document', function (data) {
					data.set('id_document', delDoc.getAttribute('data-delete-document') || '');
				}, box.querySelector('[data-documents-status]'));
				return;
			}
			var delLogo = e.target.closest('[data-delete-logo]');
			if (delLogo) {
				if (!window.confirm('Ürün logosunu kaldırmak istiyor musunuz?')) {
					return;
				}
				send('delete_logo', function () {}, box.querySelector('[data-logo-status]'));
				return;
			}
			var docPick = e.target.closest('[data-pick-document-media]');
			if (docPick) {
				var row = docPick.closest('[data-document-row]');
				pickMedia('documents', false, function (items) {
					if (!items.length || !row) return;
					var item = items[0];
					var pathInput = row.querySelector('[data-document-media-path]');
					var labelInput = row.querySelector('[data-document-media-label]');
					var path = normalizeMediaPath(item.path);
					if (pathInput) pathInput.value = path;
					if (labelInput) labelInput.value = item.name || path;
				});
				return;
			}
			var logoPick = e.target.closest('[data-pick-logo-media]');
			if (logoPick) {
				pickMedia('image', false, function (items) {
					if (!items.length) return;
					var item = items[0];
					var path = normalizeMediaPath(item.path);
					var pathInput = box.querySelector('[data-logo-media-path]');
					var labelInput = box.querySelector('[data-logo-media-label]');
					if (pathInput) pathInput.value = path;
					if (labelInput) labelInput.value = item.name || path;
				});
			}
		});
		var addDoc = box.querySelector('[data-add-document]');
		if (addDoc) addDoc.addEventListener('click', function(){
			var row = box.querySelector('[data-document-row]').cloneNode(true);
			row.querySelectorAll('input').forEach(function(i){ i.value = ''; });
			box.querySelector('[data-document-rows]').appendChild(row);
		});
		box.addEventListener('click', function(e){
			if(e.target.matches('[data-remove-row]')){var rows=box.querySelectorAll('[data-document-row]'); if(rows.length>1)e.target.closest('[data-document-row]').remove();}
			if(e.target.matches('[data-remove-link-row]')){var linkRows=box.querySelectorAll('[data-link-row]'); if(linkRows.length>1)e.target.closest('[data-link-row]').remove();}
		});
		var saveDocs = box.querySelector('[data-save-documents]');
		if (saveDocs) saveDocs.addEventListener('click', function(){
			var statusEl = box.querySelector('[data-documents-status]');
			var rows = box.querySelectorAll('[data-document-row]');
			var hasPath = false;
			rows.forEach(function(row){
				var path = row.querySelector('[data-document-media-path]');
				if (path && path.value.trim()) hasPath = true;
			});
			if (!hasPath) {
				if (statusEl) statusEl.textContent = 'Önce Gözat ile medyadan dosya seçin';
				return;
			}
			send('document_media', function(data){
				rows.forEach(function(row){
					var path = row.querySelector('[data-document-media-path]');
					var title = row.querySelector('[data-document-title]');
					if (!path || !path.value.trim()) return;
					data.append('document_media_paths[]', path.value.trim());
					data.append('document_titles[]', title ? title.value : '');
				});
			}, statusEl);
		});
		var saveLogo = box.querySelector('[data-save-logo]');
		if (saveLogo) saveLogo.addEventListener('click', function(){
			var pathInput = box.querySelector('[data-logo-media-path]');
			if (!pathInput || !pathInput.value.trim()) {
				box.querySelector('[data-logo-status]').textContent = 'Önce medyadan logo seçin';
				return;
			}
			send('logo_media', function(data){ data.set('logo_media_path', pathInput.value.trim()); }, box.querySelector('[data-logo-status]'));
		});
		var addLink = box.querySelector('[data-add-link]');
		if (addLink) addLink.addEventListener('click', function(){
			var first = box.querySelector('[data-link-row]');
			if (!first) return;
			var row = first.cloneNode(true);
			row.querySelectorAll('input[type="text"], input[type="url"]').forEach(function(i){ i.value = ''; });
			var chk = row.querySelector('[data-link-new-tab]');
			if (chk) chk.checked = true;
			box.querySelector('[data-link-rows]').appendChild(row);
		});
		var saveLinks = box.querySelector('[data-save-links]');
		if (saveLinks) saveLinks.addEventListener('click', function(){
			send('links', function(data){
				var rows = box.querySelectorAll('[data-link-row]');
				rows.forEach(function(row, index){
					var title = row.querySelector('[data-link-title]');
					var url = row.querySelector('[data-link-url]');
					var tab = row.querySelector('[data-link-new-tab]');
					data.append('link_title[]', title ? title.value : '');
					data.append('link_url[]', url ? url.value : '');
					if (tab && tab.checked) data.append('link_new_tab[]', String(index));
				});
			}, box.querySelector('[data-links-status]'));
		});
	})();
	</script>
	{/literal}
	{/if}
</div>
