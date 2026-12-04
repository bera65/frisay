<nav class="sidebar-menu sidebar-menu" id="adminSidebarMenu" data-accordion="1" aria-label="{'Admin Panel'|adminT}">
	<a href="{$adminUrl}dashboard" class="menu-item menu-item--primary {if $pageName == 'dashboard' || $pageName == 'welcome'}active{/if}">
		<span class="menu-item__icon">
			<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-gauge preview-icon"><path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/></svg>
		</span>
		<span class="menu-item__label">{'Dashboard'|adminT}</span>
	</a>
	<a href="{$adminUrl}reports" class="menu-item menu-item--primary {if $pageName == 'reports'}active{/if}">
		<span class="menu-item__icon"><i data-lucide="chart-pie"></i></span>
		<span class="menu-item__label">{'Reports'|adminT}</span>
	</a>
	<a href="{$adminUrl}orders" class="menu-item {if $pageName == 'orders' || $pageName == 'order'}active{/if}">
		<span class="menu-item__icon"><i data-lucide="shopping-basket"></i></span>
		<span class="menu-item__label">{'Orders'|adminT}</span>
		{if $adminNavBadges.orders > 0}<span class="nav-badge nav-badge--orders">{$adminNavBadges.orders}</span>{/if}
	</a>
	<a href="{$adminUrl}package" class="menu-item {if $pageName == 'package'}active{/if}">
		<span class="menu-item__icon"><i data-lucide="package"></i></span>
		<span class="menu-item__label">Paketleme</span>
	</a>
	<a href="{$adminUrl}marketplace-orders" class="menu-item {if $pageName == 'marketplace-orders' || $pageName == 'marketplace-orders'}active{/if}">
		<span class="menu-item__icon"><i data-lucide="store"></i></span>
		<span class="menu-item__label">{'Market Place'|adminT}</span>
	</a>
	<a href="{$adminUrl}customers" class="menu-item {if $pageName == 'customers' || $pageName == 'customer' || $pageName == 'customer-groups'}active{/if}">
		<span class="menu-item__icon"><i data-lucide="user-round"></i></span>
		<span class="menu-item__label">{'Customers'|adminT}</span>
	</a>
	<a href="{$adminUrl}returns" class="menu-item {if $pageName == 'returns' || $pageName == 'return'}active{/if}">
		<span class="menu-item__icon">
			<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-undo-2 preview-icon"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
		</span>
		<span class="menu-item__label">{'Returns'|adminT}</span>
		{if $adminNavBadges.returns > 0}<span class="nav-badge bg-danger">{$adminNavBadges.returns}</span>{/if}
	</a>
	<div class="nav-accordion" data-accordion-group="products">
		<button type="button" class="nav-accordion__toggle" aria-expanded="false">
			<span class="nav-accordion__icon"><i data-lucide="layers-3"></i></span>
			<span class="nav-accordion__label">{'Catalog'|adminT}</span>
			<svg class="nav-accordion__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
		</button>
		<div class="nav-accordion__body">
			<a href="{$adminUrl}products" class="menu-item {if $pageName == 'products' || $pageName == 'product'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="package"></i></span>
				<span class="menu-item__label">{'Products'|adminT}</span>
			</a>
			<a href="{$adminUrl}categories" class="menu-item {if $pageName == 'categories' || $pageName == 'category'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="folder-tree"></i></span>
				<span class="menu-item__label">{'Categories'|adminT}</span>
			</a>
			<a href="{$adminUrl}brands" class="menu-item {if $pageName == 'brands' || $pageName == 'brand'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="tag"></i></span>
				<span class="menu-item__label">{'Brands'|adminT}</span>
			</a>
			<a href="{$adminUrl}suppliers" class="menu-item {if $pageName == 'suppliers' || $pageName == 'supplier'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="truck"></i></span>
				<span class="menu-item__label">{'Suppliers'|adminT}</span>
			</a>
			<a href="{$adminUrl}cms" class="menu-item {if $pageName == 'cms' || $pageName == 'cms-edit'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="file-text"></i></span>
				<span class="menu-item__label">{'Pages'|adminT}</span>
			</a>
			<a href="{$adminUrl}module-product-features" class="menu-item {if $pageName == 'module-product-features'}active{/if}"><span class="menu-item__icon"><i data-lucide="list"></i></span><span class="menu-item__label">Ürün Özellikleri</span></a>
			<a href="{$adminUrl}stock-analysis" class="menu-item {if $pageName == 'stock-analysis'}active{/if}"><span class="menu-item__icon"><i data-lucide="bar-chart-3"></i></span><span class="menu-item__label">Stok Analizi</span></a>
			<a href="{$adminUrl}coupons" class="menu-item {if $pageName == 'coupons' || $pageName == 'coupon' || $pageName == 'cart-promotion'}active{/if}"><span class="menu-item__icon"><i data-lucide="ticket-percent"></i></span><span class="menu-item__label">Kuponlar</span></a>
			{if $adminMenuItems.catalog|@count}
			{include file='admin/layout/admin-menu-hook-items.tpl' hookMenuItems=$adminMenuItems.catalog}
			{/if}
		</div>
	</div>
	<div class="nav-accordion" data-accordion-group="seo">
		<button type="button" class="nav-accordion__toggle" aria-expanded="false">
			<span class="nav-accordion__icon"><i data-lucide="search"></i></span>
			<span class="nav-accordion__label">{'Seo and Appearance'|adminT}</span>
			<svg class="nav-accordion__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
		</button>
		<div class="nav-accordion__body">
			<a href="{$adminUrl}seo" class="menu-item {if $pageName == 'seo'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="search"></i></span>
				<span class="menu-item__label">{'SEO'|adminT}</span>
			</a>
			<a href="{$adminUrl}auto-seo" class="menu-item {if $pageName == 'auto-seo'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="sparkles"></i></span>
				<span class="menu-item__label">{'Automatic SEO'|adminT}</span>
			</a>
			<a href="{$adminUrl}search-engines" class="menu-item {if $pageName == 'search-engines'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="globe"></i></span>
				<span class="menu-item__label">{'Search engines'|adminT}</span>
			</a>
			<a href="{$adminUrl}llms" class="menu-item {if $pageName == 'llms'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="logs"></i></span>
				<span class="menu-item__label">{'AI Search'|adminT}</span>
			</a>
			<a href="{$adminUrl}templates" class="menu-item {if $pageName == 'templates'}active{/if}">
				<span class="menu-item__icon"><i data-lucide="palette"></i></span>
				<span class="menu-item__label">{'Themes'|adminT}</span>
			</a>
			{if $adminMenuItems.general|@count}
			{include file='admin/layout/admin-menu-hook-items.tpl' hookMenuItems=$adminMenuItems.general}
			{/if}
		</div>
	</div>
	<div class="nav-accordion" data-accordion-group="bulk">
		<button type="button" class="nav-accordion__toggle" aria-expanded="false">
			<span class="nav-accordion__icon"><i data-lucide="send"></i></span>
			<span class="nav-accordion__label">{'Bulk Operations'|adminT}</span>
			<svg class="nav-accordion__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
		</button>
		<div class="nav-accordion__body">
			{if $adminMenuItems.bulk|@count}
			{include file='admin/layout/admin-menu-hook-items.tpl' hookMenuItems=$adminMenuItems.bulk}
			{/if}
		</div>
	</div>
