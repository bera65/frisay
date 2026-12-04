{include file='./partials/breadcrumb.tpl'}

<header class="ms-listhead">
	{if $category.image_url|default:'' != ''}
	<span class="ms-listhead__media"><img src="{$category.image_url|escape}" alt="" width="84" height="84" loading="lazy" decoding="async"></span>
	{/if}
	<div class="ms-listhead__copy">
		<h1 class="ms-listhead__title">{$listTitle|escape}</h1>
		{if $category.meta_description|default:'' != ''}
		<p class="ms-listhead__desc">{$category.meta_description|escape}</p>
		{/if}
	</div>
</header>

{if $filterSubcategories|default:[]|@count > 0}
<nav class="ms-subcats" aria-label="{'Categories'|translate}">
	<a href="{$filterSubcategoryAllUrl|escape}" class="ms-chip{if !$catalogFilter.subCategoryId} is-active{/if}">{'All'|translate}</a>
	{foreach $filterSubcategories as $sub}
	<a href="{$sub.filter_url|escape}" class="ms-chip{if $catalogFilter.subCategoryId == $sub.id_category} is-active{/if}">{$sub.category_name|escape}</a>
	{/foreach}
</nav>
{/if}

<div class="prime-catalog ms-catalog">
	<div class="prime-catalog__layout ms-catalog__layout">
		<aside class="prime-catalog__sidebar ms-catalog__sidebar prime-hide-mobile" aria-label="Filtreler">
			<div class="ms-filter-card">
				{include file='./plugin/catalogFilters.tpl'}
			</div>
		</aside>
		<div class="prime-catalog__main ms-catalog__main">
			<div class="ms-catalog__bar">
				<button type="button" class="ms-btn ms-btn--outline ms-btn--sm prime-hide-desktop" data-bs-toggle="offcanvas" data-bs-target="#primeCatalogFilters" aria-controls="primeCatalogFilters">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M7 12h10"/><path d="M10 18h4"/></svg>
					Filtrele
				</button>
				{if $catalogFilter.hasActive}
				<a href="{$catalogFilter.clearUrl|escape}" class="ms-chip ms-chip--clear">
					Filtreleri temizle
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
				</a>
				{/if}
			</div>
			{include file='./plugin/catalogToolbar.tpl'}
			{if !$products|@count}
			<div class="ms-empty">
				<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
				<p>{$emptyMessage|escape}</p>
				<a href="{$domain}" class="ms-btn ms-btn--primary">{'Home Page'|translate}</a>
			</div>
			{else}
			{include file='./productGrid.tpl' products=$products}
			{include file='./plugin/pagination.tpl'}
			{/if}
		</div>
	</div>
</div>
<div class="offcanvas offcanvas-start ms-filter-drawer" tabindex="-1" id="primeCatalogFilters" aria-labelledby="primeCatalogFiltersLabel">
	<div class="offcanvas-header">
		<h2 class="offcanvas-title h6" id="primeCatalogFiltersLabel">Filtreler</h2>
		<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
	</div>
	<div class="offcanvas-body">
		{include file='./plugin/catalogFilters.tpl'}
	</div>
</div>
