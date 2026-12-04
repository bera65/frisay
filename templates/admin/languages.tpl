{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-icon lucide-check"><path d="M20 6 9 17l-5-5"/></svg>
			</div>
			<div class="toast-body p-0">
				<div class="toast-message">
					{$flash|escape}
				</div>
			</div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}
<div class="admin-panel adm-language-toolbar mb-3">
	<form method="get" action="{$adminUrl}languages" class="adm-quick-filter">
		<input type="search" name="q" value="{$languageSearch|escape}" placeholder="{'Search languages'|adminT}" aria-label="{'Search languages'|adminT}">
		<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
		<a href="{$adminUrl}languages" class="btn btn-outline-secondary">{'Clear'|adminT}</a>
	</form>
	<div class="adm-language-toolbar__actions">
		<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLanguageModal">
			<i data-lucide="plus" aria-hidden="true"></i>
			{'Add language'|adminT}
		</button>
		<a href="https://frisay.com/languages" class="btn btn-outline-primary" target="_blank" rel="noopener">
			<i data-lucide="download" aria-hidden="true"></i>
			{'Download language'|adminT}
		</a>
		<a href="{$adminUrl}translations" class="btn btn-outline-secondary">
			<i data-lucide="languages" aria-hidden="true"></i>
			{'UI Translations'|adminT}
		</a>
	</div>
</div>

<div class="admin-panel">
	<div class="mb-3">
		<h2 class="h6 mb-1">{'Store languages'|adminT}</h2>
		<p class="text-muted small mb-0">{'CMS, product and category translation tabs use this language list.'|adminT}</p>
	</div>
	<div class="table-responsive">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th>{'Language'|adminT}</th>
					<th>{'Status'|adminT}</th>
					<th>{'Default'|adminT}</th>
					<th>{'File'|adminT}</th>
					<th class="text-end">{'Actions'|adminT}</th>
				</tr>
			</thead>
			<tbody>
				{foreach $shopLanguages as $lang}
				<tr>
					<td>
						<strong>{$lang.label|escape}</strong>
						<div><code>{$lang.code|escape}</code></div>
					</td>
					<td>
						<form method="post" class="d-inline">
							<input type="hidden" name="langAction" value="1">
							<input type="hidden" name="action" value="active">
							<input type="hidden" name="code" value="{$lang.code|escape}">
							<input type="hidden" name="token" value="{$adminToken}">
							<input type="hidden" name="active" value="{if $lang.is_active}0{else}1{/if}">
							<div class="form-check form-switch adm-language-switch">
								<input class="form-check-input" type="checkbox" role="switch"{if $lang.is_active} checked{/if}{if $lang.is_default} disabled title="{'Default language must remain active.'|adminT}"{/if} onchange="this.form.submit()" aria-label="{if $lang.is_active}{'Deactivate'|adminT}{else}{'Activate'|adminT}{/if}">
							</div>
						</form>
					</td>
					<td>
						{if $lang.is_default}
						<form method="post" class="d-inline">
							<input type="hidden" name="langAction" value="1">
							<input type="hidden" name="action" value="default">
							<input type="hidden" name="code" value="{$lang.code|escape}">
							<input type="hidden" name="token" value="{$adminToken}">
							<div class="form-check form-switch adm-language-switch">
								<input class="form-check-input" type="checkbox" role="switch" checked disabled aria-label="{'Default'|adminT}">
							</div>
						</form>
						{else}
						<form method="post" class="d-inline">
							<input type="hidden" name="langAction" value="1">
							<input type="hidden" name="action" value="default">
							<input type="hidden" name="code" value="{$lang.code|escape}">
							<input type="hidden" name="token" value="{$adminToken}">
							<div class="form-check form-switch adm-language-switch">
								<input class="form-check-input" type="checkbox" role="switch"{if !$lang.is_active} disabled title="{'Activate the language first.'|adminT}"{/if} onchange="this.form.submit()" aria-label="{'Set as default'|adminT}">
							</div>
						</form>
						{/if}
					</td>
					<td>{if $lang.has_file}<span class="text-success">lang/{$lang.code|escape}.php</span>{else}<span class="text-danger">{'Missing'|adminT}</span>{/if}</td>
					<td class="text-end text-nowrap">
						<button type="button" class="btn btn-sm btn-outline-primary js-edit-language" data-bs-toggle="modal" data-bs-target="#editLanguageModal" data-language-code="{$lang.code|escape}" data-language-label="{$lang.label|escape}">{'Edit'|adminT}</button>
						{if !$lang.is_default}
						<form method="post" class="d-inline" data-confirm-title="{'Delete'|adminT}" data-confirm-message="{'Remove this language? CMS and translation records will be deleted.'|adminT}">
							<input type="hidden" name="langAction" value="1">
							<input type="hidden" name="action" value="remove">
							<input type="hidden" name="code" value="{$lang.code|escape}">
							<input type="hidden" name="token" value="{$adminToken}">
							<button type="submit" class="btn btn-sm btn-outline-danger">{'Delete'|adminT}</button>
						</form>
						{else}
						<button type="button" class="btn btn-sm btn-outline-danger" disabled>{'Delete'|adminT}</button>
						{/if}
					</td>
				</tr>
				{foreachelse}
				<tr><td colspan="5" class="text-muted">{'No records found.'|adminT}</td></tr>
				{/foreach}
			</tbody>
		</table>
	</div>
