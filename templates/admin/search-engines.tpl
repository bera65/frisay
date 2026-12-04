{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-body p-0">
				<div class="toast-message">{$flash|escape}</div>
			</div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}

<div class="admin-panel p-3 mb-4">
	<h2 class="h6 mb-1">{'Search engines'|adminT}</h2>
	<p class="text-muted small mb-2">{'Paste the meta tag or verification code from the search console. It is added to the store head.'|adminT}</p>
	<p class="text-muted small mb-4">{'Verification codes stay invisible on the page. Open the store, view the page source, and look in the head section.'|adminT}</p>

	<form method="post">
		<input type="hidden" name="saveSearchEngines" value="1">
		<input type="hidden" name="token" value="{$adminToken}">
		<div class="row g-3">
			{foreach $searchEngines as $engine => $def}
			<div class="col-md-6">
				<label class="form-label" for="code_{$engine|escape}">{$def.label_key|adminT}</label>
				<textarea name="code_{$engine|escape}" id="code_{$engine|escape}" class="form-control font-monospace" rows="3" placeholder="&lt;meta name=&quot;{$def.meta|escape}&quot; content=&quot;...&quot;&gt;">{$searchEngineCodes[$engine]|escape}</textarea>
				<p class="form-text small mb-0"><code>{$def.meta|escape}</code></p>
			</div>
			{/foreach}
			<div class="col-12">
				<label class="form-label" for="code_other">{'Other verification tags'|adminT}</label>
				<textarea name="code_other" id="code_other" class="form-control font-monospace" rows="4" placeholder="&lt;meta name=&quot;facebook-domain-verification&quot; content=&quot;...&quot;&gt;">{$searchEngineOther|escape}</textarea>
			</div>
		</div>
		<button type="submit" class="btn btn-dark mt-3">{'Save'|adminT}</button>
	</form>
	{if $searchEngineHeadPreview}
	<div class="mt-4">
		<p class="form-label mb-1">{'Tags written into the head'|adminT}</p>
		<pre class="border rounded p-3 mb-0 small">{$searchEngineHeadPreview|escape}</pre>
	</div>
	{/if}
</div>

<div class="admin-panel p-3">
	<h3 class="h6 mb-1">{'HTML verification file'|adminT}</h3>
	<p class="text-muted small mb-3">{'Upload the HTML or XML file if the search engine asks you to upload a file instead of a head tag.'|adminT}</p>
	<form method="post" enctype="multipart/form-data" class="mb-3">
		<input type="hidden" name="uploadSearchEngineFile" value="1">
		<input type="hidden" name="token" value="{$adminToken}">
		<div class="d-flex flex-wrap gap-2 align-items-center">
			<input type="file" name="verification_file" class="form-control" style="max-width:420px" accept=".html,.xml" required>
			<button type="submit" class="btn btn-dark">{'Upload'|adminT}</button>
		</div>
		<p class="form-text small mb-0">google________.html, yandex_______.html, pinterest-______.html, BingSiteAuth.xml</p>
	</form>

	{if $searchEngineFiles}
	<div class="table-responsive">
		<table class="table align-middle mb-0">
			<thead>
				<tr>
					<th>{'Verification file'|adminT}</th>
					<th>{'Public address'|adminT}</th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				{foreach $searchEngineFiles as $file}
				<tr>
					<td><code>{$file.name|escape}</code></td>
					<td><a href="{$file.url|escape}" target="_blank" rel="noopener">{$file.url|escape}</a></td>
					<td class="text-end">
						<form method="post" class="d-inline">
							<input type="hidden" name="deleteSearchEngineFile" value="1">
							<input type="hidden" name="file_name" value="{$file.name|escape}">
							<input type="hidden" name="token" value="{$adminToken}">
							<button type="submit" class="btn btn-sm btn-outline-danger js-admin-confirm" data-confirm-title="{'Delete'|adminT}" data-confirm-message="{'Are you sure you want to perform this action?'|adminT}">{'Delete'|adminT}</button>
						</form>
					</td>
				</tr>
				{/foreach}
			</tbody>
		</table>
	</div>
	{else}
	<p class="text-muted small mb-0">{'No verification file'|adminT}</p>
	{/if}
</div>
