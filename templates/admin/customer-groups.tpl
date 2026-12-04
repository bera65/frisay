<div class="customer-filter-bar admin-panel">
	<form method="get" action="{$adminUrl}customer-groups" class="customer-filter-form">
		<label class="customer-filter-search" for="group_q"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg><input type="search" id="group_q" name="q" placeholder="{'Group'|adminT}" value="{$searchQuery|escape}" aria-label="{'Group'|adminT}"></label>
		<button type="submit" class="btn customer-filter-submit">{'Search'|adminT}</button>
		{if $searchQuery !== ''}<a href="{$adminUrl}customer-groups" class="btn btn-secondary customer-filter-add">{'Reset'|adminT}</a>{/if}
		<span class="customer-filter-spacer"></span>
		<a href="{$adminUrl}customers" class="btn btn-secondary customer-filter-add">{'Back to customers'|adminT}</a>
		<button type="button" class="btn btn-dark customer-filter-add" data-bs-toggle="modal" data-bs-target="#createGroupModal">{'Add group'|adminT}</button>
	</form>
</div>

{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
			</div>
			<div class="toast-body p-0">
				<div class="toast-message">{$flash|escape}</div>
			</div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}

<div class="admin-panel p-0">
	<div class="table-responsive">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th>{'Group'|adminT}</th>
					<th>{'Discount %'|adminT}</th>
					<th>{'Customers'|adminT}</th>
					<th>{'Status'|adminT}</th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				{foreach $groups as $group}
				<tr>
					<td>
						{$group.name|escape}
						{if $group.is_default}<span class="badge bg-primary ms-1">{'Default'|adminT}</span>{/if}
					</td>
					<td>{$group.discount_percent|escape}%</td>
					<td>{$group.member_count}</td>
					<td>{if $group.active}{'Active'|adminT}{else}<span class="text-danger">{'Inactive'|adminT}</span>{/if}</td>
					<td class="text-end text-nowrap">
						<button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#editGroupModal{$group.id_group}">{'Edit'|adminT}</button>
						{if !$group.is_default}
						<form method="post" class="d-inline" data-confirm-title="{'Delete'|adminT}" data-confirm-message="{'Delete this group? Customers will move to the default group.'|adminT}">
							<input type="hidden" name="groupAction" value="1">
							<input type="hidden" name="action" value="delete">
							<input type="hidden" name="id_group" value="{$group.id_group}">
							<input type="hidden" name="token" value="{$adminToken}">
							<button type="submit" class="btn btn-sm btn-outline-danger">{'Delete'|adminT}</button>
						</form>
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

<p class="text-muted small mt-3">{'Group discount applies as a percentage off the catalog price for all products when the customer is logged in.'|adminT}</p>

<div class="modal fade" id="createGroupModal" tabindex="-1" aria-labelledby="createGroupModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<form method="post">
				<input type="hidden" name="groupAction" value="1">
				<input type="hidden" name="action" value="add">
				<input type="hidden" name="token" value="{$adminToken}">
				<div class="modal-header">
					<h5 class="modal-title" id="createGroupModalLabel">{'Add group'|adminT}</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
				</div>
				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label" for="groupAddName">{'Name'|adminT}</label>
						<input type="text" name="name" id="groupAddName" class="form-control" placeholder="Bayi" maxlength="64" required>
					</div>
					<div class="mb-3">
						<label class="form-label" for="groupAddDiscount">{'Discount %'|adminT}</label>
						<input type="text" name="discount_percent" id="groupAddDiscount" class="form-control" placeholder="15" required>
					</div>
					<div class="form-check form-switch mb-3">
						<input class="form-check-input" type="checkbox" name="active" id="groupAddActive" value="1" checked>
						<label class="form-check-label" for="groupAddActive">{'Active'|adminT}</label>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
					<button type="submit" class="btn btn-primary btn-sm">{'Add group'|adminT}</button>
				</div>
			</form>
		</div>
	</div>
</div>

{foreach $groups as $group}
<div class="modal fade" id="editGroupModal{$group.id_group}" tabindex="-1" aria-labelledby="editGroupModalLabel{$group.id_group}" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<form method="post">
				<input type="hidden" name="groupAction" value="1">
				<input type="hidden" name="action" value="update">
				<input type="hidden" name="id_group" value="{$group.id_group}">
				<input type="hidden" name="token" value="{$adminToken}">
				<div class="modal-header">
					<h5 class="modal-title" id="editGroupModalLabel{$group.id_group}">{'Edit'|adminT}</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
				</div>
				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label" for="groupEditName{$group.id_group}">{'Name'|adminT}</label>
						<input type="text" name="name" id="groupEditName{$group.id_group}" class="form-control" value="{$group.name|escape}" maxlength="64" required>
					</div>
					<div class="mb-3">
						<label class="form-label" for="groupEditDiscount{$group.id_group}">{'Discount %'|adminT}</label>
						<input type="text" name="discount_percent" id="groupEditDiscount{$group.id_group}" class="form-control" value="{$group.discount_percent|escape}"{if $group.is_default} readonly{/if} required>
					</div>
					<div class="form-check form-switch mb-3">
						<input class="form-check-input" type="checkbox" name="active" id="groupEditActive{$group.id_group}" value="1"{if $group.active} checked{/if}{if $group.is_default} disabled{/if}>
						<label class="form-check-label" for="groupEditActive{$group.id_group}">{'Active'|adminT}</label>
					</div>
					{if $group.is_default}<input type="hidden" name="active" value="1">{/if}
				</div>
				<div class="modal-footer">
					{if !$group.is_default}
					<button type="submit" form="setDefaultGroup{$group.id_group}" class="btn btn-outline-primary btn-sm me-auto">{'Set as default'|adminT}</button>
					{/if}
					<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
					<button type="submit" class="btn btn-primary btn-sm">{'Save'|adminT}</button>
				</div>
			</form>
			{if !$group.is_default}
			<form method="post" id="setDefaultGroup{$group.id_group}">
				<input type="hidden" name="groupAction" value="1">
				<input type="hidden" name="action" value="default">
				<input type="hidden" name="id_group" value="{$group.id_group}">
				<input type="hidden" name="token" value="{$adminToken}">
			</form>
			{/if}
		</div>
	</div>
</div>
{/foreach}