</div>

<div class="modal fade" id="addLanguageModal" tabindex="-1" aria-labelledby="addLanguageModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<form method="post" class="modal-content">
			<input type="hidden" name="langAction" value="1">
			<input type="hidden" name="action" value="add">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="modal-header">
				<h2 class="modal-title h5" id="addLanguageModalLabel">{'Add language'|adminT}</h2>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
			</div>
			<div class="modal-body">
				<div class="mb-3">
					<label class="form-label" for="languageCode">{'Language code'|adminT}</label>
					<input type="text" id="languageCode" name="code" class="form-control" placeholder="de" required maxlength="5">
					<div class="form-text">{'ISO code: en, tr, de, fr, es …'|adminT}</div>
				</div>
				<div class="mb-3">
					<label class="form-label" for="languageLabel">{'Display name'|adminT}</label>
					<input type="text" id="languageLabel" name="label" class="form-control" placeholder="Deutsch" maxlength="64">
				</div>
				<p class="text-muted small mb-0">
					{'When a new language is added'|adminT} <code>lang/en.php</code> {' file is created; empty translation tabs are added for CMS, products, categories and brands.'|adminT}
					{'Add UI translations to this file.'|adminT}
				</p>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
				<button type="submit" class="btn btn-primary">{'Add language'|adminT}</button>
			</div>
		</form>
	</div>
</div>

<div class="modal fade" id="editLanguageModal" tabindex="-1" aria-labelledby="editLanguageModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<form method="post" class="modal-content">
			<input type="hidden" name="langAction" value="1">
			<input type="hidden" name="action" value="rename">
			<input type="hidden" name="token" value="{$adminToken}">
			<input type="hidden" name="code" id="editLanguageCode">
			<div class="modal-header">
				<h2 class="modal-title h5" id="editLanguageModalLabel">{'Edit language'|adminT}</h2>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
			</div>
			<div class="modal-body">
				<label class="form-label" for="editLanguageLabel">{'Display name'|adminT}</label>
				<input type="text" id="editLanguageLabel" name="label" class="form-control" maxlength="64" required>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
				<button type="submit" class="btn btn-primary">{'Save'|adminT}</button>
			</div>
		</form>
	</div>
</div>

<script>
(function () {
	var editButtons = document.querySelectorAll('.js-edit-language');
	var codeInput = document.getElementById('editLanguageCode');
	var labelInput = document.getElementById('editLanguageLabel');

	editButtons.forEach(function (button) {
		button.addEventListener('click', function () {
			codeInput.value = button.getAttribute('data-language-code') || '';
			labelInput.value = button.getAttribute('data-language-label') || '';
		});
	});
})();
</script>

<div class="admin-panel mt-4">
	<h2 class="h6 mb-3">{'Admin panel language'|adminT}</h2>
	<p class="text-muted small mb-3">{'Admin interface language. Switch instantly from the header; set the default here.'|adminT}</p>
	<form method="post" class="row g-3 align-items-end">
		<input type="hidden" name="langAction" value="1">
		<input type="hidden" name="action" value="admin_default">
		<input type="hidden" name="token" value="{$adminToken}">
		<div class="col-sm-6 col-md-4">
			<label class="form-label">{'Default admin language'|adminT}</label>
			<select name="code" class="form-select">
				{foreach $adminLangOptions as $code}
				<option value="{$code|escape}"{if $adminDefaultLang == $code} selected{/if}>{if $code == 'tr'}{'Turkish'|adminT}{else}{'English'|adminT}{/if}</option>
				{/foreach}
			</select>
		</div>
		<div class="col-sm-auto">
			<button type="submit" class="btn btn-dark">{'Save'|adminT}</button>
		</div>
	</form>
</div>

