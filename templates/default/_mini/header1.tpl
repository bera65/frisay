{assign var=msLogo value=$siteLogos.header|default:''}
{if $t4Logo|default:'' != ''}{assign var=msLogo value=$t4Logo}{/if}
{assign var=msIcoUser value='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'}
{assign var=msIcoBag value='<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-basket preview-icon"><path d="m15 11-1 9"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.7-7.4"/><path d="M4.5 15.5h15"/><path d="m5 11 4-7"/><path d="m9 11 1 9"/></svg>'}
{assign var=msIcoSearch value='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>'}
{assign var=msIcoMenu value='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>'}
{assign var=msIcoBolt value='<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 3 14h8l-1 8 11-13h-8l0-7Z"/></svg>'}
{assign var=msIcoDeal value='<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone preview-icon"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>'}

<header class="ms-header sm-header bl-header nx-header" id="msHeader">
	<div class="nx-header__top">
		<div class="ms-container nx-header__top-inner">
			<ul class="nx-header__benefits" aria-label="{'Store benefits'|translate}">
				<li>{if $freeShippingMin > 0}{Tools::displayPrice($freeShippingMin)}+ · {'Free Shipping'|translate}{else}{'Delivery'|translate}{/if}</li>
				<li>{'Easy Returns'|translate}</li>
				<li>{'Support'|translate}</li>
			</ul>
			<div class="nx-header__contact">
				<a href="{$domain}contact">{'Contact'|translate}</a>
				{if $contactPhone}
				<a href="tel:{$contactPhoneTel|default:$contactPhone|escape}">{$msIcoDeal nofilter}{$contactPhone|escape}</a>
				{/if}
			</div>
		</div>
	</div>
	<div class="nx-header__main">
		<div class="ms-container nx-header__main-inner">
			<button type="button" class="ms-icon-btn ms-navbar__burger nx-header__burger" data-bs-toggle="offcanvas" data-bs-target="#primeMobileMenu" aria-controls="primeMobileMenu" aria-label="{'Menu'|translate}">{$msIcoMenu nofilter}</button>
			<a href="{$domain}" class="ms-logo bl-logo nx-header__logo" title="{$siteName|escape}">
				{if $msLogo != ''}
				<img src="{$msLogo|escape}?v={$minute|default:1}" alt="{$siteName|escape}" height="42" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
				<span class="ms-logo__text" hidden>{$siteName|escape}</span>
				{else}<span class="ms-logo__text">{$siteName|escape}</span>{/if}
			</a>
			<div class="nx-header__search">
				{include file="{$activeTheme}/plugin/header-search.tpl" smSearchInputId='smSearchDesktop'}
			</div>
			<div class="nx-header__account">
				<a href="{$domain}{if $isLoggedIn}my-account{else}login{/if}" class="nx-header__login" aria-label="{'My Account'|translate}">
					{$msIcoUser nofilter}<span>{if $isLoggedIn}{'My Account'|translate}{else}{'Login'|translate}{/if}</span>
				</a>
				<a href="{$domain}cart" class="nx-header__cart js-show-cart" aria-label="{'My Cart'|translate}">
					<span class="nx-header__cart-icon">{$msIcoBag nofilter}<span class="ms-badge sm-cart-count-badge">{$cart.count|default:0}</span></span>
					<span class="nx-header__cart-total">{'My Cart'|translate}</span>
				</a>
			</div>
		</div>
	</div>
	<div class="nx-header__nav-row">
		<div class="ms-container nx-header__nav-inner">
			<nav class="ms-nav bl-nav nx-header__nav" aria-label="{'Menu'|translate}">
				<ul class="ms-nav__list">
					<li class="ms-nav__item ms-nav__item--drop nx-header__category">
						<button type="button" class="ms-nav__link" aria-haspopup="true" aria-expanded="false">{$msIcoMenu nofilter}<span>{'All Categories'|translate}</span></button>
						<ul class="ms-dropdown nx-header__category-menu">
							<li><a href="{$domain}special">{'All Products'|translate}</a></li>
							{foreach $menuCategories as $cat name=nxHeaderCat}
							<li><a href="{$domain}{$cat.category_link|escape}">{$cat.category_name|escape}</a></li>
							{/foreach}
						</ul>
					</li>
					{if $hooks.main_menu}{$hooks.main_menu nofilter}{else}
					{foreach $menuCategories as $cat name=msNavCat}{if $smarty.foreach.msNavCat.iteration > 6}{break}{/if}
					<li class="ms-nav__item{if $cat.subcategories|default:[]|@count > 0} ms-nav__item--drop{/if}"><a href="{$domain}{$cat.category_link|escape}" class="ms-nav__link{if isset($category) && $category.category_link == $cat.category_link} is-active{/if}">{$cat.category_name|escape}{if $cat.subcategories|default:[]|@count > 0}<span class="nx-header__chevron">⌄</span>{/if}</a>
						{if $cat.subcategories|default:[]|@count > 0}<ul class="ms-dropdown">{foreach $cat.subcategories as $sub}<li><a href="{$domain}{$sub.category_link|escape}">{$sub.category_name|escape}</a></li>{/foreach}</ul>{/if}
					</li>{foreachelse}<li class="ms-nav__item"><a href="{$domain}special" class="ms-nav__link">{'All Products'|translate}</a></li>{/foreach}{/if}
				</ul>
			</nav>
			<div class="nx-header__deals">
				<a href="{$domain}special">{$msIcoBolt nofilter}<span>{'Top Deals'|translate}</span></a>
			</div>
		</div>
	</div>
	<div class="nx-mobile-search" id="blSearchPanel" aria-hidden="true">
		<div class="ms-container nx-mobile-search__inner">
			{include file="{$activeTheme}/plugin/header-search.tpl" smSearchInputId='smSearchMobile'}
			<button type="button" class="nx-mobile-search__close" data-ms-close-search aria-label="{'Close'|translate}">×</button>
		</div>
	</div>
</header>
