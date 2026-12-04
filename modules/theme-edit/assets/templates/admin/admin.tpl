<div class="theme-edit" id="themeEdit" data-url="{$themeEditUrl|escape}">
	<header class="theme-edit__header">
		<div>
			<a class="small" href="{$themeEditThemesUrl|escape}">← Temalar</a>
			<h1 class="h4 mt-2 mb-1">Ana sayfa düzenleyicisi</h1>
			<div class="text-muted small">{$themeEditTheme|escape} · <code>home.tpl</code></div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="{$themeEditSettingsUrl|escape}" class="btn btn-outline-secondary">Renk ve tema ayarları</a>
			{if !$themeEditError}
			<button type="button" class="btn btn-outline-secondary" id="themeEditRestore" disabled>Önceki sürümü yükle</button>
			<button type="button" class="btn btn-dark" id="themeEditPublish" disabled>Yayımla</button>
			{/if}
		</div>
	</header>
	{if $themeEditError}
		<div class="alert alert-warning" role="status">{$themeEditError|escape}</div>
		<details>
			<summary>Özel temada bir blok nasıl tanımlanır?</summary>
			<p class="small mt-2">Aynı kapsayıcı içindeki en az iki bağımsız bölümü Smarty yorumlarıyla işaretleyin. Her bölüme farklı bir kimlik verin.</p>
			<pre>{literal}{* theme-edit:start vitrin | Vitrin *}
... bölümün Smarty kodu ...
{* theme-edit:end vitrin *}{/literal}</pre>
		</details>
	{else}
		<input type="hidden" id="themeEditToken" value="{$adminToken|escape}">
		<script type="application/json" id="themeEditState">{$themeEditState nofilter}</script>
		<p id="themeEditStatus" class="theme-edit__status" role="status"></p>
		<div class="theme-edit__workspace">
			<aside class="admin-panel p-3">
				<h2 class="h6 mb-1">Bölümler</h2>
				<p class="small text-muted mb-3">Bölümleri sürükleyin veya okları kullanın. Temanın ana sliderı ve çevresindeki yerleşim kendi konumunda kalır.</p>
				<ol class="theme-edit__list" id="themeEditList"></ol>
				<details class="mt-3">
					<summary class="fw-semibold">Özel banner</summary>
					<label for="themeEditBannerImage" class="form-label mt-3 mb-1">Görsel adresi</label>
					<input class="form-control form-control-sm" id="themeEditBannerImage" type="text" placeholder="img/media/banner.jpg" maxlength="2048">
					<label for="themeEditBannerLink" class="form-label mt-2 mb-1">Tıklama adresi</label>
					<input class="form-control form-control-sm" id="themeEditBannerLink" type="text" maxlength="2048">
					<label for="themeEditBannerAlt" class="form-label mt-2 mb-1">Alternatif metin</label>
					<input class="form-control form-control-sm" id="themeEditBannerAlt" type="text" maxlength="180">
					<p class="small text-muted mt-2 mb-0">Görsel adresi boşsa banner gösterilmez.</p>
				</details>
			</aside>
			<section class="admin-panel theme-edit__preview">
				<div class="theme-edit__preview-bar">
					<h2 class="h6 mb-0">Mağaza önizlemesi</h2>
					<div class="d-flex gap-2">
						<button type="button" class="btn btn-sm btn-outline-secondary" id="themeEditMobile" aria-pressed="false">Mobil</button>
						<button type="button" class="btn btn-sm btn-outline-secondary" id="themeEditRefresh">Yenile</button>
					</div>
				</div>
				<div class="theme-edit__preview-surface">
					<iframe id="themeEditFrame" title="Ana sayfa önizlemesi" referrerpolicy="no-referrer"></iframe>
				</div>
			</section>
		</div>
	{/if}
</div>
