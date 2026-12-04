{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-body p-0"><div class="toast-message">{$flash|escape}</div></div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}

{if $editCargo || $cargoNew}
<div class="admin-panel p-3" id="cargoFormPanel">
	<div class="d-flex justify-content-between align-items-center mb-3">
		<h2 class="h6 mb-0">{if $editCargo}{'Edit carrier'|adminT}{else}{'Add new carrier'|adminT}{/if}</h2>
		<a href="{$adminUrl}cargos">{'Back to carriers'|adminT}</a>
	</div>
	<form method="post" id="cargoForm" action="{$adminUrl}cargos{if $cargoNew}?new=1{elseif $editCargo}?edit={$editCargo.id_cargo}{/if}" enctype="multipart/form-data">
		<input type="hidden" name="saveCargo" value="1">
		<input type="hidden" name="token" value="{$adminToken}">
		{if $editCargo}
		<input type="hidden" name="id_cargo" value="{$editCargo.id_cargo}">
		{/if}

		<div class="mb-3">
			<label class="form-label">{'Carrier company'|adminT}</label>
			<input type="text" name="name" class="form-control" required maxlength="128"
				value="{$editCargo.name|default:''|escape}" placeholder="{'e.g. PTT Cargo'|adminT}">
		</div>

		<div class="mb-3">
			<label class="form-label">{'Carrier logo'|adminT}</label>
			{if $editCargo && $editCargo.logo_url|default:'' != ''}
			<div class="d-flex align-items-center gap-3 mb-2">
				<img src="{$editCargo.logo_url|escape}" alt="{$editCargo.name|escape}" class="border rounded bg-white p-1" style="max-height:48px;max-width:120px;object-fit:contain;">
				<div class="form-check mb-0">
					<input class="form-check-input" type="checkbox" name="remove_logo" id="cargoRemoveLogo" value="1">
					<label class="form-check-label" for="cargoRemoveLogo">{'Remove logo'|adminT}</label>
				</div>
			</div>
			{/if}
			<input type="file" name="logo" id="cargoLogo" class="form-control" accept="image/png,image/jpeg,image/webp">
			<div class="form-text">{'Saved as img/cargos/ID.png — shown on orders'|adminT}</div>
		</div>

		<div class="mb-3">
			<label class="form-label">{'Tracking link (prefix)'|adminT}</label>
			<input type="text" name="tracking_url" class="form-control"
				value="{$editCargo.tracking_url|default:''|escape}"
				placeholder="https://gonderitakip.ptt.gov.tr/track?code=">
			<div class="form-text">{'The tracking number is appended to the <strong>end</strong> of this URL. You may use <code>{ldelim}code{rdelim}</code>.'|adminT}</div>
		</div>

		<div class="mb-3">
			<label class="form-label">{'Service cities'|adminT}</label>
			<input type="text" name="cities" class="form-control" value="{$editCargo.cities|default:''|escape}" placeholder="{'Leave empty for nationwide service. E.g. Istanbul, Ankara'|adminT}">
			<div class="form-text">{'This list applies to every price and desi range for this carrier.'|adminT}</div>
		</div>

		<div class="row g-2 mb-3">
			<div class="col-md-3">
				<label class="form-label">{'Sort order'|adminT}</label>
				<input type="number" name="position" class="form-control" value="{$editCargo.position|default:0}">
			</div>
			<div class="col-md-6 d-flex align-items-end gap-3 pb-1">
				<div class="form-check">
					<input class="form-check-input" type="checkbox" name="active" id="cargoActive" value="1"
						{if !$editCargo || $editCargo.active}checked{/if}>
					<label class="form-check-label" for="cargoActive">{'Active'|adminT}</label>
				</div>
				<div class="form-check">
					<input class="form-check-input" type="checkbox" name="is_default" id="cargoDefault" value="1"
						{if $editCargo && $editCargo.is_default}checked{/if}>
					<label class="form-check-label" for="cargoDefault">{'Default'|adminT}</label>
				</div>
			</div>
		</div>

		<label class="form-label">{'Shipping rules'|adminT}</label>
		<p class="small text-muted mb-2">{'An empty maximum has no upper limit. The calculation method applies to all ranges.'|adminT}</p>

		<div id="cargoRates" class="vstack gap-2 mb-2">
			{if $editCargo && $editCargo.rates}
				{foreach $editCargo.rates as $rate}
				<div class="row g-2 align-items-end cargo-rate-row">
					<div class="col-md-3"><label class="form-label small mb-0">{'Calculation method'|adminT}</label><select name="rate_type[]" class="form-select form-select-sm cargo-rate-type"><option value="amount"{if $rate.rate_type != 'desi'} selected{/if}>{'Cart total'|adminT}</option><option value="desi"{if $rate.rate_type == 'desi'} selected{/if}>{'Total desi'|adminT}</option></select></div>
					<div class="col-md-2 cargo-rate-amount"><label class="form-label small mb-0">{'Minimum (currency)'|adminT}</label><input type="text" name="rate_min[]" class="form-control form-control-sm" value="{$rate.min_amount|escape}"></div>
					<div class="col-md-2 cargo-rate-amount"><label class="form-label small mb-0">{'Maximum (currency)'|adminT}</label><input type="text" name="rate_max[]" class="form-control form-control-sm" value="{if $rate.max_amount > 0}{$rate.max_amount|escape}{/if}" placeholder="{'empty = +∞'|adminT}"></div>
					<div class="col-md-2 cargo-rate-desi"><label class="form-label small mb-0">{'Minimum desi'|adminT}</label><input type="text" name="rate_min_desi[]" class="form-control form-control-sm" value="{if $rate.min_desi > 0}{$rate.min_desi|escape}{/if}"></div>
					<div class="col-md-2 cargo-rate-desi"><label class="form-label small mb-0">{'Maximum desi'|adminT}</label><input type="text" name="rate_max_desi[]" class="form-control form-control-sm" value="{if $rate.max_desi > 0}{$rate.max_desi|escape}{/if}" placeholder="{'empty = +∞'|adminT}"></div>
					<div class="col-md-2"><label class="form-label small mb-0">{'Fee (₺)'|adminT}</label><input type="text" name="rate_fee[]" class="form-control form-control-sm" value="{$rate.fee|escape}"></div>
					<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger cargo-rate-remove" title="{'Delete'|adminT}">&times;</button></div>
				</div>
				{/foreach}
			{else}
				<div class="row g-2 align-items-end cargo-rate-row">
					<div class="col-md-2"><label class="form-label small mb-0">Min (₺)</label><input type="text" name="rate_min[]" class="form-control form-control-sm" value="0"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Max (₺)</label><input type="text" name="rate_max[]" class="form-control form-control-sm" value="1500" placeholder="{'empty = +∞'|adminT}"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Min desi</label><input type="text" name="rate_min_desi[]" class="form-control form-control-sm"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Max desi</label><input type="text" name="rate_max_desi[]" class="form-control form-control-sm"></div>
					<div class="col-md-1"><label class="form-label small mb-0">{'Fee (₺)'|adminT}</label><input type="text" name="rate_fee[]" class="form-control form-control-sm" value="80"></div>
					<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger cargo-rate-remove" title="{'Delete'|adminT}">&times;</button></div>
				</div>
				<div class="row g-2 align-items-end cargo-rate-row">
					<div class="col-md-2"><label class="form-label small mb-0">Min (₺)</label><input type="text" name="rate_min[]" class="form-control form-control-sm" value="1500"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Max (₺)</label><input type="text" name="rate_max[]" class="form-control form-control-sm" value="2000" placeholder="{'empty = +∞'|adminT}"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Min desi</label><input type="text" name="rate_min_desi[]" class="form-control form-control-sm"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Max desi</label><input type="text" name="rate_max_desi[]" class="form-control form-control-sm"></div>
					<div class="col-md-1"><label class="form-label small mb-0">{'Fee (₺)'|adminT}</label><input type="text" name="rate_fee[]" class="form-control form-control-sm" value="100"></div>
					<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger cargo-rate-remove" title="{'Delete'|adminT}">&times;</button></div>
				</div>
				<div class="row g-2 align-items-end cargo-rate-row">
					<div class="col-md-2"><label class="form-label small mb-0">Min (₺)</label><input type="text" name="rate_min[]" class="form-control form-control-sm" value="2000"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Max (₺)</label><input type="text" name="rate_max[]" class="form-control form-control-sm" value="" placeholder="{'empty = +∞'|adminT}"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Min desi</label><input type="text" name="rate_min_desi[]" class="form-control form-control-sm"></div>
					<div class="col-md-2"><label class="form-label small mb-0">Max desi</label><input type="text" name="rate_max_desi[]" class="form-control form-control-sm"></div>
					<div class="col-md-1"><label class="form-label small mb-0">{'Fee (₺)'|adminT}</label><input type="text" name="rate_fee[]" class="form-control form-control-sm" value="0"></div>
					<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger cargo-rate-remove" title="{'Delete'|adminT}">&times;</button></div>
				</div>
			{/if}
		</div>

		<button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="cargoRateAdd" data-empty-max-ph="{'empty = +∞'|adminT|escape}" data-label-calculation="{'Calculation method'|adminT|escape}" data-label-cart-total="{'Cart total'|adminT|escape}" data-label-total-desi="{'Total desi'|adminT|escape}" data-label-minimum="{'Minimum (currency)'|adminT|escape}" data-label-maximum="{'Maximum (currency)'|adminT|escape}" data-label-minimum-desi="{'Minimum desi'|adminT|escape}" data-label-maximum-desi="{'Maximum desi'|adminT|escape}">{'+ Add range'|adminT}</button>
		<button type="submit" class="btn btn-dark d-block">{if $editCargo}{'Update'|adminT}{else}{'Save'|adminT}{/if}</button>
	</form>
</div>
<div class="alert alert-light border small mt-3 mb-0">
	{'Shipping fees are calculated only from carriers and ranges here. Customer selects carrier at checkout.'|adminT}
</div>
{literal}
<script>
(function () {
	var wrap = document.getElementById('cargoRates');
	var addBtn = document.getElementById('cargoRateAdd');
	if (!wrap || !addBtn) return;
	var emptyMaxPh = addBtn.getAttribute('data-empty-max-ph') || '';
	var labelCalculation = addBtn.getAttribute('data-label-calculation') || '';
	var labelCartTotal = addBtn.getAttribute('data-label-cart-total') || '';
	var labelTotalDesi = addBtn.getAttribute('data-label-total-desi') || '';
	var labelMinimum = addBtn.getAttribute('data-label-minimum') || '';
	var labelMaximum = addBtn.getAttribute('data-label-maximum') || '';
	var labelMinimumDesi = addBtn.getAttribute('data-label-minimum-desi') || '';
	var labelMaximumDesi = addBtn.getAttribute('data-label-maximum-desi') || '';
	function syncRateRow(row) {
		var type = row.querySelector('.cargo-rate-type');
		if (!type) return;
		row.querySelectorAll('.cargo-rate-amount').forEach(function (field) { field.classList.toggle('d-none', type.value !== 'amount'); });
		row.querySelectorAll('.cargo-rate-desi').forEach(function (field) { field.classList.toggle('d-none', type.value !== 'desi'); });
	}
	function setAllRateTypes(value) {
		wrap.querySelectorAll('.cargo-rate-type').forEach(function (type) {
			type.value = value;
			syncRateRow(type.closest('.cargo-rate-row'));
		});
	}
	function decorateRateRow(row) {
		if (!row.querySelector('.cargo-rate-type')) {
			var amount = row.querySelector('[name="rate_min[]"]');
			var select = document.createElement('div');
			select.className = 'col-md-3';
			select.innerHTML = '<label class="form-label small mb-0">' + labelCalculation + '</label><select name="rate_type[]" class="form-select form-select-sm cargo-rate-type"><option value="amount">' + labelCartTotal + '</option><option value="desi">' + labelTotalDesi + '</option></select>';
			amount.closest('[class*="col-"]').before(select);
		}
		['rate_min[]', 'rate_max[]'].forEach(function (name) { var input = row.querySelector('[name="' + name + '"]'); if (input) input.closest('[class*="col-"]').classList.add('cargo-rate-amount'); });
		['rate_min_desi[]', 'rate_max_desi[]'].forEach(function (name) { var input = row.querySelector('[name="' + name + '"]'); if (input) input.closest('[class*="col-"]').classList.add('cargo-rate-desi'); });
		var fee = row.querySelector('[name="rate_fee[]"]');
		if (fee) fee.closest('[class*="col-"]').className = 'col-md-2';
		var remove = row.querySelector('.cargo-rate-remove');
		if (remove) remove.closest('[class*="col-"]').className = 'col-md-1';
		var type = row.querySelector('.cargo-rate-type');
		type.addEventListener('change', function () { setAllRateTypes(type.value); });
		syncRateRow(row);
	}
	function bindRemove(btn) {
		btn.addEventListener('click', function () {
			var rows = wrap.querySelectorAll('.cargo-rate-row');
			if (rows.length <= 1) {
				rows[0].querySelectorAll('input').forEach(function (i) { i.value = ''; });
				return;
			}
			btn.closest('.cargo-rate-row').remove();
		});
	}
	wrap.querySelectorAll('.cargo-rate-row').forEach(decorateRateRow);
	wrap.querySelectorAll('.cargo-rate-remove').forEach(bindRemove);
	addBtn.addEventListener('click', function () {
		var row = document.createElement('div');
		row.className = 'row g-2 align-items-end cargo-rate-row';
		row.innerHTML =
			'<div class="col-md-3"><label class="form-label small mb-0">' + labelCalculation + '</label><select name="rate_type[]" class="form-select form-select-sm cargo-rate-type"><option value="amount">' + labelCartTotal + '</option><option value="desi">' + labelTotalDesi + '</option></select></div>' +
			'<div class="col-md-2 cargo-rate-amount"><label class="form-label small mb-0">' + labelMinimum + '</label><input type="text" name="rate_min[]" class="form-control form-control-sm" value=""></div>' +
			'<div class="col-md-2 cargo-rate-amount"><label class="form-label small mb-0">' + labelMaximum + '</label><input type="text" name="rate_max[]" class="form-control form-control-sm" value="" placeholder="' + emptyMaxPh.replace(/"/g, '&quot;') + '"></div>' +
			'<div class="col-md-2 cargo-rate-desi"><label class="form-label small mb-0">' + labelMinimumDesi + '</label><input type="text" name="rate_min_desi[]" class="form-control form-control-sm" value=""></div>' +
			'<div class="col-md-2 cargo-rate-desi"><label class="form-label small mb-0">' + labelMaximumDesi + '</label><input type="text" name="rate_max_desi[]" class="form-control form-control-sm" value="" placeholder="' + emptyMaxPh.replace(/"/g, '&quot;') + '"></div>' +
			'<div class="col-md-2"><label class="form-label small mb-0">Fee</label><input type="text" name="rate_fee[]" class="form-control form-control-sm" value=""></div>' +
			'<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger cargo-rate-remove" title="Delete">&times;</button></div>';
		wrap.appendChild(row);
		decorateRateRow(row);
		var firstType = wrap.querySelector('.cargo-rate-type');
		if (firstType) setAllRateTypes(firstType.value);
		bindRemove(row.querySelector('.cargo-rate-remove'));
	});
})();
</script>
{/literal}
{else}
<div class="admin-panel p-0">
	<form method="get" action="{$adminUrl}cargos" class="adm-products-quick adm-products-quick--compact">
		<input type="search" name="q" value="{$cargoSearch|escape}" placeholder="{'Carrier company'|adminT}" aria-label="{'Carrier company'|adminT}">
		<select name="active" aria-label="{'Status'|adminT}">
			<option value="-1"{if $cargoStatusFilter == -1} selected{/if}>{'Status'|adminT}</option>
			<option value="1"{if $cargoStatusFilter == 1} selected{/if}>{'Active'|adminT}</option>
			<option value="0"{if $cargoStatusFilter == 0} selected{/if}>{'Inactive'|adminT}</option>
		</select>
		<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
		<a href="{$adminUrl}cargos?new=1" class="btn btn-primary">{'Add new carrier'|adminT}</a>
	</form>
	<div class="table-responsive adm-table-overflow">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th></th>
					<th>{'Carrier company'|adminT}</th>
					<th>{'Ranges'|adminT}</th>
					<th>{'Status'|adminT}</th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				{if $cargos}
				{foreach $cargos as $cargo}
				<tr>
					<td style="width:64px">
						{if $cargo.logo_url|default:'' != ''}
						<img src="{$cargo.logo_url|escape}" alt="" width="48" height="32" style="object-fit:contain">
						{/if}
					</td>
					<td>
						{$cargo.name|escape}
						{if $cargo.is_default}<span class="badge text-bg-primary">{'Default'|adminT}</span>{/if}
					</td>
					<td class="text-muted">{$cargo.rates|@count}</td>
					<td>
						<form method="post" class="adm-status-switch mb-0">
							<input type="hidden" name="toggleCargo" value="1">
							<input type="hidden" name="token" value="{$adminToken|escape}">
							<input type="hidden" name="id_cargo" value="{$cargo.id_cargo}">
							<input type="hidden" name="activate" value="{if $cargo.active}0{else}1{/if}">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input" type="checkbox" role="switch"{if $cargo.active} checked{/if} onchange="this.form.submit()" title="{if $cargo.active}{'Active'|adminT}{else}{'Inactive'|adminT}{/if}" aria-label="{if $cargo.active}{'Active'|adminT}{else}{'Inactive'|adminT}{/if}">
							</div>
						</form>
					</td>
					<td class="text-end text-nowrap adm-actions-cell">
						<div class="adm-row-actions">
							<a href="{$adminUrl}cargos?edit={$cargo.id_cargo}" class="adm-icon-btn" title="{'Edit'|adminT}" aria-label="{'Edit'|adminT}">
								<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/></svg>
							</a>
							<div class="dropdown">
								<button type="button" class="adm-icon-btn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="{'More actions'|adminT}" aria-label="{'More actions'|adminT}">
									<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
								</button>
								<ul class="dropdown-menu dropdown-menu-end">
									{if !$cargo.is_default && $cargo.active}
									<li>
										<form method="post" class="m-0">
											<input type="hidden" name="setDefaultCargo" value="1">
											<input type="hidden" name="token" value="{$adminToken|escape}">
											<input type="hidden" name="id_cargo" value="{$cargo.id_cargo}">
											<button type="submit" class="dropdown-item">{'Set as default'|adminT}</button>
										</form>
									</li>
									<li><hr class="dropdown-divider"></li>
									{/if}
									<li>
										<form method="post" class="m-0">
											<input type="hidden" name="deleteCargo" value="1">
											<input type="hidden" name="token" value="{$adminToken|escape}">
											<input type="hidden" name="id_cargo" value="{$cargo.id_cargo}">
											<button type="submit" class="dropdown-item text-danger js-admin-confirm" data-confirm-title="{'Delete'|adminT}" data-confirm-message="{'Delete this carrier?'|adminT}">{'Delete'|adminT}</button>
										</form>
									</li>
								</ul>
							</div>
						</div>
					</td>
				</tr>
				{/foreach}
				{else}
				<tr><td colspan="5" class="text-muted">{'No records found.'|adminT}</td></tr>
				{/if}
			</tbody>
		</table>
	</div>
</div>
{/if}
