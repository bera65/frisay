<div class="admin-panel p-3 mb-3">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
		<h2 class="h5 mb-0">Tema ve modül çevirileri</h2>
		<a href="{$adminUrl}translations" class="btn btn-sm btn-outline-secondary">Genel çeviriler</a>
	</div>
	<p class="text-muted small">Burada kaydedilen metinler mağazanıza özeldir. Paket metnine dönmek için özel çeviri alanını boş kaydedin.</p>
	{if $packageTranslationMessage}
		<div class="alert {if $packageTranslationSaved}alert-success{else}alert-danger{/if}" role="status">{$packageTranslationMessage|escape}</div>
	{/if}
	{if $packageTranslationPackages}
	<form method="get" action="{$adminUrl}package-translations" class="row g-2 align-items-end">
		<div class="col-sm-6">
			<label for="packageTranslationPackage" class="form-label">Tema veya modül</label>
			<select id="packageTranslationPackage" name="package" class="form-select">
				{foreach $packageTranslationPackages as $entry}
					<option value="{$entry.id|escape}"{if $entry.id == $packageTranslationSelected} selected{/if}>{if $entry.type == 'theme'}Tema{else}Modül{/if} · {$entry.name|escape}</option>
				{/foreach}
			</select>
		</div>
		<div class="col-sm-3">
			<label for="packageTranslationLang" class="form-label">Dil</label>
			<select id="packageTranslationLang" name="lang" class="form-select">
				{foreach $packageTranslationLocales as $code}
					<option value="{$code|escape}"{if $code == $packageTranslationLocale} selected{/if}>{$code|escape}</option>
				{/foreach}
			</select>
		</div>
		<div class="col-sm-3"><button class="btn btn-dark" type="submit">Göster</button></div>
	</form>
	{else}
	<p class="text-muted mb-0">Paket içinde çeviri sözlüğü bulunamadı.</p>
	{/if}
</div>

{if $packageTranslationRows}
<div class="admin-panel px-3">
	{foreach $packageTranslationRows as $row}
	<form method="post" action="{$packageTranslationUrl|escape}" class="row g-2 align-items-center py-3 border-bottom">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<input type="hidden" name="translation_key" value="{$row.key|escape}">
		<div class="col-md-5">
			<code class="d-block text-break mb-1">{$row.key|escape}</code>
			<span class="small">{$row.default|escape}</span>
		</div>
		<div class="col">
			<label class="visually-hidden" for="packageTranslationValue{$row@index}">{$row.key|escape} özel çevirisi</label>
			<textarea rows="2" id="packageTranslationValue{$row@index}" name="translation_value" class="form-control form-control-sm">{$row.override|escape}</textarea>
		</div>
		<div class="col-auto"><button class="btn btn-sm btn-outline-dark" type="submit">{'Save'|adminT}</button></div>
	</form>
	{/foreach}
</div>
{/if}
