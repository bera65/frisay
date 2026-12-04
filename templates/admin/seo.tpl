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

<div class="admin-panel p-3 seo-admin">
	<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
		<div>
			<h2 class="h6 mb-1">{'SEO settings'|adminT}</h2>
			<p class="text-muted small mb-0">{'SEO status hint'|adminT}</p>
		</div>
		<a class="btn btn-outline-dark btn-sm" href="{$sitemapUrl|escape}" target="_blank" rel="noopener">{'Open sitemap'|adminT}</a>
	</div>

	{if $editPage}
	<div class="border rounded p-3 mb-4">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h3 class="h6 mb-0">{$editPage.label_key|adminT}</h3>
			<a href="{$adminUrl}seo">{'Back to SEO pages'|adminT}</a>
		</div>
		<form method="post">
			<input type="hidden" name="saveSeoPage" value="1">
			<input type="hidden" name="page_id" value="{$editPageId|escape}">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="mb-3">
				<label class="form-label" for="seo_slug">{'Slug'|adminT}</label>
				{if $editPageId == 'home'}
				<input type="text" id="seo_slug" class="form-control" value="/" disabled>
				<input type="hidden" name="slug" value="">
				{else}
				<input type="text" name="slug" id="seo_slug" class="form-control" value="{$editPageSlug|escape}" maxlength="128" required>
				{/if}
			</div>
			<div class="mb-3">
				<label class="form-label" for="seo_title">{'Meta title'|adminT}</label>
				<input type="text" name="meta_title" id="seo_title" class="form-control js-seo-count" data-min="{$titleMin}" value="{$editPageTitle|escape}" maxlength="255" placeholder="{$editPage.default_title|escape}">
				<p class="form-text small mb-0"><span class="js-seo-len">{$editPageTitle|count_characters:true}</span> / {$titleMin}</p>
			</div>
			<div class="mb-3">
				<label class="form-label" for="seo_desc">{'Meta description'|adminT}</label>
				<textarea name="meta_description" id="seo_desc" class="form-control js-seo-count" data-min="{$descMin}" rows="3" maxlength="512" placeholder="{$editPage.default_desc|escape}">{$editPageDescription|escape}</textarea>
				<p class="form-text small mb-0"><span class="js-seo-len">{$editPageDescription|count_characters:true}</span> / {$descMin}</p>
			</div>
			<div class="mb-3">
				<div class="form-check form-check-inline">
					<input class="form-check-input" type="radio" name="robots" id="seo_index" value="index"{if $editPageRobots != 'noindex'} checked{/if}>
					<label class="form-check-label" for="seo_index">{'Index'|adminT}</label>
				</div>
				<div class="form-check form-check-inline">
					<input class="form-check-input" type="radio" name="robots" id="seo_noindex" value="noindex"{if $editPageRobots == 'noindex'} checked{/if}>
					<label class="form-check-label" for="seo_noindex">{'Noindex'|adminT}</label>
				</div>
			</div>
			<button type="submit" class="btn btn-dark">{'Save page SEO'|adminT}</button>
		</form>
	</div>
	{elseif $editCms}
	<div class="border rounded p-3 mb-4">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h3 class="h6 mb-0">{$editCms.title|escape}</h3>
			<a href="{$adminUrl}seo">{'Back to SEO pages'|adminT}</a>
		</div>
		<form method="post">
			<input type="hidden" name="saveCmsSeo" value="1">
			<input type="hidden" name="id_cms" value="{$editCms.id_cms}">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="mb-3">
				<label class="form-label" for="cms_slug">{'Slug'|adminT}</label>
				<input type="text" name="slug" id="cms_slug" class="form-control" value="{$editCms.slug|escape}" maxlength="128" required>
			</div>
			<div class="mb-3">
				<label class="form-label" for="cms_title">{'Meta title'|adminT}</label>
				<input type="text" name="meta_title" id="cms_title" class="form-control js-seo-count" data-min="{$titleMin}" value="{$editCms.meta_title|escape}" maxlength="255">
				<p class="form-text small mb-0"><span class="js-seo-len">{$editCms.meta_title|count_characters:true}</span> / {$titleMin}</p>
			</div>
			<div class="mb-3">
				<label class="form-label" for="cms_desc">{'Meta description'|adminT}</label>
				<textarea name="meta_description" id="cms_desc" class="form-control js-seo-count" data-min="{$descMin}" rows="3" maxlength="512">{$editCms.meta_description|escape}</textarea>
				<p class="form-text small mb-0"><span class="js-seo-len">{$editCms.meta_description|count_characters:true}</span> / {$descMin}</p>
			</div>
			<div class="mb-3">
				<div class="form-check form-check-inline">
					<input class="form-check-input" type="radio" name="robots" id="cms_index" value="0"{if !$editCms.noindex} checked{/if}>
					<label class="form-check-label" for="cms_index">{'Index'|adminT}</label>
				</div>
				<div class="form-check form-check-inline">
					<input class="form-check-input" type="radio" name="robots" id="cms_noindex" value="1"{if $editCms.noindex} checked{/if}>
					<label class="form-check-label" for="cms_noindex">{'Noindex'|adminT}</label>
				</div>
			</div>
			<button type="submit" class="btn btn-dark">{'Save page SEO'|adminT}</button>
		</form>
	</div>
	{/if}

	<div class="seo-pages mb-4">
		{foreach $seoRows as $row}
		<a class="seo-page is-{$row.status|escape}{if ($row.kind == 'page' && $editPageId == $row.id) || ($row.kind == 'cms' && $editCms && $editCms.id_cms == $row.id)} is-current{/if}" href="{$row.edit_url|escape}">
			<span class="seo-page__name">{if $row.label_key}{$row.label_key|adminT}{else}{$row.label|escape}{/if}</span>
			<span class="seo-page__path">{$row.path|escape}</span>
			<span class="seo-page__meta">{$row.title_length} / {$titleMin} · {$row.description_length} / {$descMin}</span>
			<span class="seo-page__robots">{if $row.robots == 'noindex'}{'Noindex'|adminT}{else}{'Index'|adminT}{/if}</span>
		</a>
		{/foreach}
	</div>

	<div class="border rounded p-3 mb-4">
		<h3 class="h6 mb-2">{'URL settings'|adminT}</h3>
		<p class="text-muted small">{'Link tokens'|adminT}: <code>{ldelim}category{rdelim}</code> <code>{ldelim}slug{rdelim}</code> <code>{ldelim}id{rdelim}</code></p>
		<form method="post">
			<input type="hidden" name="saveUrlPatterns" value="1">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label" for="url_product">{'Product link structure'|adminT}</label>
					<input type="text" name="url_product" id="url_product" class="form-control" value="{$urlPatterns.product|escape}" required>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="url_category">{'Category link structure'|adminT}</label>
					<input type="text" name="url_category" id="url_category" class="form-control" value="{$urlPatterns.category|escape}" required>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="url_brand">{'Brand link structure'|adminT}</label>
					<input type="text" name="url_brand" id="url_brand" class="form-control" value="{$urlPatterns.brand|escape}" required>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="url_page">{'CMS link structure'|adminT}</label>
					<input type="text" name="url_page" id="url_page" class="form-control" value="{$urlPatterns.page|escape}" required>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="seo_title_suffix">{'Title suffix'|adminT}</label>
					<input type="text" name="seo_title_suffix" id="seo_title_suffix" class="form-control" value="{$seoTitleSuffix|escape}" maxlength="128" placeholder="{$siteNameSetting|escape}">
				</div>
			</div>
			<h4 class="h6 mt-4 mb-3">{'Schema.org — Business information'|adminT}</h4>
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label">{'Street address'|adminT}</label>
					<input type="text" name="schema_org_street" class="form-control" value="{$schemaOrg.SCHEMA_ORG_STREET|escape}">
				</div>
				<div class="col-md-3">
					<label class="form-label">{'City'|adminT}</label>
					<input type="text" name="schema_org_city" class="form-control" value="{$schemaOrg.SCHEMA_ORG_CITY|escape}">
				</div>
				<div class="col-md-3">
					<label class="form-label">{'Postal code'|adminT}</label>
					<input type="text" name="schema_org_postal" class="form-control" value="{$schemaOrg.SCHEMA_ORG_POSTAL|escape}">
				</div>
				<div class="col-md-3">
					<label class="form-label">{'Latitude'|adminT}</label>
					<input type="text" name="schema_org_lat" class="form-control" value="{$schemaOrg.SCHEMA_ORG_LAT|escape}">
				</div>
				<div class="col-md-3">
					<label class="form-label">{'Longitude'|adminT}</label>
					<input type="text" name="schema_org_lng" class="form-control" value="{$schemaOrg.SCHEMA_ORG_LNG|escape}">
				</div>
				<div class="col-md-4">
					<label class="form-label">{'Facebook URL'|adminT}</label>
					<input type="text" name="schema_facebook_url" class="form-control" value="{$schemaOrg.SCHEMA_FACEBOOK_URL|escape}">
				</div>
				<div class="col-md-4">
					<label class="form-label">{'Instagram URL'|adminT}</label>
					<input type="text" name="schema_instagram_url" class="form-control" value="{$schemaOrg.SCHEMA_INSTAGRAM_URL|escape}">
				</div>
				<div class="col-md-4">
					<label class="form-label">{'YouTube URL'|adminT}</label>
					<input type="text" name="schema_youtube_url" class="form-control" value="{$schemaOrg.SCHEMA_YOUTUBE_URL|escape}">
				</div>
			</div>
			<button type="submit" class="btn btn-dark mt-3">{'Save'|adminT}</button>
		</form>
	</div>

	<div class="border rounded p-3">
		<h3 class="h6 mb-3">{'301 redirects'|adminT}</h3>
		<form method="post" class="mb-4">
			<input type="hidden" name="saveRedirect" value="1">
			<input type="hidden" name="id_redirect" value="{if $editRedirect}{$editRedirect.id_redirect}{else}0{/if}">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="mb-2">
				<label class="form-label" for="source_path">{'Source URL'|adminT}</label>
				<input type="text" name="source_path" id="source_path" class="form-control" value="{if $editRedirect}{$editRedirect.source_path|escape}{/if}" placeholder="/eski-adres" required>
			</div>
			<div class="mb-3">
				<label class="form-label" for="target_url">{'Target URL'|adminT}</label>
				<input type="text" name="target_url" id="target_url" class="form-control" value="{if $editRedirect}{$editRedirect.target_url|escape}{/if}" placeholder="/yeni-adres" required>
			</div>
			<button type="submit" class="btn btn-dark">{if $editRedirect}{'Update redirect'|adminT}{else}{'Add redirect'|adminT}{/if}</button>
			{if $editRedirect}
			<a class="btn btn-link" href="{$adminUrl}seo">{'Cancel'|adminT}</a>
			{/if}
		</form>

		<h4 class="h6">{'Redirect list'|adminT}</h4>
		{if $seoRedirects}
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr>
						<th>{'Source URL'|adminT}</th>
						<th>{'Target URL'|adminT}</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					{foreach $seoRedirects as $redirect}
					<tr>
						<td><code>{$redirect.source_path|escape}</code></td>
						<td><code>{$redirect.target_url|escape}</code></td>
						<td class="text-end text-nowrap">
							<a class="btn btn-sm btn-outline-dark" href="{$adminUrl}seo?redirect={$redirect.id_redirect}">{'Edit'|adminT}</a>
							<form method="post" class="d-inline">
								<input type="hidden" name="deleteRedirect" value="1">
								<input type="hidden" name="id_redirect" value="{$redirect.id_redirect}">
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
		<p class="text-muted small mb-0">{'No redirects yet'|adminT}</p>
		{/if}
	</div>
</div>
<script>
document.querySelectorAll('.js-seo-count').forEach(function (field) {
	var out = field.parentNode.querySelector('.js-seo-len');
	if (!out) return;
	field.addEventListener('input', function () { out.textContent = field.value.trim().length; });
});
</script>
