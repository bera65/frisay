
{if $flash}
    <div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
        <div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
            <div class="toast-icon">
                <i data-lucide="check"></i>
            </div>
            <div class="toast-body p-0">
                <div class="toast-message">{$flash|escape}</div>
            </div>
            <button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
    </div>
{/if}

{if $demoMode}
    <div class="alert alert-warning mb-4" role="alert">
        <strong>{'Demo mode'|adminT}</strong>
        {'Demo mode: module upload is not allowed'|adminT}
    </div>
{/if}

{* Toolbar *}

<div class="module-toolbar mb-4">

    <div class="module-search">
        <i data-lucide="search"></i>
        <input
            type="text"
            id="moduleSearch"
            class="form-control"
            placeholder="{'Search modules...'|adminT}"
            autocomplete="off"
        >
        <kbd>ESC</kbd>
    </div>

    <div class="module-toolbar__actions">

        <select class="form-select" id="moduleStatusFilter">
            <option value="all">{'Show all modules'|adminT}</option>
            <option value="installed">{'Installed modules'|adminT}</option>
            <option value="active">{'Active modules'|adminT}</option>
            <option value="inactive">{'Inactive modules'|adminT}</option>
            <option value="not_installed">{'Not installed'|adminT}</option>
        </select>

        {* Add Module *}
        {if $demoMode}

            <button type="button"
                class="btn btn-dark"
                disabled
                title="{'Demo mode: module upload is not allowed'|adminT}">

                <i data-lucide="plus"></i>
                {'Add new module'|adminT}
            </button>

        {else}

            <button type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#uploadModuleModal">

                <i data-lucide="plus"></i>
                {'Add new module'|adminT}
            </button>

        {/if}
		{* Module Store *}
        <a href="https://frisay.com/modules"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-secondary module-store-btn">

            <i data-lucide="store"></i>
            {'Module Store'|adminT}

            <i data-lucide="external-link" class="module-external-icon"></i>
        </a>

    </div>

</div>