<hr />
	<a href="{$adminUrl}modules" class="menu-item {if $pageName == 'modules'}active{/if}">
		<span class="menu-item__icon sidebar-bottom-icon sidebar-bottom-icon--apps">
			<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-blocks preview-icon"><path d="M10 22V7a1 1 0 0 0-1-1H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5a1 1 0 0 0-1-1H2"/><rect x="14" y="2" width="8" height="8" rx="1"/></svg>
		</span>
		<span class="menu-item__label">{'Applications'|adminT}</span>
	</a>
	<a href="{$adminUrl}integration" class="menu-item {if $pageName == 'integration'}active{/if}">
		<span class="menu-item__icon sidebar-bottom-icon sidebar-bottom-icon--integrations"><i data-lucide="plug"></i></span>
		<span class="menu-item__label">{'Integrations'|adminT}</span>
	</a>
	<a href="{$adminUrl}settings" class="menu-item {if $pageName == 'settings' || $pageName == 'upgrade'}active{/if}">
		<span class="menu-item__icon sidebar-bottom-icon sidebar-bottom-icon--settings"><i data-lucide="wrench"></i></span>
		<span class="menu-item__label">{'Settings'|adminT}</span>
		{if !empty($adminNavBadges.upgrade)}<span class="nav-badge bg-warning text-dark">{$adminNavBadges.upgrade}</span>{/if}
	</a>
</nav>
