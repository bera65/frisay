{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-body p-0"><div class="toast-message">{$flash|escape}</div></div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}

<div class="admin-panel p-3">
	<div class="mb-4">
		<h2 class="h6 mb-1">robots.txt ve llms.txt</h2>
		<p class="text-muted small mb-0">Arama motoru ve yapay zekâ tarayıcıları için site kök dizinindeki metin dosyalarını düzenleyin.</p>
	</div>
	<form method="post">
		<input type="hidden" name="token" value="{$adminToken}">
		<div class="mb-4">
			<div class="d-flex justify-content-between align-items-center mb-2">
				<label class="form-label mb-0" for="robots_txt">robots.txt</label>
				<a href="{$robotsUrl|escape}" target="_blank" rel="noopener">Dosyayı görüntüle</a>
			</div>
			<textarea id="robots_txt" name="robots_txt" class="form-control font-monospace" rows="10">{$robotsText|escape}</textarea>
		</div>
		<div class="mb-4">
			<div class="d-flex justify-content-between align-items-center mb-2">
				<label class="form-label mb-0" for="llms_txt">llms.txt</label>
				<a href="{$llmsUrl|escape}" target="_blank" rel="noopener">Dosyayı görüntüle</a>
			</div>
			<p class="text-muted small">İsterseniz hazır bir llms.txt oluşturun, ardından içeriğini düzenleyip kaydedin.</p>
			<textarea id="llms_txt" name="llms_txt" class="form-control font-monospace" rows="14">{$llmsText|escape}</textarea>
		</div>
		<button type="submit" name="generateLlms" value="1" class="btn btn-outline-dark">llms.txt otomatik oluştur</button>
		<button type="submit" name="saveLlmsFiles" value="1" class="btn btn-dark">Kaydet ve dosyaları oluştur</button>
	</form>
</div>
