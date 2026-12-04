{if $integrationFlash}
	<div class="alert {if $integrationFlash.success}alert-success{else}alert-danger{/if}" role="alert">
		{$integrationFlash.message|escape}
	</div>
{/if}

<div class="integration-toolbar mb-4">
    <div class="integration-search">
        <i data-lucide="search"></i>
        <input
            type="text"
            id="integrationSearch"
            class="form-control"
            placeholder="{'Search integrations...'|adminT}"
            autocomplete="off"
        >
        <kbd>ESC</kbd>
    </div>
</div>
{foreach $integrationCategories as $category}

    {if !empty($category.modules)}

        <section class="integration-section mb-4" data-category-section>

			<div class="integration-section__header d-flex align-items-center gap-3 mb-3">

				<span class="integration-section__number">
					<i data-lucide="{$category.icon}"></i>
				</span>

				<h5 class="mb-0 fw-bold">
					{$category.title}
				</h5>

				<span class="text-muted small">
					<span data-category-count>{$category.modules|count}</span>
					{'integrations'|adminT}
				</span>

			</div>

            <div class="row g-3">

                {foreach $category.modules as $module}

                    <div
						class="col-12 col-md-6 col-xl-4"
						data-integration-card
						data-installed="{if $module.installed}1{else}0{/if}"
						data-active="{if $module.active}1{else}0{/if}"
						data-search="{$module.title|escape} {$module.name|escape} {$module.description|escape}"
					>

                        <div class="integration-card h-100">

                            <div class="d-flex align-items-center gap-3">

                                <img
                                    src="{$module.icon_url}"
                                    class="integration-card__logo"
                                    alt="{$module.title}"
                                >

                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-bold">
                                        {$module.title}
                                    </h6>
                                    <span class="text-muted small">
                                        {$module.name}
                                    </span>
                                </div>

                                <span class="integration-status">
                                    {if $module.active}
                                        <span class="status-active">● {'Active'|adminT}</span>
                                    {elseif $module.installed}
                                        <span class="status-warning">● {'Passive'|adminT}</span>
                                    {/if}
                                </span>

                            </div>

                            <p class="integration-card__description">
                                {$module.description}
                            </p>

                            <div class="integration-card__footer d-flex justify-content-between align-items-center">

                                {if $module.installed}
								<form method="post" action="{$adminUrl}integration" class="d-inline">
									<input type="hidden" name="module" value="{$module.name|escape}">
									<input type="hidden" name="token" value="{$adminToken|escape}">
									<input type="hidden" name="integrationAction" value="{if $module.active}disable{else}enable{/if}">

									<div class="form-check form-switch mb-0">
										<input
											class="form-check-input"
											type="checkbox"
											role="switch"
											{if $module.active}checked{/if}
											onchange="this.form.submit()"
											style="cursor:pointer; width:2.5em; height:1.25em;"
											aria-label="{$module.title|escape} durumu"
										>
									</div>
								</form>

							{else}

								<span class="small text-muted">
									{'Not Installed'|adminT}
								</span>

							{/if}
								{if $module.installed}
                                <a href="{$module.configure_url}" class="btn btn-dark btn-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings preview-icon"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"/><circle cx="12" cy="12" r="3"/></svg>
                                    {'Configure'|adminT}
								</a>
								{else}
								<form method="post" action="{$adminUrl}integration" class="d-inline">
									<input type="hidden" name="module" value="{$module.name|escape}">
									<input type="hidden" name="token" value="{$adminToken|escape}">
									<input type="hidden" name="integrationAction" value="install">
									<button type="submit" class="btn btn-secondary btn-sm">
									<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plug preview-icon"><path d="M12 22v-5"/><path d="M15 8V2"/><path d="M17 8a1 1 0 0 1 1 1v4a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1z"/><path d="M9 8V2"/></svg>
                                    {'Install'|adminT}
									</button>
								</form>
								{/if}
                            </div>

                        </div>

                    </div>

                {/foreach}

            </div>

        </section>

    {/if}

{/foreach}
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('integrationSearch');

    if (!searchInput) return;

    const cards = Array.from(
        document.querySelectorAll('[data-integration-card]')
    );

    const sections = document.querySelectorAll('[data-category-section]');

    const totalEl = document.getElementById('integrationTotal');
    const activeEl = document.getElementById('integrationActive');
    const passiveEl = document.getElementById('integrationPassive');
    const notInstalledEl = document.getElementById('integrationNotInstalled');

    function updateIntegrations() {

        const query = searchInput.value
            .toLocaleLowerCase()
            .trim();

        let total = 0;
        let active = 0;
        let passive = 0;
        let notInstalled = 0;

        cards.forEach(function (card) {

            const searchText = (
                card.dataset.search || ''
            ).toLocaleLowerCase();

            const installed = card.dataset.installed === '1';
            const isActive = card.dataset.active === '1';

            const matches = searchText.includes(query);

            card.style.display = matches ? '' : 'none';

            if (matches) {

                total++;

                if (!installed) {
                    notInstalled++;
                } else if (isActive) {
                    active++;
                } else {
                    passive++;
                }
            }
        });

        // Kategori sayılarını güncelle
        sections.forEach(function (section) {

            const categoryCards = section.querySelectorAll(
                '[data-integration-card]'
            );

            const visibleCards = Array.from(categoryCards).filter(
                card => card.style.display !== 'none'
            );

            section.style.display = visibleCards.length ? '' : 'none';

            const count = section.querySelector('[data-category-count]');

            if (count) {
                count.textContent = visibleCards.length;
            }
        });

        // Genel istatistikler
        totalEl.textContent = total;
        activeEl.textContent = active;
        passiveEl.textContent = passive;
        notInstalledEl.textContent = notInstalled;
    }

    searchInput.addEventListener('input', updateIntegrations);

    // ESC ile aramayı temizle
    searchInput.addEventListener('keydown', function (e) {

        if (e.key === 'Escape') {
            searchInput.value = '';
            updateIntegrations();
        }

    });

    updateIntegrations();

});
</script>
