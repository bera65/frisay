<!DOCTYPE html>
<html lang="{$adminLang|escape}">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta http-equiv="refresh" content="900">
	<title>{if $pageTitle}{$pageTitle|escape} | {/if}Admin — {$siteName|escape}</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="{$adminCssDir|default:''}bootstrap.min.css">
	<link rel="stylesheet" href="{$adminCssDir|default:''}admin.css?v={$smarty.now}">
	{if $pageName == 'dashboard' || $pageName == 'orders' || $pageName == 'marketplace-products' || $pageName == 'marketplace-orders' || $pageName == 'marketplace-questions' || $pageName == 'marketplace-logs' || $pageName == 'marketplace-settings' || $pageName == 'marketplace-help'}
	<link rel="stylesheet" href="{$adminCssDir|default:''}marketplace.css?v={$smarty.now}">
	{/if}
	{if $marketplaceAdminAssets.css|@count}
	{foreach $marketplaceAdminAssets.css as $marketplaceCss}
	<link rel="stylesheet" href="{$marketplaceCss}?v={$smarty.now}">
	{/foreach}
	{/if}
	{if $moduleAdminAssets.css|@count}
	{foreach $moduleAdminAssets.css as $moduleCss}
	<link rel="stylesheet" href="{$moduleCss}?v={$smarty.now}">
	{/foreach}
	{/if}
	<link rel="icon" type="image/x-icon" href="{$domain}img/faviconAdmin.ico">