{* Module category *}
<section class="integration-section mb-4" data-module-section>

    <div class="integration-section__header d-flex align-items-center gap-3 mb-3">

        <span class="integration-section__number">
            <i data-lucide="package"></i>
        </span>

        <h5 class="mb-0 fw-bold">
            {'Management'|adminT}
        </h5>

        <span class="text-muted small">
            <span id="moduleVisibleCount">{$modules|@count}</span>
            {'modules'|adminT}
        </span>

    </div>

    <div class="row g-3" id="moduleList">

        {if $modules|@count}

            {foreach $modules as $mod}

                <div
                    class="col-12 col-md-6 col-xl-4"
                    data-module-card
                    data-module-name="{$mod.name|escape}"
                    data-module-status="{if $mod.installed && $mod.active}active{elseif $mod.installed}inactive{else}not_installed{/if}"
                    data-module-search="{$mod.title|escape} {$mod.name|escape} {$mod.description|escape} {$mod.author|escape}"
                >

                    <div class="integration-card module-card h-100">

                        {* Card header *}
                        <div class="d-flex align-items-center gap-3">

                            <div class="integration-card__logo module-card__logo">

                                {if $mod.icon_url}
                                    <img src="{$mod.icon_url|escape}" alt="{$mod.title|escape}">
                                {else}
                                    <span class="module-row-letter">
                                        {$mod.icon_letter|escape}
                                    </span>
                                {/if}

                            </div>

                            <div class="flex-grow-1 min-width-0">
                                <h6 class="mb-1 fw-bold">
                                    {$mod.title|escape}
                                </h6>

                                <span class="text-muted small">
                                    {$mod.name|escape}
                                </span>
                            </div>

                            <span class="integration-status">

                                {if $mod.installed && $mod.active}
                                    <span class="status-active">● {'Active'|adminT}</span>

                                {elseif $mod.installed}
                                    <span class="status-warning">● {'Passive'|adminT}</span>

                                {else}
                                    <span class="status-disabled">● {'Not Installed'|adminT}</span>
                                {/if}

                            </span>

                        </div>

                        {* Module information *}
                        <div class="module-card__info">

                            <div class="module-card__version">
                                v{$mod.version|escape} · {$mod.author|escape}
                            </div>

                            <p class="integration-card__description">
                                {$mod.description|escape}
                            </p>

                            {if $mod.assigned_hooks|@count}
                                <div class="module-card__hooks">
                                    <i data-lucide="workflow"></i>
                                    <span>Hook:</span>

                                    {foreach $mod.assigned_hooks as $hk name=hkLoop}
                                        <code>{$hk|escape}</code>{if !$smarty.foreach.hkLoop.last}, {/if}
                                    {/foreach}
                                </div>
                            {/if}

                        </div>

                        {* Card footer *}
                        <div class="integration-card__footer d-flex justify-content-between align-items-center">
                  
						<div class="module-card__footer-status">

							{if $mod.installed}

								<form method="post" class="module-toggle-form">

									<input type="hidden" name="moduleAction" value="1">
									<input type="hidden" name="token" value="{$adminToken}">
									<input type="hidden" name="name" value="{$mod.name|escape}">

									<input type="hidden" name="action"
										value="{if $mod.active}disable{else}enable{/if}">

									<div class="form-check form-switch mb-0">
										<input
											class="form-check-input module-toggle"
											type="checkbox"
											role="switch"
											{if $mod.active}checked{/if}
											onchange="this.form.submit()"
											aria-label="{$mod.title|escape} {'Active'|adminT}"
										>
									</div>

								</form>

							{else}

								<span class="text-muted small">
									{'Not Installed'|adminT}
								</span>

							{/if}

						</div>


                            <div class="module-card__actions">

                                {if $mod.installed}

                                    <a href="{$mod.configure_url}"
                                       class="btn btn-dark btn-sm">
                                        <i data-lucide="settings"></i>
                                        {'Configure'|adminT}
                                    </a>

                                    <div class="dropdown">

                                        <button type="button"
                                            class="btn btn-outline-secondary btn-sm module-more-btn"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                            <i data-lucide="more-horizontal"></i>
                                        </button>

                                        <ul class="dropdown-menu dropdown-menu-end">

                                            <li>
                                                <a class="dropdown-item" href="{$mod.detail_url}">
                                                    <i data-lucide="info"></i>
                                                    {'Module details'|adminT}
                                                </a>
                                            </li>

                                            <li><hr class="dropdown-divider"></li>

                                            {if $mod.active}
                                                <li>
                                                    <form method="post">
                                                        <input type="hidden" name="moduleAction" value="1">
                                                        <input type="hidden" name="token" value="{$adminToken}">
                                                        <input type="hidden" name="name" value="{$mod.name|escape}">
                                                        <button type="submit" name="action" value="disable"
                                                            class="dropdown-item js-admin-busy">
                                                            <i data-lucide="power"></i>
                                                            {'Disable'|adminT}
                                                        </button>
                                                    </form>
                                                </li>
                                            {else}
                                                <li>
                                                    <form method="post">
                                                        <input type="hidden" name="moduleAction" value="1">
                                                        <input type="hidden" name="token" value="{$adminToken}">
                                                        <input type="hidden" name="name" value="{$mod.name|escape}">
                                                        <button type="submit" name="action" value="enable"
                                                            class="dropdown-item js-admin-busy">
                                                            <i data-lucide="power"></i>
                                                            {'Enable'|adminT}
                                                        </button>
                                                    </form>
                                                </li>
                                            {/if}

                                            <li><hr class="dropdown-divider"></li>

                                            <li>
                                                <form method="post"
                                                    data-confirm-title="{'Uninstall'|adminT}"
                                                    data-confirm-message="{'Uninstall this module?'|adminT}">
                                                    <input type="hidden" name="moduleAction" value="1">
                                                    <input type="hidden" name="token" value="{$adminToken}">
                                                    <input type="hidden" name="name" value="{$mod.name|escape}">
                                                    <button type="submit" name="action" value="uninstall"
                                                        class="dropdown-item text-danger">
                                                        <i data-lucide="package-x"></i>
                                                        {'Uninstall'|adminT}
                                                    </button>
                                                </form>
                                            </li>

                                            {if !$demoMode}
                                                <li>
                                                    <form method="post"
                                                        data-confirm-title="Modülü kalıcı olarak sil"
                                                        data-confirm-message="Bu modül önce kaldırılacak, ardından modül klasörü ve tüm dosyaları kalıcı olarak silinecek. Devam etmek istiyor musunuz?">
                                                        <input type="hidden" name="moduleAction" value="1">
                                                        <input type="hidden" name="token" value="{$adminToken}">
                                                        <input type="hidden" name="name" value="{$mod.name|escape}">
                                                        <button type="submit" name="action" value="delete"
                                                            class="dropdown-item text-danger js-admin-confirm">
                                                            <i data-lucide="trash-2"></i>
                                                            {'Delete module'|adminT}
                                                        </button>
                                                    </form>
                                                </li>
                                            {/if}

                                        </ul>

                                    </div>

                                {else}

                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="moduleAction" value="1">
                                        <input type="hidden" name="token" value="{$adminToken}">
                                        <input type="hidden" name="name" value="{$mod.name|escape}">
                                        <button type="submit" name="action" value="install"
                                            class="btn btn-secondary btn-sm js-admin-busy">
                                            <i data-lucide="plug"></i>
                                            {'Install'|adminT}
                                        </button>
                                    </form>

                                    {if !$demoMode}
                                        <form method="post" class="d-inline"
                                            data-confirm-title="Modülü kalıcı olarak sil"
                                            data-confirm-message="Modül klasörü ve tüm dosyaları kalıcı olarak silinecek. Devam etmek istiyor musunuz?">
                                            <input type="hidden" name="moduleAction" value="1">
                                            <input type="hidden" name="token" value="{$adminToken}">
                                            <input type="hidden" name="name" value="{$mod.name|escape}">
                                            <button type="submit" name="action" value="delete"
                                                class="btn btn-outline-danger btn-sm js-admin-confirm">
                                                <i data-lucide="trash-2"></i>
                                            </button>
                                        </form>
                                    {/if}

                                {/if}

                            </div>

                        </div>

                    </div>

                </div>

            {/foreach}

        {else}

            <div class="col-12">
                <div class="integration-card p-4 text-muted">
                    {'No modules found yet.'|adminT}
                    {'Add modules to the'|adminT}
                    <code>modules/</code>
                    {'folder.'|adminT}
                </div>
            </div>

        {/if}

    </div>

    <div class="integration-card p-4 text-center text-muted mt-3 d-none" id="moduleListEmpty">
        <i data-lucide="search-x" class="mb-2"></i>
        <div>{'No modules match your search or filter.'|adminT}</div>
    </div>

