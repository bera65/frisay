<nav class="ms-bottom-nav" aria-label="{'Menu'|translate}">
	<a href="{$domain}" class="ms-bottom-nav__item{if $pageName == 'home'} is-active{/if}">
		<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
		<span>{'Home Page'|translate}</span>
	</a>
	<button type="button" class="ms-bottom-nav__item" data-bs-toggle="offcanvas" data-bs-target="#primeMobileMenu" aria-controls="primeMobileMenu" aria-label="{'Categories'|translate}">
		<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
		<span>{'Categories'|translate}</span>
	</button>
	<a href="{$domain}favorites" class="ms-bottom-nav__item{if $pageName == 'favorites'} is-active{/if}">
		<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
		<span>{'Favorites'|translate}</span>
	</a>
	<a href="{$domain}{if $isLoggedIn}my-account{else}login{/if}" class="ms-bottom-nav__item{if $pageName == 'my-account' || $pageName == 'login'} is-active{/if}">
		<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
		<span>{'My Account'|translate}</span>
	</a>
</nav>