</head>
<body class="admin-body{if $adminBodyClass|default:''} {$adminBodyClass|escape}{/if}">
<script>
try {
	if (localStorage.getItem('fshop.admin.sidebarCollapsed') === '1' && window.innerWidth >= 992) {
		document.body.classList.add('admin-sidebar-collapsed');
	}
} catch (e) {}
</script>
<div class="ps-admin" id="psAdmin">
	<aside class="sidebar" id="adminSidebar" aria-label="{'Admin Panel'|adminT}">
		<div class="sidebar-header">
			<div class="sidebar-header__top">
				<a href="{$adminUrl}dashboard" class="sidebar-brand">
					<span class="sidebar-brand__logo">
						<img src="{$adminLogoUrl|escape}" alt="{$siteName|escape}" />
					</span>
					<span class="sidebar-brand__text">
						<strong>{$siteName|escape}</strong>
						<small>FriSay</small>
					</span>
				</a>
				<button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="{'Toggle menu'|adminT}" title="{'Toggle menu'|adminT}">
					<svg class="sidebar-collapse-btn__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<line x1="4" y1="6" x2="20" y2="6"/>
						<line x1="4" y1="12" x2="20" y2="12"/>
						<line x1="4" y1="18" x2="20" y2="18"/>
					</svg>
				</button>
			</div>
		</div>

		{include file='admin/layout/sidebar-menu.tpl'}

		<div class="sidebar-footer">
			<div class="dropup sidebar-account-menu">
				<button type="button" class="sidebar-account-menu__toggle dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="{'My Account'|adminT}">
					<span class="sidebar-account-menu__avatar">{$adminInitial|escape}</span>
					<span class="sidebar-account-menu__meta"><strong>{$adminUser.full_name|default:$siteName|default:'Admin'|escape}</strong><small>{$adminUser.email|default:'Yönetim hesabı'|escape}</small></span>
				</button>
				<ul class="dropdown-menu dropdown-menu-end header-add-menu sidebar-account-menu__dropdown">
					<li class="dropdown-header small">{$siteName|default:'FShop'|escape}</li>
					<li><a class="dropdown-item" href="{$adminUrl}account"><i data-lucide="user-round"></i> {'My Account'|adminT}</a></li>
					<li><a class="dropdown-item" href="{$domain}" target="_blank" rel="noopener"><i data-lucide="external-link"></i> {'View Store'|adminT}</a></li>
					<li><hr class="dropdown-divider"></li>
					<li><form method="post" action="{$adminUrl}logout" class="mb-0"><input type="hidden" name="token" value="{$adminToken|escape}"><button type="submit" class="dropdown-item text-danger"><i data-lucide="log-out"></i> {'Sign Out'|adminT}</button></form></li>
				</ul>
			</div>
		</div>
	</aside>

	<div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>
	<div id="adminSidebarFlyout" class="sidebar-flyout" hidden>
		<div class="sidebar-flyout__title"></div>
		<div class="sidebar-flyout__items"></div>
	</div>

	<div class="admin-main">
		<header class="header">
			<div class="header-left">
				<button type="button" class="header-menu-btn" id="mobileMenuBtn" aria-label="{'Toggle menu'|adminT}">
					<i data-lucide="menu"></i>
				</button>
				{if $pageTitle}
				<div class="header-page-title d-none d-md-block">
					<h1>{$pageTitle|escape}</h1>
				</div>
				{/if}
			</div>
			<div class="header-right">
				<div class="dropdown header-add-dropdown">
					<button class="header-add-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{'Quick Menu'|adminT}">
						<i data-lucide="zap" aria-hidden="true"></i>
						<span>{'Quick Menu'|adminT}</span>
						<svg class="header-add-btn__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
					</button>
					<ul class="dropdown-menu dropdown-menu-end header-add-menu">
						<li>
							<a class="dropdown-item" href="{$adminUrl}product">
								<span class="header-add-menu__icon"><i data-lucide="package"></i></span>
								{'Add a Product'|adminT}
							</a>
						</li>
						<li>
							<a class="dropdown-item" href="{$adminUrl}brand">
								<span class="header-add-menu__icon"><i data-lucide="award"></i></span>
								{'Add a Brand'|adminT}
							</a>
						</li>
						<li>
							<a class="dropdown-item" href="{$adminUrl}category">
								<span class="header-add-menu__icon"><i data-lucide="tag"></i></span>
								{'Add a Category'|adminT}
							</a>
						</li>
						<li>
							<a class="dropdown-item" href="{$adminUrl}cms-edit">
								<span class="header-add-menu__icon"><i data-lucide="tag"></i></span>
								{'Add a Page'|adminT}
							</a>
						</li>
						<li><hr class="dropdown-divider"></li>
						<li>
							<a class="dropdown-item" href="{$adminUrl}marketplace-products">
								<span class="header-add-menu__icon"><i data-lucide="settings"></i></span>
								{'Marketplace Products'|adminT}
							</a>
						</li>
						<li>
							<a class="dropdown-item" href="{$adminUrl}cargos">
								<span class="header-add-menu__icon"><i data-lucide="truck"></i></span>
								{'Shippings'|adminT}
							</a>
						</li>
						<li>
							<a class="dropdown-item" href="{$domain}" target="_blank" rel="noopener">
								<span class="header-add-menu__icon"><i data-lucide="external-link"></i></span>
								{'Wiew Store'|adminT}
							</a>
						</li>
					</ul>
				</div>
				<div class="dropdown">
					<button class="header-add-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{'Language'|adminT}">
						<span>{if $adminLang == 'en'}ENGLISH{else}TÜRKÇE{/if}</span>
						<svg class="header-add-btn__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
					</button>
					<ul class="dropdown-menu dropdown-menu-end header-add-menu">
						{foreach $adminLangSwitcher as $langItem}
						<li><a class="dropdown-item{if $langItem.active} active{/if}" href="{$langItem.url|escape}">{$langItem.label|escape}</a></li>
						{/foreach}
					</ul>
				</div>

				{include file='admin/partials/header-inbox.tpl' inbox='notifications' icon='bell' title='Notifications' subtitle='New notifications appear here' newLabel='Notifications' historyLabel='Notification history' emptyLabel='No notifications.' groups=$adminHeaderNotifications unread=$adminNavBadges.notifications}
				{include file='admin/partials/header-inbox.tpl' inbox='messages' icon='mail' title='Messages' subtitle='New messages appear here' newLabel='Unread' historyLabel='Read' emptyLabel='No messages.' groups=$adminHeaderMessages unread=($adminNavBadges.messages + $adminMarketplaceQuestions) marketplaceQuestions=$adminMarketplaceQuestions}
			</div>
		</header>

		<div class="main-wrapper">
			{if $pageTitle}
			<div class="admin-page-head d-md-none">
				<h1>{$pageTitle|escape}</h1>
			</div>
			{/if}
			<div class="admin-content">
			{if $adminUriIsDefault|default:false AND $pageName == 'dashboard'}
			<div class="adminAlert mb-3" role="alert">
				<h5>{'Please change your admin URL'|adminT}</h5>
				<p class="mb-2 mt-2 small">{'The default <em>/admin</em> path is easy for bots to find. Hide it with a custom slug:'|adminT nofilter}</p>
				<ol class="small mb-2 ps-3">
					<li>{'Open <em>config/env.php</em> and set for example:'|adminT nofilter} <em>'ADMIN_URI' =&gt; 'bo_9xK2m7',</em></li>
					<li>{'Use only letters, numbers, underscore and hyphen. Do not rename the physical <em>admin/</em> folder.'|adminT nofilter}</li>
					<li>{'Open the panel at the new URL (e.g. <em>/bo_9xK2m7/</em>) and bookmark it. The old <em>/admin</em> path will return 404.'|adminT nofilter}</li>
				</ol>
				<p class="small mb-0">{'Details:'|adminT} <em>docs/ADMIN_URI.md</em></p>
			</div>
			{/if}
			{if !empty($adminHooks.admin_header)}
			<div class="admin-layout-hook admin-layout-hook--header mb-3">
				{$adminHooks.admin_header nofilter}
			</div>
			{/if}
