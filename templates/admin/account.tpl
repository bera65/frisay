{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-body p-0"><div class="toast-message">{$flash|escape}</div></div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}
{if $demoMode}<div class="alert alert-warning mb-3"><strong>{'Demo mode'|adminT}</strong> {'Demo mode: some edits are not allowed'|adminT}</div>{/if}

{if $accountNew || $editAdmin}
<div class="admin-panel p-3">
	<div class="d-flex justify-content-between align-items-center mb-3">
		<h2 class="h6 mb-0">{if $accountNew}Yeni admin ekle{else}Admini düzenle{/if}</h2>
		<a href="{$adminUrl}account">Listeye dön</a>
	</div>
	<form method="post" action="{$adminUrl}account">
		<input type="hidden" name="saveAccount" value="1">
		<input type="hidden" name="token" value="{$adminToken|escape}">
		<input type="hidden" name="id_admin" value="{if $editAdmin}{$editAdmin.id_admin}{else}0{/if}">
		<div class="row g-3">
			<div class="col-md-6">
				<label class="form-label">Ad soyad</label>
				<input class="form-control" name="full_name" required maxlength="128" value="{if $editAdmin}{$editAdmin.full_name|escape}{/if}"{if $demoMode} disabled{/if}>
			</div>
			<div class="col-md-6">
				<label class="form-label">E-posta</label>
				<input class="form-control" type="email" name="email" required maxlength="128" value="{if $editAdmin}{$editAdmin.email|escape}{/if}"{if $demoMode} disabled{/if}>
			</div>
		</div>
		<h3 class="h6 mt-4 mb-3">{if $editAdmin && $editAdmin.is_self}Şifreyi değiştir{else}Şifre ver{/if}</h3>
		<p class="text-muted small">{if $accountNew}Bu hesap için bir şifre belirleyin.{else}Boş bırakırsanız şifre değişmez.{/if}</p>
		<div class="row g-3">
			{if $editAdmin && $editAdmin.is_self}
			<div class="col-md-4">
				<label class="form-label">Mevcut şifre</label>
				<input class="form-control" type="password" name="current_password" autocomplete="current-password"{if $demoMode} disabled{/if}>
			</div>
			{/if}
			<div class="col-md-4">
				<label class="form-label">Yeni şifre</label>
				<input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password"{if $accountNew} required{/if}{if $demoMode} disabled{/if}>
			</div>
			<div class="col-md-4">
				<label class="form-label">Yeni şifreyi doğrula</label>
				<input class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password"{if $accountNew} required{/if}{if $demoMode} disabled{/if}>
			</div>
		</div>
		<button type="submit" class="btn btn-primary mt-3"{if $demoMode} disabled{/if}>Kaydet</button>
	</form>
</div>
{else}
<div class="admin-panel p-0">
	<form method="get" action="{$adminUrl}account" class="adm-products-quick adm-products-quick--compact">
		<input type="search" name="q" value="{$adminSearch|escape}" placeholder="Admin adı veya e-posta" aria-label="Admin adı veya e-posta">
		<select name="active" aria-label="{'Status'|adminT}">
			<option value="-1"{if $adminStatusFilter == -1} selected{/if}>{'Status'|adminT}</option>
			<option value="1"{if $adminStatusFilter == 1} selected{/if}>{'Active'|adminT}</option>
			<option value="0"{if $adminStatusFilter == 0} selected{/if}>{'Inactive'|adminT}</option>
		</select>
		<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
		{if !$demoMode}<a href="{$adminUrl}account?new=1" class="btn btn-primary">Yeni admin</a>{/if}
	</form>
	<div class="table-responsive adm-table-overflow">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th>Admin</th>
					<th>E-posta</th>
					<th>{'Status'|adminT}</th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				{if $adminList|@count}
				{foreach $adminList as $adminRow}
				<tr>
					<td>{$adminRow.full_name|escape}{if $adminRow.is_self} <span class="badge bg-primary-subtle text-primary">Siz</span>{/if}</td>
					<td class="text-muted">{$adminRow.email|escape}</td>
					<td>
						<form method="post" class="adm-status-switch mb-0">
							<input type="hidden" name="token" value="{$adminToken|escape}">
							<input type="hidden" name="id_admin" value="{$adminRow.id_admin}">
							<input type="hidden" name="activate" value="{if $adminRow.active}0{else}1{/if}">
							<input type="hidden" name="toggleAdmin" value="1">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input" type="checkbox" role="switch"{if $adminRow.active} checked{/if}{if $demoMode || $adminRow.is_self} disabled{else} onchange="this.form.submit()"{/if} title="{if $adminRow.active}{'Active'|adminT}{else}{'Inactive'|adminT}{/if}" aria-label="{if $adminRow.active}{'Active'|adminT}{else}{'Inactive'|adminT}{/if}">
							</div>
						</form>
					</td>
					<td class="text-end text-nowrap adm-actions-cell">
						{if !$demoMode}
						<div class="adm-row-actions">
							<a href="{$adminUrl}account?id={$adminRow.id_admin}" class="adm-icon-btn" title="{'Edit'|adminT}" aria-label="{'Edit'|adminT}">
								<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/></svg>
							</a>
							{if !$adminRow.is_self}
							<div class="dropdown">
								<button type="button" class="adm-icon-btn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="{'More actions'|adminT}" aria-label="{'More actions'|adminT}">
									<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
								</button>
								<ul class="dropdown-menu dropdown-menu-end">
									<li>
										<form method="post" class="m-0">
											<input type="hidden" name="deleteAdmin" value="1">
											<input type="hidden" name="token" value="{$adminToken|escape}">
											<input type="hidden" name="id_admin" value="{$adminRow.id_admin}">
											<button type="submit" class="dropdown-item text-danger js-admin-confirm" data-confirm-title="Admini sil" data-confirm-message="Bu admin hesabını silmek istediğinizden emin misiniz?">{'Delete'|adminT}</button>
										</form>
									</li>
								</ul>
							</div>
							{/if}
						</div>
						{/if}
					</td>
				</tr>
				{/foreach}
				{else}
				<tr><td colspan="4" class="text-muted">{'No records found.'|adminT}</td></tr>
				{/if}
			</tbody>
		</table>
	</div>
</div>
{/if}
