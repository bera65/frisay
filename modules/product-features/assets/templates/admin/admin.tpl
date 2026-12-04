{if !$editGroup}
<div class="customer-filter-bar admin-panel">
	<form method="get" action="{$adminUrl}module-product-features" class="customer-filter-form">
		<label class="customer-filter-search" for="feature_q"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg><input type="search" id="feature_q" name="q" placeholder="{'Feature title'|adminT}" value="{$searchQuery|escape}" aria-label="{'Feature title'|adminT}"></label>
		<button type="submit" class="btn customer-filter-submit">{'Search'|adminT}</button>
		{if $searchQuery !== ''}<a href="{$adminUrl}module-product-features" class="btn btn-secondary customer-filter-add">{'Reset'|adminT}</a>{/if}
		<span class="customer-filter-spacer"></span>
		<button type="button" class="btn btn-dark customer-filter-add" data-bs-toggle="modal" data-bs-target="#createFeatureModal">{'Add New'|adminT}</button>
	</form>
</div>
{/if}

{if $flash}
<div class="alert alert-{$flashType|escape}">{$flash|escape}</div>
{/if}

{if !$editGroup}
<div class="admin-panel p-0">
	<div class="table-responsive">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th>{'Feature title'|adminT}</th>
					<th>{'Show in filters'|adminT}</th>
					<th>{'Used on products'|adminT}</th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				{foreach $featureGroups as $group}
				<tr>
					<td>
						{foreach $featureLangs as $lang}
						{if $group.names[$lang.code]|default:'' != ''}
						<div><span class="text-muted">{$lang.label|escape}:</span> {$group.names[$lang.code]|escape}</div>
						{/if}
						{/foreach}
					</td>
					<td>{if $group.filterable}{'Yes'|adminT}{else}{'No'|adminT}{/if}</td>
					<td>{$group.product_count}</td>
					<td class="text-end text-nowrap">
						<a class="btn btn-sm btn-outline-dark" href="{$adminUrl}module-product-features?edit={$group.id}{if $searchQuery !== ''}&amp;q={$searchQuery|escape:'url'}{/if}">{'Edit'|adminT}</a>
						<form method="post" class="d-inline" data-confirm-title="{'Delete'|adminT|escape}" data-confirm-message="{'Are you sure you want to perform this action?'|adminT|escape}">
							<input type="hidden" name="token" value="{$adminToken|escape}">
							<input type="hidden" name="id_group" value="{$group.id}">
							<button type="submit" class="btn btn-sm btn-outline-danger" name="deleteFeatureGroup" value="1">{'Delete'|adminT}</button>
						</form>
					</td>
				</tr>
				{foreachelse}
				<tr><td colspan="4" class="text-muted">{'No records found.'|adminT}</td></tr>
				{/foreach}
			</tbody>
		</table>
	</div>
</div>
<p class="text-muted small mt-3">{'Add titles such as RAM, hard disk or camera. On the product page the title is selected from this list and only the value is typed.'|adminT}</p>
{/if}

{if $editGroup}
<div class="admin-panel">
{else}
<div class="modal fade" id="createFeatureModal" tabindex="-1" aria-labelledby="createFeatureModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
{/if}
			<form method="post" action="{$adminUrl}module-product-features{if $editGroup}?edit={$editGroup.id}{if $searchQuery !== ''}&amp;q={$searchQuery|escape:'url'}{/if}{elseif $searchQuery !== ''}?q={$searchQuery|escape:'url'}{/if}">
				<input type="hidden" name="token" value="{$adminToken|escape}">
				<input type="hidden" name="id_group" value="{if $editGroup}{$editGroup.id}{else}0{/if}">
				{if $editGroup}
				<h2 class="h6 mb-3">{'Edit'|adminT}</h2>
				{else}
				<div class="modal-header">
					<h5 class="modal-title" id="createFeatureModalLabel">{'Add New'|adminT}</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
				</div>
				{/if}
				<div{if !$editGroup} class="modal-body"{/if}>
					{foreach $featureLangs as $lang}
					<div class="mb-3">
						<label class="form-label" for="featureName-{$lang.code|escape}">{'Feature title'|adminT} ({$lang.label|escape})</label>
						<input class="form-control" id="featureName-{$lang.code|escape}" name="group_name[{$lang.code|escape}]" value="{if $editGroup}{$editGroup.names[$lang.code]|default:''|escape}{/if}" placeholder="RAM">
					</div>
					{/foreach}
					<label class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="filterable" value="1"{if !$editGroup || $editGroup.filterable} checked{/if}>
						<span class="form-check-label">{'Show in filters'|adminT}</span>
					</label>
				</div>
				<div class="{if $editGroup}mt-3 d-flex gap-2{else}modal-footer{/if}">
					{if $editGroup}
					<a class="btn btn-sm btn-outline-secondary" href="{$adminUrl}module-product-features{if $searchQuery !== ''}?q={$searchQuery|escape:'url'}{/if}">{'Cancel'|adminT}</a>
					{else}
					<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
					{/if}
					<button type="submit" class="btn btn-sm btn-primary" name="saveFeatureGroup" value="1">{'Save'|adminT}</button>
				</div>
			</form>
{if !$editGroup}
		</div>
	</div>
{/if}
</div>
