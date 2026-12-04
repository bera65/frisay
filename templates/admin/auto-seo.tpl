{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-body p-0"><div class="toast-message">{$flash|escape}</div></div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}

{if !$autoSeoType}
<div class="admin-panel p-3">
	<h2 class="h6 mb-1">{'Automatic SEO'|adminT}</h2>
	<p class="text-muted small mb-4">{'Choose what to fill. The next screen builds meta title and description from tokens.'|adminT}</p>
	<div class="row g-3">
		{foreach $autoSeoTypes as $type => $def}
		<div class="col-md-4">
			<a class="auto-seo-card" href="{$adminUrl}auto-seo?type={$type|escape}">
				<strong>{$def.label_key|adminT}</strong>
				<span>{'Open the template'|adminT}</span>
			</a>
		</div>
		{/foreach}
	</div>
</div>
{else}
<div class="d-flex justify-content-between align-items-center mb-3">
	<h2 class="h6 mb-0">{$autoSeoTypes[$autoSeoType].label_key|adminT}</h2>
	<a href="{$adminUrl}auto-seo">{'Back to Automatic SEO'|adminT}</a>
</div>
<div class="row g-3">
	<div class="col-lg-7">
		<form method="post" class="admin-panel p-3" action="{$adminUrl}auto-seo?type={$autoSeoType|escape}&lang={$autoSeoLang|escape}">
			<input type="hidden" name="applyAutoSeo" value="1">
			<input type="hidden" name="token" value="{$adminToken|escape}">
			<label class="form-label" for="autoSeoLang">{'Language'|adminT}</label>
			<select id="autoSeoLang" class="form-select mb-3" onchange="window.location.href=this.value">
				{foreach $autoSeoLanguages as $language}
				<option value="{$adminUrl}auto-seo?type={$autoSeoType|escape}&lang={$language.code|escape}"{if $language.code == $autoSeoLang} selected{/if}>{$language.label|escape}</option>
				{/foreach}
			</select>
			<input type="hidden" name="lang" value="{$autoSeoLang|escape}">
			<p class="text-muted small">{'The template is saved only for the selected language.'|adminT}</p>
			<label class="form-label" for="autoSeoTitle">{'Meta title'|adminT}</label>
			<textarea name="meta_title" id="autoSeoTitle" class="form-control js-seo-field mb-2" rows="2" maxlength="300" placeholder="{$autoSeoTitlePlaceholder|escape}">{$autoSeoTitle|escape}</textarea>
			<div class="d-flex flex-wrap gap-1 mb-3">
				{foreach $autoSeoTypes[$autoSeoType].tokens as $token}
				<button type="button" class="btn btn-sm btn-outline-secondary js-seo-token" data-token="{$token|escape}">{$token|escape}</button>
				{/foreach}
			</div>
			<label class="form-label" for="autoSeoDesc">{'Meta description'|adminT}</label>
			<textarea name="meta_description" id="autoSeoDesc" class="form-control js-seo-field mb-2" rows="4" maxlength="300" placeholder="{$autoSeoDescPlaceholder|escape}">{$autoSeoDescription|escape}</textarea>
			<div class="d-flex flex-wrap gap-1 mb-3">
				{foreach $autoSeoTypes[$autoSeoType].tokens as $token}
				<button type="button" class="btn btn-sm btn-outline-secondary js-seo-token" data-token="{$token|escape}">{$token|escape}</button>
				{/foreach}
			</div>
			<p class="text-muted small mb-3">{'Click a token to insert it where the cursor is.'|adminT}</p>
			<div class="mb-3">
				<div class="form-check">
					<input class="form-check-input" type="radio" name="scope" id="autoSeoEmpty" value="empty" checked>
					<label class="form-check-label" for="autoSeoEmpty">{if $autoSeoType == 'category'}{'Only categories with empty meta'|adminT}{elseif $autoSeoType == 'brand'}{'Only brands with empty meta'|adminT}{else}{'Only products with empty meta'|adminT}{/if}</label>
				</div>
				<div class="form-check">
					<input class="form-check-input" type="radio" name="scope" id="autoSeoAll" value="all">
					<label class="form-check-label" for="autoSeoAll">{if $autoSeoType == 'category'}{'All categories'|adminT}{elseif $autoSeoType == 'brand'}{'All brands'|adminT}{else}{'All products'|adminT}{/if}</label>
				</div>
				<p class="text-muted small mb-0">{'Empty fields are filled. Filled fields stay as they are unless you choose all records.'|adminT}</p>
			</div>
			<button type="submit" class="btn btn-dark js-admin-confirm" data-confirm-title="{'Automatic SEO'|adminT}" data-confirm-message="{'Apply this template to the selected records?'|adminT}">{'Save'|adminT}</button>
		</form>
	</div>
	<div class="col-lg-5">
		<div class="admin-panel p-3">
			<h3 class="h6 mb-2">{'Google preview'|adminT}</h3>
			<p class="text-muted small">{if $autoSeoSampleFallback}{'Sample data, the catalog is empty.'|adminT}{else}{$autoSeoSampleName|escape}{/if}</p>
			<div class="seo-serp">
				<div class="seo-serp__url" id="autoSeoUrl">{$autoSeoSampleUrl|escape}</div>
				<div class="seo-serp__title" id="autoSeoPreviewTitle"></div>
				<div class="seo-serp__desc" id="autoSeoPreviewDesc"></div>
			</div>
			<p class="text-muted small mb-0 mt-2">{'Google shows about 60 characters of the title and 160 of the description.'|adminT}</p>
		</div>
	</div>
</div>
<script type="application/json" id="autoSeoSample">{$autoSeoSampleJson nofilter}</script>
<script>
{literal}
(function () {
	var sampleNode = document.getElementById('autoSeoSample');
	var title = document.getElementById('autoSeoTitle');
	var desc = document.getElementById('autoSeoDesc');
	var previewTitle = document.getElementById('autoSeoPreviewTitle');
	var previewDesc = document.getElementById('autoSeoPreviewDesc');
	if (!sampleNode || !title || !desc) return;
	var sample = {};
	try { sample = JSON.parse(sampleNode.textContent || '{}'); } catch (e) { sample = {}; }
	var last = title;
	function fill(template) {
		return String(template || '').replace(/\{(NAME|CATEGORY|BRAND|PRICE|PARENT|SITE)\}/g, function (_, key) {
			return sample[key] || '';
		}).replace(/\s+/g, ' ').trim();
	}
	function cut(value, max) {
		if (value.length <= max) return value;
		return value.slice(0, max - 1).trim() + '…';
	}
	function render() {
		previewTitle.textContent = cut(fill(title.value), 60) || '—';
		previewDesc.textContent = cut(fill(desc.value), 160);
	}
	[title, desc].forEach(function (field) {
		field.addEventListener('focus', function () { last = field; });
		field.addEventListener('input', render);
	});
	document.querySelectorAll('.js-seo-token').forEach(function (button) {
		button.addEventListener('click', function () {
			var token = button.getAttribute('data-token') || '';
			var field = last;
			var start = field.selectionStart == null ? field.value.length : field.selectionStart;
			var end = field.selectionEnd == null ? start : field.selectionEnd;
			field.value = field.value.slice(0, start) + token + field.value.slice(end);
			var pos = start + token.length;
			field.focus();
			field.setSelectionRange(pos, pos);
			render();
		});
	});
	render();
})();
{/literal}
</script>
{/if}