</section>
<script type="text/javascript">

document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('moduleSearch');
    const statusFilter = document.getElementById('moduleStatusFilter');
    const moduleList = document.getElementById('moduleList');

    if (!moduleList) return;

    const cards = Array.from(
        moduleList.querySelectorAll('[data-module-card]')
    );

    const visibleCount = document.getElementById('moduleVisibleCount');
    const emptyState = document.getElementById('moduleListEmpty');

    function updateModules() {

        const query = searchInput
            ? searchInput.value.toLocaleLowerCase('tr-TR').trim()
            : '';

        const status = statusFilter ? statusFilter.value : 'all';

        let visible = 0;

        cards.forEach(function (card) {

            const searchText = (
                card.dataset.moduleSearch || ''
            ).toLocaleLowerCase('tr-TR');

            const moduleStatus = card.dataset.moduleStatus;

            const matchesSearch = searchText.includes(query);

            let matchesStatus = true;

            if (status === 'installed') {
                matchesStatus = moduleStatus !== 'not_installed';
            } else if (status !== 'all') {
                matchesStatus = moduleStatus === status;
            }

            const show = matchesSearch && matchesStatus;

            card.style.display = show ? '' : 'none';

            if (show) visible++;

        });

        if (visibleCount) {
            visibleCount.textContent = visible;
        }

        if (emptyState) {
            emptyState.classList.toggle('d-none', visible > 0);
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', updateModules);

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                searchInput.value = '';
                updateModules();
            }
        });
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', updateModules);
    }

    updateModules();

});

</script>
{if !$demoMode}
<div class="modal fade" id="uploadModuleModal" tabindex="-1"
    aria-labelledby="uploadModuleModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content border-0 shadow-lg">

            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="uploadModuleModalLabel">
                    {'Upload module (ZIP)'|adminT}
                </h5>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="{'Close'|adminT}">
                </button>
            </div>

            <div class="modal-body p-4 pt-3">

                <div class="alert alert-info border-0 small mb-4">
                    <strong>{'Security notice'|adminT}</strong>

                    <ul class="mb-0 ps-3 mt-2">
                        <li>{'The ZIP must contain one folder with the module main file inside, e.g. my-module/my-module.php'|adminT}</li>
                        <li>{'Only install modules from sources you trust.'|adminT}</li>
                        <li>{'Unknown modules may pose a security risk to your store.'|adminT}</li>
                    </ul>
                </div>
                <form method="post"
                    enctype="multipart/form-data"
                    id="uploadModuleForm">

                    <input type="hidden" name="uploadModuleZip" value="1">
                    <input type="hidden" name="token" value="{$adminToken}">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="moduleZipInput">
                            {'Module ZIP file'|adminT}
                        </label>

                        <input type="file"
                            class="form-control"
                            id="moduleZipInput"
                            name="module_zip"
                            accept=".zip,application/zip"
                            required>

                        <div class="form-text">
                            {'Expected structure:'|adminT}
                            <code>module-name/module-name.php</code>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-end">

                        <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                            {'Cancel'|adminT}
                        </button>

                        <button type="submit"
                            class="btn btn-dark"
                            id="uploadModuleSubmit">
                            {'Upload and extract'|adminT}
                        </button>

                    </div>

                </form>

            </div>
        </div>
    </div>
</div>
{/if}