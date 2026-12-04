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

<div class="admin-panel adm-entity-toolbar mb-3">
	<button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#currencyAddPanel" aria-expanded="{if $currencyAddOpen}true{else}false{/if}" aria-controls="currencyAddPanel">{'Add currency'|adminT}</button>
</div>

<div id="currencyAddPanel" class="collapse{if $currencyAddOpen} show{/if}">
	<div class="admin-panel mb-3">
		<h2 class="h6 mb-3">{'Add currency'|adminT}</h2>
		<form method="post" class="row g-3 align-items-end">
			<input type="hidden" name="currencyAction" value="1">
			<input type="hidden" name="action" value="add">
			<input type="hidden" name="token" value="{$adminToken|escape}">
			<div class="col-sm-3">
				<label for="currencyNewCode" class="form-label">{'ISO code'|adminT}</label>
				<input id="currencyNewCode" type="text" name="code" class="form-control" value="{$currencyDraft.code|escape}" placeholder="GBP" maxlength="3" pattern="[A-Za-z]{ldelim}3{rdelim}" required>
			</div>
			<div class="col-sm-4">
				<label for="currencyNewLabel" class="form-label">{'Display name'|adminT}</label>
				<input id="currencyNewLabel" type="text" name="label" class="form-control" value="{$currencyDraft.label|escape}" maxlength="64">
			</div>
			<div class="col-sm-2">
				<label for="currencyNewSymbol" class="form-label">{'Symbol'|adminT}</label>
				<input id="currencyNewSymbol" type="text" name="symbol" class="form-control" value="{$currencyDraft.symbol|escape}" maxlength="8">
			</div>
			<div class="col-sm-auto"><button type="submit" class="btn btn-primary">{'Save'|adminT}</button></div>
		</form>
		<p class="text-muted small mb-0 mt-3">{'A new currency is added to the list; prices do not change until you set it as the store currency.'|adminT}</p>
	</div>
</div>

<div class="admin-panel p-0 mb-3">
	<form method="get" action="{$adminUrl}currencies" class="adm-quick-filter">
		<input type="search" name="q" value="{$currencySearch|escape}" placeholder="{'Search currencies by code, name or symbol'|adminT}" aria-label="{'Search currencies by code, name or symbol'|adminT}">
		<select name="scope" aria-label="{'Currency type'|adminT}">
			<option value="all"{if $currencyFilter == 'all'} selected{/if}>{'All currencies'|adminT}</option>
			<option value="store"{if $currencyFilter == 'store'} selected{/if}>{'Store currency'|adminT}</option>
			<option value="other"{if $currencyFilter == 'other'} selected{/if}>{'Other currencies'|adminT}</option>
		</select>
		<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
		<a href="{$adminUrl}currencies" class="btn btn-outline-secondary">{'Clear'|adminT}</a>
	</form>
</div>

<div class="admin-panel mb-3">
	<h2 class="h6 mb-1">{'Defined currencies'|adminT}</h2>
	<p class="text-muted small mb-3">{'After changing the active currency, update product prices for the new currency.'|adminT}</p>
	<div class="table-responsive">
		<table class="table align-middle mb-0">
			<thead><tr>
				<th scope="col">{'Code'|adminT}</th>
				<th scope="col">{'Name / Symbol'|adminT}</th>
				<th scope="col" class="text-nowrap">{'Exchange rate (TRY)'|adminT}</th>
				<th scope="col" class="text-end">{'Actions'|adminT}</th>
			</tr></thead>
			<tbody>
			{foreach $shopCurrencies as $currency}
			<tr>
				<td class="text-nowrap">
					<strong>{$currency.code|upper|escape}</strong>
					{if $currency.is_active}<span class="badge rounded-pill text-bg-primary ms-1">{'Store currency'|adminT}</span>{/if}
				</td>
				<td>
					<form method="post" class="d-flex flex-wrap gap-2 align-items-center">
						<input type="hidden" name="currencyAction" value="1">
						<input type="hidden" name="action" value="update">
						<input type="hidden" name="code" value="{$currency.code|escape}">
						<input type="hidden" name="token" value="{$adminToken|escape}">
						<input type="text" name="label" class="form-control form-control-sm w-auto" value="{$currency.label|escape}" maxlength="64" aria-label="{'Name'|adminT}">
						<input type="text" name="symbol" class="form-control form-control-sm w-auto" size="5" value="{$currency.symbol|escape}" maxlength="8" aria-label="{'Symbol'|adminT}">
						<button type="submit" class="btn btn-sm btn-outline-dark">{'Save'|adminT}</button>
					</form>
				</td>
				<td class="text-nowrap">{if $currency.rate > 0}{$currency.rate|string_format:'%.4f'} ₺{else}<span class="text-muted">{'Rate unavailable'|adminT}</span>{/if}</td>
				<td class="text-end">
					{if !$currency.is_active}
					<div class="d-flex flex-wrap justify-content-end gap-2">
						<form method="post">
							<input type="hidden" name="currencyAction" value="1">
							<input type="hidden" name="action" value="active">
							<input type="hidden" name="code" value="{$currency.code|escape}">
							<input type="hidden" name="token" value="{$adminToken|escape}">
							<button type="submit" class="btn btn-sm btn-outline-primary">{'Set as store currency'|adminT}</button>
						</form>
						<form method="post" data-confirm-title="{'Delete'|adminT}" data-confirm-message="{'Remove this currency from the list?'|adminT}">
							<input type="hidden" name="currencyAction" value="1">
							<input type="hidden" name="action" value="remove">
							<input type="hidden" name="code" value="{$currency.code|escape}">
							<input type="hidden" name="token" value="{$adminToken|escape}">
							<button type="submit" class="btn btn-sm btn-outline-danger">{'Delete'|adminT}</button>
						</form>
					</div>
					{/if}
				</td>
			</tr>
			{foreachelse}
			<tr><td colspan="4" class="text-muted py-3">{'No records found.'|adminT}</td></tr>
			{/foreach}
			</tbody>
		</table>
	</div>
</div>
<a href="{$adminUrl}settings" class="settings-back-link">{'← Back to settings'|adminT}</a>
